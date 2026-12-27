<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class GraphiqueView extends View
{
    public static function render(string $id, string $titre, string $type, array $rows, array $colonnes): string
    {
        $html = '<section class="bilan-graph"><h2>' . self::e($titre) . '</h2>';
        if (!$rows) {
            return $html . '<p>Aucune donnée pour cette sélection.</p></section>';
        }
        $defs = [];
        $series = [];
        foreach ($colonnes as $key => $label) {
            $defs[] = ['key' => $key, 'label' => $label];
            if ($key !== 'libelle') {
                $series[] = ['label' => $label, 'data' => array_map('intval', array_column($rows, $key))];
            }
        }
        $data = ['labels' => array_column($rows, 'libelle'), 'datasets' => $series];
        $table = new TableView($id, $defs, $rows, false);
        $hauteurLigne = count($series) === 2 ? 60 : 78;
        $hauteur = $type === 'bar' ? 60 + count($rows) * $hauteurLigne : 230;
        return $html . '<div class="bilan-canvas" style="height:' . $hauteur . 'px" hidden>'
            . '<canvas role="img" aria-label="' . self::e($titre . ' — valeurs dans le tableau suivant')
            . '" data-type="' . self::e($type) . '" data-chart="' . self::e(json_encode($data)) . '"></canvas></div>'
            . '<details open><summary>Tableau des valeurs</summary>' . $table->render() . '</details></section>';
    }
}
