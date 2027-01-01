document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('createProductForm');

    if (!form) return;

    const status = document.getElementById('formStatus');
    const submitButton = document.getElementById('submitProductButton');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    function clearMessages() {
        status.hidden = true;
        status.textContent = '';

        form.querySelectorAll('[data-error-for]').forEach((element) => {
            element.textContent = '';
        });
    }

    function showErrors(errors = {}, message = 'Periksa kembali data produk.') {
        clearMessages();

        const messages = [];
        Object.entries(errors).forEach(([field, fieldMessages]) => {
            const fieldError = form.querySelector(`[data-error-for="${field}"]`);
            if (fieldError) {
                fieldError.textContent = Array.isArray(fieldMessages) ? fieldMessages.join(' ') : String(fieldMessages);
            }
            if (Array.isArray(fieldMessages)) messages.push(...fieldMessages);
        });

        status.textContent = messages.length ? messages.join(' ') : message;
        status.hidden = false;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearMessages();
        submitButton.disabled = true;

        const payload = Object.fromEntries(new FormData(form).entries());
        delete payload._token;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const contentType = response.headers.get('content-type') || '';
            const result = contentType.includes('application/json') ? await response.json() : {};

            if (response.status === 201) {
                window.location.assign(form.dataset.redirectUrl);
                return;
            }

            showErrors(result.errors || {}, result.message || 'Produk belum berhasil dikirim. Coba lagi.');
        } catch (error) {
            showErrors({}, 'Terjadi kendala jaringan. Periksa koneksi lalu coba lagi.');
        } finally {
            submitButton.disabled = false;
        }
    });
});
