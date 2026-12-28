<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class ProjetView extends View
{
    private array $context;
    public function __construct(array $context) { $this->context = $context; }

    public function render(): void
    {
        $p = $this->context['projet'];
        $status = '<span class="' . self::e(FormatHelper::badgeClass($p['couleur_badge'])) . '">' . self::e($p['statut_libelle']) . '</span>';
        $national = isset($this->context['retour']);
        $liste = $this->context['liste'] ?? '';
        $this->context['rubrique'] = $national ? 'consultation' : ($liste === 'archives' ? 'archives' : 'dossiers');
        $backUrl = self::e($national ? self::url('consultation', 'index', $this->context['retour']) . '#consultation-table' : self::url('espace', 'index', ['liste' => $liste]));
        $backLabel = $national ? 'Retour aux résultats' : ($liste === 'archives' ? 'Retour aux archives' : 'Retour aux dossiers');
        if ($this->context['notifications']) {
            $this->context['rubrique'] = 'notifications';
            $backUrl = self::e(self::url('espace', 'notifications'));
            $backLabel = 'Retour aux notifications';
        }
        if (isset($this->context['carte'])) {
            $this->context['rubrique'] = 'carte';
            $backUrl = self::e(self::url('carte', 'index', $this->context['carte']));
            $backLabel = isset($this->context['carte']['partenaire']) ? 'Retour au partenaire' : 'Retour à la carte';
        }
        $body = '<section class="container tdw-section tdw-project-detail">'
            . '<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">'
            . '<a class="btn btn-sm tdw-btn-outline" href="' . $backUrl . '">' . $backLabel . '</a>'
            . '<button class="btn btn-sm tdw-btn-outline" data-imprimer>Imprimer la fiche</button></div>'
            . '<div class="tdw-heading"><div>'
            . '<h1 class="h2 mb-1">' . self::e($p['titre']) . '</h1>'
            . '<p class="text-muted mb-0">' . self::e($p['code_interne']) . ' · ' . self::e($p['etablissement_sigle']) . '</p></div><div>' . $status . '</div></div>';
        $echeance = $this->context['echeance'];
        if ($echeance) {
            $jours = (int) (new DateTimeImmutable('today'))->diff($echeance)->format('%r%a');
            $texte = $jours < 0 ? 'Délai dépassé. Relais du gestionnaire depuis la fin du '
                : ($jours <= 7 ? 'Échéance proche. Retour à saisir avant la fin du ' : 'Retour à saisir avant la fin du ');
            $body .= '<p class="' . ($jours <= 7 ? 'tdw-confidential-banner' : 'text-muted') . '">'
                . $texte . $echeance->format('d/m/Y') . '.</p>';
        }
        $body .= '<div class="row g-4">'
            . '<div class="col-lg-8">'
            . '<div class="tdw-panel p-4">'
            . '<h2 class="h5">Classification et calendrier</h2><p>' . self::e($p['resume']) . '</p><dl class="row mb-0">'
            . '<dt class="col-sm-4">Portée</dt><dd class="col-sm-8">' . self::e($p['portee_libelle']) . '</dd>'
            . '<dt class="col-sm-4">Nature</dt><dd class="col-sm-8">' . self::e($p['nature_libelle']) . '</dd>'
            . '<dt class="col-sm-4">Programme</dt><dd class="col-sm-8">' . self::e($p['programme_nom']) . '</dd>'
            . '<dt class="col-sm-4">Appel</dt><dd class="col-sm-8">' . self::e($p['appel_intitule']) . '</dd>'
            . '<dt class="col-sm-4">Budget estimé</dt><dd class="col-sm-8">'
            . ($p['budget_estime'] === null ? 'Non renseigné' : self::e(number_format((float) $p['budget_estime'], 2, ',', ' ') . ' ' . $p['devise'])) . '</dd>'
            . '<dt class="col-sm-4">Début du projet</dt><dd class="col-sm-8">' . self::e(FormatHelper::dateFr($p['date_debut'])) . '</dd>'
            . '<dt class="col-sm-4">Fin du projet</dt><dd class="col-sm-8">' . self::e(FormatHelper::dateFr($p['date_fin'])) . '</dd>'
            . '<dt class="col-sm-4">Déclaration</dt><dd class="col-sm-8">' . self::e(FormatHelper::dateFr($p['date_intention'])) . '</dd>'
            . '<dt class="col-sm-4">Soumission</dt><dd class="col-sm-8">' . self::e(FormatHelper::dateFr($p['date_soumission'])) . '</dd>'
            . '<dt class="col-sm-4">Décision attendue</dt><dd class="col-sm-8">' . self::e(FormatHelper::dateFr($p['date_decision_attendue'])) . '</dd></dl></div>' . $this->editForm();
        foreach ($this->context['besoins'] as $besoin) {
            $body .= '<section class="tdw-panel p-4 mt-4"><h2 class="h5">Accompagnement demandé</h2><strong>'
                . self::e($besoin['libelle']) . '</strong> · Priorité ' . self::e($besoin['priorite'])
                . '<p class="mb-0">' . self::e($besoin['description']) . '</p></section>';
        }
        if ($this->editable()) {
            $body .= '<details class="tdw-panel p-4 mt-4" id="accompagnement"><summary>Demander un accompagnement</summary>'
                . '<form method="post" class="row g-3" action="' . self::e(self::url('projet', 'accompagnement')) . '">'
                . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $p['id_projet'] . '">'
                . ProjetFormView::accompagnement($this->context['types_besoins'], true)
                . '<div><button class="btn tdw-btn-primary">Enregistrer la demande</button></div></form></details>';
        }
        $body .= $this->documents() . $this->history();
        $body .= $this->feedbackList();
        $body .= '</div><div class="col-lg-4">' . $this->actions() . $this->members() . $this->partners()
            . '<figure class="fiche-qr" hidden><canvas data-fiche="' . self::e(self::url('projet', 'detail', ['id' => $p['id_projet']]))
            . '"></canvas><figcaption>Ouvrir cette fiche avec un compte autorisé</figcaption></figure></div></div></section>';
        (new EspaceLayoutView($this->context))->render('Fiche projet', $body);
    }

    private function history(): string
    {
        $html = '<div class="tdw-panel p-4 mt-4"><h2 class="h5">Historique du cycle de vie</h2><ol class="tdw-timeline">';
        foreach ($this->context['historique'] ?? [] as $row) {
            $from = $row['ancien_libelle'] ? self::e($row['ancien_libelle']) . ' → ' : '';
            $html .= '<li><strong>' . $from . self::e($row['nouveau_libelle']) . '</strong><span>' . self::e(FormatHelper::dateTimeFr($row['created_at'])) . ' · ' . self::e($row['auteur_nom']) . '</span><p>' . self::e($row['commentaire']) . '</p></li>';
        }
        $html .= '</ol>';
        $types = ['abandon' => 'Abandon', 'non_soumission' => 'Non-soumission', 'refus' => 'Refus'];
        foreach ($this->context['motifs'] as $motif) {
            $html .= '<p><strong>' . self::e($types[$motif['type_echec']]) . '</strong> · ' . self::e($motif['libelle']) . '</p>';
        }
        return $html . '</div>';
    }

    private function feedbackList(): string
    {
        $html = '<div class="tdw-panel p-4 mt-4"><h2 class="h5">Retours externes</h2>';
        foreach ($this->context['retours'] ?? [] as $row) {
            $html .= '<article class="tdw-feedback-item"><strong>' . self::e($row['organisme_externe']) . '</strong><span>' . self::e($row['decision']) . ' · ' . self::e(FormatHelper::dateFr($row['date_retour'])) . '</span>';
            if ($row['motif_refus']) { $html .= '<p><b>Motif</b> ' . self::e($row['motif_refus']) . '</p>'; }
            if ($row['commentaires_evaluateurs']) { $html .= '<p><b>Commentaires</b> ' . self::e($row['commentaires_evaluateurs']) . '</p>'; }
            if ($row['recommandations']) { $html .= '<p><b>Recommandations</b> ' . self::e($row['recommandations']) . '</p>'; }
            $html .= '</article>';
        }
        return $html . ($this->context['peut_retour'] ? $this->feedbackForm() : (empty($this->context['retours']) ? '<p>Aucun retour enregistré.</p>' : '')) . '</div>';
    }

    private function editable(): bool
    {
        return Auth::hasRole('porteur') && ProjetModel::modifiable($this->context['projet'], Auth::id());
    }

    private function documents(): string
    {
        if (!$this->context['documents'] && !$this->editable()) return '';
        $html = '<section id="pieces" class="tdw-panel p-4 mt-4"><h2 class="h5">Pièces jointes</h2>';
        foreach ($this->context['documents'] as $doc) {
            $url = self::url('projet', 'telecharger', ['id' => $doc['id_document']]);
            $html .= '<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center border-bottom py-2">'
                . '<span>' . self::e($doc['nom_original']) . ' · ' . ceil($doc['taille_octets'] / 1024) . ' Ko</span>'
                . '<a class="btn btn-sm tdw-btn-outline" href="' . self::e($url)
                . '" aria-label="Télécharger ' . self::e($doc['nom_original']) . '">Télécharger</a></div>';
        }
        if ($this->editable()) {
            $html .= '<form class="mt-3" method="post" enctype="multipart/form-data" action="' . self::e(self::url('projet', 'joindre')) . '">'
                . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $this->context['projet']['id_projet'] . '">'
                . '<label>PDF, Word, texte ou image JPG/PNG, 5 Mo maximum<input name="document" type="file" required class="form-control my-2" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png"></label> '
                . '<button class="btn btn-sm tdw-btn-outline">Ajouter la pièce</button></form>';
        }
        return $html . '</section>';
    }

    private function causes(bool $refus): string
    {
        $html = '<label class="form-label w-100">Cause principale<select name="id_cause" class="form-select"'
            . ($refus ? '' : ' required') . '><option value="">Choisir une cause</option>';
        foreach ($this->context[$refus ? 'causes_refus' : 'causes'] as $cause) {
            $html .= '<option value="' . (int) $cause['id_cause'] . '">' . self::e($cause['libelle']) . '</option>';
        }
        return $html . '</select></label>';
    }

    private function abandon(int $id): string
    {
        return '<details class="my-3"><summary>Abandon ou non-soumission</summary><form method="post" action="'
            . self::e(self::url('projet', 'transitionner')) . '">' . Csrf::field()
            . '<input type="hidden" name="id_projet" value="' . $id . '"><input type="hidden" name="nouveau_statut" value="abandonne">'
            . '<label class="form-label w-100">Issue<select class="form-select" name="type_echec">'
            . '<option value="abandon">Abandon</option><option value="non_soumission">Non-soumission</option></select></label>'
            . $this->causes(false) . '<label class="form-label w-100">Explication<textarea class="form-control" name="commentaire" required></textarea></label>'
            . '<button class="btn btn-sm btn-outline-danger" data-confirm="Clôturer définitivement ce dossier sans dépôt ?">Clôturer le dossier</button></form></details>';
    }

    private function feedbackForm(): string
    {
        return '<form action="' . self::e(self::url('projet', 'retour')) . '" method="post" class="row g-3 mt-2">' . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $this->context['projet']['id_projet'] . '">'
            . '<div class="col-12">'
            . '<label class="form-label" for="decision">Décision</label>'
            . '<select class="form-select"  id="decision" name="decision" required>'
            . '<option value="acceptation">Acceptation</option>'
            . '<option value="revision">Demande de révision</option>'
            . '<option value="refus">Refus</option></select></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="organisme_externe">Organisme externe</label>'
            . '<input class="form-control"  id="organisme_externe" name="organisme_externe" required></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="date_retour">Date du retour</label>'
            . '<input class="form-control" type="date"  id="date_retour" name="date_retour" value="' . date('Y-m-d') . '" required></div>'
            . '<div class="col-12">'
            . $this->causes(true)
            . '<label class="form-label" for="motif_refus">Motif du refus</label>'
            . '<textarea class="form-control"  id="motif_refus" name="motif_refus" rows="2"></textarea></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="commentaires_evaluateurs">Commentaires des évaluateurs</label>'
            . '<textarea class="form-control"  id="commentaires_evaluateurs" name="commentaires_evaluateurs" rows="3"></textarea></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="recommandations">Recommandations</label>'
            . '<textarea class="form-control"  id="recommandations" name="recommandations" rows="2"></textarea></div>'
            . '<div class="col-12">'
            . '<button class="btn tdw-btn-primary" type="submit" data-confirm="Enregistrer définitivement ce retour externe ?">Enregistrer le retour</button></div></form>';
    }

    private function actions(): string
    {
        $p = $this->context['projet'];
        if (Auth::hasRole(['gestionnaire', 'admin']) && $p['est_confidentiel']
            && !$p['officiellement_assigne'] && !$p['archived_at'] && !$p['date_soumission']) {
            return '<section class="tdw-panel p-4"><h2 class="h5">Idée confidentielle</h2>'
                . '<p>Après assignation, ' . self::e($p['porteur_nom']) . ' pourra compléter le dossier.</p>'
                . '<form method="post" action="' . self::e(self::url('projet', 'assigner')) . '">' . Csrf::field()
                . '<input type="hidden" name="id_projet" value="' . (int) $p['id_projet'] . '">'
                . '<button class="btn tdw-btn-primary" data-confirm="Assigner officiellement ce dossier confidentiel au porteur ?">Assigner au porteur</button></form></section>';
        }
        $html = '<div class="tdw-panel p-4"><h2 class="h5">Actions du porteur</h2>';
        if (Auth::hasRole('porteur') && (int) $p['id_porteur'] === (int) Auth::id()) {
            $next = ['intention' => ['brouillon'], 'brouillon' => ['preparation'], 'preparation' => ['soumis'], 'soumis' => ['evaluation'], 'revision_demandee' => ['preparation']][$p['statut_code']] ?? [];
            if (!$this->editable() && $p['statut_code'] !== 'soumis') {
                $next = [];
                if ($p['archived_at']) {
                    $html .= '<p>Dossier archivé.</p>';
                } elseif ($p['est_confidentiel'] && !$p['officiellement_assigne']) {
                    $html .= '<p>Idée confidentielle en attente d’assignation.</p>';
                } else {
                    return '';
                }
            }
            foreach ($next as $code) { $label = ['brouillon' => 'Passer en brouillon', 'preparation' => 'Passer en préparation', 'soumis' => 'Soumettre', 'evaluation' => 'Déclarer la mise en évaluation', 'revision_demandee' => 'Reprendre en préparation'][$code]; $html .= '<form action="' . self::e(self::url('projet', 'transitionner')) . '" method="post" class="mb-2">' . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $p['id_projet'] . '">'
            . '<input type="hidden" name="nouveau_statut" value="' . self::e($code) . '">'
            . '<input class="form-control form-control-sm mb-2" name="commentaire" aria-label="Commentaire de transition" placeholder="Commentaire de transition" required>'
            . '<button class="btn btn-sm tdw-btn-primary w-100"' . ($code === 'soumis' ? ' data-confirm="Confirmer la soumission ? Les champs seront verrouillés."' : ($code === 'evaluation' ? ' data-confirm="Déclarer la mise en évaluation externe ?"' : '')) . '>' . $label . '</button></form>'; }
            if (!$p['date_soumission'] && in_array($p['statut_code'], ['intention', 'brouillon', 'preparation'], true)) {
                if ($this->editable()) $html .= $this->abandon((int) $p['id_projet']);
                $operation = $p['archived_at'] ? 'restaurer' : 'archiver';
                $label = $p['archived_at'] ? 'Restaurer ce dossier' : 'Archiver ce dossier';
                $html .= '<form action="' . self::e(self::url('projet', 'archiver')) . '" method="post">' . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $p['id_projet'] . '">'
            . '<input type="hidden" name="operation" value="' . $operation . '">'
            . '<button class="btn btn-sm btn-outline-secondary w-100" data-confirm="' . ($p['archived_at'] ? 'Restaurer ce dossier dans vos projets actifs ?' : 'Archiver ce dossier ? Il restera restaurable depuis vos archives.') . '">' . $label . '</button></form>';
            }
        } else { return ''; }
        return $html . '</div>';
    }

    private function editForm(): string
    {
        $p = $this->context['projet'];
        if (!$this->editable()) {
            return '';
        }
        $portees = ProjetFormView::options($this->context['portees'] ?? [], 'id_portee', 'libelle', $p['id_portee']);
        $natures = ProjetFormView::options($this->context['natures'] ?? [], 'id_nature', 'libelle', $p['id_nature']);
        $programmes = ProjetFormView::options($this->context['programmes'] ?? [], 'id_programme', 'nom', $p['id_programme'], 'Non rattaché');
        $appels = ProjetFormView::options($this->context['appels'] ?? [], 'id_appel', 'intitule', $p['id_appel'], 'Non rattaché');
        return '<details class="tdw-panel p-4 mt-4">'
            . '<summary>Modifier le dossier</summary>'
            . '<p class="small text-muted">Les champs sont verrouillés dès le statut « soumis ». Une révision demandée rouvre la préparation.</p>'
            . '<form action="' . self::e(self::url('projet', 'modifier')) . '" method="post" class="row g-3">' . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $p['id_projet'] . '">'
            . '<div class="col-12">'
            . '<label class="form-label" for="acronyme">Acronyme</label>'
            . '<input class="form-control mb-3" name="acronyme" id="acronyme" value="' . self::e($p['acronyme']) . '">'
            . '<label class="form-label" for="titre">Titre</label>'
            . '<input class="form-control"  id="titre" name="titre" required maxlength="240" value="' . self::e($p['titre']) . '"></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_portee">Portée</label>'
            . '<select class="form-select"  id="id_portee" name="id_portee" required>' . $portees . '</select></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_nature">Nature</label>'
            . '<select class="form-select"  id="id_nature" name="id_nature" required>' . $natures . '</select></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_programme">Programme</label>'
            . '<select class="form-select"  id="id_programme" name="id_programme">' . $programmes . '</select></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="id_appel">Appel</label>'
            . '<select class="form-select"  id="id_appel" name="id_appel">' . $appels . '</select></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="resume">Résumé</label>'
            . '<textarea class="form-control"  id="resume" name="resume" rows="4">' . self::e($p['resume']) . '</textarea></div>'
            . '<div class="col-md-4">'
            . '<label class="form-label" for="budget_estime">Budget estimé</label>'
            . '<input class="form-control"  id="budget_estime" name="budget_estime" value="' . self::e($p['budget_estime']) . '"><small id="hint-budget-nature"></small></div>'
            . '<div class="col-md-4">'
            . '<label class="form-label" for="date_decision_attendue">Décision attendue</label>'
            . '<input class="form-control" type="date"  id="date_decision_attendue" name="date_decision_attendue" value="' . self::e($p['date_decision_attendue']) . '"></div>'
            . '<div class="col-md-4">'
            . '<label class="form-label" for="devise">Devise</label>'
            . '<input class="form-control"  id="devise" name="devise" value="' . self::e($p['devise'] ?: 'DZD') . '"></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="date_debut">Début du projet</label>'
            . '<input class="form-control" type="date"  id="date_debut" name="date_debut" value="' . self::e($p['date_debut']) . '"></div>'
            . '<div class="col-md-6">'
            . '<label class="form-label" for="date_fin">Fin du projet</label>'
            . '<input class="form-control" type="date"  id="date_fin" name="date_fin" value="' . self::e($p['date_fin']) . '"></div>'
            . '<div class="col-12">'
            . '<button class="btn tdw-btn-primary" type="submit">Enregistrer les détails</button> <button type="button" data-cancel class="btn tdw-btn-outline">Annuler</button></div></form></details>';
    }

    private function formulaireEquipe(int $id): string
    {
        return '<form class="mt-2" action="' . self::e(self::url('projet', 'equipe')) . '" method="post">'
            . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $this->context['projet']['id_projet'] . '">'
            . '<input type="hidden" name="id" value="' . $id . '">';
    }

    private function members(): string
    {
        $html = '<div id="equipe" class="tdw-panel p-4 mt-4"><h2 class="h5">Équipe</h2>';
        foreach ($this->context['membres'] as $row) {
            $html .= '<div class="border-bottom py-2"><strong>' . self::e($row['nom_complet']) . '</strong><br>'
                . '<span class="small text-muted">' . self::e($row['grade'] . ' · ' . $row['role_projet'] . ' · ' . $row['etablissement_origine']) . '</span>';
            if ($this->editable() && (int) $row['id_utilisateur'] !== Auth::id()) {
                $html .= '<details><summary>Gérer le membre</summary>' . $this->formulaireEquipe((int) $row['id_membre'])
                    . GestionView::champ('role', 'Rôle', $row['role_projet'])
                    . '<button name="operation" value="role" class="btn btn-sm tdw-btn-outline mt-2">Modifier le rôle</button> '
                    . '<button name="operation" value="retirer" formnovalidate class="btn btn-sm btn-outline-danger mt-2" data-confirm="Retirer ce membre de l’équipe ?">Retirer</button></form></details>';
            }
            $html .= '</div>';
        }
        if (!$this->context['membres']) $html .= '<p>Aucun membre enregistré.</p>';
        if ($this->editable()) {
            $html .= '<details class="mt-3"><summary>Ajouter un membre</summary>' . $this->formulaireEquipe(0)
                . GestionView::champ('nom', 'Nom complet') . GestionView::champ('grade', 'Grade')
                . GestionView::champ('etab', 'Établissement') . GestionView::champ('role', 'Rôle')
                . '<button name="operation" value="ajouter" class="btn btn-sm tdw-btn-primary mt-2">Ajouter</button></form></details>';
        }
        return $html . '</div>';
    }

    private function partners(): string
    {
        $html = '<div class="tdw-panel p-4 mt-4"><h2 class="h5">Partenaires internationaux</h2>';
        foreach ($this->context['partenaires'] ?? [] as $row) {
            $html .= '<div class="border-bottom py-2"><strong>' . self::e($row['nom']) . '</strong><br><span class="small text-muted">' . self::e($row['pays_nom'] . ' · ' . $row['ville'] . ' · ' . $row['role_partenaire']) . '</span>'
                . ($row['etablissement_associe'] ? '<small class="d-block">Établissement associé · ' . self::e($row['etablissement_associe']) . '</small>' : '')
                . '</div>';
            if ($this->editable()) {
                $html .= $this->formulaireEquipe((int) $row['id_partenaire'])
                    . '<button class="btn btn-sm btn-outline-danger" name="operation" value="partenaire" data-confirm="Retirer ce partenaire du dossier ?">Retirer du dossier</button></form>';
            }
        }
        $p = $this->context['projet'];
        if (empty($this->context['partenaires'])) { $html .= '<p>Aucun partenaire associé.</p>'; }
        if ($this->editable()) {
            $options = '<option value="">Choisir un pays</option>';
            foreach ($this->context['pays'] ?? [] as $country) { $options .= '<option value="' . (int) $country['id_pays'] . '">' . self::e($country['nom'] . ' · ' . $country['continent_nom']) . '</option>'; }
            $html .= '<form action="' . self::e(self::url('consultation', 'ajouterPartenaire')) . '" method="post" class="mt-3 row g-2">' . Csrf::field() . '<input type="hidden" name="id_projet" value="' . (int) $p['id_projet'] . '">'
            . '<div class="col-12">'
            . '<label class="form-label small" for="nom">Université partenaire</label>'
            . '<input class="form-control form-control-sm"  id="nom" name="nom" maxlength="180" required></div>'
            . '<div class="col-12">'
            . '<label class="form-label small" for="id_pays">Pays</label>'
            . '<select class="form-select form-select-sm"  id="id_pays" name="id_pays" required>' . $options . '</select></div>'
            . '<div class="col-7">'
            . '<label class="form-label small" for="ville">Ville</label>'
            . '<input class="form-control form-control-sm"  id="ville" name="ville" maxlength="100" required></div>'
            . '<div class="col-5">'
            . '<label class="form-label small" for="role_partenaire">Rôle</label>'
            . '<input class="form-control form-control-sm"  id="role_partenaire" name="role_partenaire" value="Partenaire scientifique"></div>'
            . ProjetFormView::etablissementAssocie()
            . '<div class="col-12">'
            . '<button class="btn btn-sm tdw-btn-outline w-100">Ajouter le partenaire</button></div></form>';
        }
        return $html . '</div>';
    }
}

