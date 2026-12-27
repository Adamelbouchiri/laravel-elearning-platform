// While a form is sent, its button says so and cannot be pressed twice.
document.addEventListener('submit', (event) => {
    const button = event.submitter;

    if (event.defaultPrevented || !button || button.formMethod === 'dialog') {
        return;
    }

    // After the browser collected the form, so the button's own value is still sent.
    setTimeout(() => {
        button.dataset.label = button.innerHTML;
        button.textContent = button.dataset.busy || 'One moment…';
        button.disabled = true;
    });
});

// The back button can bring back a page with a disabled button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[data-label]').forEach((button) => {
        button.disabled = false;
        button.innerHTML = button.dataset.label;
        delete button.dataset.label;
    });
});

// Say that a file is too large before uploading it.
document.addEventListener('change', (event) => {
    const input = event.target;

    if (input.type === 'file' && input.dataset.maxKb) {
        const tooLarge = [...input.files].some((file) => file.size > input.dataset.maxKb * 1024);
        input.setCustomValidity(tooLarge ? 'This file is too large. Choose a smaller one.' : '');
        input.reportValidity();
    }
});
