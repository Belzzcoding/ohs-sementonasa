import Chart from "chart.js/auto";

const el = (id) => document.getElementById("emp-" + id);
const roster = JSON.parse(el("data").textContent);
const periods = Object.keys(roster).sort();
const period = el("period");
const dept = el("dept");
const search = el("search");

// KONFIGURASI
const size = 25;
let page = 0;
let people = [];
let counts = [];
let expanded = false;
const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;

// FORMAT ANGKA DAN TANGGAL
const number = (n) => n.toLocaleString("id-ID");

const order = new Intl.Collator("id-ID", {
    numeric: true,
    sensitivity: "base",
}).compare;

// Format periode bulan.
const month = (key, style = "long") => {
    return new Date(key + "-01T00:00:00Z").toLocaleDateString("id-ID", {
        month: style,
        year: "numeric",
        timeZone: "UTC",
    });
};

// Format tanggal pensiun.
const day = new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "Asia/Makassar",
});

function retirement(value) {
    if (!value) {
        return "Belum tercatat";
    }

    let iso = value.length === 10 ? value + "T00:00:00" : value;

    // Apabila tanggal tidak memiliki zona waktu.
    if (!/(Z|[+-]\d\d:?\d\d)$/i.test(iso)) {
        iso += "+08:00";
    }

    const time = Date.parse(iso);
    const unknownDate = Date.parse("9999-12-31T00:00:00+08:00");

    return time < unknownDate ? day.format(time) : "Belum tercatat";
}

// GRAFIK
function draw(id, type, labels, values, scales) {
    const canvas = el(id);

    // Informasi grafik untuk pembaca layar.
    canvas.setAttribute(
        "aria-label",
        labels
            .map((label, i) => {
                const value =
                    values[i] === null
                        ? "tanpa data"
                        : number(values[i]) + " karyawan";

                return label + " " + value;
            })
            .join(". "),
    );

    const data = {
        labels,
        datasets: [
            {
                label: "Karyawan",
                data: values,
                backgroundColor: "#2563eb",
                borderColor: "#2563eb",
                borderRadius: 4,
                maxBarThickness: 20,
                pointRadius: 4,
                spanGaps: false,
            },
        ],
    };

    // Memeriksa grafik yang sudah tersedia.
    const chart = Chart.getChart(canvas);
    if (chart) {
        chart.data = data;
        chart.resize();
        chart.update();
        return;
    }

    // Membuat grafik baru.
    new Chart(canvas, {
        type,
        data,
        options: {
            indexAxis: type === "bar" ? "y" : "x",
            maintainAspectRatio: false,
            locale: "id-ID",
            scales,
            animation: reduced
                ? false
                : {
                    duration: 300,
                    easing: "easeOutCubic",
                },

            plugins: {
                legend: {
                    display: false,
                },
            },
        },
    });
}

// GRAFIK JUMLAH KARYAWAN PER DEPARTEMEN
function bars() {
    // Tampilkan delapan departemen terbesar.
    const rows = expanded ? counts : counts.slice(0, 8);

    // Menyesuaikan tinggi grafik.
    const height = Math.max(140, rows.length * 30 + 32);
    el("bars").parentElement.style.height = height + "px";

    // Pengaturan tombol tampilkan semua.
    el("toggle").hidden = counts.length <= 8;
    el("toggle").setAttribute("aria-expanded", String(expanded));
    el("toggle").textContent = expanded
        ? "Tampilkan lebih sedikit"
        : `Tampilkan semua departemen (${counts.length})`;

    // Membuat grafik batang.
    draw(
        "bars",
        "bar",
        rows.map((row) => row[0]),
        rows.map((row) => row[1]),
        {
            x: {
                beginAtZero: true,
                ticks: {
                    precision: 0,
                },
            },

            y: {
                grid: {
                    display: false,
                },
                ticks: {
                    autoSkip: false,
                    callback(value) {
                        const name = this.getLabelForValue(value);

                        // Membatasi panjang nama departemen.
                        const limit = this.chart.width < 400 ? 16 : 34;
                        return name.length > limit
                            ? name.slice(0, limit) + "…"
                            : name;
                    },
                },
            },
        },
    );
}

// GRAFIK TREN JUMLAH KARYAWAN BULANAN
function trend() {
    const keys = [];
    const d = new Date(periods[0] + "-01T00:00:00Z");

    // Membuat urutan bulan dari periode pertama sampai periode terakhir.
    while (d.toISOString().slice(0, 7) <= periods.at(-1)) {
        keys.push(d.toISOString().slice(0, 7));
        d.setUTCMonth(d.getUTCMonth() + 1);
    }

    // Keterangan jika baru tersedia satu periode.
    el("note").hidden = periods.length > 1;
    draw(
        "trend",
        "line",

        keys.map((key) => month(key, "short")),
        keys.map((key) => roster[key]?.length ?? null),
        {
            y: {
                ticks: {
                    precision: 0,
                    maxTicksLimit: 6,
                },
            },
        },
    );
}

// RENDER TABEL DAN PENCARIAN KARYAWAN
function render(index = 0) {
    page = index;
    const q = search.value.trim().toLowerCase();

    // Filter departemen dan pencarian.
    const matches = people.filter((person) => {
        const matchDepartment = !dept.value || dept.value === person.departemen;
        const matchSearch = [person.pers_no, person.nama, person.jabatan].some(
            (value) =>
                String(value ?? "")
                    .toLowerCase()
                    .includes(q),
        );

        return matchDepartment && matchSearch;
    });

    // Perhitungan pagination.
    const total = matches.length;
    const start = page * size;
    const end = Math.min(start + size, total);

    // Informasi hasil pencarian.
    if (total) {
        el("status").textContent =
            `Menampilkan ${number(start + 1)}–${number(end)} dari ${number(total)} karyawan`;
    } else {
        el("status").textContent = people.length
            ? "Tidak ada karyawan yang cocok."
            : "Belum ada data karyawan.";
    }

    // Menghapus isi tabel sebelumnya.
    el("rows").replaceChildren();

    // Menampilkan maksimal 25 data.
    for (const person of matches.slice(start, end)) {
        const row = el("rows").insertRow();
        const columns = [
            person.pers_no,
            person.nama,
            person.jabatan,
            person.departemen,
            retirement(person.tanggal_pensiun),
        ];

        for (const value of columns) {
            row.insertCell().textContent = value || "–";
        }
    }

    // Menyembunyikan tabel ketika hasil kosong.
    el("table").hidden = !total;

    // Pengaturan pagination.
    el("pages").hidden = total <= size;
    el("prev").disabled = page === 0;
    el("next").disabled = end >= total;
}

// PERUBAHAN PERIODE DATA
function changePeriod() {
    // Urutkan berdasarkan departemen, nama karyawan, dan nomor personel.
    people = roster[period.value].sort((a, b) => {
        return (
            order(a.departemen, b.departemen) ||
            order(a.nama, b.nama) ||
            order(a.pers_no, b.pers_no)
        );
    });

    // Menghitung jumlah karyawan per departemen.
    const map = new Map();
    for (const person of people) {
        const department = person.departemen;

        map.set(department, (map.get(department) ?? 0) + 1);
    }

    // Mengisi pilihan departemen.
    dept.replaceChildren(new Option("Semua departemen", ""));
    for (const [name, n] of map) {
        dept.add(new Option(`${name} (${number(n)})`, name));
    }

    // Memperbarui kartu ringkasan.
    el("total").textContent = number(people.length);
    el("count").textContent = number(map.size);
    el("month").textContent = month(period.value);

    // Mengurutkan departemen dari jumlah terbesar.
    counts = [...map].sort((a, b) => {
        return b[1] - a[1];
    });

    // Mengembalikan grafik ke tampilan awal.
    expanded = false;

    // Memperbarui grafik dan tabel.
    bars();
    render();
}

// PAGINATION
function move(step) {
    render(page + step);

    // Kembali ke bagian atas daftar karyawan.
    el("list").scrollIntoView({
        behavior: reduced ? "instant" : "smooth",
    });
}

// MENGISI PILIHAN PERIODE
for (const key of [...periods].reverse()) {
    period.add(new Option(month(key), key));
}

// Perubahan periode.
period.onchange = changePeriod;

// Filter departemen.
dept.onchange = () => {
    render();
};

// Pencarian langsung.
search.oninput = () => {
    render();
};

// Tampilkan semua departemen.
el("toggle").onclick = () => {
    expanded = !expanded;

    bars();
};

// Halaman sebelumnya.
el("prev").onclick = () => {
    move(-1);
};

// Halaman berikutnya.
el("next").onclick = () => {
    move(1);
};


changePeriod();
trend();
