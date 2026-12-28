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
        $context['appels'] = $referentiel->getAppels(false, $section === 'mobilite' ? 'ERASMUS-ECM' : ($programme ?: null));
        $context['membres'] = (new ProjetModel())->listerMembresEquipesPublics([]);
        (new AccueilView($context))->section($section);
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
