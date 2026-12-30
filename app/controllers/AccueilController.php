<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

class AccueilController extends Controller
{
    public function section(): void
    {
        $section = trim((string) ($_GET['section'] ?? ''));
        if (!in_array($section, ['appels', 'projets', 'mobilite', 'apropos', 'contact'], true)) {
            http_response_code(404);
            return;
        }
        $context = $this->buildPublicContext();
        $referentiel = new ReferentielModel();
        $programme = trim((string) ($_GET['programme'] ?? ''));
        $context['programme_actif'] = $section === 'mobilite' ? 'ERASMUS-ECM' : $programme;
        $context['appels'] = $referentiel->getAppels(true, $section === 'mobilite' ? 'ERASMUS-ECM' : null);
        $context['filtres_projets'] = [
            'filtre_prog' => trim((string) ($_GET['filtre_prog'] ?? '')),
            'portee' => trim((string) ($_GET['portee'] ?? '')),
            'nature' => trim((string) ($_GET['nature'] ?? '')),
        ];
        $projetModel = new ProjetModel();
        $context['projets_publics'] = $section === 'projets' ? $projetModel->listerProjetsPublics() : [];
        $context['chiffres'] = $section === 'apropos' ? $referentiel->getChiffresClesNationaux() : [];
        $context['membres'] = $projetModel->listerMembresEquipesPublics($section === 'projets' ? [] : $context['filtres_projets']);
        (new AccueilView($context))->section($section);
    }
    public function contacter(): void
    {
        if (!$this->isPost()) {
            $this->redirect(self::url('accueil', 'section', ['section' => 'contact']));
        }
        $this->requireCsrf();
        try {
            $nom = Saisie::texte('nom', 120);
            $email = Saisie::email('email');
            $sujet = Saisie::texte('sujet', 180);
            $message = Saisie::texte('message', 3000);
            $id = (new ContactModel())->envoyer($nom, $email, $sujet, $message);
            $this->journalAudit('message_contact', 'Nouveau message de contact : ' . $sujet . '.', 'message_contact', $id);
            Session::flash('success', Language::t('contact_sent'));
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect(View::url('accueil', 'section', ['section' => 'contact']));
    }

    public function page(): void
    {
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
        $page = $id > 0 ? (new ContenuModel())->page($id) : null;
        if (!$page) http_response_code(404);
        (new AccueilView($this->buildPublicContext()))->page($page);
    }

    public function index(): void
    {
        $contenu = new ContenuModel();
        $projets = new ProjetModel();
        $referentiel = new ReferentielModel();
        $programme = trim((string) ($_GET['programme'] ?? $_GET['filtre_prog'] ?? ''));

        $context = $this->buildPublicContext();
        $context['diapositives'] = $contenu->getDiapositivesActives();
        $context['actualites'] = $contenu->getActualitesPubliees((int) ($context['parametres']['limite_actualites'] ?? 3));
        $context['appels'] = $referentiel->getAppels(false, $programme !== '' ? $programme : null);
        $context['chiffres'] = $referentiel->getChiffresClesNationaux();
        $context['filtres'] = [
            'filtre_prog' => $programme,
            'portee' => trim((string) ($_GET['portee'] ?? '')),
            'nature' => trim((string) ($_GET['nature'] ?? '')),
        ];
        $context['membres'] = $projets->listerMembresEquipesPublics($context['filtres']);
        $context['partenaires'] = (new PartenaireModel())->vitrine();

        (new AccueilView($context))->render();
    }
}
