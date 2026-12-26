<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class PartenaireModel extends Model
{
    public function lister(array $filtres = []): array
    {
        $conditions = ['p.archived_at IS NULL'];
        $params = [];
        if (!empty($filtres['q'])) {
            $conditions[] = '(LOWER(p.nom) LIKE :terme0 OR LOWER(p.ville) LIKE :terme1 OR LOWER(pa.nom) LIKE :terme2)';
            $terme = '%' . FormatHelper::normaliserTexte((string) $filtres['q']) . '%';
            for ($i = 0; $i < 3; $i++) {
                $params[':terme' . $i] = $terme;
            }
        }
        if (!empty($filtres['continent'])) {
            $conditions[] = 'LOWER(c.nom) = LOWER(:continent)';
            $params[':continent'] = (string) $filtres['continent'];
        }
        if (!empty($filtres['pays'])) {
            $conditions[] = 'pa.code_iso3 = :pays';
            $params[':pays'] = (string) $filtres['pays'];
        }
        return $this->fetchAll(
            'SELECT p.id_partenaire, p.nom, p.ville, p.type_partenaire, p.site_web,
                    pa.nom AS pays_nom, pa.code_iso3, c.nom AS continent_nom,
                    COUNT(DISTINCT pr.id_projet) AS projets_count,
                    COUNT(DISTINCT CASE WHEN pr.date_soumission IS NOT NULL THEN pr.id_projet END) AS soumis_count,
                    COUNT(DISTINCT CASE WHEN st.code = \'accepte\' THEN pp.id_projet END) AS acceptes_count
             FROM partenaire p
             INNER JOIN pays pa ON pa.id_pays = p.id_pays
             INNER JOIN continent c ON c.id_continent = pa.id_continent
             LEFT JOIN projet_partenaire pp ON pp.id_partenaire = p.id_partenaire AND pp.archived_at IS NULL
             LEFT JOIN projet pr ON pr.id_projet = pp.id_projet AND pr.archived_at IS NULL
             LEFT JOIN statut_projet st ON st.id_statut = pr.id_statut
             WHERE ' . implode(' AND ', $conditions) . '
             GROUP BY p.id_partenaire, p.nom, p.ville, p.type_partenaire, p.site_web,
                      pa.nom, pa.code_iso3, c.nom
             ORDER BY projets_count DESC, p.nom ASC',
            $params
        );
    }

    public function statistiques(): array
    {
        return [
            'total' => (int) $this->fetchScalar('SELECT COUNT(*) FROM partenaire WHERE archived_at IS NULL'),
            'pays' => (int) $this->fetchScalar('SELECT COUNT(DISTINCT id_pays) FROM partenaire WHERE archived_at IS NULL'),
            'projets' => (int) $this->fetchScalar('SELECT COUNT(DISTINCT pp.id_projet) FROM projet_partenaire pp INNER JOIN projet pr ON pr.id_projet = pp.id_projet AND pp.archived_at IS NULL AND pr.archived_at IS NULL INNER JOIN partenaire p ON p.id_partenaire = pp.id_partenaire WHERE p.archived_at IS NULL'),
        ];
    }

    public function paysCarte(): array
    {
        // Un même projet peut réunir plusieurs partenaires dans le même pays.
        return $this->fetchAll("SELECT pa.code_iso3 AS iso, pa.nom, pa.latitude, pa.longitude,
                c.code AS continent, c.nom AS zone, COUNT(DISTINCT a.id_partenaire) AS partenaires,
                COUNT(DISTINCT p.id_projet) AS projets
            FROM partenaire a
            JOIN pays pa ON pa.id_pays = a.id_pays
            JOIN continent c ON c.id_continent = pa.id_continent
            LEFT JOIN projet_partenaire pp ON pp.id_partenaire = a.id_partenaire AND pp.archived_at IS NULL
            LEFT JOIN projet p ON p.id_projet = pp.id_projet AND p.archived_at IS NULL
            WHERE a.archived_at IS NULL
            GROUP BY pa.id_pays, pa.code_iso3, pa.nom, pa.latitude, pa.longitude, c.code, c.nom
            ORDER BY pa.nom");
    }

    public function collaborations(string $iso): array
    {
        return $this->fetchAll("SELECT a.id_partenaire, a.nom, a.ville, a.type_partenaire,
                p.id_projet, p.titre, e.sigle, e.nom AS etablissement, s.libelle AS statut, pp.role_partenaire
            FROM partenaire a
            JOIN pays pa ON pa.id_pays = a.id_pays
            LEFT JOIN projet_partenaire pp ON pp.id_partenaire = a.id_partenaire AND pp.archived_at IS NULL
            LEFT JOIN projet p ON p.id_projet = pp.id_projet AND p.archived_at IS NULL
            LEFT JOIN etablissement e ON e.id_etablissement = p.id_etablissement
            LEFT JOIN statut_projet s ON s.id_statut = p.id_statut
            WHERE a.archived_at IS NULL AND pa.code_iso3 = :iso
            ORDER BY a.nom, p.date_intention DESC", [':iso' => $iso]);
    }
}
