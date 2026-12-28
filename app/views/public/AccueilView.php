<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AccueilView extends View
{
    private array $context;
    public function __construct(array $context) { $this->context = $context; }

    public function page(?array $page): void
    {
        $titre = $page['titre'] ?? 'Page indisponible';
        $html = '<article class="container tdw-section tdw-auth-wrap"><a class="btn tdw-btn-outline mb-4" href="index.php">' . self::e($this->context['parametres']['lib_retour']) . '</a>'
            . '<h1>' . self::e($titre) . '</h1>';
        if (!empty($page['chemin_image'])) {
            $html .= '<img class="img-fluid mb-3" alt="" src="' . self::e($page['chemin_image']) . '">';
        }
        $html .= '<p class="tdw-prose">' . nl2br(self::e($page['contenu'] ?? $this->context['parametres']['lib_sans_page'])) . '</p></article>';
        (new PublicLayoutView($this->context))->render($titre, $html);
    }

    public function section(string $section): void
    {
        $p = $this->context['parametres'] ?? [];
        $titles = ['appels' => 'Appels ouverts', 'projets' => 'Projets suivis', 'mobilite' => 'Mobilité internationale', 'apropos' => 'À propos de la plateforme', 'contact' => 'Contact national'];
        $title = $titles[$section];
        $body = '<section class="container tdw-section tdw-detail-page tdw-public-detail"><div class="tdw-detail-toolbar"><a class="btn tdw-btn-outline" href="' . self::e(self::url('accueil')) . '">Retour à l’accueil</a><span class="tdw-detail-kicker">Portail national MESRS</span></div><h1 class="tdw-section-heading">' . self::e($title) . '</h1>';
        if ($section === 'contact') $body .= '<p class="tdw-detail-intro">Une question sur un appel, un projet ou une coopération internationale ? L’équipe nationale vous oriente vers le bon interlocuteur.</p><div class="tdw-contact-grid"><article class="tdw-info-card"><p class="tdw-card-label">Accompagnement</p><h2>Équipe de suivi</h2><p>Le ministère accompagne les établissements et les chercheurs pendant la préparation et le suivi des dossiers.</p></article><article class="tdw-info-card"><p class="tdw-card-label">Nous joindre</p><h2>Coordonnées</h2><p><a href="mailto:' . self::e($p['email_contact'] ?? '') . '">' . self::e($p['email_contact'] ?? '') . '</a><br>' . self::e($p['telephone_contact'] ?? '') . '</p></article></div>';
        elseif ($section === 'apropos') $body .= '<p class="tdw-detail-intro">' . nl2br(self::e($p['description_site'] ?? '')) . '</p><div class="tdw-about-points"><article class="tdw-info-card"><span class="tdw-step-number">01</span><strong>Classification nationale</strong><p>Une lecture commune des portées, natures et statuts des projets.</p></article><article class="tdw-info-card"><span class="tdw-step-number">02</span><strong>Suivi des échéances</strong><p>Les dates clés restent visibles pour chaque acteur du dossier.</p></article><article class="tdw-info-card"><span class="tdw-step-number">03</span><strong>Analyse des résultats</strong><p>Des indicateurs consolidés aident à préparer les décisions.</p></article></div>';
        elseif ($section === 'projets') $body .= '<p class="tdw-detail-intro">Consultez les équipes et les projets déclarés par les établissements universitaires algériens.</p><div id="conteneur-table-equipes">' . self::equipes($this->context['membres'] ?? [], $p)->render() . '</div>';
        else { $cards = ''; foreach ($this->context['appels'] ?? [] as $call) $cards .= '<article class="tdw-call tdw-call-card"><header><p class="tdw-card-label">' . self::e($call['programme_nom']) . '<span class="tdw-call-status">Ouvert</span></p><h2>' . self::e($call['intitule']) . '</h2></header><p class="tdw-call-meta"><span>Clôture</span><time datetime="' . self::e($call['date_cloture']) . '">' . self::e(FormatHelper::dateFr($call['date_cloture'])) . '</time></p><p>' . self::e($call['description']) . '</p></article>'; $body .= '<p class="tdw-detail-intro">Les opportunités actuellement ouvertes pour les établissements et chercheurs inscrits sur la plateforme.</p><div class="tdw-calls">' . ($cards ?: '<p>Aucun appel ouvert pour cette sélection.</p>') . '</div>'; }
        (new PublicLayoutView($this->context))->render($title, $body . '</section>');
    }

    public function render(): void
    {
        $p = $this->context['parametres'] ?? [];
        $title = $p['titre_site'] ?? 'Plateforme nationale';
        $description = self::e($p['description_site'] ?? '');
        $chiffres = $this->context['chiffres'] ?? [];
        $calls = $this->context['appels'] ?? [];
        $actualites = $this->context['actualites'] ?? [];
        $partenaires = $this->context['partenaires'] ?? [];

        $slides = (new DiaporamaView($this->context['diapositives'] ?? []))->render();
        $loginUrl = self::e(Auth::check() ? (Auth::hasRole('porteur') ? self::url('espace', 'nouveau') : Auth::dashboardUrl()) : self::url('auth', 'login'));
        $video = self::e($p['video_accueil'] ?? '');
        $poster = self::e($p['poster_video_accueil'] ?? '');

        $callHtml = '';
        foreach ($calls as $index => $call) {
            $callUrl = self::url('accueil', 'section', ['section' => 'appels', 'programme' => $call['programme_code']]);
            $numero = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $callHtml .= '<article class="tdw-call tdw-home-call-card" data-call-index="' . (int) $index . '"' . ($call['programme_code'] === 'ERASMUS-ECM' && !str_contains($callHtml, 'section-mobilite') ? ' id="section-mobilite"' : '') . '>'
                . '<header class="tdw-home-call-header"><span class="tdw-call-index">' . $numero . '</span><div><p class="tdw-card-label">' . self::e($call['programme_nom']) . '</p>'
                . '<h3>' . self::e($call['intitule']) . '</h3></div></header>'
                . '<div class="tdw-home-call-meta"><span><small>' . self::e($p['lib_cloture']) . '</small><time datetime="' . self::e($call['date_cloture']) . '">' . self::e(FormatHelper::dateFr($call['date_cloture'])) . '</time></span><span class="tdw-home-call-status">Ouvert</span></div>'
                . '<p class="tdw-home-call-description">' . self::e($call['description']) . '</p>'
                . '<a class="tdw-home-call-link" href="' . self::e($callUrl) . '">Voir les modalités <span aria-hidden="true">→</span></a></article>';
        }
        $newsHtml = '';
        foreach ($actualites as $news) {
            $image = $news['chemin_image'] ? '<div class="tdw-news-media"><img loading="lazy" alt="' . self::e($news['titre']) . '" src="' . self::e($news['chemin_image']) . '"></div>' : '';
            $newsHtml .= '<article class="tdw-news-card">' . $image
                . '<div class="tdw-news-body">'
                . '<time class="tdw-news-date" datetime="' . self::e($news['date_publication']) . '">' . self::e(FormatHelper::dateFr($news['date_publication'])) . '</time>'
                . '<h3>' . self::e($news['titre']) . '</h3>'
                . '<p class="tdw-news-excerpt">' . self::e($news['resume']) . '</p>'
                . '<details class="tdw-news-more"><summary>' . self::e($p['lib_lire']) . '</summary><p>' . nl2br(self::e($news['contenu'])) . '</p></details>'
                . '</div></article>';
        }
        $partnersHtml = self::rendreRuchePartenaires($partenaires);
        $content = '<section class="tdw-hero tdw-home-hero">'
            . '<div class="container py-5">'
            . '<div class="tdw-home-grid">'
            . '<div class="tdw-home-copy">'
            . '<h1 class="tdw-site-title">' . self::e($title) . '</h1>'
            . '<p class="tdw-prose">' . $description . '</p>'
            . '<div class="tdw-home-actions"><a class="btn tdw-btn-primary" href="' . $loginUrl . '">' . (Auth::check() && !Auth::hasRole('porteur') ? self::e($p['lib_espace']) : self::e($p['bouton_depot'])) . '</a><a class="btn tdw-btn-quiet" href="' . self::e(self::url('accueil', 'section', ['section' => 'appels'])) . '">Voir les appels ouverts</a></div>'
            . '<div class="tdw-stat-strip tdw-home-stats"><div><strong>' . (int) ($chiffres['total_projets'] ?? 0) . '</strong><span>Dossiers suivis</span></div><div><strong>' . (int) ($chiffres['appels_ouverts'] ?? 0) . '</strong><span>Appels ouverts</span></div><div><strong>' . (int) ($chiffres['etablissements'] ?? 0) . '</strong><span>Établissements</span></div><div><strong>' . (int) ($chiffres['partenaires_internationaux'] ?? 0) . '</strong><span>Partenaires</span></div></div></div>'
            . '<div class="tdw-home-carousel">' . $slides . '</div></div></div></section>';
        if (!$callHtml) {
            $callHtml = '<p>' . self::e($p['lib_sans_appel']) . '</p>';
        }
        if (!str_contains($callHtml, 'section-mobilite')) {
            $callHtml .= '<a id="section-mobilite" href="index.php?nature=mobilite#section-projets" class="btn tdw-btn-outline">' . self::e($p['lib_mobilite']) . '</a>';
        }
        $content .= '<section id="section-appels" class="tdw-home-section tdw-home-calls">'
            . '<div class="container"><div class="tdw-home-section-head">'
            . '<p class="tdw-section-kicker">Opportunités de financement</p>'
            . '<h2 class="tdw-section-heading">' . self::e($p['titre_appels']) . '</h2>'
            . '<p class="tdw-home-section-intro">Découvrez les guichets actuellement ouverts pour préparer une intention, un projet ou une coopération internationale.</p></div>'
            . '<div class="tdw-home-call-carousel" data-home-calls-carousel>'
            . '<button class="tdw-home-call-arrow" type="button" data-calls-prev aria-label="Appel précédent">‹</button>'
            . '<div class="tdw-home-call-viewport"><div class="tdw-home-call-track">' . $callHtml . '</div></div>'
            . '<button class="tdw-home-call-arrow" type="button" data-calls-next aria-label="Appel suivant">›</button></div>'
            . '<div class="tdw-home-call-dots" aria-label="Choisir un appel">';
        foreach ($calls as $index => $_) {
            $content .= '<button type="button" data-calls-dot="' . (int) $index . '"' . ($index === 0 ? ' class="is-active" aria-current="true"' : '') . ' aria-label="Afficher l’appel ' . ((int) $index + 1) . '"></button>';
        }
        $content .= '</div><a class="btn tdw-btn-primary tdw-home-call-all" href="' . self::e(self::url('accueil', 'section', ['section' => 'appels'])) . '">' . self::e($p['lib_tous_appels']) . '</a></div></section>';
        $content .= '<section id="section-apropos" class="tdw-home-section tdw-home-news">'
            . '<div class="container"><div class="tdw-home-section-head">'
            . '<h2 class="tdw-section-heading">' . self::e($p['titre_actualites']) . '</h2></div>'
            . '<div class="tdw-news-grid">' . ($newsHtml ?: '<p>' . self::e($p['lib_sans_actualite']) . '</p>') . '</div>'
            . '<div class="tdw-video-showcase">'
            . '<div class="tdw-video-frame"><video controls preload="metadata" poster="' . $poster . '"><source src="' . $video . '" type="video/mp4">' . self::e($p['lib_sans_video']) . '</video></div>'
            . '</div></div></section>';
        $content .= '<section id="section-projets" class="tdw-partners-section">'
            . '<div class="container"><div class="tdw-partners-heading">'
            . '<h2 class="tdw-section-heading">' . self::e($p['lib_titre_partenaires'] ?? 'Partenaires internationaux') . '</h2></div></div>'
            . '<div class="tdw-watch-box" data-watch-dock>' . ($partnersHtml ?: '<p class="tdw-partners-empty">Aucun partenaire avec logo n’est publié pour le moment.</p>') . '</div></section>';
        (new PublicLayoutView($this->context))->render($title, $content);
    }

    private static function organiserRuche(array $items): array
    {
        $total = count($items);
        if ($total === 0) {
            return [];
        }
        if ($total <= 4) {
            return [$items];
        }
        $plans = [
            5 => [3, 2],
            6 => [3, 3],
            7 => [2, 3, 2],
            8 => [3, 2, 3],
            9 => [3, 3, 3],
            10 => [3, 4, 3],
            11 => [4, 3, 4],
            12 => [4, 4, 4],
            13 => [4, 5, 4],
        ];
        $tailles = $plans[$total] ?? [];
        if (!$tailles) {
            $reste = $total;
            $pair = false;
            while ($reste > 0) {
                $pas = min($reste, $pair ? 4 : 5);
                $tailles[] = $pas;
                $reste -= $pas;
                $pair = !$pair;
            }
        }
        $lignes = [];
        $curseur = 0;
        foreach ($tailles as $taille) {
            $lignes[] = array_slice($items, $curseur, $taille);
            $curseur += $taille;
        }
        return $lignes;
    }

    private static function rendreRuchePartenaires(array $partenaires): string
    {
        $lignes = self::organiserRuche($partenaires);
        if (!$lignes) {
            return '';
        }
        $html = '<div class="tdw-watch-cloud">';
        $nbPrecedent = 0;
        $decalage = false;
        foreach ($lignes as $ligne) {
            $nbCourant = count($ligne);
            $decalage = ($nbCourant === $nbPrecedent) ? !$decalage : false;
            $nbPrecedent = $nbCourant;
            $html .= '<div class="tdw-watch-row' . ($decalage ? ' is-offset' : '') . '">';
            foreach ($ligne as $partenaire) {
                $nom = self::e($partenaire['nom']);
                $logo = self::e($partenaire['logo']);
                $site = trim((string) ($partenaire['site_web'] ?? ''));
                $img = '<img src="' . $logo . '" alt="Logo ' . $nom . '" loading="lazy" draggable="false">';
                if ($site !== '' && preg_match('~^https?://~i', $site)) {
                    $html .= '<a class="tdw-watch-bubble" href="' . self::e($site) . '" target="_blank" rel="noopener noreferrer" aria-label="Visiter le site officiel de ' . $nom . '">' . $img . '</a>';
                } else {
                    $html .= '<div class="tdw-watch-bubble" role="img" tabindex="0" aria-label="' . $nom . '">' . $img . '</div>';
                }
            }
            $html .= '</div>';
        }
        return $html . '</div>';
    }

    public static function equipes(array $membres, array $p): TableView
    {
        return new TableView('table-equipes', [
            ['key' => 'titre', 'label' => $p['lib_col_projet'], 'merge' => true, 'merge_scope_key' => 'id_projet'],
            ['key' => 'etablissement_sigle', 'label' => $p['lib_col_etablissement']],
            ['key' => 'nom_complet', 'label' => $p['lib_col_membre']],
            ['key' => 'grade', 'label' => $p['lib_col_grade'], 'merge' => true, 'merge_scope_key' => 'id_projet'],
            ['key' => 'role_projet', 'label' => $p['lib_col_role']],
            ['key' => 'statut_libelle', 'label' => $p['lib_col_statut']],
        ], $membres);
    }
}
