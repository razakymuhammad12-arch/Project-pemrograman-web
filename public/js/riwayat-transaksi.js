
document.addEventListener("DOMContentLoaded", function () {

    const transactionList = document.getElementById("transactionList");
    const emptyTransaction = document.getElementById("emptyTransaction");

    const cancelModal = document.getElementById("cancelModal");
    const cancelForm = document.getElementById("cancelForm");
    const cancellationReason = document.getElementById("cancellationReason");
    const closeCancelModal = document.getElementById("closeCancelModal");

    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    let transactions = [];
    let selectedTransactionId = null;

    // Mengambil riwayat transaksi dari backend
    async function loadTransactions() {
        try {
            transactionList.innerHTML = "<p>Memuat riwayat transaksi...</p>";

            const response = await fetch("/transaksi-cod/riwayat?per_page=100", {
                headers: {
                    "Accept": "application/json"
                }
            });

            if (!response.ok) {
                throw new Error("Riwayat transaksi gagal dimuat.");
            }

            const result = await response.json();

            transactions = result.data || [];

            renderTransactions();

        } catch (error) {
            transactionList.innerHTML = `
                <p>Riwayat transaksi belum dapat dimuat.
                Pastikan kamu sudah login.</p>
            `;

            emptyTransaction.style.display = "none";

            console.error(error);
        }
    }

    // Mengamankan teks sebelum ditampilkan
    function escapeHTML(value) {
        return String(value ?? "-").replace(/[&<>"']/g, function (char) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[char];
        });
    }

    // Format tanggal
    function formatDate(value) {
        if (!value) return "-";

        return new Date(value).toLocaleString("id-ID", {
            dateStyle: "long",
            timeStyle: "short",
            timeZone: "Asia/Jakarta"
        });
    }

    // Nama status transaksi dari backend
    function getStatusName(status) {
        const names = {
            pending: "Menunggu Konfirmasi",
            accepted: "Menunggu Check-in di Lokasi",
            check_in: "Transaksi Sedang Berlangsung",
            completed: "Transaksi Selesai",
            cancelled: "Dibatalkan",
            rejected: "Ditolak",
            expired: "Kedaluwarsa"
        };

        return names[status] || "Status Tidak Diketahui";
    }

    // Menentukan progress transaksi
    function getProgress(status) {
        const progress = {
            pending: 1,
            accepted: 2,
            check_in: 3,
            completed: 4,
            rejected: 0,
            cancelled: 0,
            expired: 0
        };

        return progress[status] ?? 0;
    }

    // Menampilkan daftar transaksi
    function renderTransactions(filter = "all") {

        let filteredTransactions = transactions;

        if (filter === "pending") {
            filteredTransactions = transactions.filter(item =>
                item.status === "pending"
            );
        }

        if (filter === "active") {
            filteredTransactions = transactions.filter(item =>
                ["accepted", "check_in"].includes(item.status)
            );
        }

        if (filter === "completed") {
            filteredTransactions = transactions.filter(item =>
                item.status === "completed"
            );
        }

        if (filter === "cancelled") {
            filteredTransactions = transactions.filter(item =>
                ["cancelled", "rejected", "expired"].includes(item.status)
            );
        }

        transactionList.innerHTML = "";

        if (filteredTransactions.length === 0) {
            emptyTransaction.style.display = "block";
            return;
        }

        emptyTransaction.style.display = "none";

        filteredTransactions.forEach(transaction => {

            const productName = transaction.product?.name || "Produk tidak tersedia";
            const buyerName = transaction.buyer?.name || "-";
            const sellerName = transaction.seller?.name || "-";
            const locationName = transaction.campus_location?.name || "-";

            // Pembatalan hanya ditampilkan untuk pembeli
            const canCancel =
                transaction.viewer_role === "buyer" &&
                ["pending", "accepted"].includes(transaction.status);

            const progress = getProgress(transaction.status);

            const card = document.createElement("div");
            card.className = "transaction-card";

            card.innerHTML = `
                <div class="transaction-header">

                    <div>
                        <p class="transaction-code">Kode transaksi</p>
                        <h2>${escapeHTML(transaction.transaction_code)}</h2>
                    </div>

                    <span class="transaction-status status-${escapeHTML(transaction.status)}">
                        ${escapeHTML(getStatusName(transaction.status))}
                    </span>

                </div>

                ${progress > 0 ? `
                    <div class="transaction-progress">

                        ${createProgress(1, "Pengajuan COD", progress)}
                        ${createProgress(2, "Disetujui penjual", progress)}
                        ${createProgress(3, "Check-in lokasi", progress)}
                        ${createProgress(4, "Check-out selesai", progress)}

                    </div>
                ` : `
                    <div class="transaction-progress">
                        <p class="transaction-final-status">
                            ${escapeHTML(getStatusName(transaction.status))}
                        </p>
                    </div>
                `}

                <div class="transaction-body">

                    <div class="transaction-details">

                        <div class="detail-item">
                            <span>Barang</span>
                            <strong>${escapeHTML(productName)}</strong>
                        </div>

                        <div class="detail-item">
                            <span>Penjual</span>
                            <strong>${escapeHTML(sellerName)}</strong>
                        </div>

                        <div class="detail-item">
                            <span>Pembeli</span>
                            <strong>${escapeHTML(buyerName)}</strong>
                        </div>

                        <div class="detail-item">
                            <span>Safe Zone pertemuan</span>
                            <strong>${escapeHTML(locationName)}</strong>
                        </div>

                        <div class="detail-item">
                            <span>Jadwal</span>
                            <strong>${escapeHTML(formatDate(transaction.scheduled_at))}</strong>
                        </div>

                        <div class="detail-item">
                            <span>Harga transaksi</span>
                            <strong>Rp${Number(transaction.agreed_price || 0).toLocaleString("id-ID")}</strong>
                        </div>

                    </div>

                    <div class="transaction-actions">

                        ${canCancel ? `
                            <button
                                class="cancel-button"
                                data-id="${Number(transaction.id)}">
                                Batalkan COD
                            </button>
                        ` : ""}

                    </div>

                </div>
            `;

            transactionList.appendChild(card);

        });

        addCancelEvents();
    }

    // Membuat tahapan progress
    function createProgress(number, title, currentProgress) {

        let className = "";

        if (number < currentProgress) {
            className = "done";
        } else if (number === currentProgress) {
            className = "current";
        }

        return `
            <div class="progress-step ${className}">

                <div class="progress-number">
                    ${number}
                </div>

                <div class="progress-info">
                    <strong>${title}</strong>
                </div>

            </div>
        `;
    }

    // Membuka modal pembatalan
    function addCancelEvents() {
        document.querySelectorAll(".cancel-button").forEach(button => {

            button.addEventListener("click", function () {

                selectedTransactionId = this.dataset.id;

                cancellationReason.value = "";

                cancelModal.style.display = "flex";

            });

        });
    }

    // Menutup modal
    closeCancelModal.addEventListener("click", function () {

        cancelModal.style.display = "none";
        selectedTransactionId = null;

    });

    // Mengirim pembatalan ke backend
    cancelForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        if (!selectedTransactionId) return;

        const reason = cancellationReason.value.trim();

        if (!reason) {
            alert("Alasan pembatalan wajib diisi.");
            return;
        }

        const confirmCancel = confirm(
            "Apakah kamu yakin ingin membatalkan transaksi ini?"
        );

        if (!confirmCancel) return;

        try {

            const response = await fetch(
                `/transaksi-cod/${selectedTransactionId}/cancel`,
                {
                    method: "POST",

                    headers: {
                        "Accept": "application/json",
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken
                    },

                    body: JSON.stringify({
                        cancellation_reason: reason
                    })
                }
            );

            const result = await response.json();

            if (!response.ok) {
                throw new Error(
                    result.message || "Pembatalan transaksi gagal."
                );
            }

            alert("Transaksi berhasil dibatalkan.");

            cancelModal.style.display = "none";

            selectedTransactionId = null;

            loadTransactions();

        } catch (error) {

            alert(error.message);
            console.error(error);

        }

    });

    // Filter transaksi
    document.querySelectorAll(".filter-button").forEach(button => {

        button.addEventListener("click", function () {

            document.querySelectorAll(".filter-button").forEach(item => {
                item.classList.remove("active");
            });

            this.classList.add("active");

            renderTransactions(this.dataset.filter);

        });

    });

    // Memuat transaksi pertama kali
    loadTransactions();

});
