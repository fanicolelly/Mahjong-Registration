document.addEventListener("DOMContentLoaded", function () {
    // State statis sisi frontend untuk pilihan tanggal, slot sementara, dan keranjang booking
    var activeDateLabel = "Jum, 5 Des";
    var cartItems = [];

    var datePills = document.querySelectorAll(".booking-date-pill");
    var toggleButtons = document.querySelectorAll(".booking-toggle-btn");
    var slotButtons = document.querySelectorAll(".booking-slot-btn:not(.disabled)");

    var floatingBar = document.getElementById("bookingFloatingBar");
    var floatingSummary = document.getElementById("bookingFloatingSummary");
    var btnCancelSelection = document.getElementById("btnCancelSelection");
    var btnAddToCart = document.getElementById("btnAddToCart");

    var cartToggleBtn = document.getElementById("cartToggleBtn");
    var cartBadgeCount = document.getElementById("cartBadgeCount");
    var cartModal = document.getElementById("cartModal");
    var cartModalClose = document.getElementById("cartModalClose");
    var cartItemsContainer = document.getElementById("cartItemsContainer");
    var cartTotalPrice = document.getElementById("cartTotalPrice");
    var btnCheckoutCart = document.getElementById("btnCheckoutCart");

    // Helper format Rupiah
    function formatRupiah(angka) {
        return "Rp " + Number(angka).toLocaleString("id-ID");
    }

    // Helper escape teks sebelum masuk innerHTML
    function escapeHtml(teks) {
        return String(teks)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;");
    }

    // 1. Pilihan tanggal statis (hanya highlight visual & label untuk keranjang)
    datePills.forEach(function (pill) {
        pill.addEventListener("click", function () {
            datePills.forEach(function (item) {
                item.classList.remove("active");
            });
            pill.classList.add("active");
            activeDateLabel = pill.getAttribute("data-date-label") || activeDateLabel;
        });
    });

    // 2. Buka / tutup daftar jadwal di setiap kartu meja
    toggleButtons.forEach(function (btn) {
        btn.addEventListener("click", function () {
            var targetId = btn.getAttribute("data-target");
            var grid = document.getElementById(targetId);
            if (!grid) {
                return;
            }

            var isCollapsed = btn.classList.toggle("collapsed");
            grid.style.display = isCollapsed ? "none" : "";
        });
    });

    // 3. Klik kotak jadwal untuk memilih / membatalkan pilihan
    slotButtons.forEach(function (slot) {
        slot.addEventListener("click", function () {
            var statusLabel = slot.querySelector(".booking-slot-status");
            var isSelected = slot.classList.toggle("selected");

            if (statusLabel) {
                statusLabel.textContent = isSelected ? "Terpilih" : "Tersedia";
            }

            updateFloatingBar();
        });
    });

    // Hitung slot yang sedang dipilih dan tampilkan / sembunyikan bar bawah
    function getSelectedSlots() {
        return Array.prototype.slice.call(document.querySelectorAll(".booking-slot-btn.selected"));
    }

    function updateFloatingBar() {
        var selected = getSelectedSlots();

        if (!floatingBar || !floatingSummary) {
            return;
        }

        if (selected.length === 0) {
            floatingBar.classList.remove("active");
            return;
        }

        var totalHarga = 0;
        var tableNames = [];

        selected.forEach(function (slot) {
            var mejaNama = slot.getAttribute("data-meja-nama");
            var harga = parseFloat(slot.getAttribute("data-harga")) || 0;
            totalHarga += harga;
            if (mejaNama && tableNames.indexOf(mejaNama) === -1) {
                tableNames.push(mejaNama);
            }
        });

        floatingSummary.innerHTML =
            "<strong>" + escapeHtml(tableNames.join(", ")) + "</strong> &bull; Terpilih <strong>" +
            selected.length + " jam</strong> &bull; Estimasi <strong>" + formatRupiah(totalHarga) + "</strong>";
        floatingBar.classList.add("active");
    }

    // Hapus semua pilihan slot aktif (saat klik Batal atau setelah masuk keranjang)
    function clearSelection() {
        getSelectedSlots().forEach(function (slot) {
            slot.classList.remove("selected");
            var statusLabel = slot.querySelector(".booking-slot-status");
            if (statusLabel) {
                statusLabel.textContent = "Tersedia";
            }
        });
        updateFloatingBar();
    }

    if (btnCancelSelection) {
        btnCancelSelection.addEventListener("click", clearSelection);
    }

    // 4. Tambah slot terpilih ke keranjang booking (statis di browser)
    if (btnAddToCart) {
        btnAddToCart.addEventListener("click", function () {
            var selected = getSelectedSlots();
            if (selected.length === 0) {
                return;
            }

            // Kelompokkan berdasarkan meja + tanggal
            var grouped = {};
            selected.forEach(function (slot) {
                var mejaId = slot.getAttribute("data-meja-id");
                var mejaNama = slot.getAttribute("data-meja-nama");
                var harga = parseFloat(slot.getAttribute("data-harga")) || 0;
                var waktuId = slot.getAttribute("data-waktu-id");
                var waktuLabel = slot.getAttribute("data-waktu-label");
                var key = mejaId + "|" + activeDateLabel;

                if (!grouped[key]) {
                    grouped[key] = {
                        mejaId: mejaId,
                        mejaNama: mejaNama,
                        tanggal: activeDateLabel,
                        hargaPerJam: harga,
                        slots: []
                    };
                }

                grouped[key].slots.push({
                    waktuId: waktuId,
                    waktuLabel: waktuLabel
                });
            });

            // Gabungkan ke cartItems (hindari duplikat jam yang sama pada meja & tanggal yang sama)
            Object.keys(grouped).forEach(function (key) {
                var group = grouped[key];
                var existing = cartItems.find(function (item) {
                    return item.mejaId === group.mejaId && item.tanggal === group.tanggal;
                });

                if (existing) {
                    group.slots.forEach(function (newSlot) {
                        var already = existing.slots.some(function (s) {
                            return s.waktuId === newSlot.waktuId;
                        });
                        if (!already) {
                            existing.slots.push(newSlot);
                        }
                    });
                } else {
                    cartItems.push(group);
                }
            });

            clearSelection();
            renderCart();
        });
    }

    // 5. Render badge dan isi modal keranjang
    function renderCart() {
        var totalSlots = 0;
        var grandTotal = 0;

        cartItems.forEach(function (item) {
            totalSlots += item.slots.length;
            grandTotal += item.slots.length * item.hargaPerJam;
        });

        if (cartBadgeCount) {
            cartBadgeCount.textContent = String(totalSlots);
        }

        if (cartTotalPrice) {
            cartTotalPrice.textContent = formatRupiah(grandTotal);
        }

        if (!cartItemsContainer) {
            return;
        }

        if (cartItems.length === 0) {
            cartItemsContainer.innerHTML =
                '<p class="text-sm text-gray-500 text-center py-6">Keranjang booking masih kosong. Silakan pilih slot waktu pada meja yang tersedia.</p>';
            return;
        }

        var html = "";
        cartItems.forEach(function (item, index) {
            var daftarJam = item.slots.map(function (s) {
                return s.waktuLabel;
            }).join(", ");
            var subtotal = item.slots.length * item.hargaPerJam;

            html +=
                '<div class="booking-cart-item">' +
                    '<div>' +
                        '<div class="font-heading font-bold text-burgundy text-base">' + escapeHtml(item.mejaNama) + '</div>' +
                        '<div class="text-xs text-gray-600 mt-0.5">' + escapeHtml(item.tanggal) + ' &bull; ' + item.slots.length + ' jam</div>' +
                        '<div class="text-xs font-medium text-mahjong-red mt-1">' + escapeHtml(daftarJam) + '</div>' +
                        '<div class="text-xs font-bold text-burgundy mt-1.5">' + formatRupiah(subtotal) + '</div>' +
                    '</div>' +
                    '<button type="button" class="booking-cart-remove" data-cart-index="' + index + '" title="Hapus dari keranjang">' +
                        '<i class="fa-solid fa-trash-can"></i>' +
                    '</button>' +
                '</div>';
        });

        cartItemsContainer.innerHTML = html;

        // Event hapus per item di keranjang
        cartItemsContainer.querySelectorAll(".booking-cart-remove").forEach(function (btn) {
            btn.addEventListener("click", function () {
                var idx = parseInt(btn.getAttribute("data-cart-index"), 10);
                if (!isNaN(idx)) {
                    cartItems.splice(idx, 1);
                    renderCart();
                }
            });
        });
    }

    // Buka & tutup modal keranjang dari ikon keranjang di navbar
    if (cartToggleBtn && cartModal) {
        cartToggleBtn.addEventListener("click", function () {
            renderCart();
            cartModal.classList.add("active");
        });
    }

    if (cartModalClose && cartModal) {
        cartModalClose.addEventListener("click", function () {
            cartModal.classList.remove("active");
        });
    }

    if (cartModal) {
        cartModal.addEventListener("click", function (event) {
            if (event.target === cartModal) {
                cartModal.classList.remove("active");
            }
        });
    }

    if (btnCheckoutCart) {
        btnCheckoutCart.addEventListener("click", function () {
            if (cartItems.length === 0) {
                alert("Keranjang booking masih kosong.");
                return;
            }
            alert("Tampilan keranjang berhasil dibuat! Proses simpan booking ke database akan disambungkan pada tahap berikutnya.");
        });
    }

    // Inisialisasi tampilan keranjang awal
    renderCart();
});
