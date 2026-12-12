const loginForm = document.getElementById("login-form");

const passwordInput = document.getElementById("password");

const passwordToggle = document.getElementById("login-password-toggle");

/**
 * Menampilkan atau menyembunyikan password.
 */
function showPassword(visible) {
    const label = visible ? "Sembunyikan password" : "Tampilkan password";

    passwordInput.type = visible ? "text" : "password";

    passwordToggle.classList.toggle("is-visible", visible);

    passwordToggle.setAttribute("aria-label", label);

    passwordToggle.title = label;
}

/**
 * Menampilkan tombol mata apabila JavaScript aktif.
 */
passwordToggle.hidden = false;

passwordToggle.addEventListener("click", () => {
    showPassword(passwordInput.type === "password");
});

/**
 * Membersihkan form login.
 */
function clearLoginForm() {
    loginForm.reset();

    showPassword(false);
}

/**
 * Membersihkan input ketika meninggalkan halaman.
 */
window.addEventListener("pagehide", clearLoginForm);

/**
 * Membersihkan input ketika halaman dimuat ulang
 * atau pengguna menggunakan navigasi kembali.
 */
window.addEventListener("pageshow", (event) => {
    const navigation = performance.getEntriesByType("navigation")[0];

    if (
        event.persisted ||
        navigation?.type === "back_forward" ||
        navigation?.type === "reload"
    ) {
        setTimeout(clearLoginForm, 0);
    }
});
