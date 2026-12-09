
document.addEventListener("DOMContentLoaded", function () {

    // MENU NAVIGASI MOBILE
    const menuToggle = document.getElementById("menuToggle");
    const navMenu = document.getElementById("navMenu");

    menuToggle.addEventListener("click", function () {
        navMenu.classList.toggle("active");
    });

    // TUTUP MENU SETELAH MEMILIH NAVIGASI
    document.querySelectorAll("#navMenu a").forEach(function (link) {
        link.addEventListener("click", function () {
            navMenu.classList.remove("active");
        });
    });

    // PILIH SEPEDA
    const bikeButtons = document.querySelectorAll(".btn-select");

    bikeButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const bikeName = this.dataset.bike;
            const bikePrice = Number(this.dataset.price);

            const selectedBike = {
                nama: bikeName,
                harga: bikePrice
            };

            localStorage.setItem(
                "selectedBike",
                JSON.stringify(selectedBike)
            );

            alert(
                "Kamu memilih " + bikeName +
                "\nHarga: Rp" +
                bikePrice.toLocaleString("id-ID") +
                " / jam\n\nPilihan berhasil disimpan."
            );

            // Login dan proses booking akan dihubungkan
            // setelah halaman pelanggan selesai dibuat.
        });

    });

    console.log("SaVi Ride Frontend berhasil dijalankan!");

});
