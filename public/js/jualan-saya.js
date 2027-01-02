
document.addEventListener("DOMContentLoaded", function () {

    const productList = document.getElementById("productList");
    const emptyProducts = document.getElementById("emptyProducts");
    const filterButtons = document.querySelectorAll(".filter-button");

    // Data produk sementara.
    // Nantinya akan diisi dari backend.
    const products = [];

    // Mengubah status moderasi menjadi teks.
    function getStatusName(status) {

        const statusList = {
            pending: "Menunggu Persetujuan",
            approved: "Disetujui",
            rejected: "Ditolak"
        };

        return statusList[status] || "Status Tidak Diketahui";
    }

    // Mengubah status ketersediaan menjadi teks.
    function getAvailabilityName(status) {

        const statusList = {
            available: "Tersedia",
            reserved: "Sedang Dipesan",
            sold_out: "Habis Terjual",
            archived: "Diarsipkan"
        };

        return statusList[status] || "Tidak Diketahui";
    }

    // Memeriksa produk berdasarkan filter.
    function checkFilter(product, filter) {

        if (filter === "semua") {
            return true;
        }

        if (filter === "menunggu") {
            return product.moderation_status === "pending";
        }

        if (filter === "tayang") {
            return product.moderation_status === "approved" &&
                product.availability_status === "available";
        }

        if (filter === "booking") {
            return product.availability_status === "reserved";
        }

        if (filter === "terjual") {
            return product.availability_status === "sold_out";
        }

        if (filter === "ditolak") {
            return product.moderation_status === "rejected";
        }

        return false;
    }

    // Menampilkan daftar produk.
    function renderProducts(filter = "semua") {

        productList.innerHTML = "";

        const filteredProducts = products.filter(function (product) {
            return checkFilter(product, filter);
        });

        if (filteredProducts.length === 0) {

            emptyProducts.style.display = "block";

            return;
        }

        emptyProducts.style.display = "none";

        filteredProducts.forEach(function (product) {

            const card = document.createElement("div");

            card.className = "product-card";

            const info = document.createElement("div");
            info.className = "product-info";

            const name = document.createElement("h3");
            name.textContent = product.name;

            const price = document.createElement("p");
            price.textContent = "Rp " +
                Number(product.price).toLocaleString("id-ID");

            const status = document.createElement("span");
            status.className =
                "product-status status-" + product.moderation_status;
            status.textContent = getStatusName(product.moderation_status);

            const availability = document.createElement("span");
            availability.className =
                "availability-status status-" + product.availability_status;
            availability.textContent =
                getAvailabilityName(product.availability_status);

            info.appendChild(name);
            info.appendChild(price);
            info.appendChild(status);
            info.appendChild(availability);

            card.appendChild(info);

            productList.appendChild(card);

        });

    }

    // Mengatur tombol filter.
    filterButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            filterButtons.forEach(function (item) {
                item.classList.remove("active");
            });

            button.classList.add("active");

            const filter = button.dataset.filter;

            renderProducts(filter);

        });

    });

    // Menampilkan kondisi awal.
    renderProducts();

});
