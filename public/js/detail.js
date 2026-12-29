/* ==============================
   MODAL DETAIL PRODUK
============================== */

// Membuka modal COD
function openCodModal() {
    document.getElementById('codModal').classList.add('active');
}

// Menutup modal COD
function closeCodModal() {
    document.getElementById('codModal').classList.remove('active');
}

// Membuka modal WhatsApp
function openWhatsappModal() {
    document.getElementById('whatsappModal').classList.add('active');
}

// Menutup modal WhatsApp
function closeWhatsappModal() {
    document.getElementById('whatsappModal').classList.remove('active');
}


// Menutup modal jika area luar diklik
document.querySelectorAll('.modal-overlay').forEach(function(modal) {
    modal.addEventListener('click', function(event) {
        if (event.target === modal) {
            modal.classList.remove('active');
        }
    });
});


// Mencegah form COD mengirim data ke backend
document.getElementById('codForm').addEventListener('submit', function(event) {
    event.preventDefault();

    alert('Tampilan pengajuan COD berhasil diuji. Pengiriman ke penjual belum dihubungkan ke backend.');

    closeCodModal();
});


// Menyiapkan pesan WhatsApp
function copyWhatsappMessage() {
    const message = document.getElementById('messagePreview').innerText.trim();

    if (message === '') {
        alert('Pesan belum tersedia karena data produk dan penjual belum dihubungkan.');
        return;
    }

    navigator.clipboard.writeText(message)
        .then(function() {
            alert('Pesan berhasil disalin. Fitur pengiriman WhatsApp belum dihubungkan.');
        })
        .catch(function() {
            alert('Pesan belum bisa disalin. Silakan coba melalui browser yang mendukung clipboard.');
        });
}