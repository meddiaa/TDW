<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class SauvegardeView extends GestionView
{
    public function render(array $context, int $nombre): void
    {
        $url = self::url('sauvegarde');
        $copie = Session::get('derniere_copie');
        $html = self::debut($url) . '<h2>Télécharger la base</h2>'
            . '<p class="gestion-large">Les ' . $nombre . ' tables incluent les données personnelles et les mots de passe hachés. Conservez le fichier en lieu sûr. Copiez séparément les médias de uploads et le dossier privé des pièces jointes, situé à côté du projet.</p>'
            . self::champ('format', 'Format', 'json', 'select', true, ['json' => 'JSON — restauration ici', 'sql' => 'SQL — import dans une base vide'])
            . self::champ('actuel', 'Votre mot de passe', '', 'password')
            . '<div class="gestion-actions"><button class="btn tdw-btn-primary" data-confirm="Confirmer le téléchargement de la sauvegarde de la base ?">Télécharger</button></div></form>'
            . '<div class="mt-4">' . self::debut($url) . '<h2>Restaurer une copie</h2>'
            . '<p class="gestion-large">La restauration crée une nouvelle base MySQL et laisse la base en service intacte. Utilisez un fichier JSON généré ici avec la même version du schéma.</p>'
            . '<input type="hidden" name="format" value="restaurer"><label class="gestion-champ">Sauvegarde JSON (5 Mo maximum)'
            . '<input class="form-control" type="file" name="copie" accept=".json" required></label>'
            . self::champ('actuel', 'Votre mot de passe', '', 'password')
            . '<label class="form-check my-3"><input class="form-check-input" type="checkbox" name="confirmation_critique" value="1" required> Je confirme la restauration de cette sauvegarde dans une nouvelle base.</label>'
            . '<div class="gestion-actions"><button class="btn tdw-btn-primary" data-confirm="Confirmer la restauration de cette sauvegarde dans une nouvelle base MySQL ?">Créer une copie</button></div>';
        if ($copie) $html .= '<p class="gestion-large">Dernière base créée <strong>' . self::e($copie) . '</strong></p>';
        self::page($context, 'sauvegarde', 'Sauvegardes', $html . '</form></div>');
    }
}
