import Chart from "chart.js/auto";

const el = (id) => document.getElementById("emp-" + id);
const unduh = document.querySelector("#ekspor-karyawan button");
const summary = JSON.parse(el("data").textContent);
const periods = Object.keys(summary).sort();
const period = el("period"),
    dept = el("dept"),
    search = el("search");
const number = (n) => n.toLocaleString("id-ID");
const order = new Intl.Collator("id-ID", { numeric: true, sensitivity: "base" })
    .compare;
const month = (key, style = "long") =>
    new Date(key + "-01T00:00:00Z").toLocaleDateString("id-ID", {
        month: style,
        year: "numeric",
        timeZone: "UTC",
    });
const day = new Intl.DateTimeFormat("id-ID", {
    day: "numeric",
    month: "short",
    year: "numeric",
    timeZone: "Asia/Makassar",
});
const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
const total = (key) => Object.values(summary[key]).reduce((a, b) => a + b, 0);
let page = 1,
    counts = [],
    expanded = false,
    pending,
    timer;

function retirement(value) {
    if (!value) return "Belum tercatat";
    let iso = value.length === 10 ? value + "T00:00:00" : value;
    if (!/(Z|[+-]\d\d:?\d\d)$/i.test(iso)) iso += "+08:00";
    const time = Date.parse(iso);
    return time < Date.parse("9999-12-31T00:00:00+08:00")
        ? day.format(time)
        : "Belum tercatat";
}

function draw(id, type, labels, values, scales) {
    const canvas = el(id);
    canvas.setAttribute(
        "aria-label",
        labels
            .map(
                (l, i) =>
                    l +
                    " " +
                    (values[i] === null
                        ? "tanpa data"
                        : number(values[i]) + " karyawan"),
            )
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
    const chart = Chart.getChart(canvas);
    if (chart) {
        chart.data = data;
        chart.resize();
        chart.update();
        return;
    }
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
                : { duration: 300, easing: "easeOutCubic" },
            plugins: { legend: { display: false } },
        },
    });
}

function bars() {
    const rows = expanded ? counts : counts.slice(0, 8);
    el("bars").parentElement.style.height =
        Math.max(140, rows.length * 30 + 32) + "px";
    el("toggle").hidden = counts.length <= 8;
    el("toggle").setAttribute("aria-expanded", String(expanded));
    el("toggle").textContent = expanded
        ? "Tampilkan lebih sedikit"
        : "Tampilkan semua departemen (" + counts.length + ")";

    draw(
        "bars",
        "bar",
        rows.map((r) => r[0]),
        rows.map((r) => r[1]),
        {
            x: { beginAtZero: true, ticks: { precision: 0 } },
            y: {
                grid: { display: false },
                ticks: {
                    autoSkip: false,
                    callback(value) {
                        const name = this.getLabelForValue(value);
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

function trend() {
    const keys = [];
    const d = new Date(periods[0] + "-01T00:00:00Z");
    while (d.toISOString().slice(0, 7) <= periods.at(-1)) {
        keys.push(d.toISOString().slice(0, 7));
        d.setUTCMonth(d.getUTCMonth() + 1);
    }
    el("note").hidden = periods.length > 1;
    draw(
        "trend",
        "line",
        keys.map((k) => month(k, "short")),
        keys.map((k) => (summary[k] ? total(k) : null)),
        { y: { ticks: { precision: 0, maxTicksLimit: 6 } } },
    );
}

async function render(index = 1) {
    if (unduh) unduh.disabled = true;
    clearTimeout(timer);
    pending?.abort();
    const controller = new AbortController();
    pending = controller;
    const { url, csrf } = el("list").dataset;
    el("rows").replaceChildren();
    for (const id of ["table", "pages", "retry", "reset", "login"])
        el(id).hidden = true;
    el("loading").hidden = false;
    el("list").setAttribute("aria-busy", "true");
    el("status").textContent = "Memuat data karyawan…";

    try {
        const response = await fetch(url, {
            method: "POST",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrf,
            },
            body: JSON.stringify({
                periode: period.value,
                departemen: dept.value,
                q: search.value.trim(),
                page: index,
            }),
            signal: controller.signal,
        });
        if (controller.signal.aborted) return;
        if (response.redirected || [401, 419].includes(response.status)) {
            el("status").textContent =
                "Sesi berakhir. Buka kembali aplikasi untuk melanjutkan.";
            el("login").hidden = false;
            return;
        }
        if (response.status === 403) {
            el("status").textContent =
                "Akses ke rincian karyawan dibatasi. Hubungi Super Admin.";
            return;
        }
        if (!response.ok) throw new Error();
        const result = await response.json();
        if (controller.signal.aborted) return;
        if (unduh) unduh.disabled = !result.total;
        page = index;
        el("status").textContent = result.total
            ? `Menampilkan ${number(result.from)}–${number(result.to)} dari ${number(result.total)} karyawan`
            : "Tidak ada karyawan yang cocok.";
        for (const person of result.rows) {
            const row = el("rows").insertRow();
            for (const value of [
                person.pers_no,
                person.nama,
                person.jabatan,
                person.departemen,
                retirement(person.tanggal_pensiun),
            ]) {
                const cell = row.insertCell();
                cell.dataset.label = judul[cell.cellIndex];
                cell.textContent = value || "–";
            }
        }
        el("reset").hidden = Boolean(result.total);
        el("table").hidden = !result.total;
        el("pages").hidden = !result.next && page === 1;
        el("prev").disabled = page === 1;
        el("next").disabled = !result.next;
    } catch (error) {
        if (controller.signal.aborted) return;
        el("retry").hidden = false;
        el("retry").onclick = () => render(index);
        el("status").textContent =
            "Data tidak dapat dimuat. Periksa koneksi lalu coba lagi.";
    } finally {
        // Respons lama tidak boleh menutup indikator permintaan terbaru.
        if (controller === pending) {
            el("loading").hidden = true;
            el("list").removeAttribute("aria-busy");
        }
    }
}

function changePeriod(initialDept = "") {
    const key = period.value;
    const entries = Object.entries(summary[key]);
    el("total").textContent = number(total(key));
    el("count").textContent = number(entries.length);
    el("month").textContent = month(key);
    counts = [...entries].sort((a, b) => b[1] - a[1] || order(a[0], b[0]));
    expanded = false;
    bars();

    if (!dept) return;
    dept.replaceChildren(new Option("Semua departemen", ""));
    for (const [name, n] of entries.sort((a, b) => order(a[0], b[0]))) {
        dept.add(new Option(name + " (" + number(n) + ")", name));
    }
    if (entries.some(([name]) => name === initialDept))
        dept.value = initialDept;
    render();
}

function move(step) {
    render(page + step);
    el("list").scrollIntoView({ behavior: reduced ? "instant" : "smooth" });
}

for (const key of [...periods].reverse())
    period.add(new Option(month(key), key));
const params = new URLSearchParams(location.search);
const initialPeriod = params.get("periode");
if (periods.includes(initialPeriod)) period.value = initialPeriod;
period.onchange = () => changePeriod();
el("toggle").onclick = () => {
    expanded = !expanded;
    bars();
};
const judul = [...document.querySelectorAll("#emp-table th")].map(
    (th) => th.textContent,
);
if (dept) {
    el("reset").onclick = () => {
        search.value = "";
        dept.value = "";
        dept.dispatchEvent(new Event("change"));
        search.focus();
    };
    dept.onchange = () => render();
    search.onkeydown = (e) => {
        if (e.key === "Enter") e.preventDefault();
    };
    search.oninput = () => {
        if (unduh) unduh.disabled = true;
        pending?.abort();
        clearTimeout(timer);
        timer = setTimeout(() => render(), 300);
    };
    el("prev").onclick = () => move(-1);
    el("next").onclick = () => move(1);
}
changePeriod(params.get("departemen"));
trend();
