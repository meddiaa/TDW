<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Modèle d'accès aux référentiels nationaux (établissements, portées, natures, programmes, appels, besoins).
 */
class ReferentielModel extends Model
{
    public function getEtablissementsActifs(): array
    {
        return $this->fetchAll(
            'SELECT e.id_etablissement, e.nom, e.sigle, e.type_etab, e.logo, e.site_web,
                    w.nom AS wilaya_nom, w.code AS wilaya_code, r.nom AS region_nom
             FROM etablissement e
             INNER JOIN wilaya w ON w.id_wilaya = e.id_wilaya
             INNER JOIN region r ON r.id_region = w.id_region
             WHERE e.archived_at IS NULL
             ORDER BY e.sigle ASC'
        );
    }

    public function getPorteesActives(): array
    {
        return $this->fetchAll(
            'SELECT id_portee, code, libelle, description
             FROM portee_projet
             WHERE actif = 1
             ORDER BY id_portee ASC'
        );
    }

    public function getRegionsActives(): array
    {
        return $this->fetchAll('SELECT id_region, code, nom FROM region ORDER BY nom ASC');
    }

    public function getNaturesActives(): array
    {
        return $this->fetchAll(
            'SELECT id_nature, code, libelle, budget_requis
             FROM nature_projet
             WHERE actif = 1
             ORDER BY id_nature ASC'
        );
    }

    public function getProgrammesActifs(): array
    {
        return $this->fetchAll(
            'SELECT pf.id_programme, pf.code, pf.nom, pf.organisme, pf.budget_requis, pf.id_portee,
                    pf.description, pp.libelle AS portee_libelle
             FROM programme_financement pf
             INNER JOIN portee_projet pp ON pp.id_portee = pf.id_portee
             WHERE pf.archived_at IS NULL
             ORDER BY pf.nom ASC'
        );
    }

    /**
     * Liste les appels à projets : appels en cours affichés en premier,
     * appels clos des années précédentes affichés uniquement sur demande (Volet 3).
     */
    public function getAppels(bool $inclureClos = false, ?string $codeProgramme = null): array
    {
        $conditions = ['ap.archived_at IS NULL', 'pf.archived_at IS NULL'];
        $params = [];

        if (!$inclureClos) {
            $conditions[] = 'CURDATE() BETWEEN ap.date_ouverture AND ap.date_cloture';
        }

        if ($codeProgramme !== null && $codeProgramme !== '') {
            $conditions[] = 'LOWER(pf.code) = LOWER(:code_prog)';
            $params[':code_prog'] = $codeProgramme;
        }

        $whereSql = implode(' AND ', $conditions);

        return $this->fetchAll(
            "SELECT ap.id_appel, ap.id_programme, ap.code, ap.intitule, ap.annee,
                    ap.date_ouverture, ap.date_cloture, ap.description,
                    pf.code AS programme_code, pf.nom AS programme_nom, pf.organisme,
                    pf.budget_requis AS programme_budget_requis,
                    pp.libelle AS portee_libelle,
                    CASE WHEN CURDATE() BETWEEN ap.date_ouverture AND ap.date_cloture THEN 1 ELSE 0 END AS est_ouvert
             FROM appel_projet ap
             INNER JOIN programme_financement pf ON pf.id_programme = ap.id_programme
             INNER JOIN portee_projet pp ON pp.id_portee = pf.id_portee
             WHERE {$whereSql}
             ORDER BY est_ouvert DESC, ap.date_cloture ASC, ap.annee DESC",
            $params
        );
    }

    public function causes(string $categorie): array
    {
        return $this->fetchAll("SELECT id_cause, libelle FROM cause_echec
            WHERE categorie IN (:categorie, 'les_deux') ORDER BY libelle", [':categorie' => $categorie]);
    }

    // Une intention peut précéder le choix du financement et le chiffrage.
    public function erreurProjet(array $data, bool $soumettre): ?string
    {
        foreach (['id_portee', 'id_nature', 'id_programme', 'id_appel'] as $cle) {
            if (($data[$cle] ?? '') !== '' && !ctype_digit((string) $data[$cle])) return 'Sélection incorrecte.';
        }
        $nature = $this->fetchOne('SELECT budget_requis FROM nature_projet WHERE id_nature=:nature AND actif=1',
            [':nature' => (int) $data['id_nature']]);
        if (!$nature || !$this->fetchScalar('SELECT COUNT(*) FROM portee_projet WHERE id_portee=:id AND actif=1',
            [':id' => (int) $data['id_portee']])) return 'Nature ou portée indisponible.';
        $budget = (bool) $nature['budget_requis'];
        if (!empty($data['id_programme'])) {
            $programme = $this->fetchOne('SELECT budget_requis FROM programme_financement
                WHERE id_programme=:programme AND id_portee=:portee AND archived_at IS NULL',
                [':programme' => (int) $data['id_programme'], ':portee' => (int) $data['id_portee']]);
            if (!$programme) return 'Choisissez un programme compatible avec la portée.';
            $budget = $budget && $programme['budget_requis'];
        }
        if (!empty($data['id_appel']) && !$this->fetchScalar('SELECT COUNT(*) FROM appel_projet
            WHERE id_appel=:appel AND id_programme=:programme AND archived_at IS NULL',
            [':appel' => (int) $data['id_appel'], ':programme' => (int) $data['id_programme']])) {
            return 'Choisissez un appel du programme sélectionné.';
        }
        $montant = (string) ($data['budget_estime'] ?? '');
        if ($montant !== '' && !preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $montant)) {
            return 'Indiquez un budget avec deux décimales au maximum.';
        }
        if ($soumettre && $budget && (float) $montant <= 0) return 'Renseignez le budget estimé avant de soumettre.';
        return null;
    }

    public function getTypesBesoins(): array
    {
        return $this->fetchAll(
            'SELECT id_type_besoin, code, libelle, description
             FROM type_besoin
             ORDER BY id_type_besoin ASC'
        );
    }

    public function getPaysActifs(): array
    {
        return $this->fetchAll(
            'SELECT p.id_pays, p.code_iso3, p.nom, c.nom AS continent_nom
             FROM pays p
             INNER JOIN continent c ON c.id_continent = p.id_continent
             ORDER BY p.nom ASC'
        );
    }

    public function getChiffresClesNationaux(): array
    {
        return [
            'total_projets' => (int) $this->fetchScalar(
                'SELECT COUNT(*) FROM projet WHERE archived_at IS NULL'
            ),
            'appels_ouverts' => (int) $this->fetchScalar(
                'SELECT COUNT(*) FROM appel_projet ap JOIN programme_financement pf ON pf.id_programme=ap.id_programme WHERE ap.archived_at IS NULL AND pf.archived_at IS NULL AND CURDATE() BETWEEN ap.date_ouverture AND ap.date_cloture'
            ),
            'etablissements' => (int) $this->fetchScalar(
                'SELECT COUNT(*) FROM etablissement WHERE archived_at IS NULL'
            ),
            'partenaires_internationaux' => (int) $this->fetchScalar(
                'SELECT COUNT(*) FROM partenaire WHERE archived_at IS NULL'
            ),
            'projets_soumis_ou_evalues' => (int) $this->fetchScalar(
                'SELECT COUNT(*) FROM projet p
                 INNER JOIN statut_projet s ON s.id_statut = p.id_statut
                 WHERE p.archived_at IS NULL AND s.ordre_pipeline >= 4 AND s.code <> :ab',
                [':ab' => 'abandonne']
            ),
        ];
    }
}
