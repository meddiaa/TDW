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
            . '<input type="hidden" name="a" value="index">' . $partnerFields . '<div class="row g-2 align-items-end">'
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
        $form .= '<div class="col-12 d-flex flex-wrap gap-2 mt-3">'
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
        $partnerFilter = '<form method="get" action="index.php#reseau" id="partner-filters" class="row g-2 mb-3">'
            . '<input type="hidden" name="c" value="consultation">'
            . '<input type="hidden" name="a" value="index"><span hidden id="project-fields">' . $projectFields . '</span>'
            . '<div class="col-md-4">'
            . '<label class="form-label" for="partenaire_q">Rechercher un partenaire</label>'
            . '<input class="form-control"  id="partenaire_q" name="partenaire_q" value="' . self::e($filters['partenaire_q'] ?? '') . '" placeholder="Université ou ville"></div>'
            . '<div class="col-md-3">'
            . '<label class="form-label" for="partenaire_continent">Continent</label>'
            . '<select class="form-select"  id="partenaire_continent" name="partenaire_continent">' . $continentOptions . '</select></div>' . $this->select('partenaire_pays', 'Pays', $this->context['pays'], 'code_iso3', 'nom', $filters['partenaire_pays']) . '<div class="col-md-2 d-flex align-items-end">'
            . '<button class="btn tdw-btn-primary w-100">Filtrer</button></div></form>';
        $partners = '<div class="row g-3 my-3">'
            . '<div class="col-md-4">'
            . '<div class="tdw-kpi-box">'
            . '<div class="tdw-kpi-value">' . (int) ($stats['total'] ?? 0) . '</div>'
            . '<div class="tdw-kpi-label">Partenaires actifs</div></div></div>'
            . '<div class="col-md-4">'
            . '<div class="tdw-kpi-box">'
            . '<div class="tdw-kpi-value">' . (int) ($stats['pays'] ?? 0) . '</div>'
            . '<div class="tdw-kpi-label">Pays représentés</div></div></div>'
            . '<div class="col-md-4">'
            . '<div class="tdw-kpi-box">'
            . '<div class="tdw-kpi-value">' . (int) ($stats['projets'] ?? 0) . '</div>'
            . '<div class="tdw-kpi-label">Projets liés</div></div></div></div>'
            . '<div id="reseau" class="tdw-panel p-4 mb-4">'
            . '<div class="tdw-heading"><h2 class="h5">Partenaires internationaux</h2>'
            . '<a class="btn tdw-btn-outline" href="' . self::e(self::url('carte')) . '">Voir la carte mondiale</a></div>' . $partnerFilter . $this->partnerTable() . '</div>';
        $body = '<section class="container tdw-section">'
            . '<div class="tdw-heading"><h1>Consultation nationale</h1>'
            . '<a class="btn tdw-btn-outline mb-3" href="#reseau">Partenaires internationaux</a></div>' . $form . '<div class="tdw-panel p-4">'
            . '<div class="d-flex justify-content-between align-items-center mb-3">'
            . '<h2 class="h5 mb-0">Projets et appels</h2><span id="consultation-count" role="status" class="small text-muted">' . count($this->context['projets'] ?? []) . (count($this->context['projets']) === 1 ? ' résultat' : ' résultats') . '</span></div>'
            . '<div id="consultation-table">' . $this->renderTableOnly() . '</div></div>' . $partners . '</section>';
        $this->context['rubrique'] = 'consultation';
        (new EspaceLayoutView($this->context))->render('Consultation nationale', $body);
    }

    public function renderTableOnly(): string
    {
        return ProjetTableView::render($this->context['projets'], $this->context['filters']);
    }

    private function partnerTable(): string
    {
        return (new TableView('partenaires', [
            ['key' => 'nom', 'label' => 'Partenaire'],
            ['key' => 'pays_nom', 'label' => 'Pays'],
            ['key' => 'continent_nom', 'label' => 'Continent'],
            ['key' => 'projets_count', 'label' => 'Projets'],
            ['key' => 'soumis_count', 'label' => 'Soumis'],
            ['key' => 'acceptes_count', 'label' => 'Acceptés'],
        ], $this->context['partenaires'], false, 'Aucun partenaire trouvé. Modifiez les filtres.'))->render();
    }

    private function select(string $name, string $label, array $rows, string $idKey, string $labelKey, string $selected): string
    {
        $html = '<div class="col-md-3 col-lg-2"><label class="form-label" for="' . self::e($name) . '">' . self::e($label) . '</label><select class="form-select" id="' . self::e($name) . '" name="' . self::e($name) . '"><option value="">Tous</option>';
        foreach ($rows as $row) { $html .= '<option value="' . self::e($row[$idKey]) . '"' . ((string) $row[$idKey] === $selected ? ' selected' : '') . '>' . self::e($row[$labelKey]) . '</option>'; }
        return $html . '</select></div>';
    }

    private function option(string $value, string $label, string $selected): string
    { return '<option value="' . self::e($value) . '"' . ($value === $selected ? ' selected' : '') . '>' . self::e($label) . '</option>'; }
}

