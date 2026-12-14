import Chart from "chart.js/auto";

// Filter lokasi
const form = document.getElementById("sot-filter");

function syncLocation() {
    const location = form.elements.lokasi.value;
    const options = form.querySelectorAll("option[data-loc]");

    for (const option of options) {
        const isHidden = Boolean(location) && option.dataset.loc !== location;
        option.hidden = isHidden;
        option.disabled = isHidden;
        // Reset pilihan yang sudah tidak sesuai.
        if (isHidden && option.selected) {
            option.parentElement.value = "";
        }
    }
}

form.elements.lokasi.addEventListener("change", syncLocation);
syncLocation();


// Tampilkan semua dan tampilkan lebih sedikit
const moreButtons = document.querySelectorAll("#sot .more");

for (const button of moreButtons) {
    const title = button.textContent.trim();
    const panel = document.getElementById(button.getAttribute("aria-controls"));

    button.addEventListener("click", () => {
        const expanded = panel.classList.toggle("expanded");
        button.setAttribute("aria-expanded", String(expanded));
        button.textContent = expanded ? "Tampilkan lebih sedikit" : title;
    });
}


// Data grafik pengamat
const canvas = document.getElementById("sot-chart");
const bars = JSON.parse(canvas.dataset.bars);
const names = Object.keys(bars);
const small = window.matchMedia("(max-width: 639px)");

let chart;


// Membuat Chart
function drawChart() {
    // Hapus instance grafik sebelumnya.
    chart?.destroy();

    const mobile = small.matches;

    // Menyesuaikan tinggi grafik.
    canvas.parentElement.style.height = mobile
        ? Math.max(175, names.length * 38 + 55) + "px"
        : "340px";

    // Memperpendek nama departemen yang panjang.
    const labels = names.map((name) => {
        return name.length > 18 ? name.slice(0, 17) + "…" : name;
    });

    // Data aktual pengamat.
    const datasets = [
        {
            label: "Aktual",
            data: names.map((name) => bars[name][0]),
            backgroundColor: "#2563EB",
            hoverBackgroundColor: "#1D4ED8",
            borderRadius: 6,
            maxBarThickness: 24,
        },
    ];

    // Konfigurasi sumbu jumlah pengamat
    const countAxis = {
        beginAtZero: true,
        grace: "5%",

        title: {
            display: true,
            text: "Jumlah pengamat (orang)",
            color: "#64748B",
        },

        grid: {
            color: "#E2E8F0",
        },

        ticks: {
            color: "#64748B",
            font: {
                size: 10,
            },
        },
    };

    // Konfigurasi sumbu departemen
    const categoryAxis = {
        grid: {
            display: false,
        },

        ticks: {
            autoSkip: false,
            color: "#64748B",
            maxRotation: 22,

            font: {
                size: 10,
            },
        },
    };

    // Konfigurasi sumbu persentase
    const percentageAxis = {
        position: "right",
        min: 0,
        max: 120,

        grid: {
            display: false,
        },

        ticks: {
            stepSize: 20,
            color: "#64748B",

            callback(value) {
                return value + "%";
            },

            font: {
                size: 10,
            },
        },

        title: {
            display: true,
            text: "Realisasi (%)",
            color: "#64748B",
        },
    };

    // garis minimum realisasi 85%
    const minimumTarget = {
        id: "minimumTarget",

        afterDatasetsDraw({ ctx, scales, chartArea }) {
            if (mobile) {
                return;
            }

            const y = scales.percent.getPixelForValue(85);
            ctx.save();
            ctx.setLineDash([5, 5]);
            ctx.strokeStyle = "#DC2626";
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(chartArea.left, y);
            ctx.lineTo(chartArea.right, y);
            ctx.stroke();
            ctx.restore();
        },
    };

    // Render Chart.js
    chart = new Chart(canvas, {
        type: "bar",

        data: {
            labels,
            datasets,
        },

        plugins: [minimumTarget],

        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: mobile ? "y" : "x",

            animation: window.matchMedia("(prefers-reduced-motion: reduce)")
                .matches
                ? false
                : {
                      duration: 350,
                      easing: "easeOutCubic",
                  },

            scales: mobile
                ? {
                      x: countAxis,
                      y: categoryAxis,
                  }
                : {
                      x: categoryAxis,
                      y: countAxis,
                      percent: percentageAxis,
                  },

            plugins: {
                legend: {
                    display: false,
                },

                tooltip: {
                    callbacks: {
                        title(items) {
                            const index = items[0].dataIndex;

                            return names[index];
                        },

                        label(context) {
                            return "Aktual " + context.raw + " orang";
                        },
                    },
                },
            },


            // Klik grafik untuk membuka detail departemen
            onClick(event, elements) {
                const bar = elements.find((item) => item.datasetIndex === 0);

                if (!bar) {
                    return;
                }

                const button = document.querySelector(
                    '[data-open="dept-' + bar.index + '"]',
                );

                if (!button) {
                    return;
                }

                // Buka daftar tambahan jika kartu masih tersembunyi.
                if (!button.getClientRects().length) {
                    document
                        .querySelector('#sot [aria-controls="departments"]')
                        ?.click();
                }

                button.focus({
                    preventScroll: true,
                });

                button.click();
            },

            onHover(event, elements) {
                event.native.target.style.cursor = elements.length
                    ? "pointer"
                    : "default";
            },
        },
    });
}

// Gambar ulang grafik ketika ukuran layar berubah
small.addEventListener("change", drawChart);

drawChart();
