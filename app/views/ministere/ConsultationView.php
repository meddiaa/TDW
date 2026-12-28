<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class ConsultationView extends View
{
    private array $context;
    public function __construct(array $context) { $this->context = $context; }

    public function render(): void
    {
        $filters = $this->context['filters'] ?? [];
        $projectFields = '';
        $partnerFields = '';
        foreach ($filters as $key => $value) {
            if ($value === '' || $value === false) { continue; }
            $input = '<input type="hidden" name="' . self::e($key) . '" value="' . self::e($value) . '">';
            if (str_starts_with($key, 'partenaire_')) {
                $partnerFields .= $input;
            } else {
                $projectFields .= $input;
            }
        }
        $form = '<form id="consultation-filters" class="tdw-panel p-3 mb-4" method="get">'
            . '<input type="hidden" name="c" value="consultation">'
            . '<input type="hidden" name="a" value="index"><input type="hidden" name="tab" value="projects">' . $partnerFields . '<div class="row g-2 align-items-end">'
            . '<div class="col-lg-4">'
            . '<label class="form-label" for="q">Recherche</label>'
            . '<input class="form-control"  id="q" name="q" value="' . self::e($filters['q'] ?? '') . '" placeholder="Titre, établissement, porteur, programme"></div>';
        $form .= $this->select('portee', 'Portée', $this->context['portees'] ?? [], 'code', 'libelle', $filters['portee'] ?? '');
        $form .= $this->select('nature', 'Nature', $this->context['natures'] ?? [], 'code', 'libelle', $filters['nature'] ?? '');
        $form .= '<div class="col-md-3 col-lg-2">'
            . '<label class="form-label" for="statut">Statut</label>'
            . '<select class="form-select"  id="statut" name="statut">'
            . '<option value="">Tous</option>' . $this->option('intention', 'Intention', $filters['statut'] ?? '') . $this->option('brouillon', 'Brouillon', $filters['statut'] ?? '') . $this->option('preparation', 'Préparation', $filters['statut'] ?? '') . $this->option('soumis', 'Soumis', $filters['statut'] ?? '') . $this->option('revision_demandee', 'Révision demandée', $filters['statut']) . $this->option('evaluation', 'Évaluation', $filters['statut']) . $this->option('abandonne', 'Abandonné', $filters['statut']) . $this->option('accepte', 'Accepté', $filters['statut'] ?? '') . $this->option('refuse', 'Refusé', $filters['statut'] ?? '') . '</select></div>'
            . '<div class="col-md-3 col-lg-2">'
            . '<label class="form-label" for="annee">Année</label>'
            . '<input class="form-control"  id="annee" name="annee" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" value="' . self::e($filters['annee'] ?? '') . '"></div>'
            . '<div class="col-md-3 col-lg-2">'
            . '<label class="form-label" for="outcome">Résultat</label>'
            . '<select class="form-select"  id="outcome" name="outcome">'
            . '<option value="">Tous</option>' . $this->option('en_cours', 'En cours', $filters['outcome'] ?? '') . $this->option('accepte', 'Acceptés', $filters['outcome'] ?? '') . $this->option('refuse', 'Refusés', $filters['outcome'] ?? '') . '</select></div>';
        $form .= $this->select('region', 'Région', $this->context['regions'] ?? [], 'code', 'nom', $filters['region'] ?? '') . $this->select('etablissement', 'Établissement', $this->context['etablissements'] ?? [], 'id_etablissement', 'sigle', $filters['etablissement'] ?? '');
        $form .= $this->periode('') . '<div class="col-12 d-flex flex-wrap gap-2 mt-3">'
            . '<label class="form-check align-self-center">'
            . '<input class="form-check-input" type="checkbox" name="inclure_clos" value="1"' . (!empty($filters['inclure_clos']) ? ' checked' : '') . '> Inclure les appels clos</label>'
            . '<button id="btn-consultation-ajax" class="btn tdw-btn-primary" type="submit" data-url="' . self::e(self::url('consultation', 'ajax')) . '">Filtrer</button>'
            . '<a id="export-csv" class="btn tdw-btn-outline" href="' . self::e(self::url('consultation','csv',$filters)) . '">Exporter en CSV</a>'
            . '<button class="btn tdw-btn-outline" type="button" data-imprimer>Imprimer</button>'
            . '<a href="?c=consultation&amp;a=index" class="btn tdw-btn-outline">Réinitialiser</a></div></div></form>';
        $stats = $this->context['partenaire_stats'] ?? [];
        $continents = [];
        foreach ($this->context['pays'] ?? [] as $country) { $continents[$country['continent_nom']] = $country['continent_nom']; }
        $continentOptions = '<option value="">Tous les continents</option>';
        foreach ($continents as $continent) { $continentOptions .= '<option value="' . self::e($continent) . '"' . ($continent === ($filters['partenaire_continent'] ?? '') ? ' selected' : '') . '>' . self::e($continent) . '</option>'; }
        $partnerFilter = '<form method="get" action="index.php#consultation-partners" id="partner-filters" class="row g-2 mb-3 align-items-end">'
            . '<input type="hidden" name="c" value="consultation">'
            . '<input type="hidden" name="a" value="index"><input type="hidden" name="tab" value="partners"><span hidden id="project-fields">' . $projectFields . '</span>'
            . '<div class="col-md-3">'
            . '<label class="form-label" for="partenaire_q">Rechercher un partenaire</label>'
            . '<input class="form-control"  id="partenaire_q" name="partenaire_q" value="' . self::e($filters['partenaire_q'] ?? '') . '" placeholder="Université ou ville"></div>'
            . '<div class="col-md-3">'
            . '<label class="form-label" for="partenaire_continent">Continent</label>'
            . '<select class="form-select"  id="partenaire_continent" name="partenaire_continent">' . $continentOptions . '</select></div>' . $this->select('partenaire_pays', 'Pays', $this->context['pays'], 'code_iso3', 'nom', $filters['partenaire_pays'])
            . $this->select('partenaire_etablissement', 'Établissement', $this->context['etablissements'], 'id_etablissement', 'sigle', $filters['partenaire_etablissement'])
            . $this->select('partenaire_programme', 'Programme', $this->context['programmes'], 'id_programme', 'nom', $filters['partenaire_programme'])
            . '<label class="col-md-3"><span class="form-label d-block">Année</span><input name="partenaire_annee" class="form-control" pattern="[0-9]{4}" inputmode="numeric" maxlength="4" value="'
            . self::e($filters['partenaire_annee']) . '"></label><div class="col d-flex align-items-end gap-2">'
            . '<button class="btn tdw-btn-primary">Filtrer</button>'
            . GestionView::bouton(self::url('consultation', 'index', array_filter($filters,
                static fn ($cle) => !str_starts_with($cle, 'partenaire_'), ARRAY_FILTER_USE_KEY)) . '#consultation-partners', 'Réinitialiser')
            . '</div>' . $this->periode('partenaire_') . '</form>';
        $partners = '<div id="consultation-partners" class="tdw-panel p-4 my-4">'
            . '<div class="tdw-heading"><h2 class="h5">Partenaires internationaux</h2>'
            . GestionView::bouton(self::url('carte'), 'Voir la carte mondiale') . '</div>' . $partnerFilter
            . '<div class="d-flex flex-wrap gap-3 mb-3">'
            . '<span>Partenaires · <strong>' . (int) $stats['total'] . '</strong></span>'
            . '<span>Pays · <strong>' . (int) $stats['pays'] . '</strong></span>'
            . '<span>Projets liés · <strong>' . (int) $stats['projets'] . '</strong></span></div>'
            . $this->partnerTable() . '</div>';
        $activeTab = ($_GET['tab'] ?? '') === 'partners' ? 'partners' : 'projects';
        $body = '<section class="container tdw-section">'
            . EnteteEspaceView::render('Consultation nationale')
            . '<div class="tdw-consultation-tabs" role="tablist" aria-label="Sections de la consultation">'
            . '<button type="button" role="tab" data-consultation-tab="projects" aria-selected="' . ($activeTab === 'projects' ? 'true' : 'false') . '">Projets et appels</button>'
            . '<button type="button" role="tab" data-consultation-tab="partners" aria-selected="' . ($activeTab === 'partners' ? 'true' : 'false') . '">Partenaires internationaux</button></div>'
            . '<div id="consultation-projects" class="tdw-consultation-panel" data-consultation-panel="projects"' . ($activeTab === 'projects' ? '' : ' hidden') . '>' . $form . '<div class="tdw-panel p-4">'
            . '<div class="d-flex justify-content-between align-items-center mb-3">'
            . '<h2 class="h5 mb-0">Projets et appels</h2><span id="consultation-count" role="status" class="small text-muted">' . count($this->context['projets'] ?? []) . (count($this->context['projets']) === 1 ? ' résultat' : ' résultats') . '</span></div>'
            . '<div id="consultation-table">' . $this->renderTableOnly() . '</div></div></div>'
            . '<div class="tdw-consultation-panel" data-consultation-panel="partners"' . ($activeTab === 'partners' ? '' : ' hidden') . '>' . $partners . '</div></section>';
        $this->context['rubrique'] = 'consultation';
        (new EspaceLayoutView($this->context))->render('Consultation nationale', $body);
    }

    private function periode(string $prefixe): string
    {
        $du = $this->context['filters'][$prefixe . 'du'];
        $au = $this->context['filters'][$prefixe . 'au'];
        $ouvert = $du !== '' || $au !== '' ? ' open' : '';
        return '<details class="col-12 mt-3"' . $ouvert . '><summary>Période précise</summary>'
            . '<p class="small text-muted my-2">Date de soumission ou, avant le dépôt, date de déclaration.</p>'
            . '<div class="row g-2"><label class="col-sm-5">Du<input type="date" class="form-control" name="'
            . $prefixe . 'du" value="' . self::e($du) . '"></label>'
            . '<label class="col-sm-5">Au<input type="date" class="form-control" name="'
            . $prefixe . 'au" value="' . self::e($au) . '"></label></div></details>';
    }

    public function renderTableOnly(): string
    {
        return ProjetTableView::render($this->context['projets'], $this->context['filters']);
    }

    private function partnerTable(): string
    {
        $rows = $this->context['partenaires'];
        foreach ($rows as $i => $partenaire) {
            $url = self::url('carte', 'index', ['pays' => $partenaire['code_iso3'], 'partenaire' => $partenaire['id_partenaire'],
                'reseau' => array_filter($this->context['filters']) ?: ['q' => '']]);
            $rows[$i]['action'] = '<a class="btn btn-sm tdw-btn-outline" href="' . self::e($url)
                . '" aria-label="Détails de ' . self::e($partenaire['nom']) . '">Détails</a>';
        }
        return (new TableView('partenaires', [
            ['key' => 'nom', 'label' => 'Partenaire'],
            ['key' => 'pays_nom', 'label' => 'Pays'],
            ['key' => 'continent_nom', 'label' => 'Continent'],
            ['key' => 'projets_count', 'label' => 'Projets'],
            ['key' => 'soumis_count', 'label' => 'Soumis'],
            ['key' => 'acceptes_count', 'label' => 'Acceptés'],
            ['key' => 'action', 'label' => 'Action', 'is_safe_html' => true, 'sortable' => false],
        ], $rows, false, 'Aucun partenaire trouvé. Modifiez les filtres.'))->render();
    }

    private function select(string $name, string $label, array $rows, string $idKey, string $labelKey, string $selected): string
    {
        $largeur = str_starts_with($name, 'partenaire_') ? 'col-md-3' : 'col-md-3 col-lg-2';
        $html = '<div class="' . $largeur . '"><label class="form-label" for="' . self::e($name) . '">' . self::e($label) . '</label><select class="form-select" id="' . self::e($name) . '" name="' . self::e($name) . '"><option value="">Tous</option>';
        foreach ($rows as $row) { $html .= '<option value="' . self::e($row[$idKey]) . '"' . ((string) $row[$idKey] === $selected ? ' selected' : '') . '>' . self::e($row[$labelKey]) . '</option>'; }
        return $html . '</select></div>';
    }

    private function option(string $value, string $label, string $selected): string
    { return '<option value="' . self::e($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . self::e($label) . '</option>'; }
}

