<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class ConsultationModel extends Model
{
    public function rechercher(array $f): array
    {
        $conditions = ['p.archived_at IS NULL'];
        $params = [];
        if ($f['q'] !== '') {
            $conditions[] = '(LOWER(p.titre) LIKE :terme0 OR LOWER(e.nom) LIKE :terme1 OR LOWER(e.sigle) LIKE :terme2 OR LOWER(CONCAT(u.prenom, \' \', u.nom)) LIKE :terme3 OR LOWER(COALESCE(pf.nom, \'\')) LIKE :terme4)';
            $terme = '%' . FormatHelper::normaliserTexte($f['q']) . '%';
            for ($i = 0; $i < 5; $i++) {
                $params[':terme' . $i] = $terme;
            }
        }
        $map = ['portee' => ['sql' => 'po.code = :portee', 'param' => ':portee'], 'nature' => ['sql' => 'na.code = :nature', 'param' => ':nature'], 'statut' => ['sql' => 'st.code = :statut', 'param' => ':statut'], 'etablissement' => ['sql' => 'e.id_etablissement = :etablissement', 'param' => ':etablissement']];
        foreach ($map as $key => $rule) { if ($f[$key] !== '') { $conditions[] = $rule['sql']; $params[$rule['param']] = $f[$key]; } }
        if ($f['annee'] !== '' && ctype_digit($f['annee'])) { $conditions[] = 'YEAR(COALESCE(p.date_soumission, p.date_intention)) = :annee'; $params[':annee'] = (int) $f['annee']; }
        foreach (['du' => '>=', 'au' => '<='] as $cle => $operateur) {
            if ($f[$cle] === '') continue;
            $conditions[] = "COALESCE(p.date_soumission, p.date_intention) $operateur :$cle";
            $params[':' . $cle] = $f[$cle];
        }
        if ($f['region'] !== '') { $conditions[] = 'r.code = :region'; $params[':region'] = $f['region']; }
        if ($f['outcome'] === 'accepte') { $conditions[] = 'st.code = \'accepte\''; }
        if ($f['outcome'] === 'refuse') { $conditions[] = 'st.code = \'refuse\''; }
        if ($f['outcome'] === 'en_cours') { $conditions[] = 'st.code NOT IN (\'accepte\', \'refuse\', \'abandonne\')'; }
        if (!$f['inclure_clos']) { $conditions[] = '(ap.id_appel IS NULL OR (ap.archived_at IS NULL AND CURDATE() BETWEEN ap.date_ouverture AND ap.date_cloture))'; }
        return $this->fetchAll(
            'SELECT p.id_projet, p.code_interne, p.titre, p.date_intention, p.date_soumission,
                    p.est_confidentiel, p.officiellement_assigne,
                    e.sigle AS etablissement_sigle, e.nom AS etablissement_nom,
                    CONCAT(u.prenom, \' \', u.nom) AS porteur_nom, r.nom AS region_nom,
                    po.libelle AS portee_libelle, na.libelle AS nature_libelle,
                    COALESCE(pf.nom, \'Non rattaché\') AS programme_nom,
                    COALESCE(ap.intitule, \'Aucun appel\') AS appel_intitule,
                    CASE WHEN ap.id_appel IS NULL THEN NULL WHEN ap.archived_at IS NULL AND CURDATE() BETWEEN ap.date_ouverture AND ap.date_cloture THEN 1 ELSE 0 END AS appel_ouvert,
                    st.code AS statut_code, st.libelle AS statut_libelle, st.couleur_badge
             FROM projet p
             INNER JOIN etablissement e ON e.id_etablissement = p.id_etablissement
             INNER JOIN wilaya w ON w.id_wilaya = e.id_wilaya
             INNER JOIN region r ON r.id_region = w.id_region
             INNER JOIN utilisateur u ON u.id_utilisateur = p.id_porteur
             INNER JOIN portee_projet po ON po.id_portee = p.id_portee
             INNER JOIN nature_projet na ON na.id_nature = p.id_nature
             INNER JOIN statut_projet st ON st.id_statut = p.id_statut
             LEFT JOIN programme_financement pf ON pf.id_programme = p.id_programme AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             LEFT JOIN appel_projet ap ON ap.id_appel = p.id_appel AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY appel_ouvert DESC, p.created_at DESC, p.id_projet DESC',
            $params
        );
    }
}
