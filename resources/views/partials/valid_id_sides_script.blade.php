{{-- Valid ID at registration: the back is asked only for a card (not paper or booklet IDs) and not when the front is a PDF. --}}
@once
<script>
    (function () {
        function setup(form) {
            var type = form.querySelector('[data-valid-id-type]');
            var front = form.querySelector('[data-valid-id-front]');
            var back = form.querySelector('[data-valid-id-back]');
            var wrap = form.querySelector('[data-valid-id-back-wrap]');
            if (!type || !front || !back || !wrap) return;
            function update() {
                var option = type.options[type.selectedIndex];
                var oneSided = option && option.getAttribute('data-one-sided') === '1';
                var file = front.files && front.files[0];
                var pdf = file && (file.type === 'application/pdf' || /\.pdf$/i.test(file.name));
                var needed = !!type.value && !oneSided && !pdf;
                wrap.hidden = !needed;
                back.required = needed;
                if (!needed) back.value = '';
            }
            type.addEventListener('change', update);
            front.addEventListener('change', update);
            update();
        }
        function init() { document.querySelectorAll('form').forEach(setup); }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    })();
</script>
@endonce
