document.addEventListener("DOMContentLoaded", function () {

    const requestList = document.getElementById("requestList");
    const emptyRequest = document.getElementById("emptyRequest");

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    // Mengambil permintaan COD dari backend
    async function loadRequests() {

        try {
            const response = await fetch("/transaksi-cod/riwayat?status=pending&per_page=100", {
                headers: {
                    "Accept": "application/json"
                }
            });

            if (!response.ok) {
                throw new Error("Gagal mengambil permintaan COD");
            }

            const result = await response.json();

            const transactions = result.data || [];

            // Hanya menampilkan transaksi sebagai penjual
            const requests = transactions.filter(transaction =>
                transaction.viewer_role === "seller" &&
                transaction.status === "pending"
            );

            requestList.innerHTML = "";

            if (requests.length === 0) {
                emptyRequest.style.display = "block";
                return;
            }

            emptyRequest.style.display = "none";

            requests.forEach(transaction => {

                const card = document.createElement("div");
                card.className = "request-card";

                const buyerName = transaction.buyer?.name || "-";
                const productName = transaction.product?.name || "Produk tidak tersedia";
                const locationName = transaction.campus_location?.name || "-";

                const schedule = transaction.scheduled_at
                    ? new Date(transaction.scheduled_at).toLocaleString("id-ID", {
                        dateStyle: "long",
                        timeStyle: "short",
                        timeZone: "Asia/Jakarta"
                    })
                    : "-";

                card.innerHTML = `
                    <h3>${escapeHTML(productName)}</h3>

                    <span class="request-status">
                        Menunggu Konfirmasi
                    </span>

                    <div class="request-info">

                        <div class="info-item">
                            <strong>Nama Pembeli</strong>
                            ${escapeHTML(buyerName)}
                        </div>

                        <div class="info-item">
                            <strong>Kode Transaksi</strong>
                            ${escapeHTML(transaction.transaction_code || "-")}
                        </div>

                        <div class="info-item">
                            <strong>Lokasi Pertemuan</strong>
                            ${escapeHTML(locationName)}
                        </div>

                        <div class="info-item">
                            <strong>Jadwal Pertemuan</strong>
                            ${escapeHTML(schedule)}
                        </div>

                    </div>

                    <div class="request-actions">

                        <button class="accept-button" data-id="${transaction.id}">
                            Terima COD
                        </button>

                        <button class="reject-button" data-id="${transaction.id}">
                            Tolak COD
                        </button>

                    </div>
                `;

                requestList.appendChild(card);
            });

            addActionEvents();

        } catch (error) {
            requestList.innerHTML = `
                <p>Permintaan COD gagal dimuat. Silakan coba lagi.</p>
            `;
            emptyRequest.style.display = "none";
            console.error(error);
        }
    }

    // Mengamankan teks dari data backend sebelum ditampilkan
    function escapeHTML(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[char];
        });
    }

    // Tombol menerima dan menolak COD
    function addActionEvents() {

        document.querySelectorAll(".accept-button").forEach(button => {

            button.addEventListener("click", function () {

                const id = this.dataset.id;

                if (confirm("Apakah kamu yakin ingin menerima permintaan COD ini?")) {
                    updateRequest(id, "accept");
                }

            });

        });

        document.querySelectorAll(".reject-button").forEach(button => {

            button.addEventListener("click", function () {

                const id = this.dataset.id;

                if (confirm("Apakah kamu yakin ingin menolak permintaan COD ini?")) {
                    updateRequest(id, "reject");
                }

            });

        });

    }

    // Mengirim keputusan ke backend
    async function updateRequest(id, action) {

        try {
            const response = await fetch(`/transaksi-cod/${id}/${action}`, {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": csrfToken
                }
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || "Permintaan gagal diproses");
            }

            alert(
                action === "accept"
                    ? "Permintaan COD berhasil diterima."
                    : "Permintaan COD berhasil ditolak."
            );

            loadRequests();

        } catch (error) {
            alert(error.message);
            console.error(error);
        }

    }

    loadRequests();

});