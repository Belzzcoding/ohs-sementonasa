// Form profil administrasi dan dokumen menggunakan komponen konfirmasi yang sama.
function konfirmasi(dialog, tindakan) {
    dialog.returnValue = "";
    dialog.onclose = () => {
        if (dialog.returnValue === "confirm") tindakan();
    };
    dialog.showModal();
}

const panel = document.querySelector("dialog[data-back]");
if (panel) {
    const form = panel.querySelector("form");
    panel.addEventListener("cancel", (event) => {
        if (form.hasAttribute("aria-busy")) return event.preventDefault();
        if (!form.dataset.berubah) return;
        event.preventDefault();
        konfirmasi(document.getElementById("buang-isian"), () => panel.close());
    });
    panel.addEventListener("close", () => {
        history.replaceState(null, "", panel.dataset.back);
        panel.remove();
    });
    panel.showModal();
    const error = panel.querySelector('[role="alert"]');
    if (error) {
        error.tabIndex = -1;
        error.focus();
    }
}

const modal = document.querySelector("#user-confirm, #dokumen-confirm, #agenda-confirm");
const target = document.querySelector("#target-name, #dokumen-target, #agenda-target");
for (const form of document.querySelectorAll(
    "form[data-confirm], form[data-dokumen-confirm], form[data-agenda-confirm]",
)) {
    let disetujui = false;
    form.addEventListener("submit", (event) => {
        if (disetujui || form.hasAttribute("aria-busy")) return;
        event.preventDefault();
        target.textContent = form.dataset.name ?? form.dataset.judul;
        konfirmasi(modal, () => {
            disetujui = true;
            form.requestSubmit(event.submitter ?? undefined);
            disetujui = false;
        });
    });
}
