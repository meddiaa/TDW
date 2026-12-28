<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class StatistiqueController extends Controller
{
    public function index(): void
    {
        $this->afficher(false);
    }

    public function ajax(): void
    {
        $this->afficher(true);
    }

    private function afficher(bool $ajax): void
    {
        $this->requireRole(['ministere', 'admin']);
        $model = new StatistiqueModel();
        $options = $model->options();
        $filtres = [];
        $vue = $_GET['vue'] ?? 'suivi';
        $valide = in_array($vue, ['suivi', 'comparaison', 'analyse', 'qualite'], true);
        foreach ($options as $cle => $liste) {
            $valeur = $_GET[$cle] ?? '';
            if (!is_string($valeur) || ($valeur !== '' && !isset($liste[$valeur]))) {
                $valide = false;
            }
            $filtres[$cle] = $valeur;
        }
        if (!$valide) {
            $message = 'Sélection invalide. Réinitialisez les filtres.';
            if ($ajax) {
                $this->jsonResponse(false, null, $message, 400);
            }
            Session::flash('error', $message);
            $this->redirect(View::url('statistique'));
        }

        $data = $model->bilan($filtres, $vue);
        $page = new StatistiqueView($vue, $filtres, $options);
        if ($ajax) {
            $this->jsonResponse(true, ['html' => $page->resultats($data), 'options' => $page->optionsFiltres(), 'total' => (int) $data['totaux']['total']]);
        }
        $page->render($this->buildPublicContext(), $data);
    }
}
