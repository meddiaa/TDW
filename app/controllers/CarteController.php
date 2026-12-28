<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class CarteController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['ministere', 'admin']);
        $model = new PartenaireModel();
        $pays = array_column($model->paysCarte(), null, 'iso');
        // Palestine reste disponible dans le sélecteur même sans partenaire enregistré.
        if (!isset($pays['PSE'])) {
            $pays['PSE'] = [
                'iso' => 'PSE', 'nom' => 'Palestine', 'latitude' => 31.9522, 'longitude' => 35.2332,
                'continent' => 'AS', 'zone' => 'Asie', 'partenaires' => 0, 'projets' => 0,
            ];
        }
        $continents = array_column($pays, 'zone', 'continent');
        asort($continents);
        $iso = $_GET['pays'] ?? '';
        $zone = $_GET['continent'] ?? '';
        $countrySearch = trim((string) ($_GET['q'] ?? ''));
        if ($iso === '' && $countrySearch !== '') {
            foreach ($pays as $country) {
                if (mb_stripos((string) $country['nom'], $countrySearch, 0, 'UTF-8') !== false) {
                    $iso = (string) $country['iso'];
                    break;
                }
            }
        }
        $id = filter_var($_GET['partenaire'] ?? 0, FILTER_VALIDATE_INT);
        if (!is_string($iso) || ($iso !== '' && !isset($pays[$iso]))
            || !is_string($zone) || ($zone !== '' && !isset($continents[$zone]))
            || ($iso !== '' && $zone !== '' && $pays[$iso]['continent'] !== $zone)
            || $id === false || $id < 0) {
            $this->selectionInvalide();
        }
        $filtres = null;
        if ($id && is_array($_GET['reseau'] ?? null)) {
            $filtres = array_filter($_GET['reseau'], 'is_string');
            unset($filtres['c'], $filtres['a']);
        }
        $partenaires = [];
        $projets = [];
        if ($iso !== '') {
            $zone = $pays[$iso]['continent'];
            foreach ($model->collaborations($iso, $filtres ?? []) as $row) {
                $cle = (int) $row['id_partenaire'];
                $partenaires[$cle] = $row;
                if ($row['id_projet'] && (!$id || $id === $cle)) {
                    $projets[$row['id_projet']] = $row;
                }
            }
        }
        if ($id && !isset($partenaires[$id])) {
            $this->selectionInvalide();
        }
        $context = $this->buildPublicContext();
        $context['rubrique'] = 'carte';
        $context['paysCarte'] = $pays;
        $context['carteRecherche'] = $countrySearch;
        if ($filtres !== null) {
            $context['filtresReseau'] = $filtres;
            $context['retourReseau'] = View::url('consultation', 'index', $filtres) . '#reseau';
        }
        (new CarteView())->render($context, $continents, $zone, $iso, $partenaires, $projets, $id);
    }

    private function selectionInvalide(): never
    {
        Session::flash('error', 'Sélection indisponible. Choisissez un pays dans la liste.');
        $this->redirect(View::url('carte'));
    }
}
