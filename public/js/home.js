
document.addEventListener("DOMContentLoaded", function () {
    const productGrid = document.getElementById("productGrid");

    if (!productGrid) return;

    // Mengubah status produk menjadi teks
    function getAvailabilityLabel(status) {
        switch (status) {
            case "available":
                return "Tersedia";

            case "reserved":
                return "Sedang Dipesan";

            case "sold_out":
                return "Habis Terjual";

            case "archived":
                return "Diarsipkan";

            default:
                return "Status tidak diketahui";
        }
    }

    // Mengambil data produk dari backend
    async function loadProducts() {
        try {
            const response = await fetch("/produk", {
                headers: {
                    "Accept": "application/json"
                }
            });

            if (!response.ok) {
                throw new Error("Gagal mengambil data produk");
            }

            const result = await response.json();
            const products = result.data || [];

            productGrid.innerHTML = "";

            if (products.length === 0) {
                productGrid.innerHTML =
                    "<p>Belum ada produk yang tersedia.</p>";
                return;
            }

            products.forEach(function (product) {
                const card = document.createElement("div");
                card.className = "product-card";

                const primaryImage = product.images?.find(
                    image => image.is_primary
                ) || product.images?.[0];

                const imageUrl = primaryImage
                    ? primaryImage.content_url
                    : "";

                const availability = product.availability_status;
                const availabilityLabel =
                    getAvailabilityLabel(availability);

                card.innerHTML = `
                    <div class="product-image">
                        ${
                            imageUrl
                                ? `<img src="${imageUrl}" alt="Foto produk">`
                                : "<span>Foto belum tersedia</span>"
                        }
                    </div>

                    <div class="product-info">
                        <h3></h3>
                        <p class="product-price"></p>
                        <p class="product-location"></p>

                        <span class="availability-status"></span>

                        <a href="/detail-produk?id=${encodeURIComponent(product.id)}"
                           class="buy-button">
                            Lihat Detail
                        </a>
                    </div>
                `;

                card.querySelector("h3").textContent = product.name;

                card.querySelector(".product-price").textContent =
                    "Rp " + Number(product.price).toLocaleString("id-ID");

                card.querySelector(".product-location").textContent =
                    product.category?.name || "Kategori lainnya";

                card.querySelector(".availability-status").textContent =
                    availabilityLabel;

                card.querySelector(".availability-status").className =
                    "availability-status status-" + availability;

                productGrid.appendChild(card);
            });

        } catch (error) {
            console.error(error);

            productGrid.innerHTML =
                "<p>Produk gagal dimuat. Silakan coba lagi.</p>";
        }
    }

    loadProducts();
});
