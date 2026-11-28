$(document).ready(function(){
    // Proses notifikasi toast
    var toast = $("#toastNotification");
    var toastCloseBtn = $("#toastCloseBtn");

    if(toast.length) {
        // Output: tampilkan toast
        setTimeout(function(){
            toast.addClass("show");
        }, 100);

        // Proses: tutup otomatis setelah 4 detik
        var toastTimer = setTimeout(function(){
            dismissToast();
        }, 4000);

        // Tombol tutup manual
        if(toastCloseBtn.length) {
            toastCloseBtn.click(function(){
                clearTimeout(toastTimer);
                dismissToast();
            });
        }

        function dismissToast() {
            toast.removeClass("show").addClass("hide");
            setTimeout(function(){
                toast.remove();
            }, 350);
        }
    }

    // Proses menu hamburger (tampilan mobile)
    var hamburger = $("#navHamburger");
    var navMenuContainer = $("#navMenuContainer");

    if(hamburger.length && navMenuContainer.length) {
        hamburger.on("click", function(e){
            e.stopPropagation();
            navMenuContainer.toggleClass("open");
            hamburger.toggleClass("is-active", navMenuContainer.hasClass("open"));
        });

        // Tutup menu jika klik di luar navbar
        $(document).on("click", function(e){
            if(!$(e.target).closest("#navMenuContainer, #navHamburger").length) {
                navMenuContainer.removeClass("open");
                hamburger.removeClass("is-active");
            }
        });

        // Tutup menu saat link diklik di tampilan HP (breakpoint lg = 1024px)
        navMenuContainer.find(".nav-link").click(function(){
            if(window.innerWidth < 1024) {
                navMenuContainer.removeClass("open");
                hamburger.removeClass("is-active");
            }
        });
    }

    // Proses dropdown profil user
    var userToggle = $("#userDropdownToggle");
    var userDropdownMenu = $("#userDropdownMenu");

    if(userToggle.length && userDropdownMenu.length) {
        userToggle.on("click", function(e){
            e.stopPropagation();
            userDropdownMenu.toggleClass("active");
        });

        // Tutup dropdown jika klik di luar
        $(document).on("click", function(e){
            if(!$(e.target).closest("#userDropdownToggle, #userDropdownMenu").length) {
                userDropdownMenu.removeClass("active");
            }
        });

        // Tutup dropdown jika tekan tombol Escape
        $(document).on("keydown", function(e){
            if(e.key === "Escape") {
                userDropdownMenu.removeClass("active");
            }
        });
    }
});