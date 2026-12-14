const panel = document.getElementById("user-panel");
if (panel) {
    panel.addEventListener("close", () => {
        history.replaceState(null, "", panel.dataset.back);
        panel.remove();
    });
    panel.showModal();
}

const confirmation = document.getElementById("user-confirm");
const target = document.getElementById("target-name");
document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        event.preventDefault();
        target.textContent = form.dataset.name;
        confirmation.returnValue = "";
        confirmation.onclose = () => {
            if (confirmation.returnValue === "confirm") form.submit();
        };
        confirmation.showModal();
    });
});
