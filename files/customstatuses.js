/* CustomStatuses configuration page: live color preview and delete confirmation (no inline scripts: CSP). */
(function () {
    function textColor(hex) {
        var r = parseInt(hex.substr(1, 2), 16), g = parseInt(hex.substr(3, 2), 16), b = parseInt(hex.substr(5, 2), 16);
        return (0.299 * r + 0.587 * g + 0.114 * b) > 150 ? '#222' : '#fff';
    }
    function paint(el, hex) { el.style.background = hex; el.style.color = textColor(hex); }
    // The new / edit form lives in a modal (no dependency on bootstrap's plugin: it also works if that is not loaded).
    function modals() {
        var modal = document.getElementById('cs-modal');
        if (!modal) { return; }
        var backdrop = null;
        function open() {
            if (modal.classList.contains('in')) { return; }
            backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade in';
            document.body.appendChild(backdrop);
            modal.style.display = 'block';
            modal.classList.add('in');
            document.body.classList.add('modal-open');
            var first = modal.querySelector('input[type=text]');
            if (first) { first.focus(); }
        }
        function close() {
            modal.classList.remove('in');
            modal.style.display = 'none';
            document.body.classList.remove('modal-open');
            if (backdrop && backdrop.parentNode) { backdrop.parentNode.removeChild(backdrop); }
            backdrop = null;
            // Editing or an error came with ?status_id / ?err in the address: go back to the clean page.
            if (modal.getAttribute('data-reload') === '1') { window.location.href = modal.getAttribute('data-base'); }
        }
        var openers = document.querySelectorAll('.cs-open-modal');
        for (var i = 0; i < openers.length; i++) { openers[i].addEventListener('click', open); }
        var closers = modal.querySelectorAll('.cs-close-modal');
        for (var c = 0; c < closers.length; c++) { closers[c].addEventListener('click', close); }
        modal.addEventListener('mousedown', function (e) { if (e.target === modal) { close(); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('in')) { close(); } });
        if (modal.getAttribute('data-open') === '1') { open(); }
    }
    function init() {
        modals();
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
        // One drop-down: "right after <status>" or "an ID of my own" (which shows the number field).
        var after = document.querySelector('.cs-after'), value = document.querySelector('.cs-value'),
            placeField = document.querySelector('.cs-place-field'), idbox = document.querySelector('.cs-idbox');
        if (after && value && placeField && idbox) {
            var sync = function () {
                var byId = after.value === 'id';
                placeField.value = byId ? 'id' : 'position';
                idbox.style.display = byId ? 'block' : 'none';
                value.style.display = byId ? 'block' : 'none';
                value.disabled = !byId;
                value.required = byId;
                if (byId) { value.focus(); }
            };
            after.addEventListener('change', sync);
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
