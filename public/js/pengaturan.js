
// Preview foto profil
const photoInput = document.getElementById('photo');
const photoPreview = document.getElementById('photoPreview');

photoInput.addEventListener('change', function () {
    const file = this.files[0];

    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        alert('Ukuran foto maksimal 2 MB.');
        this.value = '';
        return;
    }

    const reader = new FileReader();

    reader.onload = function (e) {
        photoPreview.innerHTML = `<img src="${e.target.result}" alt="Foto Profil">`;
    };

    reader.readAsDataURL(file);
});

// Simulasi simpan profil
document.getElementById('profileForm').addEventListener('submit', function (e) {
    e.preventDefault();

    document.getElementById('profileStatus').textContent =
        'Preview berhasil. Penyimpanan ke database belum diaktifkan.';
});

// Simulasi password
document.getElementById('passwordForm').addEventListener('submit', function (e) {
    e.preventDefault();

    document.getElementById('passwordStatus').textContent =
        'Preview berhasil. Perubahan password belum diaktifkan.';
});
