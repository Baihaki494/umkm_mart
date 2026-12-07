
document.addEventListener("DOMContentLoaded", function () {

    // 1. Konfirmasi sebelum menghapus data
    const deleteButtons = document.querySelectorAll(".btn-delete");

    deleteButtons.forEach(function (button) {
        button.addEventListener("click", function (event) {
            const confirmDelete = confirm(
                "Apakah Anda yakin ingin menghapus data ini?"
            );

            if (!confirmDelete) {
                event.preventDefault();
            }
        });
    });


    // 2. Toggle tampil dan sembunyikan password
    const passwordToggles = document.querySelectorAll(".toggle-password");

    passwordToggles.forEach(function (toggle) {
        toggle.addEventListener("click", function () {
            const input = document.querySelector(
                this.dataset.target
            );

            if (!input) return;

            if (input.type === "password") {
                input.type = "text";
                this.textContent = "Sembunyikan";
            } else {
                input.type = "password";
                this.textContent = "Tampilkan";
            }
        });
    });


    // 3. Preview gambar sebelum upload
    const imageInput = document.querySelector("#gambar");
    const imagePreview = document.querySelector("#image-preview");

    if (imageInput && imagePreview) {
        imageInput.addEventListener("change", function () {
            const file = this.files[0];

            if (!file) {
                imagePreview.style.display = "none";
                return;
            }

            if (!file.type.startsWith("image/")) {
                alert("File harus berupa gambar.");
                this.value = "";
                imagePreview.style.display = "none";
                return;
            }

            imagePreview.src = URL.createObjectURL(file);
            imagePreview.style.display = "block";
        });
    }


    // 4. Tombol tambah dan kurang jumlah produk
    const quantityInputs = document.querySelectorAll(".quantity-input");

    quantityInputs.forEach(function (input) {
        const wrapper = document.createElement("div");

        wrapper.style.display = "flex";
        wrapper.style.alignItems = "center";
        wrapper.style.gap = "8px";

        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const minusButton = document.createElement("button");
        minusButton.type = "button";
        minusButton.textContent = "-";

        const plusButton = document.createElement("button");
        plusButton.type = "button";
        plusButton.textContent = "+";

        [minusButton, plusButton].forEach(function (button) {
            button.style.width = "35px";
            button.style.height = "35px";
            button.style.border = "none";
            button.style.borderRadius = "5px";
            button.style.background = "#1e40af";
            button.style.color = "white";
            button.style.cursor = "pointer";
        });

        wrapper.insertBefore(minusButton, input);
        wrapper.appendChild(plusButton);

        minusButton.addEventListener("click", function () {
            const min = Number(input.min) || 1;
            const current = Number(input.value) || min;

            input.value = Math.max(min, current - 1);
            input.dispatchEvent(new Event("change", { bubbles: true }));
        });

        plusButton.addEventListener("click", function () {
            const min = Number(input.min) || 1;
            const max = Number(input.max) || Infinity;
            const current = Number(input.value) || min;

            input.value = Math.min(max, current + 1);
            input.dispatchEvent(new Event("change", { bubbles: true }));
        });
    });


    // 5. Konfirmasi sebelum checkout
    const checkoutForms = document.querySelectorAll(".checkout-form");

    checkoutForms.forEach(function (form) {
        form.addEventListener("submit", function (event) {
            const confirmCheckout = confirm(
                "Apakah Anda yakin ingin membuat pesanan ini?"
            );

            if (!confirmCheckout) {
                event.preventDefault();
            }
        });
    });

});