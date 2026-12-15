{{-- Valid ID at registration: the back only for a card (not paper or booklet IDs, not a PDF);
     a second secondary ID only when the first one is secondary. --}}
@once
@php
    // Labels for the picture of the ID: a card has a front, paper is one whole page.
    $validIdSideTexts = ['front' => __('Valid ID (front)'), 'page' => __('Valid ID (whole page)'), 'front2' => __('Second ID (front)'), 'page2' => __('Second ID (whole page)')];
@endphp
<style>
    .valid-id-second { margin: 4px 0 8px; padding: 10px 12px; border: 1px dashed #9fcca5; border-radius: 8px; background: var(--os-forest-soft, #f4faf5); }
    .valid-id-second-note { margin: 0 0 8px; color: var(--os-forest, #17381a); font-size: .9rem; }
</style>
<script>
    (function () {
        function isPdf(input) {
            var file = input && input.files && input.files[0];
            return !!file && (file.type === 'application/pdf' || /\.pdf$/i.test(file.name));
        }
        function backRule(type, front, back, wrap, active) {
            var option = type.options[type.selectedIndex];
            var needed = active && !!type.value && !(option && option.getAttribute('data-one-sided') === '1') && !isPdf(front);
            wrap.hidden = !needed;
            back.required = needed;
            if (!needed) back.value = '';
        }
        function setup(form) {
            var type = form.querySelector('[data-valid-id-type]');
            var front = form.querySelector('[data-valid-id-front]');
            var back = form.querySelector('[data-valid-id-back]');
            var wrap = form.querySelector('[data-valid-id-back-wrap]');
            if (!type || !front || !back || !wrap) return;
            var second = form.querySelector('[data-valid-id-second]');
            var type2 = form.querySelector('[data-valid-id-type-2]');
            var front2 = form.querySelector('[data-valid-id-front-2]');
            var back2 = form.querySelector('[data-valid-id-back-2]');
            var wrap2 = form.querySelector('[data-valid-id-back-wrap-2]');
            var texts = {!! json_encode($validIdSideTexts) !!};
            // Nothing to photograph until the kind of ID is known; a paper ID is one whole page, a card has a front and back.
            function reveal(select, attr, labelAttr, frontText, pageText) {
                var chosen = !!(select && select.value);
                form.querySelectorAll('[' + attr + ']').forEach(function (el) { el.hidden = !chosen; });
                var option = select && select.options[select.selectedIndex];
                var paper = chosen && option.getAttribute('data-one-sided') === '1';
                var label = form.querySelector('[' + labelAttr + ']');
                if (label) label.textContent = paper ? pageText : frontText;
            }
            function update() {
                reveal(type, 'data-valid-id-after-type', 'data-valid-id-front-label', texts.front, texts.page);
                var hint = form.querySelector('[data-valid-id-choose-first]');
                if (hint) hint.hidden = !!type.value;
                if (type2) reveal(type2, 'data-valid-id-after-type-2', 'data-valid-id-front-label-2', texts.front2, texts.page2);
                backRule(type, front, back, wrap, true);
                if (!second || !type2) return;
                var option = type.options[type.selectedIndex];
                var needSecond = !!type.value && option && option.getAttribute('data-category') === 'secondary';
                second.hidden = !needSecond;
                type2.required = needSecond;
                front2.required = needSecond;
                // The second ID must be a different kind.
                Array.prototype.forEach.call(type2.options, function (o) { if (o.value) o.disabled = o.value === type.value; });
                if (type2.value === type.value) type2.value = '';
                if (!needSecond) { type2.value = ''; front2.value = ''; }
                backRule(type2, front2, back2, wrap2, needSecond);
            }
            [type, front, type2, front2].forEach(function (el) { if (el) el.addEventListener('change', update); });
            update();
        }
        function init() { document.querySelectorAll('form').forEach(setup); }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
</script>
@endonce
