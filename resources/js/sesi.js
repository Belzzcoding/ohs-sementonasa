// Waktu server menjadi acuan. Tab hanya berbagi tenggat, tanpa cookie atau kode CSRF.
const dialog = document.getElementById("peringatan-sesi");
const cfg = dialog.dataset;
const info = document.getElementById("pesan-sesi");
const timer = document.getElementById("sisa-sesi");
const lanjut = document.getElementById("lanjut-sesi");
const token = dialog.querySelector('[name="_token"]').value;
const kanal =
    typeof BroadcastChannel === "function"
        ? new BroadcastChannel("ohs-sesi-" + cfg.tab)
        : null;

let selisih = Number(cfg.sekarang) * 1000 - Date.now();
let diam = Number(cfg.diam);
const maksimal = Number(cfg.maksimal);
const sekarang = () => Math.floor((Date.now() + selisih) / 1000);
const batas = () => Math.min(diam, maksimal);
let diingatkan = false;
let keluar = false;
let berjalan = false;
let tertunda;
let awalAktivitas = 0;

function keLogin() {
    if (keluar) return;
    keluar = true;
    document.body.hidden = true;
    location.replace(cfg.login);
}

function tampilkan() {
    if (keluar) return;
    const sisa = batas() - sekarang();
    if (sisa <= 0) {
        // Cek sekali lagi jika tab lama tertidur saat tab lain aktif.
        document.body.style.visibility = "hidden";
        if (!berjalan) sinkron(false);
        return;
    }
    document.body.style.visibility = "";
    if (sisa > 120) {
        if (dialog.open) dialog.close();
        return;
    }
    const mutlak = maksimal <= diam;
    if (mutlak && diingatkan) return;
    info.textContent = mutlak
        ? "Batas 8 jam hampir tercapai. Simpan pekerjaanmu sekarang. Kamu bisa langsung login lagi setelah sesi berakhir."
        : "Tidak ada aktivitas terdeteksi. Pilih Tetap aktif untuk melanjutkan pekerjaanmu.";
    lanjut.textContent = mutlak ? "Kembali dan simpan" : "Tetap aktif";
    timer.textContent = [Math.floor(sisa / 60), sisa % 60]
        .map((n) => String(n).padStart(2, "0"))
        .join(":");
    if (!dialog.open) {
        dialog.showModal();
        if (!lanjut.disabled) lanjut.focus();
    }
}

async function sinkron(aktif) {
    if (berjalan || keluar) return;
    berjalan = true;
    lanjut.disabled = true;
    try {
        const res = await fetch(aktif ? cfg.aktivitas : cfg.status, {
            method: aktif ? "POST" : "GET",
            cache: "no-store",
            headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
            signal: AbortSignal.timeout(8000),
        });
        if (res.status === 401 || res.redirected) return keLogin();
        if (res.status === 419) return location.reload();
        if (!res.ok) throw new Error();
        const data = await res.json();
        if (data.tab !== cfg.tab) return location.reload();
        selisih = data.sekarang * 1000 - Date.now();
        diam = data.diam;
        kanal?.postMessage(diam);
    } catch {
        if (sekarang() >= batas()) return keLogin();
        window.dispatchEvent(
            new CustomEvent("ohs:toast", {
                detail: "Sesi belum tersinkron. Periksa koneksi dan coba lagi.",
            }),
        );
    } finally {
        berjalan = false;
        lanjut.disabled = false;
    }
    tampilkan();
}

// Gabungkan rangkaian ketikan atau guliran. Tanpa interaksi tidak ada ping berkala.
function aktivitas(event) {
    if (
        !event.isTrusted ||
        document.hidden ||
        dialog.open ||
        keluar ||
        sekarang() >= batas()
    )
        return;
    awalAktivitas ||= Date.now();
    clearTimeout(tertunda);
    tertunda = setTimeout(
        () => {
            awalAktivitas = 0;
            if (sekarang() < batas()) sinkron(true);
        },
        Math.max(0, Math.min(1500, awalAktivitas + 30000 - Date.now())),
    );
}

for (const jenis of ["pointerdown", "keydown", "wheel", "touchmove", "input"]) {
    document.addEventListener(jenis, aktivitas, { passive: true });
}
dialog.addEventListener("cancel", (event) => {
    event.preventDefault();
    if (maksimal <= diam) lanjut.click();
});
lanjut.onclick = () => {
    if (maksimal <= diam) {
        diingatkan = true;
        dialog.close();
    } else {
        sinkron(true);
    }
};

if (kanal) {
    kanal.onmessage = ({ data }) => {
        if (Number.isInteger(data) && data > diam) {
            diam = data;
            tampilkan();
        }
    };
    kanal.postMessage(diam);
}
document.addEventListener("visibilitychange", () => {
    if (!document.hidden) sinkron(false);
});
// Navigasi formulir sudah memperbarui aktivitas sesi di server.
document.addEventListener("submit", () => clearTimeout(tertunda));
window.addEventListener("pagehide", () => clearTimeout(tertunda));
setInterval(tampilkan, 1000);
tampilkan();
