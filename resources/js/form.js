// Pengiriman biasa mempertahankan nama, nilai, dan formaction tombol yang dipilih.
const proses = new Map();

function selesai(form) {
    const reset = proses.get(form);
    if (!reset) return;
    reset();
    proses.delete(form);
}

document.addEventListener("submit", (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.method !== "post") return;
    if (proses.has(form)) {
        event.preventDefault();
        return;
    }

    const tombol = event.submitter;
    const unduh = form.id.startsWith("ekspor-");
    const pesan = unduh
        ? "Menyiapkan file…"
        : form.id === "impor-bulanan"
            ? "Memeriksa file…"
            : "Memproses…";
    const label = tombol?.getAttribute("aria-label");
    form.setAttribute("aria-busy", "true");
    if (tombol) {
        tombol.classList.add("ohs-proses");
        tombol.setAttribute("aria-disabled", "true");
        tombol.setAttribute("aria-label", pesan);
    }

    // Unduhan native tidak memuat halaman baru. Jeda ini hanya menahan klik beruntun.
    const batas = setTimeout(() => selesai(form), unduh ? 2500 : 90000);
    proses.set(form, () => {
        clearTimeout(batas);
        form.removeAttribute("aria-busy");
        if (!tombol) return;
        tombol.classList.remove("ohs-proses");
        tombol.removeAttribute("aria-disabled");
        if (label === null) tombol.removeAttribute("aria-label");
        else tombol.setAttribute("aria-label", label);
    });
});

window.addEventListener("pageshow", () => {
    for (const form of proses.keys()) selesai(form);
});

// Peringatan bawaan browser hanya selama pengguna memiliki perubahan yang belum dikirim.
const editor = document
    .querySelector("#kpi-form, dialog[data-back] form, #target-sot")
    ?.closest("form");
if (editor) {
    function peringatkan(event) {
        if (document.body.hidden || proses.has(editor)) return;
        event.preventDefault();
        event.returnValue = true;
    }
    function ubah() {
        editor.dataset.berubah = "1";
        window.addEventListener("beforeunload", peringatkan);
    }
    editor.addEventListener("input", ubah);
    editor.querySelector("#tambahan-sot")?.addEventListener(
        "click",
        (event) => {
            if (event.target.closest("button")) ubah();
        },
        true,
    );
    if (editor.querySelector('[role="alert"]')) ubah();
    editor.closest("dialog")?.addEventListener("close", () => {
        window.removeEventListener("beforeunload", peringatkan);
    });
}

// Arahkan fokus ke pesan yang perlu dikoreksi tanpa menutup panel yang aktif.
const galat = document.querySelector('main [role="alert"]:not([hidden])');
if (galat?.textContent.trim() && !document.querySelector("dialog[data-back]")) {
    galat.tabIndex = -1;
    galat.focus();
}
