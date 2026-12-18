const panel = document.getElementById("target-sot");
const tambahan = document.getElementById("tambahan-sot");
const percent = new Intl.NumberFormat("id-ID", {
    style: "percent",
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});

function hitung(input) {
    const row = input.closest("[data-aktual]");
    const target = input.valueAsNumber;
    const nilai = Number(row.dataset.aktual) / target;
    const output = row.querySelector("output");
    output.textContent =
        target > 0 && input.validity.valid ? percent.format(nilai) : "–";
    output.classList.toggle(
        "text-emerald-700",
        nilai >= 0.85 && input.validity.valid && target > 0,
    );
}

if (panel) {
    panel.querySelectorAll("input[type=number]").forEach(hitung);
    panel.addEventListener("input", ({ target }) => {
        if (target.type === "number") hitung(target);
    });
}

if (tambahan) {
    let n = 0;
    function tambah(data = {}) {
        const row = document
            .getElementById("baris-sot")
            .content.firstElementChild.cloneNode(true);
        const [nama, jumlah] = row.querySelectorAll("input");
        nama.name = "tambahan[" + n + "][nama]";
        jumlah.name = "tambahan[" + n++ + "][jumlah]";
        nama.value = data?.nama ?? "";
        jumlah.value = data?.jumlah ?? "";
        row.querySelector("button").onclick = () => row.remove();
        tambahan.append(row);
        hitung(jumlah);
        return nama;
    }
    Object.values(JSON.parse(tambahan.dataset.old)).forEach(tambah);
    document.getElementById("tambah-sot").onclick = () => tambah().focus();
}

const semua = document.getElementById("pilih-semua");
if (semua) {
    const form = semua.form;
    const daftar = Array.from(form.querySelectorAll('input[name="pilih[]"]'));
    function hitungPilihan() {
        const n = daftar.filter((item) => item.checked).length;
        semua.checked = n === daftar.length;
        semua.indeterminate = n > 0 && n < daftar.length;
        document.getElementById("terpilih").textContent = n + " dipilih";
        form.querySelector("button").disabled = n === 0;
    }
    form.addEventListener("change", (e) => {
        if (e.target === semua)
            daftar.forEach((item) => (item.checked = semua.checked));
        hitungPilihan();
    });
    hitungPilihan();
}
