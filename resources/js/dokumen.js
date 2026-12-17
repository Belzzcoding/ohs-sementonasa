import {
    createIcons,
    Search,
    ExternalLink,
    ClipboardCheck,
    Users,
    BookText,
    Cross,
    LibraryBig,
    BookA,
    BookPlus,
    StickyNote,
    BookCheck,
    BookOpenCheck,
    FileText,
    Landmark,
    UserRoundPen,
    SquareChartGantt,
    HandCoins,
    Waypoints,
    BookDown,
    Award,
    PersonStanding,
    ShieldAlert,
    Siren,
    Footprints,
    Map as MapIcon,
    Certificate,
    Binoculars,
    ContactRound,
    HardHat,
    ScanEye,
    ShieldPlus,
    ShieldHalf,
    FolderOpen,
    ShieldCheck,
    GraduationCap,
    ChartColumn,
    Building2,
    FileSpreadsheet,
    BriefcaseBusiness,
} from "lucide";

const icons = {
    Search,
    ExternalLink,
    ClipboardCheck,
    Users,
    BookText,
    Cross,
    LibraryBig,
    BookA,
    BookPlus,
    StickyNote,
    BookCheck,
    BookOpenCheck,
    FileText,
    Landmark,
    UserRoundPen,
    SquareChartGantt,
    HandCoins,
    Waypoints,
    BookDown,
    Award,
    PersonStanding,
    ShieldAlert,
    Siren,
    Footprints,
    Map: MapIcon,
    Certificate,
    Binoculars,
    ContactRound,
    HardHat,
    ScanEye,
    ShieldPlus,
    ShieldHalf,
    FolderOpen,
    ShieldCheck,
    GraduationCap,
    ChartColumn,
    Building2,
    FileSpreadsheet,
    BriefcaseBusiness,
};

const available = new Set(Object.keys(icons).map((key) => key.toLowerCase()));
for (const icon of document.querySelectorAll("[data-doc-icon]")) {
    const name = icon.dataset.docIcon.replaceAll("-", "").toLowerCase();
    if (!available.has(name)) icon.dataset.docIcon = "file-text";
}

createIcons({
    nameAttr: "data-doc-icon",
    attrs: { "aria-hidden": "true" },
    icons,
});

const search = document.getElementById("doc-search");
if (search) initCatalog(search);

function initCatalog(search) {
    const group = document.getElementById("doc-group");
    const status = document.getElementById("doc-status");
    const empty = document.getElementById("doc-empty");
    const sections = [
        ...document.querySelectorAll("#dokumen [data-group]"),
    ].map((section) => ({
        section,
        cards: [...section.querySelectorAll("[data-doc]")].map((card) => ({
            card,
            text: card.dataset.doc.toLowerCase(),
        })),
    }));
    const total = sections.reduce((sum, item) => sum + item.cards.length, 0);
    const initial = new URLSearchParams(location.search).get("grup");
    if (sections.some(({ section }) => section.dataset.group === initial))
        group.value = initial;

    function filterDocs() {
        const term = search.value.trim().toLowerCase();
        let count = 0;
        for (const { section, cards } of sections) {
            const match = !group.value || group.value === section.dataset.group;
            const before = count;
            for (const { card, text } of cards) {
                card.hidden = !match || !text.includes(term);
                if (!card.hidden) count++;
            }
            section.hidden = count === before;
        }
        status.textContent = `Menampilkan ${count} dari ${total} dokumen`;
        empty.hidden = count !== 0;
    }

    search.addEventListener("input", filterDocs);
    group.addEventListener("change", filterDocs);
    document.getElementById("doc-reset").onclick = () => {
        search.value = "";
        group.value = "";
        group.dispatchEvent(new Event("change"));
        search.focus();
    };
    filterDocs();
}
