$(document).ready(function(){
    // Pencarian baris tabel secara langsung
    $("#search").on("keyup", function(){
        // GET value dari id="search"
        var value = $(this).val().toLowerCase();

        // Proses: saring setiap baris di dalam tbody tabel
        $("#table tbody tr").filter(function(){
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
});
