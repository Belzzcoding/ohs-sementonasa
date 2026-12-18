const has = (id) => Boolean(document.getElementById(id));

if (has("drawer")) import("./ohs");
if (has("peringatan-sesi")) import("./sesi");
if (has("user-list") || has("dokumen-list")) import("./panel");
if (has("kpi-form")) import("./kpi");
if (has("target-sot") || has("tindak-sot")) import("./kelola-sot");

const impor = document.getElementById("impor-bulanan");
if (impor) {
    const status = JSON.parse(impor.dataset.status);
    const bulan = impor.elements.periode;
    const link = document.getElementById("link-periode");
    const url = new URL(link.href);
    const tampilkan = () => {
        const periode = bulan.value;
        const tersimpan = Object.hasOwn(status, periode);
        const terkunci = Boolean(status[periode]);
        const dilarang = tersimpan && impor.dataset.ganti !== "1";
        impor.elements.file.disabled = terkunci || dilarang;
        impor.querySelector("button").disabled = terkunci || dilarang;
        document.getElementById("status-impor").textContent = !periode
            ? "Pilih periode."
            : terkunci
                ? "Terkunci. Data bulan ini tidak dapat diganti."
                : dilarang
                    ? "Terbuka. Hanya Admin dan Super Admin yang dapat mengganti data."
                    : tersimpan
                        ? "Terbuka. Periksa perbandingan sebelum mengganti data."
                        : "Terbuka untuk impor pertama.";
        url.search = "";
        if (periode && bulan.validity.valid)
            url.searchParams.set("periode", periode);
        link.href = url.href;
    };
    bulan.addEventListener("input", tampilkan);
    window.addEventListener("pageshow", tampilkan);
    tampilkan();
}
