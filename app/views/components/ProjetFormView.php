<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class ProjetFormView extends View
{
    public static function options(array $rows, string $idKey, string $labelKey, mixed $selected = null, string $empty = ''): string
    {
        $html = $empty !== '' ? '<option value="">' . self::e($empty) . '</option>' : '';
        foreach ($rows as $row) {
            $id = (string) $row[$idKey];
            $attributs = '';
            if ($idKey === 'id_appel') $attributs = ' data-programme="' . (int) $row['id_programme'] . '"';
            if ($idKey === 'id_programme') $attributs = ' data-portee="' . (int) $row['id_portee'] . '"';
            if (isset($row['budget_requis'])) $attributs .= ' data-budget-requis="' . (int) $row['budget_requis'] . '"';
            $suffixe = $idKey === 'id_appel' && !$row['est_ouvert'] ? ' (hors période)' : '';
            $html .= '<option' . $attributs . ' value="' . (int) $id . '"' . ($id === (string) $selected ? ' selected' : '') . '>' . self::e($row[$labelKey] . $suffixe) . '</option>';
        }
        return $html;
    }

    public static function etablissementAssocie(): string
    {
        return '<label class="col-12">Établissement associé (facultatif pour un nouveau partenaire)'
            . '<input class="form-control" name="etablissement_associe" maxlength="180"></label>';
    }

    public static function accompagnement(array $types, bool $obligatoire): string
    {
        return '<div class="col-md-6">'
            . '<label class="form-label" for="id_type_besoin">Besoin d’accompagnement</label>'
            . '<select class="form-select"  id="id_type_besoin" name="id_type_besoin"' . ($obligatoire ? ' required' : '') . '>'
            . self::options($types, 'id_type_besoin', 'libelle', null, $obligatoire ? 'Choisir un besoin' : 'Aucun') . '</select></div>'
            . '<div class="col-12">'
            . '<label class="form-label" for="priorite">Priorité</label><select class="form-select mb-3" name="priorite" id="priorite">'
            . '<option value="normale">Normale</option><option value="haute">Haute</option></select>'
            . '<label class="form-label" for="besoin_description">Description du besoin</label>'
            . '<textarea class="form-control"  id="besoin_description" name="besoin_description" rows="2" maxlength="3000"></textarea></div>';
    }
}
