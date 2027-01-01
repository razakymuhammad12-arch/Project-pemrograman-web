document.addEventListener('DOMContentLoaded', function() {

    const favoriteList = document.getElementById('favoriteList');
    const emptyFavorite = document.getElementById('emptyFavorite');
    const favoriteCount = document.getElementById('favoriteCount');
    const favoriteTotal = document.getElementById('favoriteTotal');

    // Mengambil data favorit dari localStorage
    function getFavorites() {
        return JSON.parse(localStorage.getItem('fjb_favorites')) || [];
    }

    // Menampilkan produk favorit
    function showFavorites() {

        const favorites = getFavorites();

        favoriteList.innerHTML = '';

        favoriteCount.innerText = favorites.length;
        favoriteTotal.innerText = favorites.length + ' barang';

        if (favorites.length === 0) {
            emptyFavorite.style.display = 'block';
            favoriteList.style.display = 'none';
            return;
        }

        emptyFavorite.style.display = 'none';
        favoriteList.style.display = 'grid';

        favorites.forEach(function(product) {

            const card = document.createElement('div');
            card.className = 'favorite-card';

            const image = document.createElement('div');
            image.className = 'favorite-image';
            image.innerText = 'Foto produk';

            const info = document.createElement('div');
            info.className = 'favorite-info';

            const name = document.createElement('h3');
            name.innerText = product.name || 'Nama Produk';

            const price = document.createElement('p');
            price.className = 'favorite-price';
            price.innerText = product.price || 'Harga belum tersedia';

            const actions = document.createElement('div');
            actions.className = 'favorite-actions';

            const detailButton = document.createElement('a');
            detailButton.className = 'detail-button';
            detailButton.href = '/detail-produk';
            detailButton.innerText = 'Lihat Detail';

            const removeButton = document.createElement('button');
            removeButton.className = 'remove-button';
            removeButton.type = 'button';
            removeButton.innerText = 'Hapus';

            removeButton.addEventListener('click', function() {
                removeFavorite(product.id);
            });

            actions.appendChild(detailButton);
            actions.appendChild(removeButton);

            info.appendChild(name);
            info.appendChild(price);
            info.appendChild(actions);

            card.appendChild(image);
            card.appendChild(info);

            favoriteList.appendChild(card);

        });

    }

    // Menghapus produk dari favorit
    function removeFavorite(productId) {

        let favorites = getFavorites();

        favorites = favorites.filter(function(product) {
            return product.id !== productId;
        });

        localStorage.setItem('fjb_favorites', JSON.stringify(favorites));

        showFavorites();

    }

    // Menampilkan data ketika halaman dibuka
    showFavorites();

});
