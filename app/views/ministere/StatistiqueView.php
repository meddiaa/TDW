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
            'analyse' => 'Échecs et accompagnement'];
        $titre = $titres[$this->vue];
        $html = '<section class="container tdw-section bilan"><div class="tdw-heading">'
            . '<h1>' . $titre . '</h1><a class="btn tdw-btn-outline" href="'
            . self::e(self::url('espace')) . '">Retour à mon espace</a></div>'
            . $this->formulaire() . '<p id="etat-bilan" role="status"></p>'
            . '<div id="resultats-bilan">' . $this->resultats($data) . '</div></section>';
        (new EspaceLayoutView($context))->render($titre, $html);
    }

    private function formulaire(): string
    {
        $html = '<form id="filtres-bilan" method="get" data-url="' . self::e(self::url('statistique', 'ajax')) . '">'
            . '<input type="hidden" name="c" value="statistique"><input type="hidden" name="a" value="index">'
            . '<input type="hidden" name="vue" value="' . self::e($this->vue) . '">';
        $labels = ['annee' => 'Année de déclaration', 'region' => 'Région', 'etablissement' => 'Établissement', 'programme' => 'Programme'];
        foreach ($labels as $key => $label) {
            $tous = in_array($key, ['annee', 'region'], true) ? 'Toutes' : 'Tous';
            $html .= '<label>' . $label . '<select name="' . $key . '" class="form-select"><option value="">' . $tous . '</option>';
            foreach ($this->options[$key] as $id => $nom) {
                $selected = (string) $id === $this->filtres[$key] ? ' selected' : '';
                $html .= '<option value="' . self::e($id) . '"' . $selected . '>' . self::e($nom) . '</option>';
            }
            $html .= '</select></label>';
        }
        return $html . '<button class="btn tdw-btn-primary">Filtrer</button><a class="btn tdw-btn-outline" href="'
            . self::e(self::url('statistique', 'index', ['vue' => $this->vue])) . '">Réinitialiser</a></form>';
    }

    public function resultats(array $data): string
    {
        $n = array_map('intval', $data['totaux']);
        if (!$n['total']) {
            return '<p class="tdw-panel p-4">Aucun dossier pour cette sélection. Modifiez ou réinitialisez les filtres.</p>';
        }
        if ($this->vue === 'analyse') {
            return $this->analyse($data) . $this->retours($data['retours']);
        }
        if ($this->vue === 'suivi') {
            return $this->suivi($data, $n);
        }
        $cols = ['total' => 'Dossiers', 'soumis' => 'Soumis', 'acceptes' => 'Acceptés', 'refuses' => 'Refusés', 'abandons' => 'Abandons'];
        $html = '<label class="bilan-mesure" hidden>Indicateur des projets<select class="form-select">';
        foreach ($cols as $cle => $label) {
            $html .= '<option value="' . self::e($cle) . '">' . self::e($label) . '</option>';
        }
        $html .= '</select></label><div class="bilan-grid bilan-comparaison">';
        foreach (['programmes' => 'Programme', 'etablissements' => 'Établissement'] as $key => $label) {
            $html .= GraphiqueView::render($key, 'Par ' . mb_strtolower($label), 'bar', $data[$key], ['libelle' => $label] + $cols);
        }
        $html .= GraphiqueView::render('regions', 'Projets par région', 'bar', $data['regions'], ['libelle' => 'Région'] + $cols) . '</div>';
        $partners = ['partenaires' => 'Partenaires distincts', 'projets' => 'Projets liés'];
        return $html . '<div class="bilan-grid">'
            . GraphiqueView::render('pays', 'Partenaires par pays', 'bar', $data['pays'], ['libelle' => 'Pays'] + $partners)
            . GraphiqueView::render('territoires', 'Partenaires par région algérienne', 'bar', $data['territoires'], ['libelle' => 'Région'] + $partners)
            . '</div>';
    }

    private function taux(int $nombre, int $base): string
    {
        return $base ? number_format(100 * $nombre / $base, 1, ',', ' ') . ' %' : 'Non calculable';
    }

    private function suivi(array $data, array $n): string
    {
        $decisions = $n['acceptes'] + $n['refuses'];
        $html = '<dl class="bilan-kpis"><div><dt>Dossiers non archivés</dt><dd>' . $n['total'] . '</dd>'
            . '<dd class="bilan-note">Sans soumission enregistrée · ' . ($n['total'] - $n['soumis']) . '</dd></div>'
            . '<div><dt>Transformation des intentions</dt><dd>' . $this->taux($n['transformees'], $n['intentions'])
            . '</dd><dd class="bilan-note">' . ($n['intentions'] ? $n['transformees'] . ' / ' . $n['intentions'] . ' intentions ayant abouti à un dépôt' : 'Aucune intention initiale') . '</dd></div>'
            . '<div><dt>Taux d’acceptation</dt><dd>' . $this->taux($n['acceptes'], $decisions)
            . '</dd><dd class="bilan-note">' . ($decisions ? $n['acceptes'] . ' / ' . $decisions . ' décisions favorables' : 'Aucune décision définitive') . '</dd></div></dl>';
        $html .= '<section class="bilan-parcours"><h2>Parcours des dossiers</h2><ol>';
        foreach (['initial' => 'Intention', 'brouillons' => 'Brouillon', 'preparation' => 'Préparation', 'soumis' => 'Déjà soumis'] as $key => $label) {
            $html .= '<li>' . $label . '<strong>' . $n[$key] . '</strong></li>';
        }
        $html .= '</ol><p>Abandons hors parcours · <strong>' . $n['abandons'] . '</strong></p></section>';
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

    private function analyse(array $data): string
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
        return $html . '</div><section class="bilan-graph"><h2>Motifs par programme et établissement</h2>'
            . '<p>Seuls les motifs classés sont comptés. Un dossier peut avoir plusieurs motifs.</p>'
            . $table->render() . '</section>'
            . GraphiqueView::render('besoins', 'Besoins d’accompagnement', 'bar', $data['besoins'],
                ['libelle' => 'Besoin', 'demandes' => 'Demandes', 'urgentes' => 'Priorité haute', 'dossiers' => 'Dossiers']);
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
