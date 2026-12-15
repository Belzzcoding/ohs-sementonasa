import "@fontsource-variable/inter";
import Chart from "chart.js/auto";
import {
    createIcons,
    Database,
    Settings2,
    UserCog,
    History,
    LockKeyhole,
    X,
    Info,
    Search,
    Upload,
    Plus,
    ChartColumn,
    ExternalLink,
    Menu,
    LayoutDashboard,
    ClipboardCheck,
    FolderOpen,
    Users,
    CircleUserRound,
    ChevronDown,
    User,
    LogOut,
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
    ClipboardList,
    ShieldCheck,
    TriangleAlert,
    Target,
    ChevronRight,
} from "lucide";

createIcons({
    icons: {
        Database,
        Settings2,
        UserCog,
        History,
        LockKeyhole,
        X,
        Info,
        Search,
        Upload,
        Plus,
        ChartColumn,
        ExternalLink,
        Menu,
        LayoutDashboard,
        ClipboardCheck,
        FolderOpen,
        Users,
        CircleUserRound,
        ChevronDown,
        User,
        LogOut,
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
        ClipboardList,
        ShieldCheck,
        TriangleAlert,
        Target,
        ChevronRight,
    },
});

const el = (id) => document.getElementById(id);
const menu = el("menu"),
    drawer = el("drawer"),
    sidebar = el("sidebar"),
    profile = el("profile");
const wide = matchMedia("(min-width: 80rem)");
function sync() {
    menu.setAttribute("aria-controls", wide.matches ? "sidebar" : "drawer");
    menu.setAttribute(
        "aria-expanded",
        wide.matches ? !sidebar.inert : drawer.open,
    );
}
menu.onclick = () => {
    if (wide.matches) sidebar.inert = !sidebar.inert;
    else drawer.showModal();
    sync();
};
drawer.onclose = sync;
wide.onchange = () => {
    drawer.close();
    sync();
};
sync();
document.addEventListener("click", (e) => {
    const trigger = e.target.closest("[data-open]");
    if (!profile.contains(e.target) || trigger) profile.open = false;
    if (trigger) el(trigger.dataset.open)?.showModal();
    if (e.target.closest("[data-dismiss]")) {
        const panel = e.target.closest("dialog");
        if (
            panel &&
            panel.dispatchEvent(new Event("cancel", { cancelable: true }))
        )
            panel.close();
    }
    if (e.target === drawer) drawer.close();
});
document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && profile.open) {
        profile.open = false;
        profile.querySelector("summary").focus();
    }
});
el("account").onclose = () => profile.querySelector("summary").focus();
const fmt = new Intl.DateTimeFormat("id-ID", {
    weekday: "short",
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    timeZone: "Asia/Makassar",
});
const tick = () => (el("clock").textContent = fmt.format(new Date()) + " WITA");
if (el("clock") && !el("clock").hidden) {
    tick();
    setInterval(tick, 10000);
}
window.addEventListener("pageshow", (e) => {
    if (e.persisted) location.reload();
});
if (el("trend")) {
    const form = el("period");
    form.onchange = () => form.requestSubmit();
    const data = JSON.parse(el("trend").dataset.values);
    const fill = el("trend")
        .getContext("2d")
        .createLinearGradient(0, 0, 0, 145);
    fill.addColorStop(0, "#2563eb40");
    fill.addColorStop(1, "#2563eb05");
    new Chart(el("trend"), {
        type: "line",
        data: {
            labels: "Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des".split(
                " ",
            ),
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
                    data: Array(12).fill(Number(el("trend").dataset.target)),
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
}

if (document.getElementById("sot")) import("./sot.js");

const toast = el("ohs-toast");
if (toast) {
    let timer;
    function notify(message) {
        clearTimeout(timer);
        toast.querySelector("span").textContent = message;
        toast.hidden = false;
        timer = setTimeout(() => {
            toast.hidden = true;
        }, 4200);
    }
    toast.querySelector("button").onclick = () => {
        toast.hidden = true;
    };
    window.addEventListener("ohs:toast", (e) => notify(e.detail));
    const flash = toast.querySelector("span").textContent.trim();
    if (flash) notify(flash);
}

if (el("kelola")) import("./kelola.js");

// Teruskan filter pilihan ke halaman kelola tanpa menyertakan kata pencarian personel.
function connectFilters(fields) {
    const link = el("manage-link");
    const params = new URLSearchParams(location.search);
    const sync = () => {
        if (!link) return;
        const url = new URL(link.href);
        for (const [id, key] of fields) {
            const select = el(id);
            if (select?.value) url.searchParams.set(key, select.value);
            else url.searchParams.delete(key);
        }
        link.href = url.href;
    };
    for (const [id, key] of fields) {
        const select = el(id);
        if (!select) continue;
        const value = params.get(key);
        if (
            value &&
            [...select.options].some((option) => option.value === value)
        ) {
            select.value = value;
            select.dispatchEvent(new Event("change"));
        }
        select.addEventListener("change", sync);
    }
    sync();
}

if (el("doc-search"))
    import("./dokumen.js").then(() => connectFilters([["doc-group", "grup"]]));
if (el("emp-data"))
    import("./karyawan.js").then(() =>
        connectFilters([
            ["emp-period", "periode"],
            ["emp-dept", "departemen"],
        ]),
    );
