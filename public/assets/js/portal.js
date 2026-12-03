document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const field = document.getElementById(button.dataset.passwordToggle);
        field.type = field.type === 'password' ? 'text' : 'password';
        button.textContent = field.type === 'password' ? 'Tampilkan' : 'Sembunyikan';
    });
});

document.querySelector('.auth-content form')?.addEventListener('submit', (event) => {
    event.currentTarget.setAttribute('aria-busy', 'true');
    if (event.submitter) {
        event.submitter.textContent = 'Memproses…';
        event.submitter.disabled = true;
    }
});
