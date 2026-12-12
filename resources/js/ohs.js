import "@fontsource-variable/inter";
import Chart from "chart.js/auto";
import {
    createIcons,
    Menu,
    LayoutDashboard,
    ClipboardCheck,
    FolderOpen,
    Users,
    CircleUserRound,
    ChevronDown,
    ChevronRight,
    User,
    LogOut,
    RefreshCw,
    ShieldAlert,
    Activity,
    Gauge,
    Flame,
    Eye,
    Stethoscope,
    MessagesSquare,
    GraduationCap,
    ArrowUpRight,
    ArrowDownRight,
    Minus,
} from "lucide";

// Inisialisasi ikon Lucide
createIcons({
    icons: {
        Menu,
        LayoutDashboard,
        ClipboardCheck,
        FolderOpen,
        Users,
        CircleUserRound,
        ChevronDown,
        ChevronRight,
        User,
        LogOut,
        RefreshCw,
        ShieldAlert,
        Activity,
        Gauge,
        Flame,
        Eye,
        Stethoscope,
        MessagesSquare,
        GraduationCap,
        ArrowUpRight,
        ArrowDownRight,
        Minus,
    },
});

// Elemen utama
const el = (id) => document.getElementById(id);
const menu = el("menu");
const drawer = el("drawer");
const sidebar = el("sidebar");
const profile = el("profile");
const account = el("account");

// Sidebar desktop dan mobile
const wide = window.matchMedia("(min-width: 80rem)");

function syncSidebar() {
    menu.setAttribute("aria-controls", wide.matches ? "sidebar" : "drawer");
    menu.setAttribute(
        "aria-expanded",
        wide.matches ? !sidebar.hidden : drawer.open,
    );
}

menu.addEventListener("click", () => {
    if (wide.matches) {
        sidebar.hidden = !sidebar.hidden;
    } else {
        drawer.showModal();
    }
    syncSidebar();
});

drawer.addEventListener("close", syncSidebar);

wide.addEventListener("change", () => {
    drawer.close();
    syncSidebar();
});

syncSidebar();

// Dropdown profil dan modal
document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-open]");

    // Tutup dropdown ketika klik di luar.
    if (!profile.contains(event.target) || trigger) {
        profile.open = false;
    }

    // Buka modal.
    if (trigger) {
        const modal = el(trigger.dataset.open);
        modal?.showModal();
    }

    // Tutup sidebar ketika klik backdrop.
    if (event.target === drawer) {
        drawer.close();
    }
});

document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && profile.open) {
        profile.open = false;

        profile.querySelector("summary").focus();
    }
});

account.addEventListener("close", () => {
    profile.querySelector("summary").focus();
});

// Tanggal dan jam WITA
const dateFormat = new Intl.DateTimeFormat("id-ID", {
    weekday: "short",
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    timeZone: "Asia/Makassar",
});

function updateClock() {
    const clock = el("clock");
    const now = new Date();
    clock.textContent = dateFormat.format(now) + " WITA";
    clock.dateTime = now.toISOString();
}

updateClock();
setInterval(updateClock, 10000);

// Mencegah halaman lama muncul setelah logout
window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
        window.location.reload();
    }
});

// Filter periode dan grafik skor
const trendCanvas = el("trend");

if (trendCanvas) {
    const form = el("period");

    // Otomatis memuat data saat filter diubah.
    form.addEventListener("change", () => {
        form.requestSubmit();
    });

    const values = JSON.parse(trendCanvas.dataset.values);
    const selectedMonth = Number(form.elements.bulan.value);

    const labels = [
        "Jan",
        "Feb",
        "Mar",
        "Apr",
        "Mei",
        "Jun",
        "Jul",
        "Agu",
        "Sep",
        "Okt",
        "Nov",
        "Des",
    ];

    // Gradasi area grafik.
    const ctx = trendCanvas.getContext("2d");
    const gradient = ctx.createLinearGradient(0, 0, 0, 145);
    gradient.addColorStop(0, "#2563eb40");
    gradient.addColorStop(1, "#2563eb05");

    new Chart(trendCanvas, {
        type: "line",
        data: {
            labels,
            datasets: [
                {
                    label: "Skor",
                    data: values,
                    borderColor: "#2563EB",
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: "start",
                    tension: 0.35,
                    spanGaps: false,
                    pointRadius: values.map((_, index) =>
                        index + 1 === selectedMonth ? 5 : 0,
                    ),
                    pointHoverRadius: 5,
                    pointBackgroundColor: "#2563EB",
                    pointBorderColor: "#FFFFFF",
                    pointBorderWidth: 2,
                },

                {
                    label: "Target",
                    data: Array(12).fill(85),
                    borderColor: "#EF4444",
                    borderWidth: 2,
                    borderDash: [6, 5],
                    pointRadius: 0,
                    pointHoverRadius: 0,
                    fill: false,
                },
            ],
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,
            locale: "id-ID",

            interaction: {
                mode: "index",
                intersect: false,
            },

            plugins: {
                legend: {
                    display: false,
                },

                tooltip: {
                    callbacks: {
                        label(context) {
                            const value = context.parsed.y.toLocaleString(
                                "id-ID",
                                {
                                    maximumFractionDigits: 1,
                                },
                            );
                            return context.dataset.label + " " + value + "%";
                        },
                    },
                },
            },

            scales: {
                x: {
                    grid: {
                        display: false,
                    },

                    border: {
                        display: false,
                    },

                    ticks: {
                        color: "#64748B",
                        maxRotation: 0,
                        font: {
                            size: 10,
                        },
                    },
                },

                y: {
                    suggestedMin: 80,
                    suggestedMax: 120,
                    border: {
                        display: false,
                    },
                    grid: {
                        color: "#E2E8F0",
                    },
                    ticks: {
                        color: "#64748B",
                        stepSize: 10,
                        callback(value) {
                            return value + "%";
                        },
                        font: {
                            size: 10,
                        },
                    },
                },
            },
        },
    });
}
