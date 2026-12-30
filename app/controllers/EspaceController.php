<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

class EspaceController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['porteur', 'gestionnaire']);
        $projectModel = new ProjetModel();
        $options = [];
        if (Auth::hasRole('porteur')) {
            $options['id_porteur'] = Auth::id();
            $options['include_archived'] = true;
        } elseif (Auth::hasRole('gestionnaire')) {
            $options['id_etablissement'] = Auth::etablissementId();
        }
        $context = $this->buildPublicContext();
        $context['projets'] = $projectModel->listerProjetsSynthese($options);
        $delai = (int) ($context['parametres']['delai_retour_jours'] ?? 30);
        foreach ($context['projets'] as $i => $projet) {
            $date = ProjetModel::echeance($projet, $delai);
            if ($date) {
                $context['projets'][$i]['jours_restants'] = (int) (new DateTimeImmutable('today'))->diff($date)->format('%r%a');
                $jours = $context['projets'][$i]['jours_restants'];
                if (in_array($jours, [7, 3, 1], true)) {
                    $cleAlerte = 'echeance_' . $projet['id_projet'] . '_' . $jours . '_' . date('Y-m-d');
                    if (!Session::get($cleAlerte, false)) {
                        Session::set($cleAlerte, true);
                        Session::flash('info', 'Échéance proche : il reste ' . $jours . ' jour' . ($jours > 1 ? 's' : '') . ' pour saisir le retour externe.');
                    }
                }
            }
        }
        $context['liste'] = Auth::listeDossiers($_GET['liste'] ?? '');
        (new EspaceView($context))->render();
    }

    public function notifications(): void
    {
        $this->requireRole('porteur');
        $model = new ProjetModel();
        if ($this->isPost()) {
            $this->requireCsrf();
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $action = $_POST['action'] ?? '';
            if ($id !== false && $id >= 0 && in_array($action, ['lire','masquer'], true)) {
                $model->marquerNotification(Auth::id(), $id, $action === 'masquer');
                Session::flash('success', 'Notifications mises à jour.');
            }
            $this->redirect(View::url('espace', 'notifications'));
        }
        (new NotificationView())->render($this->buildPublicContext(), $model->notifications(Auth::id()));
    }

    public function nouveau(): void
    {
        $appelParam = filter_var($_GET['appel'] ?? '', FILTER_VALIDATE_INT);
        if (!Auth::check() && $appelParam !== false && $appelParam > 0 && !$this->isAjax()) {
            Session::set('appel_apres_connexion', (int) $appelParam);
        }
        $this->requireRole('porteur');
        $referentiel = new ReferentielModel();
        $context = $this->buildPublicContext();
        $context['portees'] = $referentiel->getPorteesActives();
        $context['natures'] = $referentiel->getNaturesActives();
        $context['programmes'] = $referentiel->getProgrammesActifs();
        $context['appels'] = $referentiel->getAppels(true);
        $context['pays'] = $referentiel->getPaysActifs();
        $context['besoins'] = $referentiel->getTypesBesoins();
        $context['appel_preselectionne'] = null;
        if ($appelParam !== false && $appelParam > 0) {
            foreach ($context['appels'] as $appel) {
                if ((int) $appel['id_appel'] === (int) $appelParam && !empty($appel['est_ouvert'])) {
                    $context['appel_preselectionne'] = $appel;
                    foreach ($context['programmes'] as $prog) {
                        if ((int) $prog['id_programme'] === (int) $appel['id_programme']) {
                            $context['appel_preselectionne']['id_portee'] = (int) $prog['id_portee'];
                            break;
                        }
                    }
                    break;
                }
            }
        }
        (new EspaceView($context))->nouveau();
    }

    public function proposer(): void
    {
        $this->requireRole('porteur');
        if (!$this->isPost()) {
            $this->redirect(Auth::dashboardUrl());
        }
        $this->requireCsrf();
        $data = [];
        foreach (['titre', 'date_soumission', 'acronyme', 'resume', 'id_portee', 'id_nature', 'id_programme', 'id_appel', 'budget_estime', 'devise', 'partenaire_nom', 'partenaire_id_pays', 'partenaire_ville', 'etablissement_associe', 'id_type_besoin', 'besoin_description'] as $key) {
            $data[$key] = Validator::cleanString($_POST[$key] ?? '');
        }
        $data['est_confidentiel'] = !empty($_POST['est_confidentiel']);
        $data['en_tant_qu_intention'] = !empty($_POST['en_tant_qu_intention']);
        $data['action_depot'] = (string) ($_POST['action_depot'] ?? 'brouillon');
        if ($data['est_confidentiel']) {
            foreach (['acronyme', 'resume', 'id_programme', 'id_appel', 'budget_estime', 'id_type_besoin', 'besoin_description', 'devise'] as $key) {
                $data[$key] = '';
            }
        }
        $validator = (new Validator())->required('titre', $data['titre'], 'Titre')->maxLength('titre', $data['titre'], 240, 'Titre')
            ->required('id_portee', $data['id_portee'], 'Portée')->required('id_nature', $data['id_nature'], 'Nature');
        if (!$data['est_confidentiel']) {
            $validator->maxLength('resume', $data['resume'], 5000, 'Résumé')->positiveNumber('budget_estime', $data['budget_estime'], 'Budget estimé');
        }
        if (!$data['est_confidentiel'] && $data['id_type_besoin'] !== '') {
            $validator->required('besoin_description', $data['besoin_description'], 'Description du besoin')
                ->maxLength('besoin_description', $data['besoin_description'], 3000, 'Description du besoin');
        }
        if (!$data['est_confidentiel'] && $data['action_depot'] === 'soumettre') {
            $validator->dateIso('date_soumission', $data['date_soumission'], 'Date de soumission');
            if ($data['date_soumission'] > date('Y-m-d')) {
                $validator->addError('date_soumission', 'La date de soumission doit être passée ou égale à aujourd’hui.');
            }
        }
        $referentiel = new ReferentielModel();
        $erreur = $referentiel->erreurProjet($data, $data['action_depot'] === 'soumettre' && !$data['est_confidentiel']);
        if ($erreur) $validator->addError('projet', $erreur);
        if (!$data['est_confidentiel']) {
            $partenaire = $data['partenaire_nom'] !== '' || $data['partenaire_id_pays'] !== '' || $data['partenaire_ville'] !== ''
                || $data['etablissement_associe'] !== '';
            if ($partenaire) {
                $validator->partenaire($data['partenaire_nom'], $data['partenaire_ville'], $data['etablissement_associe']);
                if (!in_array($data['partenaire_id_pays'], array_map('strval', array_column($referentiel->getPaysActifs(), 'id_pays')), true)) {
                    $validator->addError('partenaire_id_pays', 'Choisissez un pays pour le partenaire.');
                }
            }
            if ($data['id_type_besoin'] !== '' && !in_array($data['id_type_besoin'],
                array_map('strval', array_column($referentiel->getTypesBesoins(), 'id_type_besoin')), true)) {
                $validator->addError('id_type_besoin', 'Type de besoin inconnu.');
            }
        }
        $data['priorite'] = ($_POST['priorite'] ?? '') === 'haute' ? 'haute' : 'normale';
        if (!$validator->isValid()) {
            Session::flash('error', $validator->firstError());
            $this->redirect(View::url('espace', 'nouveau'));
        }
        try {
            $file = !$data['est_confidentiel'] && isset($_FILES['document']) && (int) $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE
                ? Upload::storeDocument($_FILES['document'])
                : null;
            $created = (new ProjetModel())->creerPropositionInitiale($data, Auth::user(), $file);
            Session::flash('success', 'Dossier ' . $created['code_interne'] . ' enregistré au statut « ' . $created['statut_code'] . ' ».');
            $this->redirect(View::url('projet', 'detail', ['id' => $created['id_projet']]));
        } catch (Throwable $exception) {
            if (isset($file)) unlink(Upload::dossierPrive() . '/' . $file['nom_stocke']);
            Session::flash('error', 'Le dossier n’a pas pu être enregistré. Vérifiez les champs et la pièce jointe.');
        }
        $this->redirect(View::url('espace', 'nouveau'));
    }

    public function equipes(): never
    {
        $projectModel = new ProjetModel();
        $filters = array_intersect_key($_GET, array_flip(['filtre_prog', 'nature', 'portee']));
        $rows = $projectModel->listerMembresEquipesPublics(array_filter($filters, 'is_string'));
        $html = AccueilView::equipes($rows, (new ContenuModel())->getParametresSite())->render();
        $this->jsonResponse(true, ['html' => $html, 'count' => count($rows)]);
    }
}
