<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::dashboardUrl());
        }

        $values = ['identifiant' => ''];
        if ($this->isPost()) {
            $this->requireCsrf();
            $values['identifiant'] = Validator::cleanString($_POST['identifiant'] ?? '');
            $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
            $userModel = new UtilisateurModel();
            $user = $userModel->trouverParIdentifiantOuEmail($values['identifiant']);

            if ($user === null || !password_verify($motDePasse, $user['mot_de_passe'])) {
                Session::flash('error', 'Identifiant ou mot de passe incorrect.');
            } elseif (!$user['actif'] || $user['archived_at']) {
                Session::flash('error', 'Ce compte est désactivé.');
            } elseif ($user['email_confirme_le'] === null) {
                Session::flash('warning', 'Confirmez votre adresse électronique avant de vous connecter.');
            } elseif ($user['statut_adhesion'] !== 'approuvee') {
                Session::flash('warning', 'Votre rattachement à l’établissement est encore en attente d’approbation.');
            } else {
                Auth::login($user);
                Session::flash('success', 'Connexion réussie.');
                $fiche = Session::get('fiche_apres_connexion');
                Session::remove('fiche_apres_connexion');
                $this->redirect($fiche ? View::url('projet', 'detail', ['id' => $fiche]) : Auth::dashboardUrl());
            }
        }

        $context = $this->buildPublicContext();
        (new AuthView($context))->renderLogin($values);
    }

    public function register(): void
    {
        $userModel = new UtilisateurModel();
        $referentiel = new ReferentielModel();
        $values = ['login' => '', 'email' => '', 'nom' => '', 'prenom' => '', 'grade' => '', 'id_etablissement' => ''];

        if ($this->isPost()) {
            $this->requireCsrf();
            foreach ($values as $key => $_) {
                $values[$key] = Validator::cleanString($_POST[$key] ?? '');
            }
            $password = (string) ($_POST['mot_de_passe'] ?? '');
            $confirmation = (string) ($_POST['mot_de_passe_confirmation'] ?? '');
            $validator = (new Validator())
                ->required('login', $values['login'], 'Identifiant')->loginFormat('login', $values['login'])
                ->required('email', $values['email'], 'Adresse électronique')->email('email', $values['email'])
                ->required('nom', $values['nom'], 'Nom')->maxLength('nom', $values['nom'], 80, 'Nom')
                ->required('prenom', $values['prenom'], 'Prénom')->maxLength('prenom', $values['prenom'], 80, 'Prénom')
                ->required('grade', $values['grade'], 'Grade')
                ->required('id_etablissement', $values['id_etablissement'], 'Établissement')
                ->minLength('mot_de_passe', $password, 8, 'Mot de passe');

            if ($password !== $confirmation) {
                $validator->addError('mot_de_passe_confirmation', 'Les deux mots de passe doivent être identiques.');
            }
            if ($userModel->loginExiste($values['login'])) {
                $validator->addError('login', 'Cet identifiant est déjà utilisé.');
            }
            if ($userModel->emailExiste($values['email'])) {
                $validator->addError('email', 'Cette adresse électronique est déjà utilisée.');
            }
            $domaine = $userModel->verifierDomaineInstitutionnel($values['email']);
            if (!$domaine['valide']) {
                $validator->addError('email', $domaine['message']);
            }

            if ($domaine['valide'] && $domaine['id_etablissement'] && $domaine['id_etablissement'] !== (int) $values['id_etablissement']) {
                $validator->addError('id_etablissement', 'Sélectionnez l’établissement associé au domaine de votre courriel.');
            }
            if (!in_array((int) $values['id_etablissement'], array_column($referentiel->getEtablissementsActifs(), 'id_etablissement'))) {
                $validator->addError('id_etablissement', 'Choisissez un établissement actif.');
            }
            if ($validator->isValid()) {
                $created = $userModel->creerCompteChercheur([
                    ...$values,
                    'id_etablissement' => (int) $values['id_etablissement'],
                    'mot_de_passe' => $password,
                ]);
                $link = View::url('auth', 'confirm', ['token' => $created['token']]);
                $envoye = (new ContenuModel())->envoyerCourriel(
                    $values['email'],
                    'Confirmation de votre adresse institutionnelle',
                    '<p>Bonjour ' . View::e($values['prenom']) . ', confirmez votre adresse sous 24 heures.</p>',
                    $link
                );
                Session::flash($envoye ? 'success' : 'warning', $envoye
                    ? 'Inscription enregistrée. Confirmez votre adresse institutionnelle sous 24 heures.'
                    : 'Inscription enregistrée, mais envoi impossible. Contactez l’administration.');
                $this->redirect(View::url('auth', 'login'));
            }
            Session::flash('error', $validator->firstError());
        }

        $context = $this->buildPublicContext();
        (new AuthView($context))->renderRegister($values, $referentiel->getEtablissementsActifs(), $userModel->getDomainesAutorises());
    }

    public function confirm(): void
    {
        $result = (new UtilisateurModel())->confirmerEmailParToken((string) ($_GET['token'] ?? ''));
        Session::flash($result['succes'] ? 'success' : 'error', $result['message']);
        $this->redirect(View::url('auth', 'login'));
    }

    public function logout(): void
    {
        if ($this->isPost()) {
            $this->requireCsrf();
            Auth::logout();
            Session::flash('success', 'Vous êtes déconnecté.');
        }
        $this->redirect(View::url('accueil', 'index'));
    }

    public function courriels(): void
    {
        // Consultation hors ligne prévue pour WampServer, sans exposition des jetons au public.
        $this->requireRole('admin');
        if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || Config::ENVOI_MAIL) {
            http_response_code(404);
            return;
        }
        $context = $this->buildPublicContext();
        $courriels = (new ContenuModel())->listerCourrielsSimulation();
        (new AuthView($context))->renderOutbox($courriels);
    }

    public function adhesions(): void
    {
        $this->requireRole(['gestionnaire', 'admin']);
        $idEtab = Auth::hasRole('gestionnaire') ? Auth::etablissementId() : null;
        if ($this->isPost()) {
            $this->requireCsrf();
            $statut = (string) ($_POST['statut'] ?? '');
            $ok = (new UtilisateurModel())->statuerAdhesion((int) ($_POST['id_utilisateur'] ?? 0), $statut, Auth::id() ?? 0, $idEtab);
            Session::flash($ok ? 'success' : 'error', $ok ? 'La demande d’adhésion a été mise à jour.' : 'Demande indisponible.');
            $this->redirect(View::url('auth', 'adhesions'));
        }
        $context = $this->buildPublicContext();
        (new AuthView($context))->renderAdhesions((new UtilisateurModel())->listerAdhesionsEnAttente($idEtab));
    }
}
