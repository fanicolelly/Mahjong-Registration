document.addEventListener("DOMContentLoaded", function () {
    var topbar = document.getElementById("bookingTopbar");
    var todayIso = (topbar && topbar.getAttribute("data-today")) || "";
    var maxDateIso = (topbar && topbar.getAttribute("data-max-date")) || "";
    var activeDateIso = (topbar && topbar.getAttribute("data-selected-date")) || todayIso;
    var activeDateLabel = (topbar && topbar.getAttribute("data-selected-label")) || "";
    var activeWeek = parseInt((topbar && topbar.getAttribute("data-active-week")) || "0", 10);

    var cartItems = [];
    var holidayCache = {}; // Cache hari libur nasional Indonesia per tahun dari API publik
    var currentFilter = { start: "00:00", end: "24:00", label: "Filter Waktu" };

    var dateListEl = document.getElementById("bookingDateList");
    var btnWeekPrev = document.getElementById("btnWeekPrev");
    var btnWeekNext = document.getElementById("btnWeekNext");
    var toggleButtons = document.querySelectorAll(".booking-toggle-btn");
    var allSlotButtons = document.querySelectorAll(".booking-slot-btn");
    var footerEl = document.querySelector(".footer");

    var floatingBar = document.getElementById("bookingFloatingBar");
    var floatingSummary = document.getElementById("bookingFloatingSummary");
    var btnCancelSelection = document.getElementById("btnCancelSelection");
    var btnAddToCart = document.getElementById("btnAddToCart");

    // Elemen Kalender Interaktif
    var btnPilihTanggal = document.getElementById("btnPilihTanggal");
    var pilihTanggalLabel = document.getElementById("pilihTanggalLabel");
    var calendarDropdown = document.getElementById("calendarDropdown");
    var calendarMonthTitle = document.getElementById("calendarMonthTitle");
    var calendarGrid = document.getElementById("calendarGrid");
    var calPrevMonth = document.getElementById("calPrevMonth");
    var calNextMonth = document.getElementById("calNextMonth");
    var calTodayBtn = document.getElementById("calTodayBtn");
    var calendarSelectedInfo = document.getElementById("calendarSelectedInfo");
    var calendarHolidayTag = document.getElementById("calendarHolidayTag");
    var btnTutupCalendar = document.getElementById("btnTutupCalendar");

    // Elemen Filter Waktu
    var filterWaktuBtn = document.getElementById("filterWaktuBtn");
    var filterWaktuLabel = document.getElementById("filterWaktuLabel");
    var filterWaktuDropdown = document.getElementById("filterWaktuDropdown");
    var filterPresets = document.querySelectorAll(".booking-filter-preset");
    var filterJamMulai = document.getElementById("filterJamMulai");
    var filterJamSelesai = document.getElementById("filterJamSelesai");
    var filterWaktuApply = document.getElementById("filterWaktuApply");
    var filterWaktuReset = document.getElementById("filterWaktuReset");

    // Elemen Keranjang
    var cartToggleBtn = document.getElementById("cartToggleBtn");
    var cartBadgeCount = document.getElementById("cartBadgeCount");
    var cartModal = document.getElementById("cartModal");
    var cartModalClose = document.getElementById("cartModalClose");
    var cartItemsContainer = document.getElementById("cartItemsContainer");
    var cartTotalPrice = document.getElementById("cartTotalPrice");
    var btnCheckoutCart = document.getElementById("btnCheckoutCart");

    var namaHariPanjang = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
    var namaBulanPanjang = [
        "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ];
    var namaBulanSingkat = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

    // Parsing ISO YYYY-MM-DD ke objek tahun/bulan/hari
    function parseIso(iso) {
        var parts = String(iso).split("-");
        return {
            year: parseInt(parts[0], 10),
            month: parseInt(parts[1], 10) - 1,
            day: parseInt(parts[2], 10)
        };
    }

    function toIso(year, monthIndex, day) {
        var m = String(monthIndex + 1).padStart(2, "0");
        var d = String(day).padStart(2, "0");
        return year + "-" + m + "-" + d;
    }

    var parsedActive = parseIso(activeDateIso || "2026-01-01");
    var viewYear = parsedActive.year;
    var viewMonth = parsedActive.month;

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

    // =========================================================================
    // 1. API HARI LIBUR NASIONAL INDONESIA (Date Nager API) & RENDER KALENDER
    // =========================================================================
    function loadHolidaysForYear(year) {
        if (holidayCache[year]) {
            return Promise.resolve(holidayCache[year]);
        }

        var controller = typeof AbortController !== "undefined" ? new AbortController() : null;
        var timer = controller ? setTimeout(function () { controller.abort(); }, 2500) : null;

        return fetch("https://date.nager.at/api/v3/PublicHolidays/" + year + "/ID", {
            signal: controller ? controller.signal : undefined
        })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error("Holiday API unavailable");
                }
                return res.json();
            })
            .then(function (list) {
                var map = {};
                if (Array.isArray(list)) {
                    list.forEach(function (item) {
                        if (item && item.date) {
                            map[item.date] = item.localName || item.name || "Hari Libur Nasional";
                        }
                    });
                }
                holidayCache[year] = map;
                return map;
            })
            .catch(function () {
                holidayCache[year] = {};
                return {};
            })
            .finally(function () {
                if (timer) {
                    clearTimeout(timer);
                }
            });
    }

    function updateHolidayPreview() {
        if (!calendarSelectedInfo || !calendarHolidayTag) {
            return;
        }
        var p = parseIso(activeDateIso);
        var dt = new Date(p.year, p.month, p.day);
        calendarSelectedInfo.textContent =
            namaHariPanjang[dt.getDay()] + ", " + p.day + " " + namaBulanSingkat[p.month] + " " + p.year;

        var yearHolidays = holidayCache[p.year] || {};
        var holidayName = yearHolidays[activeDateIso];
        if (holidayName) {
            calendarHolidayTag.textContent = "Libur Nasional: " + holidayName;
            calendarHolidayTag.style.display = "inline-block";
        } else {
            calendarHolidayTag.textContent = "";
            calendarHolidayTag.style.display = "none";
        }
    }

    function renderCalendar() {
        if (!calendarGrid || !calendarMonthTitle) {
            return;
        }

        calendarMonthTitle.textContent = namaBulanPanjang[viewMonth] + " " + viewYear;

        // Batasi agar tidak bisa mundur ke bulan sebelum bulan ini atau maju melewati bulan batas 2 minggu
        var parsedToday = parseIso(todayIso);
        if (calPrevMonth) {
            var isCurrentMonth = (viewYear < parsedToday.year) ||
                (viewYear === parsedToday.year && viewMonth <= parsedToday.month);
            calPrevMonth.disabled = isCurrentMonth;
        }
        if (calNextMonth && maxDateIso !== "") {
            var parsedMax = parseIso(maxDateIso);
            var isMaxMonth = (viewYear > parsedMax.year) ||
                (viewYear === parsedMax.year && viewMonth >= parsedMax.month);
            calNextMonth.disabled = isMaxMonth;
        }

        loadHolidaysForYear(viewYear).then(function (holidays) {
            var firstDay = new Date(viewYear, viewMonth, 1).getDay();
            var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            var html = "";

            for (var blank = 0; blank < firstDay; blank++) {
                html += '<div></div>';
            }

            for (var day = 1; day <= daysInMonth; day++) {
                var iso = toIso(viewYear, viewMonth, day);
                var dayOfWeek = (firstDay + day - 1) % 7;
                var isPast = (todayIso !== "" && iso < todayIso);
                var isBeyondLimit = (maxDateIso !== "" && iso > maxDateIso);
                var isUnavailable = isPast || isBeyondLimit;
                var isToday = (iso === todayIso);
                var isSelected = (iso === activeDateIso);
                var holidayName = holidays[iso] || "";

                var classes = ["booking-cal-day"];
                if (dayOfWeek === 0) {
                    classes.push("sunday");
                }
                if (holidayName) {
                    classes.push("holiday");
                }
                if (isToday) {
                    classes.push("today");
                }
                if (isSelected) {
                    classes.push("selected");
                }
                if (isUnavailable) {
                    classes.push("disabled");
                }

                var dotHtml = (isToday || holidayName)
                    ? '<span class="booking-cal-dot"></span>'
                    : "";

                var tooltipText = holidayName;
                if (isBeyondLimit) {
                    tooltipText = "Belum tersedia (maksimal 2 minggu dari hari ini)";
                }

                html +=
                    '<button type="button" class="' + classes.join(" ") + '"' +
                    (isUnavailable ? " disabled" : "") +
                    ' data-cal-iso="' + iso + '"' +
                    (tooltipText ? ' title="' + escapeHtml(tooltipText) + '"' : "") +
                    '>' +
                        '<span>' + day + '</span>' +
                        dotHtml +
                    '</button>';
            }

            calendarGrid.innerHTML = html;
            updateHolidayPreview();

            // Pasang event klik untuk setiap tanggal yang aktif
            calendarGrid.querySelectorAll(".booking-cal-day:not(.disabled)").forEach(function (dayBtn) {
                dayBtn.addEventListener("click", function () {
                    var chosenIso = dayBtn.getAttribute("data-cal-iso");
                    if (chosenIso) {
                        selectDateViaApi(chosenIso, true);
                    }
                });
            });
        });
    }

    // =========================================================================
    // 2. API LOKAL PHP (booking/api_jadwal.php) & NAVIGASI MINGGU (< / >)
    // =========================================================================
    function showWeek(weekIndex) {
        activeWeek = weekIndex <= 0 ? 0 : 1;

        if (dateListEl) {
            dateListEl.querySelectorAll(".booking-date-pill").forEach(function (pill) {
                var pillWeek = parseInt(pill.getAttribute("data-week") || "0", 10);
                pill.classList.toggle("week-hidden", pillWeek !== activeWeek);
            });
        }

        if (btnWeekPrev) {
            btnWeekPrev.disabled = (activeWeek === 0);
        }
        if (btnWeekNext) {
            btnWeekNext.disabled = (activeWeek === 1);
        }
    }

    if (btnWeekPrev) {
        btnWeekPrev.addEventListener("click", function () {
            showWeek(0);
        });
    }

    if (btnWeekNext) {
        btnWeekNext.addEventListener("click", function () {
            showWeek(1);
        });
    }

    function renderQuickDates(quickDates) {
        if (!dateListEl || !Array.isArray(quickDates)) {
            return;
        }

        var foundActiveWeek = activeWeek;
        quickDates.forEach(function (item) {
            if (item.active && typeof item.week === "number") {
                foundActiveWeek = item.week;
            }
        });
        activeWeek = foundActiveWeek;

        var html = "";
        quickDates.forEach(function (item) {
            var hiddenClass = (item.week !== activeWeek) ? " week-hidden" : "";
            html +=
                '<button type="button" class="booking-date-pill' + (item.active ? " active" : "") + hiddenClass + '"' +
                ' data-week="' + item.week + '"' +
                ' data-date-iso="' + escapeHtml(item.iso) + '"' +
                ' data-date-label="' + escapeHtml(item.label) + '">' +
                    '<span class="booking-date-day">' + escapeHtml(item.hari) + '</span>' +
                    '<span class="booking-date-num">' + escapeHtml(item.tgl) + '</span>' +
                '</button>';
        });
        dateListEl.innerHTML = html;
        showWeek(activeWeek);
        bindQuickDateListeners();
    }

    function updateTableAvailability(ketersediaanMap) {
        if (!ketersediaanMap) {
            return;
        }

        document.querySelectorAll(".booking-table-card").forEach(function (card) {
            var mejaId = card.getAttribute("data-card-meja-id");
            if (!mejaId || !ketersediaanMap[mejaId]) {
                return;
            }

            var mejaSlots = ketersediaanMap[mejaId];
            card.querySelectorAll(".booking-slot-btn").forEach(function (slotBtn) {
                var waktuId = slotBtn.getAttribute("data-waktu-id");
                var tersedia = (mejaSlots[waktuId] !== false);
                var statusLabel = slotBtn.querySelector(".booking-slot-status");

                slotBtn.classList.remove("selected");
                if (tersedia) {
                    slotBtn.classList.remove("disabled");
                    slotBtn.disabled = false;
                    if (statusLabel) {
                        statusLabel.textContent = "Tersedia";
                    }
                } else {
                    slotBtn.classList.add("disabled");
                    slotBtn.disabled = true;
                    if (statusLabel) {
                        statusLabel.textContent = "Sudah Dibook";
                    }
                }
            });
        });

        applyTimeFilter(currentFilter.start, currentFilter.end, currentFilter.label);
    }

    function selectDateViaApi(dateIso, closeCalendarAfter) {
        clearSelection();

        fetch("api_jadwal.php?tanggal=" + encodeURIComponent(dateIso))
            .then(function (res) {
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) {
                    return;
                }

                activeDateIso = data.tanggal;
                activeDateLabel = data.tanggal_label;

                var p = parseIso(activeDateIso);
                viewYear = p.year;
                viewMonth = p.month;

                if (pilihTanggalLabel) {
                    pilihTanggalLabel.textContent = activeDateLabel;
                }

                renderQuickDates(data.quick_dates);
                updateTableAvailability(data.ketersediaan);
                renderCalendar();

                if (closeCalendarAfter && calendarDropdown) {
                    calendarDropdown.classList.remove("active");
                    if (btnPilihTanggal) {
                        btnPilihTanggal.classList.remove("active");
                    }
                }
            })
            .catch(function () {
                alert("Gagal mengambil data tanggal dari server.");
            });
    }

    function bindQuickDateListeners() {
        if (!dateListEl) {
            return;
        }
        dateListEl.querySelectorAll(".booking-date-pill").forEach(function (pill) {
            pill.addEventListener("click", function () {
                var iso = pill.getAttribute("data-date-iso");
                if (iso) {
                    selectDateViaApi(iso, false);
                }
            });
        });
    }

    bindQuickDateListeners();

    // Kontrol buka/tutup dan navigasi kalender
    if (btnPilihTanggal && calendarDropdown) {
        btnPilihTanggal.addEventListener("click", function (event) {
            event.stopPropagation();
            if (filterWaktuDropdown) {
                filterWaktuDropdown.classList.remove("active");
            }
            var willOpen = !calendarDropdown.classList.contains("active");
            calendarDropdown.classList.toggle("active", willOpen);
            btnPilihTanggal.classList.toggle("active", willOpen);
            if (willOpen) {
                renderCalendar();
            }
        });

        calendarDropdown.addEventListener("click", function (event) {
            event.stopPropagation();
        });

        document.addEventListener("click", function () {
            calendarDropdown.classList.remove("active");
            btnPilihTanggal.classList.remove("active");
        });
    }

    if (calPrevMonth) {
        calPrevMonth.addEventListener("click", function () {
            viewMonth--;
            if (viewMonth < 0) {
                viewMonth = 11;
                viewYear--;
            }
            renderCalendar();
        });
    }

    if (calNextMonth) {
        calNextMonth.addEventListener("click", function () {
            viewMonth++;
            if (viewMonth > 11) {
                viewMonth = 0;
                viewYear++;
            }
            renderCalendar();
        });
    }

    if (calTodayBtn) {
        calTodayBtn.addEventListener("click", function () {
            if (todayIso) {
                selectDateViaApi(todayIso, true);
            }
        });
    }

    if (btnTutupCalendar && calendarDropdown && btnPilihTanggal) {
        btnTutupCalendar.addEventListener("click", function () {
            calendarDropdown.classList.remove("active");
            btnPilihTanggal.classList.remove("active");
        });
    }

    // =========================================================================
    // 3. FILTER WAKTU (PRESET & JAM CUSTOM)
    // =========================================================================
    function applyTimeFilter(startTime, endTime, labelText) {
        currentFilter = { start: startTime, end: endTime, label: labelText };

        document.querySelectorAll(".booking-table-card").forEach(function (card) {
            var slots = card.querySelectorAll(".booking-slot-btn");
            if (slots.length === 0) {
                return;
            }

            var visibleCount = 0;
            var availableVisibleCount = 0;

            slots.forEach(function (slot) {
                var mulai = slot.getAttribute("data-waktu-mulai") || "";
                var selesai = slot.getAttribute("data-waktu-selesai") || "";
                var cocok = (mulai >= startTime && selesai <= endTime);

                slot.style.display = cocok ? "" : "none";
                if (cocok) {
                    visibleCount++;
                    if (!slot.classList.contains("disabled")) {
                        availableVisibleCount++;
                    }
                }
            });

            var countSpan = card.querySelector(".booking-toggle-count");
            if (countSpan) {
                countSpan.textContent = String(availableVisibleCount);
            }

            var emptyMsg = card.querySelector(".booking-slots-empty");
            if (emptyMsg) {
                emptyMsg.style.display = visibleCount === 0 ? "block" : "none";
            }
        });

        var isDefault = (startTime === "00:00" && endTime === "24:00");
        if (filterWaktuBtn) {
            filterWaktuBtn.classList.toggle("active", !isDefault);
        }
        if (filterWaktuLabel) {
            filterWaktuLabel.textContent = isDefault ? "Filter Waktu" : labelText;
        }
    }

    if (filterWaktuBtn && filterWaktuDropdown) {
        filterWaktuBtn.addEventListener("click", function (event) {
            event.stopPropagation();
            if (calendarDropdown && btnPilihTanggal) {
                calendarDropdown.classList.remove("active");
                btnPilihTanggal.classList.remove("active");
            }
            filterWaktuDropdown.classList.toggle("active");
        });

        filterWaktuDropdown.addEventListener("click", function (event) {
            event.stopPropagation();
        });

        document.addEventListener("click", function () {
            filterWaktuDropdown.classList.remove("active");
        });
    }

    filterPresets.forEach(function (preset) {
        preset.addEventListener("click", function () {
            var start = preset.getAttribute("data-start");
            var end = preset.getAttribute("data-end");
            var label = preset.getAttribute("data-label");

            filterPresets.forEach(function (p) {
                p.classList.remove("active");
            });
            preset.classList.add("active");

            applyTimeFilter(start, end, label);
            if (filterWaktuDropdown) {
                filterWaktuDropdown.classList.remove("active");
            }
        });
    });

    if (filterWaktuApply && filterJamMulai && filterJamSelesai) {
        filterWaktuApply.addEventListener("click", function () {
            var start = filterJamMulai.value;
            var end = filterJamSelesai.value;

            if (start >= end) {
                alert("Jam selesai harus lebih besar dari jam mulai.");
                return;
            }

            filterPresets.forEach(function (p) {
                p.classList.remove("active");
            });

            applyTimeFilter(start, end, start + " - " + end);
            if (filterWaktuDropdown) {
                filterWaktuDropdown.classList.remove("active");
            }
        });
    }

    if (filterWaktuReset) {
        filterWaktuReset.addEventListener("click", function () {
            if (filterJamMulai) {
                filterJamMulai.selectedIndex = 0;
            }
            if (filterJamSelesai) {
                filterJamSelesai.selectedIndex = filterJamSelesai.options.length - 1;
            }
            filterPresets.forEach(function (p, idx) {
                p.classList.toggle("active", idx === 0);
            });

            applyTimeFilter("00:00", "24:00", "Filter Waktu");
            if (filterWaktuDropdown) {
                filterWaktuDropdown.classList.remove("active");
            }
        });
    }

    // =========================================================================
    // 4. BUKA / TUTUP JADWAL & PILIH SLOT WAKTU
    // =========================================================================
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

    allSlotButtons.forEach(function (slot) {
        slot.addEventListener("click", function () {
            if (slot.classList.contains("disabled") || slot.disabled) {
                return;
            }

            var statusLabel = slot.querySelector(".booking-slot-status");
            var isSelected = slot.classList.toggle("selected");

            if (statusLabel) {
                statusLabel.textContent = isSelected ? "Terpilih" : "Tersedia";
            }

            updateFloatingBar();
        });
    });

    function getSelectedSlots() {
        return Array.prototype.slice.call(document.querySelectorAll(".booking-slot-btn.selected"));
    }

    // Sesuaikan ruang bawah footer agar tidak tertutupi floating bar saat discroll mentok bawah
    function syncFooterPadding() {
        if (!footerEl || !floatingBar) {
            return;
        }
        if (floatingBar.classList.contains("active")) {
            footerEl.style.paddingBottom = (floatingBar.offsetHeight + 40) + "px";
        } else {
            footerEl.style.paddingBottom = "";
        }
    }

    function updateFloatingBar() {
        var selected = getSelectedSlots();

        if (!floatingBar || !floatingSummary) {
            return;
        }

        if (selected.length === 0) {
            floatingBar.classList.remove("active");
            syncFooterPadding();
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
            "<strong>" + escapeHtml(tableNames.join(", ")) + "</strong> &bull; " +
            escapeHtml(activeDateLabel) + " &bull; Terpilih <strong>" +
            selected.length + " jam</strong> &bull; Estimasi <strong>" + formatRupiah(totalHarga) + "</strong>";
        floatingBar.classList.add("active");
        syncFooterPadding();
    }

    window.addEventListener("resize", syncFooterPadding);

    function clearSelection() {
        getSelectedSlots().forEach(function (slot) {
            slot.classList.remove("selected");
            if (!slot.classList.contains("disabled")) {
                var statusLabel = slot.querySelector(".booking-slot-status");
                if (statusLabel) {
                    statusLabel.textContent = "Tersedia";
                }
            }
        });
        updateFloatingBar();
    }

    if (btnCancelSelection) {
        btnCancelSelection.addEventListener("click", clearSelection);
    }

    // =========================================================================
    // 5. KERANJANG BOOKING (STATIS DI BROWSER)
    // =========================================================================
    if (btnAddToCart) {
        btnAddToCart.addEventListener("click", function () {
            var selected = getSelectedSlots();
            if (selected.length === 0) {
                return;
            }

            var grouped = {};
            selected.forEach(function (slot) {
                var mejaId = slot.getAttribute("data-meja-id");
                var mejaNama = slot.getAttribute("data-meja-nama");
                var harga = parseFloat(slot.getAttribute("data-harga")) || 0;
                var waktuId = slot.getAttribute("data-waktu-id");
                var waktuLabel = slot.getAttribute("data-waktu-label");
                var key = mejaId + "|" + activeDateIso;

                if (!grouped[key]) {
                    grouped[key] = {
                        mejaId: mejaId,
                        mejaNama: mejaNama,
                        tanggalIso: activeDateIso,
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

            Object.keys(grouped).forEach(function (key) {
                var group = grouped[key];
                var existing = cartItems.find(function (item) {
                    return item.mejaId === group.mejaId && item.tanggalIso === group.tanggalIso;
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

    // Inisialisasi tampilan awal kalender dan keranjang
    renderCalendar();
    renderCart();
});
