document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

const input = document.querySelector('[data-poster-preview]');
const preview = document.querySelector('#poster-preview');
if (input && preview) {
    const original = preview.getAttribute('src');
    let blob;
    input.addEventListener('change', () => {
        if (blob) URL.revokeObjectURL(blob);
        blob = undefined;
        const file = input.files[0];
        if (file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            blob = URL.createObjectURL(file);
        }
        if (blob || original) {
            preview.src = blob || original;
            preview.hidden = false;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
        }
    });
}
