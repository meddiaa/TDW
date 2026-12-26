<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class GestionView extends View
{
    public static function champ(string $nom, string $label, mixed $valeur = '', string $type = 'text',
        bool $requis = true, array $choix = []): string
    {
        // Conserver la saisie lors d’une erreur, sans réafficher les secrets ni les fichiers.
        if (!in_array($type, ['password','image','video','search'], true) && is_string($_POST[$nom] ?? null)) {
            $valeur = $_POST[$nom];
        }
        $attr = ' class="form-control" name="' . self::e($nom) . '"' . ($requis ? ' required' : '');
        $html = '<label class="gestion-champ"><span>' . self::e($label) . '</span>';
        if ($type === 'select') {
            $html .= '<select' . $attr . '>';
            foreach ($choix as $cle => $option) {
                $html .= '<option value="' . self::e($cle) . '"' . ((string) $valeur === (string) $cle ? ' selected' : '')
                    . '>' . self::e($option) . '</option>';
            }
            $html .= '</select>';
        } elseif ($type === 'textarea') {
            $html .= '<textarea rows="4"' . $attr . '>' . self::e($valeur) . '</textarea>';
        } elseif (in_array($type, ['image', 'video'], true)) {
            $accept = $type === 'image' ? '.png,.jpg,.jpeg,.webp' : '.mp4';
            $html .= '<input type="file" accept="' . $accept . '"' . $attr . '>';
            if ($valeur) {
                $html .= $type === 'image' ? '<img class="gestion-apercu" alt="Image actuelle" src="' . self::e($valeur) . '">'
                    : '<video controls preload="none" src="' . self::e($valeur) . '"></video>';
            }
        } else {
            $extra = $type === 'password' ? ' autocomplete="' . ($nom === 'actuel' ? 'current-password' : 'new-password') . '"' : '';
            if ($type === 'number') $extra = ' step="any"';
            $html .= '<input type="' . self::e($type) . '"' . $attr . $extra . ' value="' . self::e($valeur) . '">';
        }
        return $html . '</label>';
    }

    public static function bouton(string $url, string $label): string
    {
        return '<a class="btn tdw-btn-outline" href="' . self::e($url) . '">' . self::e($label) . '</a>';
    }

    public static function page(array $context, string $rubrique, string $titre, string $contenu, string $action = ''): void
    {
        $context['gestion'] = true;
        $context['rubrique'] = $rubrique;
        $html = '<section class="container tdw-section gestion"><div class="tdw-heading"><h1>' . self::e($titre)
            . '</h1>' . ($action ?: self::bouton(Auth::dashboardUrl(), 'Retour à mon espace')) . '</div>' . $contenu . '</section>';
        (new EspaceLayoutView($context))->render($titre, $html);
    }

    public static function debut(string $url): string
    {
        return '<form class="gestion-form tdw-panel" method="post" enctype="multipart/form-data" action="'
            . self::e($url) . '">' . Csrf::field();
    }

    public static function fin(string $retour, string $label = 'Enregistrer'): string
    {
        return '<div class="gestion-actions"><button class="btn tdw-btn-primary">' . self::e($label)
            . '</button>' . self::bouton($retour, 'Annuler') . '</div></form>';
    }
}
