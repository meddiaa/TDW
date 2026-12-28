<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class PartenaireModel extends Model
{
    private function filtrerProjets(array $filtres, array &$conditions, array &$params): void
    {
        foreach (['programme' => 'pr.id_programme', 'etablissement' => 'pr.id_etablissement',
            'annee' => 'YEAR(COALESCE(pr.date_soumission, pr.date_intention))'] as $cle => $colonne) {
            if (($filtres['partenaire_' . $cle] ?? '') === '') continue;
            $conditions[] = $colonne . ' = :' . $cle;
            $params[':' . $cle] = $filtres['partenaire_' . $cle];
        }
        foreach (['du' => '>=', 'au' => '<='] as $cle => $operateur) {
            if (($filtres['partenaire_' . $cle] ?? '') === '') continue;
            $conditions[] = "COALESCE(pr.date_soumission, pr.date_intention) $operateur :$cle";
            $params[':' . $cle] = $filtres['partenaire_' . $cle];
        }
    }

    public function lister(array $filtres = []): array
    {
        $conditions = ['p.archived_at IS NULL'];
        $params = [];
        if (!empty($filtres['partenaire_q'])) {
            $conditions[] = '(LOWER(p.nom) LIKE :terme0 OR LOWER(p.ville) LIKE :terme1 OR LOWER(pa.nom) LIKE :terme2)';
            $terme = '%' . FormatHelper::normaliserTexte((string) $filtres['partenaire_q']) . '%';
            for ($i = 0; $i < 3; $i++) {
                $params[':terme' . $i] = $terme;
            }
        }
        if (!empty($filtres['partenaire_continent'])) {
            $conditions[] = 'LOWER(c.nom) = LOWER(:continent)';
            $params[':continent'] = (string) $filtres['partenaire_continent'];
        }
        if (!empty($filtres['partenaire_pays'])) {
            $conditions[] = 'pa.code_iso3 = :pays';
            $params[':pays'] = (string) $filtres['partenaire_pays'];
        }
        $this->filtrerProjets($filtres, $conditions, $params);
        // Même périmètre pour le classement et les compteurs, sans compter deux fois un projet partagé.
        $base = '
             FROM partenaire p
             INNER JOIN pays pa ON pa.id_pays = p.id_pays
             INNER JOIN continent c ON c.id_continent = pa.id_continent
             LEFT JOIN projet_partenaire pp ON pp.id_partenaire = p.id_partenaire AND pp.archived_at IS NULL
             LEFT JOIN projet pr ON pr.id_projet = pp.id_projet AND pr.archived_at IS NULL
             LEFT JOIN statut_projet st ON st.id_statut = pr.id_statut
             WHERE ' . implode(' AND ', $conditions);
        $stats = $this->fetchOne('SELECT COUNT(DISTINCT p.id_partenaire) AS total,
            COUNT(DISTINCT p.id_pays) AS pays, COUNT(DISTINCT pr.id_projet) AS projets' . $base, $params);
        $rows = $this->fetchAll(
            'SELECT p.id_partenaire, p.nom, p.ville, p.type_partenaire, p.site_web, p.logo,
                    pa.nom AS pays_nom, pa.code_iso3, c.nom AS continent_nom,
                    COUNT(DISTINCT pr.id_projet) AS projets_count,
                    COUNT(DISTINCT CASE WHEN pr.date_soumission IS NOT NULL THEN pr.id_projet END) AS soumis_count,
                    COUNT(DISTINCT CASE WHEN st.code = \'accepte\' THEN pp.id_projet END) AS acceptes_count' . $base . '
             GROUP BY p.id_partenaire, p.nom, p.ville, p.type_partenaire, p.site_web, p.logo,
                      pa.nom, pa.code_iso3, c.nom
             ORDER BY projets_count DESC, p.nom ASC',
            $params
        );
        return ['lignes' => $rows, 'stats' => $stats];
    }

    public function vitrine(): array
    {
        return $this->fetchAll(
            'SELECT p.id_partenaire, p.nom, p.site_web, p.logo, pa.nom AS pays_nom
             FROM partenaire p
             INNER JOIN pays pa ON pa.id_pays = p.id_pays
             WHERE p.archived_at IS NULL AND p.logo IS NOT NULL AND p.logo <> :vide
             ORDER BY p.nom ASC',
            [':vide' => '']
        );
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

    public function collaborations(string $iso, array $filtres = []): array
    {
        $conditions = ['a.archived_at IS NULL', 'pa.code_iso3 = :iso'];
        $params = [':iso' => $iso];
        $this->filtrerProjets($filtres, $conditions, $params);
        return $this->fetchAll("SELECT a.id_partenaire, a.nom, a.ville, a.etablissement_associe, a.type_partenaire,
                pr.id_projet, pr.titre, e.sigle, e.nom AS etablissement, s.libelle AS statut, pp.role_partenaire
            FROM partenaire a
            JOIN pays pa ON pa.id_pays = a.id_pays
            LEFT JOIN projet_partenaire pp ON pp.id_partenaire = a.id_partenaire AND pp.archived_at IS NULL
            LEFT JOIN projet pr ON pr.id_projet = pp.id_projet AND pr.archived_at IS NULL
            LEFT JOIN etablissement e ON e.id_etablissement = pr.id_etablissement
            LEFT JOIN statut_projet s ON s.id_statut = pr.id_statut
            WHERE " . implode(' AND ', $conditions) . "
            ORDER BY a.nom, pr.date_intention DESC", $params);
    }
}
