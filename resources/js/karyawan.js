import Chart from "chart.js/auto";

const el = (id) => document.getElementById("emp-" + id);
const { roster, summary } = JSON.parse(el("data").textContent);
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
const size = 25;
const total = (key) => Object.values(summary[key]).reduce((a, b) => a + b, 0);
let page = 0,
    people = [],
    counts = [],
    expanded = false;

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

function render(index = 0) {
    page = index;
    const q = search.value.trim().toLowerCase();
    const matches = people.filter(
        (p) =>
            (!dept.value || dept.value === p.departemen) &&
            [p.pers_no, p.nama, p.jabatan].some((v) =>
                String(v ?? "")
                    .toLowerCase()
                    .includes(q),
            ),
    );
    const total = matches.length;
    const start = page * size;
    const end = Math.min(start + size, total);
    el("status").textContent = total
        ? `Menampilkan ${number(start + 1)}–${number(end)} dari ${number(total)} karyawan`
        : people.length
        ? "Tidak ada karyawan yang cocok."
        : "Belum ada data karyawan.";
    el("rows").replaceChildren();
    for (const p of matches.slice(start, end)) {
        const row = el("rows").insertRow();
        for (const v of [
            p.pers_no,
            p.nama,
            p.jabatan,
            p.departemen,
            retirement(p.tanggal_pensiun),
        ]) {
            row.insertCell().textContent = v || "–";
        }
    }
    el("table").hidden = !total;
    el("pages").hidden = total <= size;
    el("prev").disabled = !page;
    el("next").disabled = end >= total;
}

function changePeriod() {
    const key = period.value;
    const entries = Object.entries(summary[key]);
    el("total").textContent = number(total(key));
    el("count").textContent = number(entries.length);
    el("month").textContent = month(key);
    counts = [...entries].sort((a, b) => b[1] - a[1] || order(a[0], b[0]));
    expanded = false;
    bars();

    if (!dept) return;
    people = roster[key].sort(
        (a, b) =>
            order(a.departemen, b.departemen) ||
            order(a.nama, b.nama) ||
            order(a.pers_no, b.pers_no),
    );
    dept.replaceChildren(new Option("Semua departemen", ""));
    for (const [name, n] of entries.sort((a, b) => order(a[0], b[0]))) {
        dept.add(new Option(name + " (" + number(n) + ")", name));
    }
    render();
}

function move(step) {
    render(page + step);
    el("list").scrollIntoView({ behavior: reduced ? "instant" : "smooth" });
}

for (const key of [...periods].reverse())
    period.add(new Option(month(key), key));
period.onchange = changePeriod;
el("toggle").onclick = () => {
    expanded = !expanded;
    bars();
};
if (dept) {
    dept.onchange = () => render();
    search.oninput = () => render();
    el("prev").onclick = () => move(-1);
    el("next").onclick = () => move(1);
}
changePeriod();
trend();
