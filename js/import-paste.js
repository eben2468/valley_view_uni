/* Import boxes: keeps the links when a ResearchGate or Academia.edu page is pasted, so each
   title can be told apart from the rest of the page. The cleaned page goes in
   the hidden page_html field; the box itself shows the plain text. */
(function () {
    'use strict';
    document.querySelectorAll('[data-page-paste]').forEach(function (box) {
        var form = box.form, html = form.querySelector('[name="page_html"]'), note = form.querySelector('[data-page-note]');
        if (!html || !note) return;

        box.addEventListener('paste', function (e) {
            var raw = e.clipboardData && e.clipboardData.getData('text/html');
            if (!raw || !/\/publication\/|academia\.edu\/\d/.test(raw)) return;
            var doc = new DOMParser().parseFromString(raw, 'text/html');
            doc.querySelectorAll('script,style,svg,img,picture,video,iframe,noscript,link,meta,button,input').forEach(function (el) { el.remove(); });
            doc.body.querySelectorAll('*').forEach(function (el) {
                var href = el.tagName === 'A' ? el.getAttribute('href') : '';
                while (el.attributes.length) el.removeAttribute(el.attributes[0].name);
                if (href && /\/(publication|profile|scientific-contributions|journal)\/|academia\.edu/.test(href)) el.setAttribute('href', href.split('?')[0]);
            });
            html.value += doc.body.innerHTML;       // a second paste adds to the first
            note.textContent = 'Page received. Press the button to read the publications.';
            note.hidden = false;
        });
        box.addEventListener('input', function () {
            if (box.value.trim() === '') { html.value = ''; note.hidden = true; }
        });
    });
})();
