<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AdminController extends Controller
{
    public function audit(): void
    {
        $this->journal();
    }

    public function journal(): void
    {
        $this->requireRole('admin');
        (new AuditView())->render($this->buildPublicContext(), (new AuditModel())->latest());
    }

    public function messages(): void
    {
        $this->requireRole('admin');
        $model = new ContactModel();
        if ($this->isPost()) {
            $this->requireCsrf();
            $id = filter_var($_POST['id_message'] ?? 0, FILTER_VALIDATE_INT);
            $lu = ($_POST['lu'] ?? '1') === '1';
            if ($id && $id > 0) {
                $model->marquerLu($id, $lu);
                Session::flash('success', 'État du message mis à jour.');
            }
            $this->redirect(View::url('admin', 'messages'));
        }
        (new MessageView())->render($this->buildPublicContext(), $model->lister());
    }

    public function index(): void
    {
        $this->requireRole('admin');
        $context = $this->buildPublicContext();
        if ($this->isPost()) {
            $this->requireCsrf();
            try {
                $p = [
                    'titre_appels' => Saisie::texte('titre_appels', 80),
                    'titre_equipes' => Saisie::texte('titre_equipes', 80),
                    'titre_actualites' => Saisie::texte('titre_actualites', 80),
                    'bouton_depot' => Saisie::texte('bouton_depot', 50),
                    'titre_site' => Saisie::texte('titre_site', 180),
                    'nom_court' => Saisie::texte('nom_court', 32),
                    'sous_titre_site' => Saisie::texte('sous_titre_site', 255),
                    'description_site' => Saisie::texte('description_site', 2000),
                    'texte_pied' => Saisie::texte('texte_pied', 500),
                    'email_contact' => Saisie::email('email_contact'),
                    'telephone_contact' => Saisie::texte('telephone_contact', 50),
                    'delai_retour_jours' => Saisie::entier('delai_retour_jours', 1, 365),
                    'limite_actualites' => Saisie::entier('limite_actualites', 1, 20),
                ];
                $langueDefaut = strtolower(Saisie::texte('langue_defaut', 5));
                if (!in_array($langueDefaut, ['fr', 'en'], true)) {
                    throw new InvalidArgumentException('Langue par défaut non prise en charge.');
                }
                $p['langue_defaut'] = $langueDefaut;
                foreach (ContenuModel::LIBELLES as $cle => $libelle) {
                    $p[$cle] = Saisie::texte($cle, 100);
                }
                foreach (['couleur_principale', 'couleur_action'] as $cle) {
                    $p[$cle] = $this->couleur(Saisie::texte($cle, 7));
                }
                foreach (['logo_site','poster_video_accueil','video_accueil'] as $cle) {
                    $media = Upload::media($cle, $cle === 'video_accueil');
                    if ($media) $p[$cle] = $media;
                }
                if (isset($_POST['retirer_logo'])) $p['logo_site'] = '';
                (new AdminModel())->parametres($p);
                $this->journalAudit('parametres_site', 'Mise à jour de l’accueil et des paramètres du site.', 'parametre_site', null);
                Session::flash('success', 'Paramètres enregistrés.');
                $this->redirect(View::url('admin'));
            } catch (PDOException $e) {
                Session::flash('error', 'Enregistrement impossible.');
            } catch (InvalidArgumentException|RuntimeException $e) {
                Session::flash('error', $e->getMessage());
            }
        }
        (new AdminView())->site($context);
    }

    private function couleur(string $hex): string
    {
        if (!preg_match('/^#[0-9a-f]{6}$/iD', $hex)) throw new InvalidArgumentException('Couleur incorrecte.');
        $lumiere = 0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $poids) {
            $c = hexdec(substr($hex, 1 + 2 * $i, 2)) / 255;
            $lumiere += $poids * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
        }
        if (1.05 / ($lumiere + 0.05) < 4.5) {
            throw new InvalidArgumentException('Choisissez une couleur plus sombre pour garder le texte blanc lisible.');
        }
        return $hex;
    }

    public function gestion(): void
    {
        $this->requireRole('admin');
        $table = $_GET['section'] ?? 'domaine_email';
        $id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
        if (!is_string($table) || !isset(AdminModel::SECTIONS[$table]) || $id === false || $id < 0) {
            $this->redirect(View::url('admin', 'gestion'));
        }
        $model = new AdminModel();
        $rows = $model->lignes($table);
        $url = View::url('admin', 'gestion', ['section' => $table]);
        if ($id && !isset($rows[$id])) $this->redirect($url);
        $options = $model->choix($table, $id);
        if ($this->isPost() && isset($_POST['basculer_etat']) && in_array('archived_at', AdminModel::SECTIONS[$table][2], true)) {
            $this->requireCsrf();
            $cible = filter_var($_POST['id_cible'] ?? 0, FILTER_VALIDATE_INT);
            $archiver = ($_POST['basculer_etat'] === 'archiver');
            if ($cible && isset($rows[$cible])) {
                $model->basculerArchivage($table, $cible, $archiver);
                $this->journalAudit($archiver ? 'archivage_referentiel' : 'restauration_referentiel', ($archiver ? 'Archivage' : 'Restauration') . ' d’une entrée administrative.', $table, $cible);
                $this->journalAudit($archiver ? 'archivage_referentiel' : 'restauration_referentiel', ($archiver ? 'Retrait' : 'Restauration') . ' dans ' . $table . '.', $table, $cible);
                Session::flash('success', $archiver ? 'Partenaire retiré de la vitrine publique.' : 'Partenaire restauré dans la vitrine publique.');
            }
            $this->redirect($url);
        }
        if ($this->isPost()) {
            $this->requireCsrf();
            try {
                $data = $this->valider($table, $id, $rows, $options);
                $model->enregistrer($table, $id, $data);
                $this->journalAudit($id ? 'modification_referentiel' : 'creation_referentiel', ($id ? 'Modification' : 'Ajout') . ' dans ' . $table . '.', $table, $id ?: null);
                Session::flash('success', 'Enregistrement effectué.');
                $this->redirect($url);
            } catch (PDOException $e) {
                Session::flash('error', 'Enregistrement impossible. Vérifiez les doublons et les références.');
            } catch (InvalidArgumentException|RuntimeException $e) {
                Session::flash('error', $e->getMessage());
            }
        }
        (new AdminView())->gestion($this->buildPublicContext(), $table, $rows, $options, isset($_GET['id']) ? $id : null);
    }

    private function valider(string $table, int $id, array $rows, array $options): array
    {
        $ancien = $rows[$id] ?? [];
        $data = [];
        foreach (AdminModel::SECTIONS[$table][2] as $cle) {
            if (in_array($cle, ['chemin_image','logo'], true)) continue;
            if (isset($options[$cle])) {
                $valeur = Saisie::texte($cle, 40, false);
                if (!isset($options[$cle][$valeur])) throw new InvalidArgumentException('Choix non valide.');
                $data[$cle] = $valeur === '' ? null : $valeur;
            } elseif ($cle === 'ordre') {
                $data[$cle] = Saisie::entier($cle, 1, 255);
            } elseif ($cle === 'annee') {
                $data[$cle] = Saisie::entier($cle, 1900, 2200);
            } elseif (str_starts_with($cle, 'date_')) {
                $date = Saisie::texte($cle, 10);
                $v = (new Validator())->dateIso($cle, $date, 'Date');
                if (!$v->isValid()) throw new InvalidArgumentException('Date non valide.');
                $data[$cle] = $date;
            } elseif (in_array($cle, ['latitude','longitude'], true)) {
                $limite = $cle === 'latitude' ? 90 : 180;
                $nombre = filter_var(Saisie::texte($cle, 15), FILTER_VALIDATE_FLOAT);
                if ($nombre === false || !is_finite($nombre) || abs($nombre) > $limite) {
                    throw new InvalidArgumentException('Coordonnées hors limites.');
                }
                $data[$cle] = $nombre;
            } else {
                $max = match ($cle) {
                    'contenu', 'description' => in_array($table, ['actualite','page_publique','programme_financement','appel_projet'], true) ? 12000 : 255,
                    'resume' => 300, 'domaine' => 120, 'code' => 50, 'sigle' => 30, 'type_etab', 'type_partenaire' => 60,
                    'ville' => 100, 'etablissement_associe' => 180,
                    'titre' => $table === 'menu_navigation' ? 80 : ($table === 'diapositive' ? 160 : 200),
                    'libelle' => in_array($table, ['nature_projet','portee_projet'], true) ? 80 : 120,
                    'nom' => in_array($table, ['etablissement','partenaire'], true) ? 180 : ($table === 'programme_financement' ? 150 : 80),
                    'organisme' => 150, 'intitule' => 200, default => 255
                };
                $value = Saisie::texte($cle, $max, !in_array($cle, ['description','lien_cible','sous_titre','etablissement_associe'], true));
                if ($cle === 'site_web' && $value !== ''
                    && (!preg_match('~^https?://~i', $value) || !filter_var($value, FILTER_VALIDATE_URL))) {
                    throw new InvalidArgumentException('Saisissez une adresse web complète (ex. https://www.partenaire.org).');
                }
                if (in_array($cle, ['url','lien_cible'], true) && $value !== ''
                    && !preg_match('~^(?:index[.]php(?:[?#][a-zA-Z0-9_&=%#.?-]*)?|#[a-zA-Z0-9_-]+)$~D', $value)
                    && !(str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL))) {
                    throw new InvalidArgumentException('Utilisez un lien index.php, une ancre ou une adresse HTTPS.');
                }
                if ($cle === 'domaine') {
                    $value = strtolower($value);
                    if (!str_contains($value, '.') || !filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                        throw new InvalidArgumentException('Saisissez un domaine, par exemple esi.dz.');
                    }
                }
                if (str_starts_with($cle, 'code_iso')) {
                    $value = strtoupper($value);
                    if (!ctype_upper($value) || strlen($value) !== (int) substr($cle, -1)) {
                        throw new InvalidArgumentException('Code ISO incorrect.');
                    }
                }
                $data[$cle] = $value;
            }
        }
        if ($table === 'appel_projet' && $data['date_ouverture'] > $data['date_cloture']) {
            throw new InvalidArgumentException('La clôture doit suivre l’ouverture.');
        }
        if ($table === 'menu_navigation' && $id && $data['id_parent'] && in_array($id, array_column($rows, 'id_parent'))) {
            throw new InvalidArgumentException('Déplacez les sous-menus avant de changer le niveau de ce menu.');
        }
        if ($table === 'diapositive' && !empty($ancien['actif']) && !$data['actif']
            && array_sum(array_column($rows, 'actif')) <= 4) {
            throw new InvalidArgumentException('Gardez quatre diapositives actives. Ajoutez d’abord la nouvelle image.');
        }
        if (isset($data['archived_at'])) {
            $data['archived_at'] = $data['archived_at'] ? ($ancien['archived_at'] ?? date('Y-m-d H:i:s')) : null;
        }
        if (in_array($table, ['actualite','page_publique','diapositive','etablissement','partenaire'], true)) {
            $champ = $table === 'etablissement' ? 'logo' : 'chemin_image';
            if ($table === 'partenaire') $champ = 'logo';
            $data[$champ] = Upload::media($champ) ?? $ancien[$champ] ?? '';
            if (!$data[$champ] && $table === 'diapositive') throw new InvalidArgumentException('Image requise.');
            if (!$data[$champ] && $table === 'partenaire') throw new InvalidArgumentException('Le logo du partenaire est requis.');
        }
        return $data;
    }
}
