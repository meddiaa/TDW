$(function () {
    $('.gestion-form [name=role]').on('change', function () {
        var local = ['gestionnaire', 'porteur'].includes(this.value);
        $('[name=id_etablissement]').prop('required', local).prop('disabled', !local).closest('label').toggle(local);
    }).trigger('change');
    function apercu() {
        $('.gestion-exemple').css('background-color', $('[name=couleur_principale]').val());
        $('.gestion-exemple span').css('background-color', $('[name=couleur_action]').val());
    }
    $('.gestion input[type=color]').on('input', apercu);
    $('#palette-defaut').on('click', function () {
        $('[name=couleur_principale]').val('#0f2336');
        $('[name=couleur_action]').val('#0b6e4f');
        apercu();
    });
    // Sur téléphone toutes les rubriques restent accessibles sans défilement horizontal.
    $('.gestion .espace-tabs').each(function () {
        var $choix = $('<select class="form-select" aria-label="Rubrique à modifier"></select>');
        $(this).find('a').each(function () {
            $choix.append(new Option(this.textContent, this.href, false, this.hasAttribute('aria-current')));
        });
        $choix.on('change', function () { window.location.assign(this.value); });
        $(this).after($choix);
    });
});
