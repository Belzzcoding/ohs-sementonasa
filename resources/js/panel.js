// Halaman Pengguna dan Dokumen memakai drawer dan modal konfirmasi yang sama.
const panel = document.querySelector("dialog[data-back]");
if (panel) {
    panel.addEventListener("close", () => {
        history.replaceState(null, "", panel.dataset.back);
        panel.remove();
    });
    panel.showModal();
}

const modal = document.querySelector("#user-confirm, #dokumen-confirm");
const target = document.querySelector("#target-name, #dokumen-target");

for (const form of document.querySelectorAll(
    "form[data-confirm], form[data-dokumen-confirm]",
)) {
    form.addEventListener("submit", (event) => {
        event.preventDefault();
        target.textContent = form.dataset.name ?? form.dataset.judul;
        modal.returnValue = "";
        modal.onclose = () => {
            if (modal.returnValue === "confirm") form.submit();
        };
        modal.showModal();
    });
}
