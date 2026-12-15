const panel = document.getElementById("dokumen-panel");
const modal = document.getElementById("dokumen-confirm");
const target = document.getElementById("dokumen-target");

if (panel) {
    panel.addEventListener("close", () => {
        history.replaceState(null, "", panel.dataset.back);
        panel.remove();
    });

    panel.showModal();
}

document.querySelectorAll("[data-dokumen-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        event.preventDefault();

        target.textContent = form.dataset.judul;
        modal.returnValue = "";

        modal.onclose = () => {
            if (modal.returnValue === "confirm") {
                form.submit();
            }
        };

        modal.showModal();
    });
});
