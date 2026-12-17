import Chart from "chart.js/auto";

const canvas = document.getElementById("trend");
const form = document.getElementById("period");
form.onchange = () => form.requestSubmit();
const data = JSON.parse(canvas.dataset.values);
const fill = canvas.getContext("2d").createLinearGradient(0, 0, 0, 145);
fill.addColorStop(0, "#2563eb40");
fill.addColorStop(1, "#2563eb05");
new Chart(canvas, {
    type: "line",
    data: {
        labels: "Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des".split(" "),
        datasets: [
            {
                label: "Skor",
                data,
                tension: 0.35,
                fill: "start",
                backgroundColor: fill,
                borderColor: "#2563eb",
                borderWidth: 2.5,
                pointRadius: data.map((_, i) =>
                    i + 1 === Number(form.bulan.value) ? 5 : 3,
                ),
                pointBackgroundColor: "#2563eb",
                pointBorderColor: "white",
            },
            {
                label: "Target",
                data: Array(12).fill(Number(canvas.dataset.target)),
                borderColor: "#ef4444",
                borderDash: [6, 5],
                borderWidth: 2,
                pointRadius: 0,
            },
        ],
    },
    options: {
        maintainAspectRatio: false,
        animation: matchMedia("(prefers-reduced-motion: reduce)").matches
            ? false
            : { duration: 350, easing: "easeOutCubic" },
        locale: "id-ID",
        interaction: { mode: "index", intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (c) =>
                        c.dataset.label +
                        " " +
                        c.parsed.y.toLocaleString("id-ID", {
                            maximumFractionDigits: 1,
                        }) +
                        "%",
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { font: { size: 10 }, maxRotation: 0 },
            },
            y: {
                suggestedMin: 80,
                suggestedMax: 120,
                ticks: {
                    stepSize: 10,
                    callback: (v) => v + "%",
                    font: { size: 10 },
                },
            },
        },
    },
});
