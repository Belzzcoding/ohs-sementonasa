const has = (id) => Boolean(document.getElementById(id));

if (has("drawer")) import("./ohs");
if (has("user-list") || has("dokumen-list")) import("./panel");
if (has("kpi-form")) import("./kpi");
