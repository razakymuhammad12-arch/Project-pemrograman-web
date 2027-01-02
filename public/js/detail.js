
document.addEventListener('DOMContentLoaded', function () {

    // ==================================
    // ELEMEN HTML
    // ==================================

    const productName = document.getElementById('productName');
    const productPrice = document.getElementById('productPrice');
    const productStatus = document.getElementById('productStatus');
    const productDescription = document.getElementById('productDescription');

    const mainImage = document.getElementById('mainImage');
    const thumbnailList = document.getElementById('thumbnailList');
    const specificationList = document.getElementById('specificationList');

    const favoriteButton = document.getElementById('favoriteButton');
    const favoriteIcon = document.getElementById('favoriteIcon');
    const favoriteText = document.getElementById('favoriteText');

    const codForm = document.getElementById('codForm');
    const safeZone = document.getElementById('safeZone');
    const codButton = document.querySelector('.cod-button');

    const submitButton = codForm
        ? codForm.querySelector('.submit-cod')
        : null;


    // ==================================
    // ID PRODUK
    // ==================================

    const params = new URLSearchParams(window.location.search);
    const productId = params.get('id');

    let currentProduct = null;


    // ==================================
    // FORMAT HARGA
    // ==================================

    function formatPrice(price) {
        return 'Rp ' + Number(price).toLocaleString('id-ID');
    }


    // ==================================
    // LABEL STATUS PRODUK
    // ==================================

    function getAvailabilityLabel(status) {

        const labels = {
            available: 'Tersedia',
            reserved: 'Sedang Dipesan',
            sold_out: 'Habis Terjual',
            archived: 'Diarsipkan'
        };

        return labels[status] || 'Status Tidak Diketahui';
    }


    function getModerationLabel(status) {

        const labels = {
            pending: 'Menunggu Persetujuan',
            approved: 'Disetujui',
            rejected: 'Ditolak'
        };

        return labels[status] || 'Status Tidak Diketahui';
    }


    // ==================================
    // PENGECEKAN KETERSEDIAAN COD
    // ==================================

    function canSubmitCod() {

        if (!currentProduct) return false;

        return currentProduct.moderation_status === 'approved' &&
               currentProduct.availability_status === 'available';

    }


    function updateCodButton() {

        if (!codButton) return;

        const available = canSubmitCod();

        codButton.disabled = !available;

        if (available) {

            codButton.textContent = 'Ajukan Transaksi COD';

        } else {

            codButton.textContent = 'COD Tidak Tersedia';

        }

    }


    // ==================================
    // MENGAMBIL DETAIL PRODUK
    // ==================================

    async function loadProduct() {

        if (!productId) {

            productName.textContent = 'Produk tidak ditemukan';
            productPrice.textContent = '-';
            productStatus.textContent = 'Produk tidak ditemukan';

            updateCodButton();

            return;

        }

        try {

            const response = await fetch(
                '/produk/' + encodeURIComponent(productId),
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Data produk gagal diambil.');
            }

            const result = await response.json();
            const product = result.data || result;

            currentProduct = product;

            // Nama dan harga
            productName.textContent =
                product.name || 'Nama tidak tersedia';

            productPrice.textContent =
                formatPrice(product.price || 0);


            // ==================================
            // STATUS PRODUK
            // ==================================

            const availability = product.availability_status;
            const moderation = product.moderation_status;

            productStatus.textContent =
                getAvailabilityLabel(availability);

            productStatus.className =
                'product-status status-' + (availability || 'undefined');

            // Produk yang belum disetujui tidak dapat diajukan COD.
            if (moderation !== 'approved') {

                productStatus.textContent =
                    getModerationLabel(moderation);

                productStatus.className =
                    'product-status moderation-' + (moderation || 'undefined');

            }

            updateCodButton();


            // ==================================
            // DESKRIPSI
            // ==================================

            productDescription.textContent =
                product.description || 'Belum ada deskripsi produk.';


            // ==================================
            // SPESIFIKASI
            // ==================================

            specificationList.innerHTML = '';

            const specifications = [
                {
                    label: 'Kondisi',
                    value: product.condition || '-'
                },
                {
                    label: 'Kategori',
                    value: product.category?.name || '-'
                },
                {
                    label: 'Ketersediaan',
                    value: getAvailabilityLabel(availability)
                },
                {
                    label: 'Moderasi',
                    value: getModerationLabel(moderation)
                }
            ];

            specifications.forEach(function (item) {

                const row = document.createElement('div');
                row.className = 'specification-item';

                const label = document.createElement('strong');
                label.textContent = item.label + ': ';

                const value = document.createElement('span');
                value.textContent = item.value;

                row.appendChild(label);
                row.appendChild(value);

                specificationList.appendChild(row);

            });


            // ==================================
            // FOTO PRODUK
            // ==================================

            const images = product.images || [];

            mainImage.innerHTML = '';
            thumbnailList.innerHTML = '';

            if (images.length > 0) {

                const primaryImage = images.find(function (image) {
                    return image.is_primary;
                }) || images[0];

                showMainImage(primaryImage.content_url);

                images.forEach(function (image) {

                    const thumbnail = document.createElement('img');

                    thumbnail.src = image.content_url;
                    thumbnail.alt = product.name || 'Foto produk';

                    thumbnail.addEventListener('click', function () {
                        showMainImage(image.content_url);
                    });

                    thumbnailList.appendChild(thumbnail);

                });

            } else {

                mainImage.textContent = 'Foto produk belum tersedia.';

            }


            // ==================================
            // INFORMASI PENJUAL
            // ==================================

            const sellerName = document.getElementById('sellerName');
            const sellerDescription =
                document.getElementById('sellerDescription');

            if (sellerName) {
                sellerName.textContent =
                    'Informasi penjual belum tersedia';
            }

            if (sellerDescription) {
                sellerDescription.textContent =
                    'Data penjual belum disediakan oleh endpoint detail produk.';
            }


            // ==================================
            // UPDATE FAVORIT
            // ==================================

            if (favoriteButton) {

                favoriteButton.dataset.productId = String(product.id);

                updateFavoriteButton();

            }


            // ==================================
            // PESAN WHATSAPP
            // ==================================

            const messagePreview =
                document.getElementById('messagePreview');

            if (messagePreview) {

                messagePreview.textContent =
                    'Halo, saya tertarik dengan produk ' +
                    product.name +
                    ' dengan harga ' +
                    formatPrice(product.price) +
                    '. Apakah produk ini masih tersedia?';

            }

        } catch (error) {

            console.error(error);

            productName.textContent = 'Produk gagal dimuat';
            productPrice.textContent = '-';

            productStatus.textContent = 'Status tidak dapat dimuat';

            productDescription.textContent =
                'Data produk tidak dapat ditampilkan. Silakan coba kembali.';

            currentProduct = null;
            updateCodButton();

        }

    }


    // ==================================
    // MENAMPILKAN FOTO UTAMA
    // ==================================

    function showMainImage(imageUrl) {

        mainImage.innerHTML = '';

        const image = document.createElement('img');

        image.src = imageUrl;
        image.alt = 'Foto produk';

        mainImage.appendChild(image);

    }


    // ==================================
    // FITUR FAVORIT
    // ==================================

    function getFavorites() {

        try {
            return JSON.parse(localStorage.getItem('fjb_favorites')) || [];
        } catch (error) {
            return [];
        }

    }


    function updateFavoriteButton() {

        if (!favoriteButton || !currentProduct) return;

        const favorites = getFavorites();

        const isFavorite = favorites.some(function (product) {
            return String(product.id) === String(currentProduct.id);
        });

        if (isFavorite) {

            favoriteButton.classList.add('active');
            favoriteIcon.textContent = '♥';
            favoriteText.textContent = 'Hapus dari Favorit';

        } else {

            favoriteButton.classList.remove('active');
            favoriteIcon.textContent = '♡';
            favoriteText.textContent = 'Simpan ke Favorit';

        }

    }


    if (favoriteButton) {

        favoriteButton.addEventListener('click', function () {

            if (!currentProduct) {
                alert('Data produk belum tersedia.');
                return;
            }

            let favorites = getFavorites();

            const isFavorite = favorites.some(function (product) {
                return String(product.id) === String(currentProduct.id);
            });

            if (isFavorite) {

                favorites = favorites.filter(function (product) {
                    return String(product.id) !== String(currentProduct.id);
                });

                alert('Produk dihapus dari favorit.');

            } else {

                favorites.push({
                    id: String(currentProduct.id),
                    name: currentProduct.name,
                    price: formatPrice(currentProduct.price)
                });

                alert('Produk berhasil disimpan ke favorit.');

            }

            localStorage.setItem(
                'fjb_favorites',
                JSON.stringify(favorites)
            );

            updateFavoriteButton();

        });

    }


    // ==================================
    // MODAL COD
    // ==================================

    window.openCodModal = function () {

        if (!currentProduct) {
            alert('Data produk belum tersedia.');
            return;
        }

        if (!canSubmitCod()) {
            alert('Produk belum memenuhi syarat untuk pengajuan COD.');
            return;
        }

        document.getElementById('codModal').classList.add('active');

    };


    window.closeCodModal = function () {

        document.getElementById('codModal').classList.remove('active');

    };


    // ==================================
    // MODAL WHATSAPP
    // ==================================

    window.openWhatsappModal = function () {

        document.getElementById('whatsappModal').classList.add('active');

    };


    window.closeWhatsappModal = function () {

        document.getElementById('whatsappModal').classList.remove('active');

    };


    // ==================================
    // MENUTUP MODAL
    // ==================================

    document.querySelectorAll('.modal-overlay').forEach(function (modal) {

        modal.addEventListener('click', function (event) {

            if (event.target === modal) {
                modal.classList.remove('active');
            }

        });

    });


    // ==================================
    // MENGAMBIL SAFE ZONE
    // ==================================

    async function loadSafeZones() {

        if (!safeZone) return;

        try {

            const response = await fetch('/safe-zones', {
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil lokasi.');
            }

            const result = await response.json();

            safeZone.innerHTML =
                '<option value="">Pilih lokasi pertemuan</option>';

            (result.data || []).forEach(function (location) {

                const option = document.createElement('option');

                option.value = location.id;
                option.textContent = location.name;

                safeZone.appendChild(option);

            });

        } catch (error) {

            console.error(error);

            safeZone.innerHTML =
                '<option value="">Lokasi gagal dimuat</option>';

        }

    }


    // ==================================
    // PENGAJUAN COD
    // ==================================

    if (codForm) {

        codForm.addEventListener('submit', async function (event) {

            event.preventDefault();

            if (codForm.dataset.authenticated !== 'true') {

                alert('Silakan login terlebih dahulu.');
                window.location.href = '/login';

                return;

            }

            if (!canSubmitCod()) {

                alert('Produk tidak tersedia untuk pengajuan COD.');
                return;

            }

            const meetingDate =
                document.getElementById('meetingDate');

            const meetingTime =
                document.getElementById('meetingTime');

            if (!safeZone.value ||
                !meetingDate.value ||
                !meetingTime.value) {

                alert('Silakan lengkapi informasi pertemuan COD.');
                return;

            }

            const scheduledAt =
                meetingDate.value + 'T' + meetingTime.value;

            submitButton.disabled = true;
            submitButton.textContent = 'Mengirim...';

            try {

                const response = await fetch('/transaksi-cod', {

                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content
                    },

                    body: JSON.stringify({
                        product_id: currentProduct.id,
                        campus_location_id: safeZone.value,
                        scheduled_at: scheduledAt
                    })

                });

                const result = await response.json();

                if (!response.ok) {

                    if (response.status === 401) {

                        window.location.href = '/login';
                        return;

                    }

                    if (response.status === 422) {

                        throw new Error(
                            Object.values(result.errors || {})
                                .flat()
                                .join('\n') || 'Data pengajuan tidak valid.'
                        );

                    }

                    throw new Error(
                        result.message || 'Pengajuan COD gagal dikirim.'
                    );

                }

                alert(
                    'Pengajuan COD berhasil dikirim!\nKode transaksi: ' +
                    (result.data?.transaction_code || '-')
                );

                closeCodModal();
                codForm.reset();

            } catch (error) {

                console.error(error);

                alert(error.message || 'Terjadi kesalahan.');

            } finally {

                submitButton.disabled = false;
                submitButton.textContent = 'Kirim Pengajuan COD';

            }

        });

    }


    // ==================================
    // MENYALIN PESAN WHATSAPP
    // ==================================

    window.copyWhatsappMessage = function () {

        const messagePreview =
            document.getElementById('messagePreview');

        const message = messagePreview.textContent.trim();

        if (!currentProduct) {

            alert('Data produk belum tersedia.');
            return;

        }

        navigator.clipboard.writeText(message)

            .then(function () {
                alert('Pesan berhasil disalin!');
            })

            .catch(function () {
                alert('Pesan gagal disalin.');
            });

    };


    // ==================================
    // JALANKAN FUNGSI
    // ==================================

    updateCodButton();

    loadProduct();
    loadSafeZones();

});
