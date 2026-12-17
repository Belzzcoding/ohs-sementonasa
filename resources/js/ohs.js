import {
    createIcons,
    Database,
    Settings2,
    UserCog,
    History,
    Archive,
    Save,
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
        Archive,
        Save,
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

if (el("trend")) import("./dashboard.js");
if (el("sot")) import("./sot.js");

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

// Hanya teruskan filter yang diperlukan. Pencarian nama atau nomor personel tetap di halaman.
function connectFilters(fields) {
    const link = el("manage-link");
    if (!link) return;

    function syncLink() {
        const url = new URL(link.href);
        for (const [id, key] of fields) {
            const value = el(id)?.value;
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        link.href = url.href;
    }
    for (const [id] of fields) el(id)?.addEventListener("change", syncLink);
    syncLink();
}

if (el("doc-search") || el("dokumen-list")) {
    import("./dokumen.js").then(() => connectFilters([["doc-group", "grup"]]));
}
if (el("emp-data")) {
    import("./karyawan.js").then(() =>
        connectFilters([
            ["emp-period", "periode"],
            ["emp-dept", "departemen"],
        ]),
    );
}
