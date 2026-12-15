const form = document.getElementById("kpi-form");
const el = (id) => document.getElementById("kpi-" + id);
const format = new Intl.NumberFormat("id-ID", {
    minimumFractionDigits: 1,
    maximumFractionDigits: 1,
});
const persen = (n) => (n == null ? "–" : format.format(n) + "%");
let timer,
    pending,
    dirty = false;

function render(result = {}) {
    form.querySelectorAll("[data-score]").forEach((node) => {
        node.textContent = persen(result.cards?.[node.dataset.score]?.score);
    });
    el("total").textContent = persen(result.total);
    el("count").textContent = result.lengkap ?? 0;
    el("progress").value = result.lengkap ?? 0;
    el("alert").textContent = result.masalah?.join(" ") ?? "";
}

async function preview() {
    const data = new FormData(form);
    data.delete("_method");
    pending = new AbortController();
    try {
        const response = await fetch(form.dataset.preview, {
            method: "POST",
            headers: { Accept: "application/json" },
            body: data,
            signal: pending.signal,
        });
        if (response.status === 422) {
            const result = await response.json();
            return render({ masalah: Object.values(result.errors).flat() });
        }
        if (!response.ok) throw new Error();
        render(await response.json());
    } catch (error) {
        if (error.name !== "AbortError")
            render({
                masalah: ["Pratinjau gagal. Periksa koneksi atau sesi login."],
            });
    }
}

form.addEventListener("input", () => {
    dirty = true;
    el("status").textContent = "Belum disimpan";
    if (el("publish")) el("publish").disabled = true;
    clearTimeout(timer);
    pending?.abort();
    el("total").textContent = "…";
    if (el("save")) el("save").classList.add("ohs-primary");
    timer = setTimeout(preview, 450);
});

form.addEventListener("submit", () => {
    dirty = false;
    clearTimeout(timer);
    pending?.abort();
});
window.addEventListener("beforeunload", (event) => {
    if (dirty) {
        event.preventDefault();
        event.returnValue = true;
    }
});
if (document.querySelector('[role="alert"]')) preview();
