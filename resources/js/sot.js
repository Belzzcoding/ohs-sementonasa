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

const count = { beginAtZero: true, grace: "5%", ticks: { precision: 0 } };
const short = (name) => name.replace(/^Dept\. of /i, "");
function draw() {
    Chart.getChart(canvas)?.destroy();
    const mobile = small.matches;
    canvas.parentElement.style.height = mobile
        ? Math.max(175, names.length * 38 + 55) + "px"
        : "340px";
    const category = {
        grid: { display: false },
        ticks: { autoSkip: false, font: { size: 10 }, maxRotation: 28 },
    };
    new Chart(canvas, {
        type: "bar",
        data: {
            labels: names
                .map(short)
                .map((n) => (n.length > 18 ? n.slice(0, 17) + "…" : n)),
            datasets: [
                {
                    label: "Pengamat unik",
                    data: Object.values(bars),
                    backgroundColor: "#2563eb",
                    borderRadius: 6,
                    maxBarThickness: 24,
                },
            ],
        },
        options: {
            ...defaults,
            indexAxis: mobile ? "y" : "x",
            scales: mobile
                ? { x: count, y: category }
                : { x: category, y: count },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: { title: (items) => names[items[0].dataIndex] },
                },
            },
            onClick: (_, elements) => {
                if (!elements.length) return;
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

small.addEventListener("change", draw);
draw();

const trend = document.getElementById("sot-tren");
new Chart(trend, {
    type: "line",
    data: {
        labels: "Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des".split(" "),
        datasets: [
            {
                label: "Pengamat unik",
                data: JSON.parse(trend.dataset.values),
                spanGaps: false,
                pointRadius: 4,
                borderWidth: 2.5,
                borderColor: "#2563eb",
                backgroundColor: "#2563eb",
            },
        ],
    },
    options: {
        ...defaults,
        plugins: { legend: { display: false } },
        scales: { y: { ticks: { precision: 0 } } },
    },
});
