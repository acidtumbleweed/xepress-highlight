// Code Highlight: the editor's { } button. Paste or type code, pick its language (or let it guess), give it a file
// name, line numbers, lines to mark; the preview below is drawn by the server exactly as the site will show it.
// Click inside a code block and press the button (or double-click the block) to change it.
// What it writes is a plain <pre class="xp-code …" title="name"><code class="language-…"> block (CodeBlocks).
(function () {
    'use strict';
    var script = document.currentScript;
    var base = script && script.src.indexOf('/plugin/') > 0 ? script.src.slice(0, script.src.indexOf('/plugin/')) : '';
    var ICON = '<svg viewBox="0 0 24 24"><path d="M8.6 5.4 10 6.8 4.8 12 10 17.2l-1.4 1.4L2 12zm6.8 0L22 12l-6.6 6.6-1.4-1.4 5.2-5.2L14 6.8z"/></svg>';
    var NAMES = {};

    var escape = function (s) {
        return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    };
    var languages = null;
    var loadLanguages = function () {
        languages = languages || fetch(base + '/p/highlight/languages', { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : {}; })
            .catch(function () { return {}; })
            .then(function (data) {
                (data.languages || []).forEach(function (l) { NAMES[l.key] = l.name; });
                return data;
            });
        return languages;
    };

    // A stored block's settings, from its classes and title.
    var read = function (pre) {
        var code = pre.querySelector('code');
        var classes = (pre.className + ' ' + (code ? code.className : '')).split(/\s+/);
        var block = { code: '', language: 'plain', name: pre.getAttribute('title') || '', numbers: false, start: 1, marks: [], wrap: false };
        classes.forEach(function (c) {
            var m;
            if ((m = /^(?:language|lang)-(.+)$/.exec(c))) block.language = m[1];
            else if (c === 'xp-code-numbers') block.numbers = true;
            else if (c === 'xp-code-wrap') block.wrap = true;
            else if ((m = /^xp-code-start-(\d+)$/.exec(c))) block.start = parseInt(m[1], 10);
            else if ((m = /^xp-code-mark-(\d+)(?:-(\d+))?$/.exec(c))) block.marks.push(m[2] ? m[1] + '-' + m[2] : m[1]);
        });
        var copy = (code || pre).cloneNode(true);
        copy.querySelectorAll('br').forEach(function (br) { br.replaceWith('\n'); });
        block.code = copy.textContent.replace(/ /g, ' ').replace(/^\n/, '').replace(/\n+$/, '');
        return block;
    };

    // "3, 5-7" → classes xp-code-mark-3 xp-code-mark-5-7
    var markClasses = function (text) {
        var out = [];
        String(text).split(/[\s,;]+/).forEach(function (part) {
            var m = /^(\d{1,6})(?:[-–](\d{1,6}))?$/.exec(part);
            if (!m) return;
            var a = parseInt(m[1], 10), b = m[2] ? parseInt(m[2], 10) : a;
            out.push('xp-code-mark-' + Math.min(a, b) + (a === b ? '' : '-' + Math.max(a, b)));
        });
        return out.slice(0, 50);
    };

    var write = function (block) {
        var classes = ['xp-code'];
        if (block.numbers) classes.push('xp-code-numbers');
        if (block.numbers && block.start !== 1) classes.push('xp-code-start-' + block.start);
        classes = classes.concat(markClasses(block.marks));
        if (block.wrap) classes.push('xp-code-wrap');
        return '<pre class="' + classes.join(' ') + '"' + (block.name ? ' title="' + escape(block.name) + '"' : '') + '>'
            + '<code class="language-' + escape(block.language) + '">' + escape(block.code) + '</code></pre>';
    };

    // The editor shows each block's language and file name above it (data-* never survives saving).
    var label = function (root) {
        if (!root) return;
        root.querySelectorAll('pre').forEach(function (pre) {
            var code = pre.querySelector('code');
            var m = code && /(?:^|\s)language-([\w+#.-]+)/.exec(code.className);
            var text = [pre.getAttribute('title') || '', m ? (NAMES[m[1]] || m[1]) : ''].filter(Boolean).join(' · ');
            if (pre.getAttribute('data-xp-code-label') !== text) {
                if (text) pre.setAttribute('data-xp-code-label', text); else pre.removeAttribute('data-xp-code-label');
            }
        });
    };

    var open = function (editor, pre) {
        if (!pre) {
            var node = editor.s.current();
            var el = node && (node.nodeType === 1 ? node : node.parentElement);
            pre = el && el.closest ? el.closest('pre') : null;
            if (pre && !editor.editor.contains(pre)) pre = null;
        }
        var selected = !pre && editor.s.sel ? String(editor.s.sel.toString()) : '';
        editor.s.save();

        var modal = document.createElement('div');
        modal.className = 'modal is-active xp-component-modal xp-code-dialog';
        modal.innerHTML = '<div class="modal-background" data-close></div><div class="modal-card">'
            + '<header class="modal-card-head"><p class="modal-card-title">{ } ' + (pre ? 'Change the code block' : 'Code block') + '</p><button type="button" class="delete" data-close aria-label="Close"></button></header>'
            + '<section class="modal-card-body">'
            + '<div class="columns is-variable is-2 mb-0">'
            + '<div class="column is-5"><div class="field"><label class="label" for="xp-code-language">Language</label><div class="control"><div class="select is-fullwidth"><select id="xp-code-language"><option value="auto">Guess from the code</option></select></div></div></div></div>'
            + '<div class="column"><div class="field"><label class="label" for="xp-code-name">File name <span class="has-text-weight-normal xp-muted">(optional)</span></label><div class="control"><input class="input" id="xp-code-name" type="text" maxlength="120" placeholder="src/app.php" autocomplete="off"></div></div></div>'
            + '</div>'
            + '<div class="field"><label class="label" for="xp-code-text">Code</label><div class="control"><textarea class="textarea xp-code-input" id="xp-code-text" rows="12" spellcheck="false" autocapitalize="off" autocomplete="off" placeholder="Paste or type the code"></textarea></div>'
            + '<p class="help">Tab indents; Ctrl+Enter inserts.</p></div>'
            + '<div class="xp-code-options">'
            + '<label class="checkbox"><input type="checkbox" id="xp-code-numbers"> Line numbers</label>'
            + '<label class="xp-code-start">from <input class="input is-small" id="xp-code-start" type="number" min="0" max="999999" value="1"></label>'
            + '<label class="checkbox"><input type="checkbox" id="xp-code-wrap"> Wrap long lines</label>'
            + '<label class="xp-code-marks">Mark lines <input class="input is-small" id="xp-code-marks" type="text" placeholder="3, 5-7" autocomplete="off"></label>'
            + '</div>'
            + '<p class="label mt-4 mb-2">Preview</p><div class="xp-code-preview"><p class="xp-muted">The code shows here as the site will show it.</p></div>'
            + '</section><footer class="modal-card-foot">'
            + (pre ? '<button type="button" class="button is-danger is-outlined" data-remove>Remove the block</button>' : '')
            + '<div class="buttons ml-auto"><button type="button" class="button" data-close>Cancel</button><button type="button" class="button is-primary" data-insert>' + (pre ? 'Update' : 'Insert') + '</button></div></footer></div>';
        document.body.appendChild(modal);

        var $ = function (s) { return modal.querySelector(s); };
        var language = $('#xp-code-language'), name = $('#xp-code-name'), text = $('#xp-code-text'), numbers = $('#xp-code-numbers');
        var start = $('#xp-code-start'), wrap = $('#xp-code-wrap'), marks = $('#xp-code-marks'), previewBox = $('.xp-code-preview');
        var guessed = 'plain', asked = 0, timer = null, closed = false;

        var close = function () { closed = true; modal.remove(); editor.s.restore(); };
        modal.querySelectorAll('[data-close]').forEach(function (b) { b.addEventListener('click', close); });

        var values = function () {
            return {
                code: text.value.replace(/\r\n?/g, '\n').replace(/^\n+|\s+$/g, ''),
                language: language.value === 'auto' ? guessed : language.value,
                name: name.value.trim(),
                numbers: numbers.checked,
                start: Math.max(0, parseInt(start.value, 10) || 1),
                marks: marks.value,
                wrap: wrap.checked
            };
        };
        // The server draws it (the same code as the site), and says what it guessed.
        var preview = function () {
            clearTimeout(timer);
            start.closest('label').hidden = !numbers.checked;
            var ask = ++asked;
            var v = values();
            if (!v.code) { previewBox.innerHTML = '<p class="xp-muted">The code shows here as the site will show it.</p>'; return Promise.resolve(); }
            var body = new URLSearchParams({ code: v.code, language: language.value, name: v.name, numbers: v.numbers ? '1' : '', start: String(v.start), marks: v.marks, wrap: v.wrap ? '1' : '' });
            return fetch(base + '/p/highlight/preview', { method: 'POST', body: body, headers: { Accept: 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : { ok: false, error: 'The preview isn\'t available right now.' }; })
                .catch(function () { return { ok: false, error: 'The preview isn\'t available right now.' }; })
                .then(function (r) {
                    if (ask !== asked || closed) return;
                    if (!r.ok) { previewBox.innerHTML = '<p class="xp-danger-text">' + escape(r.error || 'No preview.') + '</p>'; return; }
                    guessed = r.language || 'plain';
                    language.options[0].textContent = 'Guess from the code' + (v.code ? ' (' + (r.name || guessed) + ')' : '');
                    previewBox.innerHTML = r.html;
                });
        };
        var later = function () { clearTimeout(timer); timer = setTimeout(preview, 250); };
        [language, numbers, wrap].forEach(function (el) { el.addEventListener('change', preview); });
        [name, text, start, marks].forEach(function (el) { el.addEventListener('input', later); });

        text.addEventListener('keydown', function (e) {
            if (e.key === 'Tab' && !e.shiftKey && !e.ctrlKey && !e.altKey) {
                e.preventDefault();
                var a = text.selectionStart, b = text.selectionEnd;
                text.setRangeText('\t', a, b, 'end');
                later();
            } else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                insert.click();
            }
        });
        modal.addEventListener('keydown', function (e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } });

        var insert = $('[data-insert]');
        insert.addEventListener('click', function () {
            var go = function () {
                var v = values();
                if (!v.code) { text.focus(); return; }
                var html = write(v);
                modal.remove();
                closed = true;
                editor.s.restore();
                if (pre && pre.isConnected) {
                    var holder = document.createElement('div');
                    holder.innerHTML = html;
                    pre.replaceWith(holder.firstChild);
                    editor.synchronizeValues ? editor.synchronizeValues() : editor.e.fire('change');
                } else {
                    editor.s.insertHTML(html + '<p><br></p>');
                }
                label(editor.editor);
            };
            // Left to guess and the preview hasn't answered for this code yet: ask first.
            if (language.value === 'auto') { insert.classList.add('is-loading'); preview().then(go); } else go();
        });
        var remove = $('[data-remove]');
        if (remove) remove.addEventListener('click', function () {
            modal.remove();
            closed = true;
            if (pre && pre.isConnected) pre.remove();
            editor.synchronizeValues ? editor.synchronizeValues() : editor.e.fire('change');
        });

        loadLanguages().then(function (data) {
            if (closed) return;
            (data.languages || []).forEach(function (l) {
                var option = document.createElement('option');
                option.value = l.key;
                option.textContent = l.name;
                language.appendChild(option);
            });
            if (pre) {
                var b = read(pre);
                if (b.language && !language.querySelector('option[value="' + CSS.escape(b.language) + '"]')) {
                    var other = document.createElement('option');
                    other.value = b.language;
                    other.textContent = b.language;
                    language.appendChild(other);
                }
                language.value = b.language || 'plain';
                name.value = b.name;
                text.value = b.code;
                numbers.checked = b.numbers;
                start.value = b.start;
                marks.value = b.marks.join(', ');
                wrap.checked = b.wrap;
            } else {
                numbers.checked = !!data.numbers;
                text.value = selected.replace(/ /g, ' ');
            }
            preview();
        });
        start.closest('label').hidden = true;
        setTimeout(function () { text.focus(); }, 30);
    };

    window.xepressEditor.addButton({ name: 'xp-code', icon: ICON, tooltip: 'Code block (double-click one to change it)', exec: function (editor) { open(editor, null); } });
    window.xepressEditor.onReady(function (editor) {
        loadLanguages().then(function () { label(editor.editor); });
        editor.e.on('change', function () { label(editor.editor); });
        editor.editor.addEventListener('dblclick', function (e) {
            var pre = e.target.closest && e.target.closest('pre');
            if (pre && editor.editor.contains(pre)) { e.preventDefault(); open(editor, pre); }
        });
    });
})();
