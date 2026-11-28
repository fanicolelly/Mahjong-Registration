$(document).ready(function(){
    // Tombol tampil/sembunyikan password
    $(".btn-toggle-password").click(function(){
        // GET elemen input dari wrapper yang sama
        var btn = $(this);
        var wrapper = btn.closest(".password-input-wrap");
        if(!wrapper.length) {
            return;
        }

        var passwordInput = wrapper.find("input");
        var icon = btn.find("i");
        if(!passwordInput.length) {
            return;
        }

        // Proses & Output: ubah tipe input dan ikon mata
        if(passwordInput.attr("type") === "password") {
            passwordInput.attr("type", "text");
            icon.removeClass("fa-eye").addClass("fa-eye-slash");
        } else {
            passwordInput.attr("type", "password");
            icon.removeClass("fa-eye-slash").addClass("fa-eye");
        }
    });
});
