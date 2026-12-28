<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class StatistiqueModel extends Model
{
    private const BASE = " FROM projet p
        JOIN statut_projet s ON s.id_statut = p.id_statut
        JOIN etablissement e ON e.id_etablissement = p.id_etablissement
        JOIN wilaya w ON w.id_wilaya = e.id_wilaya
        JOIN region r ON r.id_region = w.id_region
        LEFT JOIN programme_financement f ON f.id_programme = p.id_programme AND (p.est_confidentiel=0 OR p.officiellement_assigne=1) ";

    private const MESURES = "COUNT(*) AS total,
        SUM(p.mode_declaration = 'intention') AS intentions,
        SUM(p.mode_declaration = 'intention' AND p.date_soumission IS NOT NULL) AS transformees,
        SUM(p.date_soumission IS NOT NULL) AS soumis,
        SUM(s.code = 'accepte') AS acceptes,
        SUM(s.code = 'refuse') AS refuses,
        SUM(p.date_soumission IS NOT NULL AND s.code NOT IN ('accepte','refuse')) AS attente,
        SUM(s.code = 'intention') AS initial,
        SUM(s.code = 'brouillon') AS brouillons,
        SUM(s.code = 'preparation' AND p.date_soumission IS NULL) AS preparation,
        SUM(s.code = 'abandonne') AS abandons";

    private string $where = ' WHERE p.archived_at IS NULL';
    private array $params = [];

    public function options(): array
    {
        $options = ['annee' => [], 'region' => [], 'etablissement' => [], 'programme' => []];
        $rows = $this->fetchAll("SELECT DISTINCT YEAR(p.date_intention) AS annee,
            r.id_region, r.nom AS region, e.id_etablissement, e.sigle, f.id_programme, f.nom AS programme"
            . self::BASE . ' WHERE p.archived_at IS NULL');
        foreach ($rows as $row) {
            $options['annee'][$row['annee']] = $row['annee'];
            $options['region'][$row['id_region']] = $row['region'];
            $options['etablissement'][$row['id_etablissement']] = $row['sigle'];
            $options['programme'][$row['id_programme'] ?? 0] = $row['programme'] ?? 'Sans programme';
        }
        foreach ($options as &$liste) {
            asort($liste);
        }
        krsort($options['annee']);
        return $options;
    }

    public function bilan(array $filtres, string $vue): array
    {
        $this->where = ' WHERE p.archived_at IS NULL';
        $this->params = [];
        $champs = ['annee' => 'YEAR(p.date_intention)', 'region' => 'r.id_region',
            'etablissement' => 'e.id_etablissement', 'programme' => 'COALESCE(f.id_programme, 0)'];
        foreach ($champs as $cle => $champ) {
            if ($filtres[$cle] !== '') {
                $this->where .= " AND $champ = :$cle";
                $this->params[':' . $cle] = (int) $filtres[$cle];
            }
        }

        $data = ['totaux' => $this->fetchOne('SELECT ' . self::MESURES . self::BASE . $this->where, $this->params)];
        if (!$data['totaux']['total']) {
            return $data;
        }
        if ($vue === 'suivi') {
            $data['annees'] = $this->repartition('YEAR(p.date_intention)', 'YEAR(p.date_intention)', 'libelle');
            return $data;
        }
        if ($vue === 'analyse') {
            return $data + $this->difficultes();
        }
        if ($vue === 'qualite') {
            return $data + $this->qualite();
        }
        $data['programmes'] = $this->repartition("COALESCE(f.nom, 'Sans programme')", 'f.id_programme');
        $data['etablissements'] = $this->repartition('e.sigle', 'e.id_etablissement');
        $data['regions'] = $this->repartition('r.nom', 'r.id_region');
        $data['pays'] = $this->partenaires('pa.nom', 'pa.id_pays');
        $data['territoires'] = $this->partenaires('r.nom', 'r.id_region');
        return $data;
    }

    // Les expressions SQL viennent uniquement des appels internes, jamais du formulaire.
    private function repartition(string $libelle, string $id, string $ordre = 'total DESC, libelle'): array
    {
        return $this->fetchAll("SELECT $libelle AS libelle, " . self::MESURES . self::BASE
            . $this->where . " GROUP BY $id, $libelle ORDER BY $ordre", $this->params);
    }

    private function partenaires(string $libelle, string $id): array
    {
        return $this->fetchAll("SELECT $libelle AS libelle, COUNT(DISTINCT a.id_partenaire) AS partenaires,
            COUNT(DISTINCT p.id_projet) AS projets" . self::BASE . "
            JOIN projet_partenaire pp ON pp.id_projet = p.id_projet AND pp.archived_at IS NULL
            JOIN partenaire a ON a.id_partenaire = pp.id_partenaire AND a.archived_at IS NULL
            JOIN pays pa ON pa.id_pays = a.id_pays"
            . $this->where . " GROUP BY $id, $libelle ORDER BY partenaires DESC, libelle", $this->params);
    }

    private function difficultes(): array
    {
        $causes = $this->fetchAll("SELECT c.libelle, COUNT(DISTINCT p.id_projet) AS dossiers,
            COUNT(DISTINCT CASE WHEN pc.type_echec = 'refus' THEN p.id_projet END) AS refus,
            COUNT(DISTINCT CASE WHEN pc.type_echec <> 'refus' THEN p.id_projet END) AS non_soumis"
            . self::BASE . " JOIN projet_cause_echec pc ON pc.id_projet = p.id_projet
            JOIN cause_echec c ON c.id_cause = pc.id_cause" . $this->where . "
            GROUP BY c.id_cause, c.libelle ORDER BY dossiers DESC, c.libelle", $this->params);

        $comparaison = $this->fetchAll("SELECT COALESCE(f.nom, 'Sans programme') AS programme,
            e.sigle, c.libelle, pc.type_echec, COUNT(DISTINCT p.id_projet) AS dossiers"
            . self::BASE . " JOIN projet_cause_echec pc ON pc.id_projet = p.id_projet
            JOIN cause_echec c ON c.id_cause = pc.id_cause" . $this->where . "
            GROUP BY f.id_programme, f.nom, e.id_etablissement, e.sigle, c.id_cause, c.libelle, pc.type_echec
            ORDER BY dossiers DESC, programme, e.sigle, c.libelle", $this->params);

        $besoins = $this->fetchAll("SELECT t.libelle, COUNT(*) AS demandes,
            SUM(b.priorite = 'haute') AS urgentes, COUNT(DISTINCT p.id_projet) AS dossiers"
            . self::BASE . " JOIN besoin_accompagnement b ON b.id_projet = p.id_projet
            JOIN type_besoin t ON t.id_type_besoin = b.id_type_besoin" . $this->where . "
            AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
            GROUP BY t.id_type_besoin, t.libelle ORDER BY demandes DESC, t.libelle", $this->params);

        $retours = $this->fetchAll("SELECT p.code_interne, e.sigle, x.date_retour, x.decision,
            x.motif_refus, x.commentaires_evaluateurs, x.recommandations" . self::BASE . "
            JOIN retour_externe x ON x.id_projet = p.id_projet" . $this->where . "
            AND (p.est_confidentiel = 0 OR p.officiellement_assigne = 1)
            ORDER BY x.date_retour DESC, x.id_retour DESC", $this->params);
        return compact('causes', 'comparaison', 'besoins', 'retours');
    }

    /**
     * Indicateurs de qualité, complétude et fiabilité des données transmises au ministère.
     */
    private function qualite(): array
    {
        $delai = (int) (new ContenuModel())->getParametre('delai_retour_jours', '30');
        $rows = $this->fetchAll(
            "SELECT p.id_projet, p.code_interne, p.titre, e.id_etablissement, e.sigle,
                    s.code AS statut_code, s.libelle AS statut_libelle,
                    p.date_soumission, p.date_decision_attendue, p.updated_at,
                    p.budget_estime, p.devise,
                    n.budget_requis,
                    (p.resume IS NOT NULL AND TRIM(p.resume) <> '') AS a_resume,
                    (p.id_programme IS NOT NULL) AS a_programme,
                    (n.budget_requis = 0 OR p.budget_estime IS NOT NULL) AS a_budget,
                    EXISTS (SELECT 1 FROM membre_projet mp WHERE mp.id_projet = p.id_projet AND mp.archived_at IS NULL) AS a_equipe,
                    EXISTS (SELECT 1 FROM document_projet dp WHERE dp.id_projet = p.id_projet) AS a_document,
                    EXISTS (SELECT 1 FROM retour_externe re WHERE re.id_projet = p.id_projet) AS a_retour,
                    EXISTS (SELECT 1 FROM retour_externe re WHERE re.id_projet = p.id_projet AND re.saisi_par_relais_gestionnaire = 1) AS a_relais,
                    EXISTS (SELECT 1 FROM projet_cause_echec pc WHERE pc.id_projet = p.id_projet) AS a_cause"
            . self::BASE
            . " JOIN nature_projet n ON n.id_nature = p.id_nature "
            . $this->where
            . " AND (p.est_confidentiel = 0 OR p.officiellement_assigne = 1)
             ORDER BY e.sigle, p.code_interne",
            $this->params
        );

        $parEtab = [];
        $alertes = [];
        $sommeScore = 0;
        $soumisTotal = 0;
        $soumisAvecDoc = 0;
        $retoursEnRetard = 0;
        $retoursAvecRelais = 0;
        $retoursTotal = 0;
        $echecsSansCause = 0;
        $dossiersInactifs = 0;
        $today = new DateTimeImmutable('today');

        foreach ($rows as $row) {
            $etab = (string) $row['sigle'];
            if (!isset($parEtab[$etab])) {
                $parEtab[$etab] = [
                    'sigle' => $etab,
                    'total' => 0,
                    'somme' => 0,
                    'sans_resume' => 0,
                    'sans_programme' => 0,
                    'sans_budget' => 0,
                    'sans_equipe' => 0,
                    'sans_doc' => 0,
                    'retards' => 0,
                ];
            }

            $manquants = [];
            $checks = 0;
            foreach (['a_resume' => 'Résumé', 'a_programme' => 'Programme', 'a_budget' => 'Budget',
                      'a_equipe' => 'Équipe', 'a_document' => 'Pièce jointe'] as $flag => $libelle) {
                if (!empty($row[$flag])) {
                    $checks++;
                } else {
                    $manquants[] = $libelle;
                }
            }
            $score = (int) round(($checks / 5) * 100);
            $sommeScore += $score;
            $parEtab[$etab]['total']++;
            $parEtab[$etab]['somme'] += $score;
            if (!$row['a_resume']) $parEtab[$etab]['sans_resume']++;
            if (!$row['a_programme']) $parEtab[$etab]['sans_programme']++;
            if (!$row['a_budget']) $parEtab[$etab]['sans_budget']++;
            if (!$row['a_equipe']) $parEtab[$etab]['sans_equipe']++;
            if (!$row['a_document']) $parEtab[$etab]['sans_doc']++;

            if (!empty($row['date_soumission'])) {
                $soumisTotal++;
                if ($row['a_document']) $soumisAvecDoc++;
                if ($row['a_retour']) {
                    $retoursTotal++;
                    if ($row['a_relais']) $retoursAvecRelais++;
                } elseif (in_array($row['statut_code'], ['soumis', 'evaluation'], true)) {
                    $refDate = $row['date_decision_attendue'] ?: $row['date_soumission'];
                    $echeance = (new DateTimeImmutable($refDate))->modify('+' . $delai . ' days');
                    if ($today > $echeance) {
                        $retoursEnRetard++;
                        $parEtab[$etab]['retards']++;
                        $manquants[] = 'Retour en retard';
                    }
                }
            }

            if (in_array($row['statut_code'], ['refuse', 'abandonne'], true) && !$row['a_cause']) {
                $echecsSansCause++;
                $manquants[] = 'Cause manquante';
            }

            if (in_array($row['statut_code'], ['intention', 'brouillon', 'preparation'], true) && !empty($row['updated_at'])) {
                $maj = new DateTimeImmutable($row['updated_at']);
                if ((int) $maj->diff($today)->days > 30) {
                    $dossiersInactifs++;
                }
            }

            if ($manquants) {
                $alertes[] = [
                    'code' => $row['code_interne'],
                    'sigle' => $etab,
                    'titre' => $row['titre'],
                    'statut' => $row['statut_libelle'],
                    'score' => $score . ' %',
                    'manquants' => implode(', ', $manquants),
                ];
            }
        }

        $etabs = [];
        foreach ($parEtab as $info) {
            $etabs[] = [
                'sigle' => $info['sigle'],
                'total' => $info['total'],
                'score' => $info['total'] ? (int) round($info['somme'] / $info['total']) : 0,
                'sans_resume' => $info['sans_resume'],
                'sans_programme' => $info['sans_programme'],
                'sans_budget' => $info['sans_budget'],
                'sans_equipe' => $info['sans_equipe'],
                'sans_doc' => $info['sans_doc'],
                'retards' => $info['retards'],
            ];
        }
        usort($etabs, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        $nbAudites = count($rows);
        $resumeQualite = [
            'audites' => $nbAudites,
            'score_global' => $nbAudites ? (int) round($sommeScore / $nbAudites) : 0,
            'taux_doc_soumis' => $soumisTotal ? (int) round(($soumisAvecDoc / $soumisTotal) * 100) : 0,
            'soumis_avec_doc' => $soumisAvecDoc,
            'soumis_total' => $soumisTotal,
            'retours_retard' => $retoursEnRetard,
            'taux_relais' => $retoursTotal ? (int) round(($retoursAvecRelais / $retoursTotal) * 100) : 0,
            'retours_relais' => $retoursAvecRelais,
            'retours_total' => $retoursTotal,
            'echecs_sans_cause' => $echecsSansCause,
            'inactifs' => $dossiersInactifs,
        ];

        return compact('resumeQualite', 'etabs', 'alertes');
    }
}
