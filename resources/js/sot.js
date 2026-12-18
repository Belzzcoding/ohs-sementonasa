import Chart from "chart.js/auto";

const form = document.getElementById("sot-filter");
const options = JSON.parse(form.dataset.options);
const filters = form.elements;

filters.lokasi.onchange = () => {
    const scope = options[filters.lokasi.value];
    for (const key of ["departemen", "workgroup"]) {
        const select = filters[key];
        const previous = select.value;
        select.replaceChildren(new Option("Semua " + key, ""));
        for (const name of scope[key]) select.add(new Option(name, name));
        if (scope[key].includes(previous)) select.value = previous;
    }
};

filters.periode.onchange = () => {
    for (const field of ["lokasi", "departemen", "workgroup"])
        filters[field].value = "";
    form.requestSubmit();
};

for (const button of document.querySelectorAll("#sot .more")) {
    const title = button.textContent;
    const panel = document.getElementById(button.getAttribute("aria-controls"));
    button.onclick = () => {
        const expanded = panel.classList.toggle("expanded");
        button.setAttribute("aria-expanded", String(expanded));
        button.textContent = expanded ? "Tampilkan lebih sedikit" : title;
    };
}

const canvas = document.getElementById("sot-chart");
const bars = JSON.parse(canvas.dataset.bars);
const names = Object.keys(bars);
const small = matchMedia("(max-width: 639px)");
const defaults = {
    maintainAspectRatio: false,
    locale: "id-ID",
    animation: matchMedia("(prefers-reduced-motion: reduce)").matches
        ? false
        : { duration: 350 },
};

const target = JSON.parse(canvas.dataset.target);
const short = (name) => name.replace(/^Dept\. of /i, "");
const format = new Intl.NumberFormat("id-ID", { maximumFractionDigits: 1 });

function grafik(el, labels, actual, goals, mobile = false, global = true) {
    Chart.getChart(el)?.destroy();
    const tahunan = el.id === "sot-tren";
    const axis = mobile ? "x" : "y";
    const category = mobile ? "y" : "x";
    const ratio = goals.map((n, i) => (n ? (100 * actual[i]) / n : null));
    const bar = { borderRadius: 5, maxBarThickness: 24, order: 2 };
    const datasets = [
        { ...bar, label: "Aktual", data: actual, backgroundColor: "#2563eb" },
    ];
    const scales = {
        [category]: {
            grid: { display: false },
            ticks: {
                font: { size: 10 },
                autoSkip: tahunan || labels.length > 20,
                maxRotation: 28,
            },
        },
        [axis]: {
            beginAtZero: true,
            grace: "5%",
            ticks: { precision: 0 },
            grid: { color: "#e9eff6" },
        },
    };
    if (global) {
        const key = axis + "Persen";
        scales[key] = {
            type: "linear",
            position: mobile ? "top" : "right",
            beginAtZero: true,
            suggestedMax: 110,
            grid: { display: false },
            ticks: {
                callback: (v) => format.format(v) + "%",
                maxTicksLimit: mobile ? 3 : 8,
            },
        };
        const line = {
            type: "line",
            [axis + "AxisID"]: key,
            borderWidth: 2,
            spanGaps: false,
        };
        datasets.unshift({
            ...bar,
            label: "Target",
            data: goals,
            backgroundColor: "#cbd5e1",
        });
        datasets.push(
            {
                ...line,
                label: "Realisasi",
                data: ratio,
                showLine: tahunan,
                pointRadius: 4,
                borderColor: "#d97706",
                backgroundColor: "#d97706",
            },
            {
                ...line,
                label: "Minimum 85%",
                data: labels.map(() => 85),
                pointRadius: 0,
                borderDash: [6, 6],
                borderColor: "#dc2626",
                backgroundColor: "#dc2626",
            },
        );
    }
    new Chart(el, {
        type: "bar",
        data: { labels, datasets },
        options: {
            ...defaults,
            indexAxis: category,
            interaction: { mode: "index", intersect: false, axis: category },
            scales,
            plugins: {
                legend: {
                    display: tahunan,
                    labels: { boxWidth: 10, font: { size: 11 } },
                },
                tooltip: {
                    filter: (item) => item.dataset.label !== "Minimum 85%",
                    callbacks: {
                        title: (items) =>
                            !items.length
                                ? ""
                                : tahunan
                                  ? items[0].label
                                  : names[items[0].dataIndex],
                        label: ({ dataset, raw }) =>
                            dataset.label +
                            " · " +
                            format.format(raw) +
                            (dataset.type === "line" ? "%" : " orang"),
                    },
                },
            },
            onClick: (_, elements) => {
                if (tahunan || !elements.length) return;
                const btn = document.querySelector(
                    '[data-open="dept-' + elements[0].index + '"]',
                );
                if (!btn.getClientRects().length)
                    document
                        .querySelector('#sot [aria-controls="departments"]')
                        .click();
                btn.focus({ preventScroll: true });
                btn.click();
            },
        },
    });
}

function draw() {
    const mobile = small.matches;
    canvas.parentElement.style.height = mobile
        ? Math.max(180, names.length * 42 + 65) + "px"
        : "340px";
    const length = mobile ? 13 : 18;
    grafik(
        canvas,
        names
            .map(short)
            .map((n) => (n.length > length ? n.slice(0, length - 1) + "…" : n)),
        Object.values(bars),
        names.map((n) => (Object.hasOwn(target, n) ? target[n] : null)),
        mobile,
        canvas.dataset.global === "1",
    );
}

small.addEventListener("change", draw);
draw();

const trend = document.getElementById("sot-tren");
const months = JSON.parse(trend.dataset.values);
grafik(
    trend,
    "Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des".split(" "),
    months.map((m) => m?.aktual ?? null),
    months.map((m) => m?.target_perusahaan ?? null),
);
