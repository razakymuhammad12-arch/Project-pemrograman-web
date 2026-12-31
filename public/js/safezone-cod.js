document.addEventListener("DOMContentLoaded", function () {

    const pins = document.querySelectorAll(".map-pin");
    const cards = document.querySelectorAll(".zone-card");
    const activeLabel = document.getElementById("active-pin-label");

    // Memilih lokasi COD
    function selectZone(id) {

        // Mengaktifkan titik pada denah
        pins.forEach(function (pin) {
            const isActive = pin.dataset.zone === id;

            pin.classList.toggle("active", isActive);
            pin.setAttribute("aria-pressed", isActive);
        });

        // Mengaktifkan kartu lokasi
        cards.forEach(function (card) {
            const isActive = card.dataset.zone === id;

            card.classList.toggle("active", isActive);
            card.setAttribute("aria-pressed", isActive);
        });

        // Mengubah nama lokasi aktif
        const selectedCard = document.querySelector(
            '.zone-card[data-zone="' + id + '"]'
        );

        if (selectedCard && activeLabel) {

            const title = selectedCard.querySelector(
                ".zone-heading strong"
            );

            if (title) {
                activeLabel.textContent = id + ". " + title.textContent;
            }
        }
    }

    // Klik titik pada denah
    pins.forEach(function (pin) {
        pin.addEventListener("click", function () {
            selectZone(pin.dataset.zone);
        });
    });

    // Klik kartu lokasi
    cards.forEach(function (card) {
        card.addEventListener("click", function () {
            selectZone(card.dataset.zone);
        });
    });

    // Mengaktifkan lokasi pertama saat halaman dibuka
    selectZone("1");

});