<script>
    document.querySelectorAll('[data-open-dialog]').forEach((button) => button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.openDialog);
        // One dialog for every row: the button gives its form address and name.
        if (button.dataset.action) dialog.querySelector('form').action = button.dataset.action;
        if (button.dataset.name) dialog.querySelector('[data-dialog-name]').textContent = button.dataset.name;
        dialog.showModal();
    }));
    document.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => button.closest('dialog').close()));
</script>
