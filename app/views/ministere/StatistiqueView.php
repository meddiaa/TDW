<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class StatistiqueView extends View
{
    public function __construct(private string $vue, private array $filtres, private array $options) {}

    public function render(array $context, array $data): void
    {
        $context['statistiques'] = true;
        $context['rubrique'] = $this->vue;
        $context['filtresBilan'] = $this->filtres;
        $titres = ['suivi' => 'Tableau de bord national', 'comparaison' => 'Répartition des projets et partenaires',
            'analyse' => 'Échecs et accompagnement', 'qualite' => 'Qualité et fiabilité des données'];
        $titre = $titres[$this->vue];
        $html = '<section class="container tdw-section bilan">'
            . EnteteEspaceView::avecRetour($titre)
            . $this->formulaire() . '<p id="etat-bilan" role="status"></p>'
            . '<div id="resultats-bilan">' . $this->resultats($data) . '</div></section>';
        (new EspaceLayoutView($context))->render($titre, $html);
    }

    private function formulaire(): string
    {
        $html = '<button class="bilan-toggle btn tdw-btn-outline" aria-controls="filtres-bilan" aria-expanded="false" hidden>Filtres</button>'
            . '<form id="filtres-bilan" method="get" data-url="' . self::e(self::url('statistique', 'ajax')) . '">'
            . '<input type="hidden" name="c" value="statistique"><input type="hidden" name="a" value="index">'
            . '<input type="hidden" name="vue" value="' . self::e($this->vue) . '">';
        $labels = ['annee' => 'Année de déclaration', 'region' => 'Région', 'etablissement' => 'Établissement', 'programme' => 'Programme'];
        $options = $this->optionsFiltres();
        foreach ($labels as $key => $label) {
            $html .= '<label>' . $label . '<select name="' . $key . '" class="form-select">'
                . $options[$key] . '</select></label>';
        }
        return $html . '<button class="btn tdw-btn-primary">Filtrer</button><a class="btn tdw-btn-outline" href="'
            . self::e(self::url('statistique', 'index', ['vue' => $this->vue])) . '">Réinitialiser</a></form>';
    }

    public function optionsFiltres(): array
    {
        $options = [];
        foreach ($this->options as $key => $liste) {
            $tous = in_array($key, ['annee', 'region'], true) ? 'Toutes' : 'Tous';
            $options[$key] = '<option value="">' . $tous . '</option>';
            foreach ($liste as $id => $nom) {
                $selected = (string) $id === $this->filtres[$key] ? ' selected' : '';
                $options[$key] .= '<option value="' . self::e($id) . '"' . $selected . '>' . self::e($nom) . '</option>';
            }
        }
        return $options;
    }

    public function resultats(array $data): string
    {
        $n = array_map('intval', $data['totaux']);
        if (!$n['total']) {
            return '<p class="tdw-panel p-4">Aucun dossier pour cette sélection. Modifiez ou réinitialisez les filtres.</p>';
        }
        if ($this->vue === 'suivi') {
            return $this->suivi($data, $n);
        }
        if ($this->vue === 'analyse') {
            return $this->analyse($data, $n);
        }
        if ($this->vue === 'qualite') {
            return $this->qualite($data);
        }
        return $this->repartitions($data, $n);
    }

    private function qualite(array $data): string
    {
        $q = $data['resumeQualite'];
        $etabs = $data['etabs'];
        $alertes = $data['alertes'];

        $resume = '<dl class="bilan-resume">'
            . '<div><dt>Complétude moyenne</dt><dd>' . $q['score_global'] . ' %</dd><small>' . $q['audites'] . ' dossiers contrôlés</small></div>'
            . '<div><dt>Soumissions justifiées</dt><dd>' . $q['taux_doc_soumis'] . ' %</dd><small>' . $q['soumis_avec_doc'] . ' sur ' . $q['soumis_total'] . ' avec pièce jointe</small></div>'
            . '<div><dt>Retours en retard</dt><dd>' . $q['retours_retard'] . '</dd><small>Sans retour externe après échéance</small></div>'
            . '<div><dt>Relais gestionnaire</dt><dd>' . $q['taux_relais'] . ' %</dd><small>' . $q['retours_relais'] . ' sur ' . $q['retours_total'] . ' retours saisis en relais</small></div>'
            . '<div><dt>Échecs sans cause</dt><dd>' . $q['echecs_sans_cause'] . '</dd><small>Refus ou abandons à qualifier</small></div>'
            . '<div><dt>Dossiers inactifs</dt><dd>' . $q['inactifs'] . '</dd><small>Sans mise à jour depuis +30 jours</small></div>'
            . '</dl>';

        $graphRows = [];
        $rowsEtab = [];
        foreach ($etabs as $e) {
            $graphRows[] = ['libelle' => $e['sigle'], 'score' => $e['score']];
            $rowsEtab[] = [
                'sigle' => $e['sigle'],
                'total' => $e['total'],
                'score' => $e['score'] . ' %',
                'sans_resume' => $e['sans_resume'],
                'sans_programme' => $e['sans_programme'],
                'sans_budget' => $e['sans_budget'],
                'sans_equipe' => $e['sans_equipe'],
                'sans_doc' => $e['sans_doc'],
                'retards' => $e['retards'],
            ];
        }

        $chart = GraphiqueView::render(
            'qualite-etablissements',
            'Complétude des déclarations par établissement',
            'bar',
            $graphRows,
            ['libelle' => 'Établissement', 'score' => 'Complétude (%)']
        );

        $tableEtabs = (new TableView('qualite-etabs', [
            ['key' => 'sigle', 'label' => 'Établissement'],
            ['key' => 'total', 'label' => 'Dossiers'],
            ['key' => 'score', 'label' => 'Complétude'],
            ['key' => 'sans_resume', 'label' => 'Sans résumé'],
            ['key' => 'sans_programme', 'label' => 'Sans programme'],
            ['key' => 'sans_budget', 'label' => 'Sans budget'],
            ['key' => 'sans_equipe', 'label' => 'Sans équipe'],
            ['key' => 'sans_doc', 'label' => 'Sans pièce'],
            ['key' => 'retards', 'label' => 'Retours en retard'],
        ], $rowsEtab, false))->render();

        $tableAlertes = (new TableView('qualite-alertes', [
            ['key' => 'code', 'label' => 'Code'],
            ['key' => 'sigle', 'label' => 'Établissement'],
            ['key' => 'titre', 'label' => 'Projet'],
            ['key' => 'statut', 'label' => 'Statut'],
            ['key' => 'score', 'label' => 'Complétude'],
            ['key' => 'manquants', 'label' => 'Éléments manquants'],
        ], $alertes, true, 'Toutes les déclarations de cette sélection sont complètes.'))->render();

        return $resume . $this->onglets([
            'etabs' => ['Par établissement', $chart . $tableEtabs],
            'alertes' => ['Dossiers à compléter (' . count($alertes) . ')', $tableAlertes],
        ]);
    }

    private function synthese(array $chiffres): string
    {
        $html = '<dl class="bilan-resume">';
        foreach ($chiffres as $libelle => $nombre) {
            $html .= '<div><dt>' . self::e($libelle) . '</dt><dd>' . (int) $nombre . '</dd></div>';
        }
        return $html . '</dl>';
    }

    // Sans JavaScript, toutes les sections restent lisibles dans l’ordre du document.
    private function onglets(array $sections, string $outil = ''): string
    {
        $menu = '<div class="bilan-onglets" role="tablist" aria-label="Détail des statistiques" hidden>';
        $panneaux = '';
        foreach ($sections as $cle => [$titre, $contenu]) {
            $id = self::e($cle);
            $menu .= '<button type="button" id="onglet-' . $id . '" role="tab" data-bs-toggle="tab"'
                . ' data-bs-target="#panneau-' . $id . '" aria-controls="panneau-' . $id . '">' . self::e($titre) . '</button>';
            $panneaux .= '<div class="bilan-panneau" id="panneau-' . $id . '">' . $contenu . '</div>';
        }
        return '<div class="bilan-outils">' . $menu . '</div>' . $outil . '</div>'
            . '<div class="tab-content">' . $panneaux . '</div>';
    }

    private function repartitions(array $data, array $n): string
    {
        $resume = $this->synthese(['Dossiers' => $n['total'], 'Établissements' => count($data['etablissements']),
            'Pays partenaires' => count($data['pays'])]);
        $cols = ['total' => 'Dossiers', 'soumis' => 'Soumis', 'acceptes' => 'Acceptés', 'refuses' => 'Refusés', 'abandons' => 'Clos sans dépôt'];
        $html = '<label class="bilan-mesure" hidden>Indicateur<select class="form-select">';
        foreach ($cols as $cle => $label) {
            $html .= '<option value="' . self::e($cle) . '">' . self::e($label) . '</option>';
        }
        $outil = $html . '</select></label>';
        $programmes = '<div class="bilan-comparaison">'
            . GraphiqueView::render('programmes', 'Projets par programme', 'bar', $data['programmes'], ['libelle' => 'Programme'] + $cols)
            . '</div>';
        $territoires = '<div class="bilan-grid bilan-comparaison">'
            . GraphiqueView::render('etablissements', 'Projets par établissement', 'bar', $data['etablissements'], ['libelle' => 'Établissement'] + $cols)
            . GraphiqueView::render('regions', 'Projets par région', 'bar', $data['regions'], ['libelle' => 'Région'] + $cols) . '</div>';
        $partners = ['partenaires' => 'Partenaires distincts', 'projets' => 'Projets liés'];
        $partenaires = '<div class="bilan-grid">'
            . GraphiqueView::render('pays', 'Partenaires par pays', 'bar', $data['pays'], ['libelle' => 'Pays'] + $partners)
            . GraphiqueView::render('territoires', 'Partenaires par région algérienne', 'bar', $data['territoires'], ['libelle' => 'Région'] + $partners)
            . '</div>';
        return $resume . $this->onglets([
            'programmes' => ['Programmes', $programmes],
            'territoires' => ['Territoires', $territoires],
            'partenaires' => ['Partenaires', $partenaires],
        ], $outil);
    }

    private function taux(int $nombre, int $base): string
    {
        return $base ? number_format(100 * $nombre / $base, 1, ',', ' ') . ' %' : 'Non calculable';
    }

    private function suivi(array $data, array $n): string
    {
        $decisions = $n['acceptes'] + $n['refuses'];
        $html = '<dl class="bilan-kpis"><div><dt>Dossiers non archivés</dt><dd>' . $n['total'] . '</dd>'
            . '<dd class="bilan-note">Soumis · ' . $n['soumis'] . ' &nbsp; En attente · ' . $n['attente'] . '</dd></div>'
            . '<div><dt>Passage au dépôt</dt><dd>' . $this->taux($n['transformees'], $n['intentions'])
            . '</dd><dd class="bilan-note">' . ($n['intentions'] ? $n['transformees'] . ' / ' . $n['intentions'] . ' intentions soumises' : 'Aucune intention initiale') . '</dd></div>'
            . '<div><dt>Taux d’acceptation</dt><dd>' . $this->taux($n['acceptes'], $decisions)
            . '</dd><dd class="bilan-note">' . ($decisions ? $n['acceptes'] . ' / ' . $decisions . ' décisions favorables' : 'Aucune décision définitive') . '</dd></div></dl>';
        $html .= '<section class="bilan-parcours"><h2>Parcours des dossiers</h2><ol>';
        foreach (['initial' => 'Intention', 'brouillons' => 'Brouillon', 'preparation' => 'Préparation', 'soumis' => 'Déjà soumis'] as $key => $label) {
            $html .= '<li>' . $label . '<strong>' . $n[$key] . '</strong></li>';
        }
        $html .= '</ol><p>Sans soumission · <strong>' . ($n['total'] - $n['soumis']) . '</strong>'
            . ' &nbsp; Clos sans dépôt · <strong>' . $n['abandons'] . '</strong></p></section>';
        $issues = [];
        foreach (['acceptes' => 'Acceptés', 'refuses' => 'Refusés', 'attente' => 'En attente'] as $key => $label) {
            $issues[] = ['libelle' => $label, 'nombre' => $n[$key]];
        }
        return $html . '<div class="bilan-grid">'
            . GraphiqueView::render('issues', 'Décisions sur les soumissions', 'doughnut', $n['soumis'] ? $issues : [],
                ['libelle' => 'Décision', 'nombre' => 'Projets'])
            . GraphiqueView::render('annees', 'Par année de déclaration', 'line', $data['annees'],
                ['libelle' => 'Année', 'total' => 'Dossiers', 'soumis' => 'Soumis', 'acceptes' => 'Acceptés']) . '</div>';
    }

    private function analyse(array $data, array $n): string
    {
        $resume = $this->synthese(['Refus' => $n['refuses'], 'Clos sans dépôt' => $n['abandons'],
            'Demandes prioritaires' => array_sum(array_column($data['besoins'], 'urgentes'))]);
        $besoins = GraphiqueView::render('besoins', 'Besoins d’accompagnement', 'bar', $data['besoins'],
            ['libelle' => 'Besoin', 'demandes' => 'Demandes', 'urgentes' => 'Priorité haute', 'dossiers' => 'Dossiers']);
        return $resume . $this->onglets([
            'motifs' => ['Motifs', $this->motifs($data)],
            'besoins' => ['Besoins', $besoins],
            'avis' => ['Avis des évaluateurs', $this->retours($data['retours'])],
        ]);
    }

    private function motifs(array $data): string
    {
        $html = '<div class="bilan-grid">';
        foreach (['non_soumis' => 'Abandons et non-soumissions', 'refus' => 'Motifs de refus'] as $key => $titre) {
            $rows = array_values(array_filter($data['causes'], static fn ($row) => $row[$key] > 0));
            usort($rows, static fn ($a, $b) => $b[$key] <=> $a[$key]);
            $html .= GraphiqueView::render($key, $titre, 'bar', $rows, ['libelle' => 'Motif', $key => 'Dossiers']);
        }
        $types = ['refus' => 'Refus', 'abandon' => 'Abandon', 'non_soumission' => 'Non-soumission'];
        $rows = $data['comparaison'];
        foreach ($rows as $i => $row) {
            $rows[$i]['type_echec'] = $types[$row['type_echec']] ?? $row['type_echec'];
        }
        $table = new TableView('comparaison-motifs', [
            ['key' => 'programme', 'label' => 'Programme'],
            ['key' => 'sigle', 'label' => 'Établissement'],
            ['key' => 'type_echec', 'label' => 'Issue'],
            ['key' => 'libelle', 'label' => 'Motif'],
            ['key' => 'dossiers', 'label' => 'Dossiers'],
        ], $rows, false, 'Aucun motif classé pour cette sélection.');
        return $html . '</div><details class="bilan-detail"><summary>Motifs par programme et établissement</summary>'
            . '<p>Seuls les motifs classés sont comptés. Un dossier peut avoir plusieurs motifs.</p>'
            . $table->render() . '</details>';
    }

    private function retours(array $rows): string
    {
        $html = '<section class="bilan-retours"><h2>Avis des évaluateurs</h2>';
        if (!$rows) {
            return $html . '<p>Aucun avis pour cette sélection.</p></section>';
        }
        $commentes = count(array_filter(array_column($rows, 'commentaires_evaluateurs')));
        $conseils = count(array_filter(array_column($rows, 'recommandations')));
        $html .= '<p>Retours reçus · ' . count($rows) . ' &nbsp; Avec commentaire · ' . $commentes
            . ' &nbsp; Avec recommandations · ' . $conseils . '</p>';
        $labels = ['acceptation' => 'Acceptation', 'revision' => 'Révision', 'refus' => 'Refus'];
        foreach ($rows as $row) {
            $html .= '<details><summary>' . self::e($row['code_interne'] . ' · ' . $row['sigle'] . ' · '
                . ($labels[$row['decision']] ?? $row['decision']) . ' · ' . FormatHelper::dateFr($row['date_retour'])) . '</summary>';
            foreach (['motif_refus' => 'Motif', 'commentaires_evaluateurs' => 'Commentaire', 'recommandations' => 'Recommandations'] as $key => $label) {
                if ($row[$key]) {
                    $html .= '<p><strong>' . $label . '</strong><br>' . self::e($row[$key]) . '</p>';
                }
            }
            $html .= '</details>';
        }
        return $html . '</section>';
    }
}
