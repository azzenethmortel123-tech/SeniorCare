<script>
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            const icon = button.querySelector('i');
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            icon.classList.toggle('bi-eye', showing);
            icon.classList.toggle('bi-eye-slash', !showing);
            button.setAttribute('aria-label', showing ? 'Ipakita ang password' : 'Itago ang password');
            button.setAttribute('title', showing ? 'Ipakita ang password' : 'Itago ang password');
        });
    });
</script>
