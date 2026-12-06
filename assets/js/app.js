document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.loadingLabel) {
        return;
    }

    const submitButton = form.querySelector('button[type="submit"]');
    if (!(submitButton instanceof HTMLButtonElement) || submitButton.disabled) {
        return;
    }

    submitButton.disabled = true;
    submitButton.textContent = form.dataset.loadingLabel;
    form.setAttribute('aria-busy', 'true');
});
