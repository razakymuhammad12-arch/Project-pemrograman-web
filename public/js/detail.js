// MODAL COD
function openCodModal() {
    document.getElementById('codModal').classList.add('active');
}

function closeCodModal() {
    document.getElementById('codModal').classList.remove('active');
}


// MODAL WHATSAPP
function openWhatsappModal() {
    document.getElementById('whatsappModal').classList.add('active');
}

function closeWhatsappModal() {
    document.getElementById('whatsappModal').classList.remove('active');
}


// MENUTUP MODAL KETIKA AREA LUAR DIKLIK
document.querySelectorAll('.modal-overlay').forEach(function(modal) {

    modal.addEventListener('click', function(event) {

        if (event.target === modal) {
            modal.classList.remove('active');
        }

    });

});


// FORM PENGAJUAN COD
const codForm = document.getElementById('codForm');

if (codForm) {

    codForm.addEventListener('submit', function(event) {

        event.preventDefault();

        const safeZone = document.getElementById('safeZone').value;
        const meetingDate = document.getElementById('meetingDate').value;
        const meetingTime = document.getElementById('meetingTime').value;

        if (!safeZone || !meetingDate || !meetingTime) {
            alert('Silakan lengkapi informasi pertemuan COD.');
            return;
        }

        alert(
            'Pengajuan COD berhasil diuji!\n\n' +
            'Lokasi: ' + safeZone + '\n' +
            'Tanggal: ' + meetingDate + '\n' +
            'Waktu: ' + meetingTime + '\n\n' +
            'Pengiriman pengajuan ke penjual belum dihubungkan ke backend.'
        );

        closeCodModal();

        codForm.reset();

    });

}


// MENYALIN PESAN WHATSAPP
function copyWhatsappMessage() {

    const message = document.getElementById('messagePreview').innerText.trim();

    if (!message || message === 'Pesan produk akan ditampilkan di sini.') {

        alert('Pesan belum tersedia karena data produk dan penjual belum dihubungkan.');

        return;
    }

    navigator.clipboard.writeText(message)

        .then(function() {

            alert('Pesan berhasil disalin!');

        })

        .catch(function() {

            alert('Pesan gagal disalin. Silakan coba kembali.');

        });

}