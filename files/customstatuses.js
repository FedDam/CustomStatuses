/* CustomStatuses configuration page: live color preview and delete confirmation (no inline scripts: CSP). */
(function () {
    function textColor(hex) {
        var r = parseInt(hex.substr(1, 2), 16), g = parseInt(hex.substr(3, 2), 16), b = parseInt(hex.substr(5, 2), 16);
        return (0.299 * r + 0.587 * g + 0.114 * b) > 150 ? '#222' : '#fff';
    }
    function paint(el, hex) { el.style.background = hex; el.style.color = textColor(hex); }
    function init() {
        // Colors of existing statuses: every pill of that status follows the picker.
        var pickers = document.querySelectorAll('input[type=color][data-status]');
        for (var i = 0; i < pickers.length; i++) {
            pickers[i].addEventListener('input', function (e) {
                // Statuses sharing the code share the color in MantisBT: keep their pickers and pills in step.
                var twins = document.querySelectorAll('input[type=color][data-code="' + e.target.getAttribute('data-code') + '"]');
                for (var t = 0; t < twins.length; t++) {
                    twins[t].value = e.target.value;
                    var pills = document.querySelectorAll('.cs-pill[data-status="' + twins[t].getAttribute('data-status') + '"]');
                    for (var j = 0; j < pills.length; j++) { paint(pills[j], e.target.value); }
                }
            });
        }
        // New / edited status: preview with its name and color.
        var name = document.querySelector('.cs-name'), color = document.querySelector('.cs-new-color'),
            preview = document.querySelector('.cs-preview');
        if (name && color && preview) {
            var empty = preview.textContent;
            var update = function () { preview.textContent = name.value || empty; paint(preview, color.value); };
            name.addEventListener('input', update);
            color.addEventListener('input', update);
            update();
        }
        // Position or ID, never both: the radio chosen enables its field and disables the other one.
        var radios = document.querySelectorAll('.cs-place input[name=place]');
        var after = document.querySelector('.cs-after'), value = document.querySelector('.cs-value');
        if (radios.length && after && value) {
            var sync = function () {
                var byId = document.querySelector('.cs-place input[name=place]:checked').value === 'id';
                after.disabled = byId;
                value.disabled = !byId;
                value.required = byId;
                if (byId) { value.focus(); }
            };
            for (var r = 0; r < radios.length; r++) { radios[r].addEventListener('change', sync); }
            sync();
        }
        var forms = document.querySelectorAll('form.cs-confirm');
        for (var k = 0; k < forms.length; k++) {
            forms[k].addEventListener('submit', function (e) {
                if (!window.confirm(this.getAttribute('data-confirm'))) { e.preventDefault(); }
            });
        }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
