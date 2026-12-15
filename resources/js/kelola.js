const byId = (id) => document.getElementById(id);
const search = byId("list-search");
const rows = [...byId("kelola-table").tBodies[0].rows];
const headings = [...byId("kelola-table").tHead.rows[0].cells].map((cell) =>
    cell.textContent.trim(),
);
for (const row of rows) {
    for (const cell of row.cells) cell.dataset.label = headings[cell.cellIndex];
}
const empty = byId("list-empty");
const size = 10;
let page = 0;

function render(index = 0) {
    page = index;
    const term = search.value.trim().toLowerCase();
    const matches = rows.filter((row) => {
        row.hidden = true;
        return [...row.cells]
            .slice(0, -1)
            .some((cell) => cell.textContent.toLowerCase().includes(term));
    });
    const start = page * size;
    const end = Math.min(start + size, matches.length);
    matches.slice(start, end).forEach((row) => {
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

const panel = byId("entry-panel");
const form = byId("entry-form");
const summary = byId("entry-summary");
const confirm = byId("discard-entry");

if (panel && form) {
    let dirty = false;

    form.oninput = () => {
        dirty = true;
        summary.hidden = true;
    };
    form.onsubmit = (event) => {
        event.preventDefault();
        const lines = [];
        for (const input of form.querySelectorAll("input, textarea")) {
            const label = input.labels[0].textContent.trim();
            const value =
                input.type === "file"
                    ? input.files[0]?.name
                    : input.value.trim();
            lines.push(label + " — " + (value || "–"));
        }
        summary.textContent = lines.join("\n");
        summary.hidden = false;
        summary.scrollIntoView({ block: "nearest" });
    };
    panel.addEventListener("cancel", (event) => {
        if (!dirty) return;
        event.preventDefault();
        confirm.returnValue = "";
        confirm.showModal();
    });
    confirm.onclose = () => {
        if (confirm.returnValue !== "confirm") return;
        panel.close();
        window.dispatchEvent(
            new CustomEvent("ohs:toast", {
                detail: "Isian pratinjau dibuang.",
            }),
        );
    };
    panel.onclose = () => {
        form.reset();
        summary.hidden = true;
        summary.textContent = "";
        dirty = false;
    };
}
