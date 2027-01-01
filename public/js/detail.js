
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


// ==================================
// FITUR FAVORIT
// ==================================

document.addEventListener('DOMContentLoaded', function() {

    const favoriteButton = document.getElementById('favoriteButton');
    const favoriteIcon = document.getElementById('favoriteIcon');
    const favoriteText = document.getElementById('favoriteText');

    if (!favoriteButton) {
        return;
    }

    // ID produk sementara
    const productId = favoriteButton.dataset.productId;

    // Mengambil data produk dari halaman
    const productName = document.querySelector('.product-name').innerText.trim();
    const productPrice = document.querySelector('.product-price').innerText.trim();

    // Mengambil daftar favorit
    function getFavorites() {

        return JSON.parse(localStorage.getItem('fjb_favorites')) || [];

    }

    // Memeriksa apakah produk sudah disimpan
    function checkFavorite() {

        const favorites = getFavorites();

        return favorites.some(function(product) {
            return product.id === productId;
        });

    }

    // Mengubah tampilan tombol
    function updateFavoriteButton() {

        if (checkFavorite()) {

            favoriteButton.classList.add('active');
            favoriteIcon.innerHTML = '♥';
            favoriteText.innerText = 'Hapus dari Favorit';

        } else {

            favoriteButton.classList.remove('active');
            favoriteIcon.innerHTML = '♡';
            favoriteText.innerText = 'Simpan ke Favorit';

        }

    }

    // Menambahkan atau menghapus favorit
    favoriteButton.addEventListener('click', function() {

        let favorites = getFavorites();

        if (checkFavorite()) {

            favorites = favorites.filter(function(product) {
                return product.id !== productId;
            });

            alert('Produk dihapus dari favorit.');

        } else {

            const product = {
                id: productId,
                name: productName,
                price: productPrice
            };

            favorites.push(product);

            alert('Produk berhasil disimpan ke favorit.');

        }

        localStorage.setItem('fjb_favorites', JSON.stringify(favorites));

        updateFavoriteButton();

    });

    // Memeriksa status favorit ketika halaman dibuka
    updateFavoriteButton();

});
