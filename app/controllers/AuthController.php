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
                $this->journalAudit('connexion_refusee', 'Tentative de connexion échouée pour ' . substr($values['identifiant'], 0, 80) . '.', 'utilisateur', null);
                Session::flash('error', 'Identifiant ou mot de passe incorrect.');
            } elseif (!$user['actif'] || $user['archived_at']) {
                Session::flash('error', 'Ce compte est désactivé.');
            } elseif ($user['statut_adhesion'] !== 'approuvee') {
                Session::flash('warning', 'Votre rattachement à l’établissement est encore en attente d’approbation.');
            } else {
                Auth::login($user);
                $this->journalAudit('connexion', 'Connexion réussie de ' . $user['login'] . '.', 'utilisateur', (int) $user['id_utilisateur']);
                Session::flash('success', 'Connexion réussie.');
                $fiche = Session::get('fiche_apres_connexion');
                Session::remove('fiche_apres_connexion');
                $appel = Session::get('appel_apres_connexion');
                Session::remove('appel_apres_connexion');
                if ($fiche) {
                    $this->redirect(View::url('projet', 'detail', ['id' => $fiche]));
                }
                if ($appel && Auth::hasRole('porteur')) {
                    $this->redirect(View::url('espace', 'nouveau', ['appel' => (int) $appel]));
                }
                $this->redirect(Auth::dashboardUrl());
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
                $userModel->creerCompteChercheur([
                    ...$values,
                    'id_etablissement' => (int) $values['id_etablissement'],
                    'mot_de_passe' => $password,
                ]);
                $this->journalAudit('inscription', 'Nouvelle demande d’inscription : ' . $values['login'] . ' (' . $values['email'] . ').', 'utilisateur', null);
                Session::flash('success', "Inscription enregistree. Votre demande est en attente de confirmation par l'administration.");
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
            if (Auth::check()) {
                $this->journalAudit('deconnexion', 'Déconnexion de ' . (Auth::user()['login'] ?? 'utilisateur') . '.', 'utilisateur', Auth::id());
            }
            Auth::logout();
            $this->journalAudit('deconnexion', 'Déconnexion volontaire de la session.');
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
        $this->requireRole('admin');
        $idEtab = null;
        if ($this->isPost()) {
            $this->requireCsrf();
            $statut = (string) ($_POST['statut'] ?? '');
            $cible = (int) ($_POST['id_utilisateur'] ?? 0);
            $ok = (new UtilisateurModel())->statuerAdhesion($cible, $statut, Auth::id() ?? 0, $idEtab);
            if ($ok) $this->journalAudit('adhesion_compte', 'D?cision administrative sur une demande de chercheur (' . $statut . ').', 'utilisateur', (int) ($_POST['id_utilisateur'] ?? 0));
            if ($ok) {
                $this->journalAudit('adhesion', 'Demande d’adhésion ' . ($statut === 'approuvee' ? 'approuvée' : 'refusée') . '.', 'utilisateur', $cible);
            }
            Session::flash($ok ? 'success' : 'error', $ok ? 'La demande d’adhésion a été mise à jour.' : 'Demande indisponible.');
            $this->redirect(View::url('auth', 'adhesions'));
        }
        $context = $this->buildPublicContext();
        (new AuthView($context))->renderAdhesions((new UtilisateurModel())->listerAdhesionsEnAttente($idEtab));
    }
}
