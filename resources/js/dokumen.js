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
} from "lucide";

createIcons({
    nameAttr: "data-doc-icon",
    attrs: {
        "aria-hidden": "true",
    },
    icons: {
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
    },
});

// ELEMEN HALAMAN DOKUMEN
const search = document.getElementById("doc-search");
const group = document.getElementById("doc-group");
const status = document.getElementById("doc-status");
const empty = document.getElementById("doc-empty");
const reset = document.getElementById("doc-reset");

const sections = document.querySelectorAll("#dokumen [data-group]");
const total = document.querySelectorAll("#dokumen [data-doc]").length;

// FILTER DAN PENCARIAN DOKUMEN
function filterDocs() {
    const term = search.value.trim().toLowerCase();
    let count = 0;

    for (const section of sections) {
        // Memeriksa grup yang dipilih.
        const match = !group.value || group.value === section.dataset.group;
        let visible = 0;
        const cards = section.querySelectorAll("[data-doc]");

        for (const card of cards) {
            // Pencarian berdasarkan judul dan deskripsi.
            const content = card.dataset.doc.toLowerCase();
            const matchSearch = content.includes(term);

            // Menentukan kartu yang ditampilkan.
            card.hidden = !match || !matchSearch;
            if (!card.hidden) {
                visible++;
            }
        }
        // Sembunyikan grup yang tidak memiliki hasil.
        section.hidden = visible === 0;

        count += visible;
    }

    // Memperbarui jumlah dokumen.
    status.textContent = `Menampilkan ${count} dari ${total} dokumen`;

    // Tampilkan informasi ketika hasil kosong.
    empty.hidden = count !== 0;
}

// Pencarian langsung ketika mengetik.
search.addEventListener("input", filterDocs);

// Filter berdasarkan grup.
group.addEventListener("change", filterDocs);

// Reset seluruh pencarian.
reset.addEventListener("click", () => {
    search.value = "";
    group.value = "";

    filterDocs();
    search.focus();
});

// Inisialisasi
filterDocs();
