<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Composant Vue générique et réutilisable de tableau HTML (Sujet p. 6 — Réutilisation du code).
 * Prend en charge :
 * - N'importe quel jeu de colonnes et de lignes
 * - La fusion automatique des cellules consécutives communes (rowspan — Cours HTML Objectif 1.5)
 * - Les bordures en pointillés, 1ère ligne & 1ère colonne gris clair, lignes alternées (Cours CSS Objectif 2)
 * - Le tri et la recherche par colonne via jQuery (Cours jQuery Objectif 6)
 */
class TableView extends View
{
    private string $tableId;
    private array $columns;
    private array $rows;
    private bool $enableColumnSearch;
    private string $emptyMessage;

    /**
     * @param string $tableId Identifiant HTML unique du tableau
     * @param array  $columns Liste de définitions :
     *                        ['key' => string, 'label' => string, 'sortable' => bool,
     *                         'searchable' => bool, 'merge' => bool, 'merge_scope_key' => ?string,
     *                         'is_safe_html' => bool]
     * @param array  $rows    Tableau associatif de lignes de données
     */
    public function __construct(
        string $tableId,
        array $columns,
        array $rows,
        bool $enableColumnSearch = true,
        string $emptyMessage = 'Aucune donnée disponible pour le moment.'
    ) {
        $this->tableId = $tableId;
        $this->columns = $columns;
        $this->rows = $rows;
        $this->enableColumnSearch = $enableColumnSearch;
        $this->emptyMessage = $emptyMessage;
    }

    public function render(): string
    {
        $idAttr = self::e($this->tableId);
        $colCount = max(1, count($this->columns));
        $rowspans = $this->computeRowspans();

        $html = '<div class="tdw-table-wrapper">';
        $pageSize = 8;
        $html .= '<table id="' . $idAttr . '" class="tdw-table tdw-js-table" data-page-size="' . $pageSize . '">';

        // 1. En-tête (<thead>) : première ligne gris clair + ligne optionnelle de filtres jQuery par colonne
        $html .= '<thead>';
        $html .= '<tr>';
        foreach ($this->columns as $colIdx => $col) {
            $label = self::e($col['label'] ?? '');
            $sortable = $col['sortable'] ?? true;
            if ($sortable && $this->rows) {
                $html .= '<th scope="col" class="tdw-sortable" data-col-index="' . (int) $colIdx . '">';
                $html .= '<button type="button" class="tdw-sort">' . $label . '<span class="tdw-sort-indicator" aria-hidden="true"></span></button>';
                $html .= '</th>';
            } else {
                $html .= '<th scope="col">' . $label . '</th>';
            }
        }
        $html .= '</tr>';

        if ($this->enableColumnSearch && !empty($this->rows)) {
            $html .= '<tr class="tdw-filter-row">';
            foreach ($this->columns as $colIdx => $col) {
                $searchable = $col['searchable'] ?? true;
                $label = self::e($col['label'] ?? '');
                $html .= '<th>';
                if ($searchable) {
                    $indication = $colIdx === 0 ? 'Filtrer ' . $label . '…' : 'Filtrer…';
                    $html .= '<input type="search" class="tdw-col-search" data-col-index="' . (int) $colIdx . '" ';
                    $html .= 'placeholder="' . $indication . '" aria-label="Filtrer la colonne ' . $label . '" />';
                }
                $html .= '</th>';
            }
            $html .= '</tr>';
        }
        $html .= '</thead>';

        // 2. Corps du tableau (<tbody>) avec gestion des cellules fusionnées (rowspan)
        $html .= '<tbody>';
        if (empty($this->rows)) {
            $html .= '<tr><td colspan="' . $colCount . '" class="text-center text-muted py-4">'
                . self::e($this->emptyMessage) . '</td></tr>';
        } else {
            foreach ($this->rows as $rowIndex => $row) {
                $html .= '<tr>';
                foreach ($this->columns as $colIdx => $col) {
                    $span = $rowspans[$rowIndex][$colIdx] ?? 1;
                    if ($span === 0) {
                        continue; // Cellule absorbée par le rowspan précédent
                    }

                    $key = (string) $col['key'];
                    $rawVal = $row[$key] ?? '';
                    $cellContent = !empty($col['is_safe_html'])
                        ? (string) $rawVal
                        : self::e($rawVal);

                    $attrs = ' data-label="' . self::e($col['label']) . '"';
                    // Après un rowspan, la première cellule HTML peut appartenir à la colonne suivante.
                    $classes = $colIdx === 0 ? 'tdw-first-column' : '';
                    if ($span > 1) {
                        $attrs .= ' rowspan="' . (int) $span . '"';
                        $classes .= ' tdw-merged-cell';
                    }
                    if ($classes !== '') $attrs .= ' class="' . trim($classes) . '"';

                    $html .= '<td' . $attrs . '>' . $cellContent . '</td>';
                }
                $html .= '</tr>';
            }
        }
        $html .= '</tbody>';

        $html .= '</table>';
        if (count($this->rows) > $pageSize) {
            $html .= '<nav class="tdw-table-pagination" aria-label="Pagination du tableau" data-pagination-for="' . $idAttr . '"></nav>';
        }
        $html .= '</div>';

        return $html;
    }

    /**
     * Calcule les valeurs rowspan pour les colonnes marquées 'merge' => true.
     * Si 'merge_scope_key' est défini (ex. 'id_projet'), la fusion ne franchit jamais la frontière d'un autre projet.
     */
    private function computeRowspans(): array
    {
        $totalRows = count($this->rows);
        $spans = [];

        for ($r = 0; $r < $totalRows; $r++) {
            $spans[$r] = array_fill(0, count($this->columns), 1);
        }

        foreach ($this->columns as $colIdx => $col) {
            if (empty($col['merge'])) {
                continue;
            }

            $key = (string) $col['key'];
            $scopeKey = isset($col['merge_scope_key']) ? (string) $col['merge_scope_key'] : null;

            $anchorRow = 0;
            for ($r = 1; $r < $totalRows; $r++) {
                $sameValue = ((string) ($this->rows[$r][$key] ?? '')) === ((string) ($this->rows[$anchorRow][$key] ?? ''));
                $sameScope = true;
                if ($scopeKey !== null) {
                    $sameScope = ((string) ($this->rows[$r][$scopeKey] ?? '')) === ((string) ($this->rows[$anchorRow][$scopeKey] ?? ''));
                }

                if ($sameValue && $sameScope && ((string) ($this->rows[$r][$key] ?? '')) !== '') {
                    $spans[$anchorRow][$colIdx]++;
                    $spans[$r][$colIdx] = 0;
                } else {
                    $anchorRow = $r;
                }
            }
        }

        return $spans;
    }
}
