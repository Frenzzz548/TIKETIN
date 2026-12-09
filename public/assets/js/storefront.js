function restorePoster(image) {
    const fallback = image.dataset.fallback;
    if (!fallback) {
        return;
    }

    delete image.dataset.fallback;
    image.removeAttribute('srcset');
    image.removeAttribute('sizes');
    image.alt = '';
    image.src = fallback;
}

document.addEventListener('error', (event) => {
    if (event.target instanceof HTMLImageElement) {
        restorePoster(event.target);
    }
}, true);

document.querySelectorAll('img[data-fallback]').forEach((image) => {
    if (image.complete && image.naturalWidth === 0) {
        restorePoster(image);
    }
});

const navigation = document.querySelector('#navigasi');
navigation.addEventListener('click', (event) => {
    if (navigation.classList.contains('show') && event.target.closest('a')) {
        bootstrap.Collapse.getOrCreateInstance(navigation, { toggle: false }).hide();
    }
});
