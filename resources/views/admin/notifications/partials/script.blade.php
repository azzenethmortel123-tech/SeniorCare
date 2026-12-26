<script>
    (() => {
        const boxes = Array.from(document.querySelectorAll('.notif-check:not(:disabled)'));
        const selectAll = document.getElementById('selectAllNotifications');
        const button = document.getElementById('markSelectedBtn');
        if (!button) return;
        const refresh = () => { button.disabled = !boxes.some((box) => box.checked); };
        boxes.forEach((box) => box.addEventListener('change', refresh));
        selectAll?.addEventListener('change', () => { boxes.forEach((box) => { box.checked = selectAll.checked; }); refresh(); });
    })();
</script>
