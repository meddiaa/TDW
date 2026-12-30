<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class CompteController extends Controller
{
    public function index(): void
    {
        $this->requireAuth();
        $this->formulaire(Auth::id(), true);
    }

    public function liste(): void
    {
        $this->requireRole('admin');
        (new CompteView($this->filtres()))->liste($this->buildPublicContext(), (new CompteModel())->liste());
    }

    private function filtres(): array
    {
        $filtres = [];
        foreach (['q','role','etat','etab','grade'] as $key) {
            $valeur = $_GET[$key] ?? '';
            if (is_string($valeur) && trim($valeur) !== '') {
                $filtres[$key] = mb_substr(trim($valeur), 0, 150);
            }
        }
        return $filtres;
    }

    public function edition(): void
    {
        $this->requireRole('admin');
        $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id === false || $id < 0) {
            $this->redirect(View::url('compte', 'liste', $this->filtres()));
        }
        $this->formulaire($id, $id === Auth::id());
    }

    private function formulaire(int $id, bool $profil): void
    {
        $model = new CompteModel();
        $user = $id ? $model->trouverParId($id) : [];
        $liste = View::url('compte', 'liste', $this->filtres());
        if ($id && (!$user || $user['archived_at'])) {
            Session::flash('error', 'Compte indisponible.');
            $this->redirect($liste);
        }
        $etabs = (new ReferentielModel())->getEtablissementsActifs();
        if ($this->isPost()) {
            $this->requireCsrf();
            try {
                $envoye = $this->enregistrer($model, $user, $etabs, $profil);
                $this->journalAudit($id ? 'modification_compte' : 'creation_compte', ($id ? 'Modification du compte ' : 'Création du compte ') . strtolower((string) ($_POST['login'] ?? '')) . '.', 'utilisateur', $id ?: null);
                if ($profil) Auth::login($model->trouverParId($id));
                $message = $id ? 'Compte mis à jour.' : 'Compte créé.';
                if (!$id && ($_POST['role'] ?? '') === 'porteur') {
                    $message = 'Compte créé. Confirmation du courriel et validation de l’établissement requises.';
                }
                Session::flash($envoye ? 'success' : 'warning', $envoye ? $message
                    : 'Compte créé, mais le courriel de confirmation n’a pas pu être envoyé.');
                $this->redirect($profil ? View::url('compte') : $liste);
            } catch (InvalidArgumentException $e) {
                Session::flash('error', $e->getMessage());
            } catch (PDOException $e) {
                Session::flash('error', 'Enregistrement impossible. Vérifiez les informations du compte.');
            } catch (RuntimeException $e) {
                Session::flash('error', $e->getMessage());
            }
        }
        unset($user['mot_de_passe'], $user['token_confirmation']);
        (new CompteView($this->filtres()))->formulaire($this->buildPublicContext(), $user, $etabs, $profil);
    }

    private function enregistrer(CompteModel $model, array $user, array $etabs, bool $profil): bool
    {
        $id = (int) ($user['id_utilisateur'] ?? 0);
        $data = ['nom' => Saisie::texte('nom', 80), 'prenom' => Saisie::texte('prenom', 80),
            'grade' => Saisie::texte('grade', 80, false), 'login' => strtolower(Saisie::texte('login', 40))];
        $validator = (new Validator())->loginFormat('login', $data['login']);
        if (!$validator->isValid()) throw new InvalidArgumentException($validator->firstError());
        $ancien = $user['login'] ?? '';
        $mdp = $_POST['nouveau'] ?? '';
        if (in_array($ancien, ['admin', 'user'], true) && ($data['login'] !== $ancien || $mdp !== '')) {
            throw new InvalidArgumentException('Ces identifiants sont protégés.');
        }
        if ($ancien !== $data['login'] && $model->loginExiste($data['login'])) {
            throw new InvalidArgumentException('Identifiant déjà utilisé.');
        }
        $verifier = !$id || $mdp !== '' || $ancien !== $data['login'] || !empty($_POST['confirmation']);
        if ($verifier) Saisie::verifierMotDePasse();
        if (!$id || $mdp !== '' || !empty($_POST['confirmation'])) {
            if (!is_string($mdp) || mb_strlen($mdp) < 8 || strlen($mdp) > 72 || str_contains($mdp, chr(0))
                || $mdp !== ($_POST['confirmation'] ?? null)) {
                throw new InvalidArgumentException('Choisissez au moins 8 caractères et confirmez le même mot de passe (72 octets maximum).');
            }
        }
        $institutionnel = !$profil && !in_array($ancien, ['admin','user'], true)
            && ($user['role_code'] ?? '') !== 'porteur';
        if ($institutionnel) {
            $role = Saisie::texte('role', 30);
            if (!in_array($role, ['gestionnaire','ministere','porteur','admin'], true) || ($id && $role === 'porteur')) {
                throw new InvalidArgumentException('Rôle inconnu.');
            }
            $data['email'] = Saisie::email('email');
            if (($user['email'] ?? '') !== $data['email'] && $model->emailExiste($data['email'])) {
                throw new InvalidArgumentException('Adresse déjà utilisée.');
            }
            $data['id_etablissement'] = null;
            if (in_array($role, ['gestionnaire','porteur'], true)) {
                $etab = Saisie::entier('id_etablissement', 1, PHP_INT_MAX);
                if (!in_array($etab, array_column($etabs, 'id_etablissement'))) {
                    throw new InvalidArgumentException('Choisissez un établissement actif.');
                }
                $data['id_etablissement'] = $etab;
            }
            if ($id) {
                $change = $role !== $user['role_code'] || $data['id_etablissement'] !== $user['id_etablissement']
                    || $data['email'] !== $user['email'];
                if ($change && !$verifier) Saisie::verifierMotDePasse();
                $data['role'] = $role;
            }
            if ($role === 'porteur') {
                $regle = $model->verifierDomaineInstitutionnel($data['email']);
                if (!$regle['valide']) throw new InvalidArgumentException($regle['message']);
                if ($regle['id_etablissement'] && $regle['id_etablissement'] !== $etab) {
                    throw new InvalidArgumentException('Domaine et établissement incompatibles.');
                }
                $creation = $model->creerCompteChercheur($data + ['mot_de_passe' => $mdp]);
                return (new ContenuModel())->envoyerCourriel($data['email'], 'Confirmation du compte',
                    '<p>Confirmez votre adresse sous 24 heures.</p>', View::url('auth', 'confirm', ['token' => $creation['token']]));
            }
        }
        if ($mdp !== '') $data['mot_de_passe'] = password_hash($mdp, PASSWORD_DEFAULT);
        $data['photo'] = Upload::media('photo') ?? (isset($_POST['retirer_photo']) ? null : ($user['photo'] ?? null));
        if ($id) $model->modifier($id, $data);
        else $model->creer($data, $role, Auth::id());
        return true;
    }

    public function etat(): void
    {
        $this->requireRole('admin');
        $this->requireCsrf();
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
        $operation = $_POST['operation'] ?? '';
        $ok = $this->isPost() && $id > 0 && is_string($operation)
            && (new CompteModel())->changerEtat($id, $operation, Auth::id());
        if ($ok) $this->journalAudit('etat_compte', 'Modification de l’état du compte (' . $operation . ').', 'utilisateur', $id);
        if ($ok) {
            $this->journalAudit('etat_compte', 'Changement d’état du compte : ' . $operation . '.', 'utilisateur', $id);
        }
        Session::flash($ok ? 'success' : 'error', $ok ? 'État du compte mis à jour.' : 'Action impossible ou compte protégé.');
        $this->redirect(View::url('compte', 'liste', $this->filtres()));
    }
}
