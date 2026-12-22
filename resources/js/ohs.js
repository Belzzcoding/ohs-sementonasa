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
    CalendarDays,
    CalendarPlus,
    Clock,
    MapPin,
    Ban,
    CircleCheck,
    HardHat,
    BookOpen,
    Briefcase,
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
        CalendarDays,
        CalendarPlus,
        Clock,
        MapPin,
        Ban,
        CircleCheck,
        HardHat,
        BookOpen,
        Briefcase,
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
profile.addEventListener("focusout", (event) => {
    if (event.relatedTarget && !profile.contains(event.relatedTarget))
        profile.open = false;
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
const clock = el("clock");
if (clock && !clock.hidden) {
    const compact = matchMedia("(max-width: 32rem)");
    const jam = new Intl.DateTimeFormat("id-ID", {
        timeStyle: "short",
        timeZone: "Asia/Makassar",
    });
    function tick() {
        const now = new Date();
        clock.dateTime = now.toISOString();
        clock.title = fmt.format(now) + " WITA";
        clock.textContent = compact.matches
            ? jam.format(now) + " WITA"
            : clock.title;
    }
    compact.addEventListener("change", tick);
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
    function jadwalkanTutup() {
        clearTimeout(timer);
        if (toast.matches(":focus-within, :hover")) return;
        timer = setTimeout(() => {
            toast.hidden = true;
        }, 5500);
    }
    toast.addEventListener("pointerenter", () => clearTimeout(timer));
    toast.addEventListener("pointerleave", jadwalkanTutup);
    toast.addEventListener("focusin", () => clearTimeout(timer));
    toast.addEventListener("focusout", () => queueMicrotask(jadwalkanTutup));
    function notify(message) {
        clearTimeout(timer);
        toast.querySelector("span").textContent = message;
        toast.hidden = false;
        jadwalkanTutup();
    }
    toast.querySelector("button").onclick = () => {
        clearTimeout(timer);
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

const batalAgenda = document.getElementById("agenda-batal");
if (batalAgenda) {
    const form = document.getElementById("agenda-batal-form");
    const target = document.getElementById("agenda-batal-target");
    document.addEventListener("click", (e) => {
        const btn = e.target.closest("[data-batal-agenda]");
        if (!btn) return;
        form.action = btn.dataset.url;
        target.textContent = btn.dataset.judul;
        batalAgenda.showModal();
    });
    batalAgenda.addEventListener("close", () => {
        if (batalAgenda.returnValue !== "confirm") form.reset();
    });
}
