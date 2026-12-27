<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class ConsultationController extends Controller
{
    public function index(): void
    {
        $this->requireRole(['ministere', 'admin']);
        $filters = $this->filtersFromRequest();
        $context = $this->buildPublicContext();
        $context['filters'] = $filters;
        $context['projets'] = $this->projets($filters);
        $context['portees'] = (new ReferentielModel())->getPorteesActives();
        $context['natures'] = (new ReferentielModel())->getNaturesActives();
        $referentiel = new ReferentielModel();
        $context['etablissements'] = $referentiel->getEtablissementsActifs();
        $context['regions'] = $referentiel->getRegionsActives();
        $context['pays'] = $referentiel->getPaysActifs();
        $context['programmes'] = $referentiel->getProgrammesActifs();
        $reseau = (new PartenaireModel())->lister($filters);
        $context['partenaire_stats'] = $reseau['stats'];
        $context['partenaires'] = $reseau['lignes'];
        (new ConsultationView($context))->render();
    }

    public function csv(): void
    {
        $this->requireRole(['ministere', 'admin']);
        $rows = $this->projets($this->filtersFromRequest());
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="projets-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'wb');
        fwrite($out, chr(239) . chr(187) . chr(191));
        fputcsv($out, ['Code','Projet','Établissement','Région','Porteur','Programme','Statut','Soumission'], ';', '"', '');
        foreach ($rows as $p) {
            $ligne = [];
            foreach (['code_interne','titre','etablissement_sigle','region_nom','porteur_nom','programme_nom','statut_libelle','date_soumission'] as $champ) {
                $v = (string) $p[$champ];
                // Empêcher le tableur de traiter un intitulé comme une formule.
                $ligne[] = preg_match('/^\s*[=+@-]/u', $v) ? "'" . $v : $v;
            }
            fputcsv($out, $ligne, ';', '"', '');
        }
        fclose($out);
    }

    public function ajax(): never
    {
        $this->requireRole(['ministere', 'admin']);
        $filters = $this->filtersFromRequest();
        $rows = $this->projets($filters);
        $html = (new ConsultationView(['projets' => $rows, 'filters' => $filters]))->renderTableOnly();
        $this->jsonResponse(true, ['html' => $html, 'count' => count($rows)]);
    }

    public function ajouterPartenaire(): never
    {
        $this->requireRole('porteur');
        $this->requireCsrf();
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        $nom = Validator::cleanString($_POST['nom'] ?? '');
        $idPays = (int) filter_var($_POST['id_pays'] ?? '', FILTER_VALIDATE_INT);
        $ville = Validator::cleanString($_POST['ville'] ?? '');
        $role = Validator::cleanString($_POST['role_partenaire'] ?? 'Partenaire scientifique');
        $associe = Validator::cleanString($_POST['etablissement_associe'] ?? '');
        $validator = (new Validator())->partenaire($nom, $ville, $associe)->maxLength('role_partenaire', $role, 80, 'Rôle');
        if (!in_array($idPays, array_column((new ReferentielModel())->getPaysActifs(), 'id_pays'), true)) { $validator->addError('pays', 'Sélectionnez un pays.'); }
        if (!$validator->isValid() || !(new ProjetModel())->ajouterPartenaireAuProjet($idProjet, Auth::id() ?? 0, $nom, $idPays, $ville, $role, $associe)) {
            Session::flash('error', $validator->firstError() ?: 'Le partenaire ne peut pas être ajouté à ce projet.');
        } else {
            Session::flash('success', 'Partenaire associé au dossier.');
        }
        $this->redirect(View::url('projet', 'detail', ['id' => $idProjet]));
    }

    private function filtersFromRequest(): array
    {
        $filtres = [
            'q' => Validator::cleanString($_GET['q'] ?? ''),
            'portee' => Validator::cleanString($_GET['portee'] ?? ''),
            'nature' => Validator::cleanString($_GET['nature'] ?? ''),
            'statut' => Validator::cleanString($_GET['statut'] ?? ''),
            'annee' => Validator::cleanString($_GET['annee'] ?? ''),
            'region' => Validator::cleanString($_GET['region'] ?? ''),
            'etablissement' => Validator::cleanString($_GET['etablissement'] ?? ''),
            'outcome' => Validator::cleanString($_GET['outcome'] ?? ''),
            'inclure_clos' => !empty($_GET['inclure_clos']),
            'partenaire_programme' => Validator::cleanString($_GET['partenaire_programme'] ?? ''),
            'partenaire_etablissement' => Validator::cleanString($_GET['partenaire_etablissement'] ?? ''),
            'partenaire_annee' => Validator::cleanString($_GET['partenaire_annee'] ?? ''),
            'partenaire_pays' => Validator::cleanString($_GET['partenaire_pays'] ?? ''),
            'partenaire_q' => Validator::cleanString($_GET['partenaire_q'] ?? ''),
            'partenaire_continent' => Validator::cleanString($_GET['partenaire_continent'] ?? ''),
        ];
        $validator = new Validator();
        foreach (['', 'partenaire_'] as $prefixe) {
            $du = Validator::cleanString($_GET[$prefixe . 'du'] ?? '');
            $au = Validator::cleanString($_GET[$prefixe . 'au'] ?? '');
            $validator->dateIso('du', $du, 'Début')->dateIso('au', $au, 'Fin');
            if ($du !== '' && $au !== '' && $du > $au) {
                $validator->addError('periode', 'La fin de la période doit suivre sa date de début.');
            }
            $annee = $filtres[$prefixe . 'annee'];
            if ($annee !== '' && !preg_match('/^[0-9]{4}$/D', $annee)) {
                $validator->addError('annee', 'Indiquez une année sur quatre chiffres.');
            }
            $filtres[$prefixe . 'du'] = $du;
            $filtres[$prefixe . 'au'] = $au;
        }
        if (!$validator->isValid()) {
            if ($this->isAjax()) $this->jsonResponse(false, null, $validator->firstError(), 400);
            Session::flash('error', $validator->firstError());
            $this->redirect(View::url('consultation'));
        }
        return $filtres;
    }

    private function projets(array $f): array
    {
        $model = new ConsultationModel();
        return $model->rechercher($f);
    }
}
