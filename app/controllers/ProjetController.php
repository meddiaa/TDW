<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

class ProjetController extends Controller
{
    public function detail(): void
    {
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        if (!Auth::check() && $id > 0 && !$this->isAjax()) {
            Session::set('fiche_apres_connexion', $id);
        }
        $this->requireAuth();
        $projetModel = new ProjetModel();
        $projet = $projetModel->trouverPourEspace((int) $id, Auth::user() ?? []);
        if ($projet === null) {
            http_response_code(404);
            Session::flash('error', 'Projet introuvable ou inaccessible depuis votre espace.');
            $this->redirect(Auth::dashboardUrl());
        }
        $context = $this->buildPublicContext();
        if (Auth::hasRole(['admin', 'ministere']) && is_array($_GET['consultation'] ?? null)) {
            $keys = ['q', 'portee', 'nature', 'statut', 'annee', 'region', 'etablissement', 'outcome', 'inclure_clos', 'partenaire_q', 'partenaire_continent', 'partenaire_pays'];
            $context['retour'] = array_filter(array_intersect_key($_GET['consultation'], array_flip($keys)), 'is_string');
        }
        $iso = $_GET['carte'] ?? '';
        if (Auth::hasRole(['admin', 'ministere']) && is_string($iso) && preg_match('/^[A-Z]{3}$/D', $iso)) {
            $context['carte'] = ['pays' => $iso];
            $id = filter_var($_GET['partenaire'] ?? '', FILTER_VALIDATE_INT);
            if ($id > 0) {
                $context['carte']['partenaire'] = $id;
            }
        }
        $context['notifications'] = Auth::hasRole('porteur') && ($_GET['origine'] ?? '') === 'notifications';
        $context['liste'] = Auth::listeDossiers($_GET['liste'] ?? '');
        if ($projet['archived_at'] && Auth::hasRole('porteur')) {
            $context['liste'] = 'archives';
        }
        $context['echeance'] = $this->echeance($projet);
        $context['peut_retour'] = $this->peutSaisirRetour($projet);
        $context['projet'] = $projet;
        $context['historique'] = $projetModel->listerHistorique((int) $projet['id_projet']);
        $context['membres'] = $projetModel->listerMembresProjet((int) $projet['id_projet']);
        $context['partenaires'] = $projetModel->listerPartenairesProjet((int) $projet['id_projet']);
        $context['retours'] = $projetModel->listerRetoursExternes((int) $projet['id_projet']);
        $referentiel = new ReferentielModel();
        $context['portees'] = $referentiel->getPorteesActives();
        $context['natures'] = $referentiel->getNaturesActives();
        $context['programmes'] = $referentiel->getProgrammesActifs();
        $context['appels'] = $referentiel->getAppels(true);
        $context['pays'] = $referentiel->getPaysActifs();
        (new ProjetView($context))->render();
    }

    public function equipe(): void
    {
        $this->requireRole('porteur');
        $this->requireCsrf();
        $projet = filter_var($_POST['id_projet'] ?? 0, FILTER_VALIDATE_INT);
        if ($projet < 1) $this->redirect(Auth::dashboardUrl());
        try {
            $operation = Saisie::texte('operation', 20);
            $data = match ($operation) {
                'ajouter' => ['nom' => Saisie::texte('nom', 140), 'grade' => Saisie::texte('grade', 80),
                    'role' => Saisie::texte('role', 80), 'etab' => Saisie::texte('etab', 120)],
                'role' => ['role' => Saisie::texte('role', 80)],
                'retirer','partenaire' => [],
                default => throw new InvalidArgumentException('Opération inconnue.'),
            };
            $id = $operation === 'ajouter' ? 0 : Saisie::entier('id', 1, PHP_INT_MAX);
            (new EquipeModel())->mettreAJour($projet, Auth::id(), $operation, $id, $data);
            Session::flash('success', 'Collaborations mises à jour.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect(View::url('projet', 'detail', ['id' => $projet]) . '#equipe');
    }

    public function assigner(): void
    {
        $this->requireRole(['gestionnaire', 'admin']);
        $this->requireCsrf();
        $id = (int) ($_POST['id_projet'] ?? 0);
        $etab = Auth::hasRole('admin') ? null : (int) Auth::etablissementId();
        $ok = (new ProjetModel())->assigner($id, (int) Auth::id(), $etab);
        Session::flash($ok ? 'success' : 'error', $ok ? 'Dossier assigné au porteur.' : 'Ce dossier ne peut pas être assigné.');
        $this->redirect(View::url('projet', 'detail', ['id' => $id]));
    }

    public function transitionner(): void
    {
        $this->requireRole('porteur');
        $this->requireCsrf();
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        $projetModel = new ProjetModel();
        $projet = $projetModel->trouverPourEspace($idProjet, Auth::user() ?? []);
        $nouveauStatut = Validator::cleanString($_POST['nouveau_statut'] ?? '');
        $commentaire = Validator::cleanString($_POST['commentaire'] ?? '');
        if ($projet === null || (int) $projet['id_porteur'] !== (int) Auth::id()) {
            Session::flash('error', 'Ce projet ne vous appartient pas.');
        } elseif ($commentaire === '') {
            Session::flash('error', 'Ajoutez un commentaire court pour expliquer la transition.');
        } elseif (!$projetModel->changerStatut($idProjet, Auth::id() ?? 0, $nouveauStatut, $commentaire)) {
            Session::flash('error', 'Cette transition n’est pas autorisée depuis le statut actuel.');
        } else {
            Session::flash('success', 'Le statut du projet a été mis à jour.');
        }
        $this->redirect(View::url('projet', 'detail', ['id' => $idProjet]));
    }

    public function archiver(): void
    {
        $this->requireRole('porteur');
        $this->requireCsrf();
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        if (!in_array($_POST['operation'] ?? '', ['archiver', 'restaurer'], true)) {
            Session::flash('error', 'Action d’archivage inconnue.');
            $this->redirect(Auth::dashboardUrl());
        }
        $restaurer = ($_POST['operation'] ?? '') === 'restaurer';
        $ok = (new ProjetModel())->archiver($idProjet, Auth::id() ?? 0, $restaurer);
        Session::flash($ok ? 'success' : 'error', $ok
            ? ($restaurer ? 'Le projet a été restauré.' : 'Le projet a été archivé.')
            : 'Seul le porteur peut archiver ou restaurer un élément non soumis.');
        $this->redirect(View::url('projet', 'detail', ['id' => $idProjet]));
    }

    public function modifier(): void
    {
        $this->requireRole('porteur');
        $this->requireCsrf();
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        $data = [];
        foreach (['titre', 'acronyme', 'resume', 'id_portee', 'id_nature', 'id_programme', 'id_appel', 'budget_estime', 'devise', 'date_decision_attendue', 'date_debut', 'date_fin'] as $key) {
            $data[$key] = Validator::cleanString($_POST[$key] ?? '');
        }
        $validator = (new Validator())->required('titre', $data['titre'], 'Titre')->required('id_portee', $data['id_portee'], 'Portée')
            ->required('id_nature', $data['id_nature'], 'Nature')->positiveNumber('budget_estime', $data['budget_estime'], 'Budget estimé');
        foreach (['date_decision_attendue' => 'Décision attendue', 'date_debut' => 'Date de début', 'date_fin' => 'Date de fin'] as $field => $label) {
            $validator->dateIso($field, $data[$field], $label);
        }
        if (!$validator->isValid() || !(new ProjetModel())->mettreAJourDetails($idProjet, Auth::id() ?? 0, $data)) {
            Session::flash('error', $validator->firstError() ?: 'Le projet est verrouillé ou inaccessible.');
        } else {
            Session::flash('success', 'Les détails du projet ont été enregistrés.');
        }
        $this->redirect(View::url('projet', 'detail', ['id' => $idProjet]));
    }

    private function echeance(array $projet): ?DateTimeImmutable
    {
        $jours = (int) (new ContenuModel())->getParametre('delai_retour_jours', '30');
        return ProjetModel::echeance($projet, $jours);
    }

    private function peutSaisirRetour(array $projet): bool
    {
        $expiration = $this->echeance($projet);
        if (!$expiration) return false;
        $expire = new DateTimeImmutable('today') > $expiration;
        return $expire ? Auth::hasRole(['gestionnaire', 'admin']) : Auth::hasRole('porteur');
    }

    public function retour(): void
    {
        $this->requireRole(['porteur', 'gestionnaire', 'admin']);
        $this->requireCsrf();
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        $projetModel = new ProjetModel();
        $projet = $projetModel->trouverPourEspace($idProjet, Auth::user() ?? []);
        $decision = Validator::cleanString($_POST['decision'] ?? '');
        $organisme = Validator::cleanString($_POST['organisme_externe'] ?? '');
        $dateRetour = Validator::cleanString($_POST['date_retour'] ?? date('Y-m-d'));
        $motif = Validator::cleanString($_POST['motif_refus'] ?? '');
        $commentaires = Validator::cleanString($_POST['commentaires_evaluateurs'] ?? '');
        $recommandations = Validator::cleanString($_POST['recommandations'] ?? '');
        $validator = (new Validator())->required('organisme_externe', $organisme, 'Organisme externe')->required('date_retour', $dateRetour, 'Date du retour')->dateIso('date_retour', $dateRetour, 'Date du retour');
        if ($decision === 'refus') {
            $validator->required('motif_refus', $motif, 'Motif du refus');
        }
        $relais = Auth::hasRole('gestionnaire');
        if ($projet && !$this->peutSaisirRetour($projet)) {
            $validator->addError('deadline', 'Vérifiez le statut du dossier et le délai de saisie du retour.');
        }
        if ($projet === null) {
            $validator->addError('projet', 'Projet introuvable ou inaccessible.');
        }
        if (!$validator->isValid()) {
            Session::flash('error', $validator->firstError());
        } elseif (!$projetModel->enregistrerRetour($idProjet, Auth::id() ?? 0, $decision, $organisme, $dateRetour, $motif, $commentaires, $recommandations, $relais)) {
            Session::flash('error', 'Le retour ne peut pas être ajouté dans le statut actuel.');
        } else {
            Session::flash('success', 'Le retour externe a été enregistré.');
        }
        $this->redirect(View::url('projet', 'detail', ['id' => $idProjet]));
    }
}
