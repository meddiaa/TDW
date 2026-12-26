<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class EspaceView extends View
{
    private array $context;
    public function __construct(array $context) { $this->context = $context; }

    public function render(): void
    {
        $porteur = Auth::hasRole('porteur');
        $liste = $this->context['liste'];
        $archives = $liste === 'archives';
        $titre = $archives ? 'Archives' : ($porteur ? 'Mes dossiers' : 'Suivi des projets');
        $onglets = ['' => 'Tous', 'preparation' => 'En préparation', 'soumis' => 'Déjà soumis'];
        if (Auth::hasRole(['gestionnaire', 'admin'])) {
            $onglets['assignation'] = 'À assigner';
        }
        $groupes = array_fill_keys(array_keys($onglets), []);
        $groupes['archives'] = [];
        foreach ($this->context['projets'] as $projet) {
            if ($projet['archived_at']) {
                $groupes['archives'][] = $projet;
                continue;
            }
            $groupes[''][] = $projet;
            if (isset($onglets['assignation']) && $projet['est_confidentiel']
                && !$projet['officiellement_assigne'] && !$projet['date_soumission']) {
                $groupes['assignation'][] = $projet;
            }
            if ($projet['date_soumission']) {
                $groupes['soumis'][] = $projet;
            } elseif (in_array($projet['statut_code'], ['intention', 'brouillon', 'preparation'], true)) {
                $groupes['preparation'][] = $projet;
            }
        }
        $body = '<section class="container tdw-section"><div class="tdw-heading"><h1>' . $titre . '</h1>';
        if ($archives) {
            $this->context['rubrique'] = 'archives';
            $body .= '<a class="btn tdw-btn-outline" href="' . self::e(Auth::dashboardUrl()) . '">Retour à mes dossiers</a>';
        } elseif ($porteur) {
            $body .= '<a class="btn tdw-btn-primary" href="' . self::e(self::url('espace', 'nouveau')) . '">Déclarer un dossier</a>';
        }
        $body .= '</div>';
        if (!$archives) {
            $body .= '<nav class="espace-tabs" aria-label="État des dossiers">';
            foreach ($onglets as $key => $label) {
                $url = self::url('espace', 'index', ['liste' => $key]);
                $body .= '<a href="' . self::e($url) . '"' . ($key === $liste ? ' aria-current="page"' : '')
                    . '>' . $label . ' <strong>' . count($groupes[$key]) . '</strong></a>';
            }
            $body .= '</nav>';
        }
        $body .= ProjetTableView::render($groupes[$liste], null, $liste) . '</section>';
        (new EspaceLayoutView($this->context))->render($titre, $body);
    }

    public function nouveau(): void
    {
        $this->context['rubrique'] = 'nouveau';
        $body = '<section class="container tdw-section"><div class="tdw-heading"><h1>Déclarer un dossier</h1>'
            . '<a class="btn tdw-btn-outline" href="' . self::e(Auth::dashboardUrl()) . '">Retour à mes dossiers</a></div>'
            . $this->proposalForm() . '</section>';
        (new EspaceLayoutView($this->context))->render('Déclarer un dossier', $body);
    }

    private function proposalForm(): string
    {
        $portees = '';
        foreach ($this->context['portees'] ?? [] as $row) { $portees .= '<option value="' . (int) $row['id_portee'] . '">' . self::e($row['libelle']) . '</option>'; }
        $natures = '';
        foreach ($this->context['natures'] ?? [] as $row) { $natures .= '<option value="' . (int) $row['id_nature'] . '" data-budget-requis="' . (int) $row['budget_requis'] . '">' . self::e($row['libelle']) . '</option>'; }
        $programmes = '';
        foreach ($this->context['programmes'] ?? [] as $row) { $programmes .= '<option value="' . (int) $row['id_programme'] . '">' . self::e($row['nom']) . '</option>'; }
        $appels = '';
        foreach ($this->context['appels'] ?? [] as $row) { $appels .= '<option value="' . (int) $row['id_appel'] . '">' . self::e($row['intitule']) . '</option>'; }
        $besoins = '';
        foreach ($this->context['besoins'] ?? [] as $row) { $besoins .= '<option value="' . (int) $row['id_type_besoin'] . '">' . self::e($row['libelle']) . '</option>'; }
        return '<div class="tdw-panel p-4"><h2 class="h5">Identification du projet</h2>'
            . '<form action="' . self::e(self::url('espace', 'proposer')) . '" method="post" enctype="multipart/form-data" class="row g-3">' . Csrf::field() . '<div class="col-12">'
            . '<label class="form-label" for="titre">Titre</label>'
            . '<input class="form-control" id="titre" name="titre" required maxlength="240"></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_portee">Portée</label>'
            . '<select class="form-select"  id="id_portee" name="id_portee" required>' . $portees . '</select></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="select_id_nature">Nature</label>'
            . '<select class="form-select" name="id_nature" id="select_id_nature" required>' . $natures . '</select><small id="hint-budget-nature" class="text-muted">Saisir une estimation prévisionnelle.</small></div>'
            . '<div class="col-12">'
            . '<label class="form-check">'
            . '<input class="form-check-input" type="checkbox" id="chk_est_confidentiel" name="est_confidentiel" value="1"><span class="form-check-label">Idée confidentielle (titre, portée et nature uniquement)</span></label>'
            . '<p id="note-confidentiel-active" class="small text-muted d-none">Le dossier restera au statut intention jusqu’à son assignation officielle.</p></div>'
            . '<div id="bloc-details-non-confidentiels" class="col-12 row g-3 mx-0 px-0"><h2 class="h5 mt-4">Financement et appel</h2>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_programme">Programme</label>'
            . '<select class="form-select"  id="id_programme" name="id_programme">'
            . '<option value="">Non rattaché</option>' . $programmes . '</select></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_appel">Appel</label>'
            . '<select class="form-select"  id="id_appel" name="id_appel">'
            . '<option value="">Non rattaché</option>' . $appels . '</select></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="resume">Résumé</label>'
            . '<textarea class="form-control" id="resume" name="resume" rows="3"></textarea></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="budget_estime">Budget estimé en DZD</label>'
            . '<input class="form-control"  id="budget_estime" name="budget_estime" inputmode="decimal">'
            . '<input type="hidden" name="devise" value="DZD"></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="document">Pièce jointe</label>'
            . '<input class="form-control" type="file"  id="document" name="document" accept=".pdf,.txt,.doc,.docx,.png,.jpg,.jpeg"></div>'
            . '<h2 class="h5 mt-4">Déclaration et soumission</h2>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="en_tant_qu_intention">Type de déclaration</label>'
            . '<select class="form-select"  id="en_tant_qu_intention" name="en_tant_qu_intention">'
            . '<option value="1">Intention</option>'
            . '<option value="0">Projet direct</option></select></div>'
            . '<div class="col-md-6">'
            . '<label for="date_soumission" class="form-label">Date de soumission antérieure</label>'
            . '<input class="form-control" type="date" name="date_soumission" id="date_soumission" max="' . date('Y-m-d') . '"><small>Pour une soumission déjà effectuée. Par défaut, la date du jour sera utilisée.</small></div>'
            . '<h2 class="h5 mt-4">Accompagnement</h2>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_type_besoin">Besoin d’accompagnement</label>'
            . '<select class="form-select"  id="id_type_besoin" name="id_type_besoin">'
            . '<option value="">Aucun</option>' . $besoins . '</select></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="besoin_description">Description du besoin</label>'
            . '<textarea class="form-control"  id="besoin_description" name="besoin_description" rows="2"></textarea></div></div>'
            . '<div class="col-12 d-flex flex-wrap gap-2">'
            . '<button class="btn tdw-btn-primary" name="action_depot" value="brouillon">Enregistrer</button>'
            . '<button class="btn tdw-btn-outline" id="btn-soumettre-direct" name="action_depot" value="soumettre">Déclarer une soumission</button>'
            . '<a class="btn tdw-btn-outline" href="' . self::e(Auth::dashboardUrl()) . '">Annuler</a></div></form></div>';
    }
}
