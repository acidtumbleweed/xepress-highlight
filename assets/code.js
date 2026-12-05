// Code Highlight: the Copy and Download buttons of code blocks (they're hidden until this runs, so a page without
// scripts never shows a button that does nothing).
(function () {
    'use strict';
    var codeOf = function (figure) {
        var code = figure.querySelector('pre code');
        return code ? code.textContent : '';
    };
    var done = function (button, text) {
        var label = button.dataset.label || button.textContent;
        button.dataset.label = label;
        button.textContent = text;
        button.classList.add('is-done');
        clearTimeout(button._xpTimer);
        button._xpTimer = setTimeout(function () { button.textContent = label; button.classList.remove('is-done'); }, 1800);
    };
    var copy = function (text) {
        if (navigator.clipboard && window.isSecureContext)
            return navigator.clipboard.writeText(text);
        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { /* not allowed */ }
            area.remove();
            if (ok) resolve(); else reject();
        });
    };
    var start = function () {
        document.querySelectorAll('.xp-code .xp-code-copy, .xp-code .xp-code-download').forEach(function (b) { b.hidden = false; });
    };
    document.addEventListener('click', function (e) {
        var button = e.target.closest && e.target.closest('.xp-code .xp-code-copy, .xp-code .xp-code-download');
        if (!button) return;
        var figure = button.closest('.xp-code');
        var text = codeOf(figure);
        if (button.classList.contains('xp-code-copy')) {
            copy(text).then(function () { done(button, 'Copied ✓'); }, function () { done(button, 'Press Ctrl+C'); selectCode(figure); });
        } else {
            var url = URL.createObjectURL(new Blob([text + '\n'], { type: 'text/plain;charset=utf-8' }));
            var a = document.createElement('a');
            a.href = url;
            a.download = button.dataset.name || 'code.txt';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
            done(button, 'Saved ✓');
        }
    });
    var selectCode = function (figure) {
        var code = figure.querySelector('pre code');
        if (!code || !window.getSelection) return;
        var range = document.createRange();
        range.selectNodeContents(code);
        var selection = window.getSelection();
        selection.removeAllRanges();
        selection.addRange(range);
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
