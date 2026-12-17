const byId = (id) => document.getElementById(id);
const search = byId("list-search");
const table = byId("kelola-table");
const rows = [...table.tBodies[0].rows];

const headings = [...table.tHead.rows[0].cells].map((cell) =>
    cell.textContent.trim(),
);

const entries = rows.map((row) => {
    for (const cell of row.cells) cell.dataset.label = headings[cell.cellIndex];
    const text = [...row.cells]
        .slice(0, -1)
        .map((cell) => cell.textContent.trim().toLowerCase());
    return { row, text };
});

const empty = byId("list-empty");
const size = 10;
let page = 0;

function render(index = 0) {
    page = index;
    const term = search.value.trim().toLowerCase();
    const matches = entries.filter(({ row, text }) => {
        row.hidden = true;
        return text.some((value) => value.includes(term));
    });
    const start = page * size;
    const end = Math.min(start + size, matches.length);
    matches.slice(start, end).forEach(({ row }) => {
        row.hidden = false;
    });
    byId("list-count").textContent = matches.length
        ? `Menampilkan ${start + 1}–${end} dari ${matches.length} data`
        : "0 data";
    empty.hidden = matches.length > 0;
    empty.querySelector("p").textContent = rows.length
        ? "Tidak ada data yang cocok."
        : "Belum ada data.";
    empty.querySelector("button").hidden = !rows.length;
    byId("list-pages").hidden = matches.length <= size;
    byId("list-prev").disabled = page === 0;
    byId("list-next").disabled = end === matches.length;
}

const params = new URLSearchParams(location.search);
const initial = params.get(byId("kelola").dataset.filter);

if (initial) search.value = initial;
search.oninput = () => render();

empty.querySelector("button").onclick = () => {
    search.value = "";
    render();
    search.focus();
};

function move(step) {
    render(page + step);
    byId("kelola").scrollIntoView({
        behavior: matchMedia("(prefers-reduced-motion: reduce)").matches
            ? "instant"
            : "smooth",
    });
}

byId("list-prev").onclick = () => move(-1);
byId("list-next").onclick = () => move(1);
render();
