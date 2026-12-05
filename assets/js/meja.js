document.addEventListener("DOMContentLoaded", function () {
    // Pencarian baris tabel meja secara langsung (vanilla JavaScript)
    var searchInput = document.getElementById("search");
    var table = document.getElementById("table");
    if (searchInput && table) {
        var rows = table.querySelectorAll("tbody tr");
        searchInput.addEventListener("input", function () {
            var keyword = searchInput.value.toLowerCase();
            rows.forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(keyword) > -1 ? "" : "none";
            });
        });
    }
    // Konfirmasi sebelum menonaktifkan (soft delete) meja
    var deleteButtons = document.querySelectorAll(".adm-btn-delete");
    deleteButtons.forEach(function (btn) {
        btn.addEventListener("click", function (event) {
            var yakin = confirm("Nonaktifkan meja ini? Status akan berubah menjadi Inactive dan tidak bisa diaktifkan lagi.");
            if (!yakin) {
                event.preventDefault();
            }
        });
    });
});