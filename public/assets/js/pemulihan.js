(() => {
    const form = document.getElementById("reset-password");
    const alert = document.getElementById("reset-error");
    const button = form.querySelector("button");
    const token = location.hash.slice(1);
    history.replaceState(null, "", location.pathname);

    function tampilkan(pesan) {
        alert.textContent = pesan;
        alert.hidden = false;
        alert.focus();
    }

    if (!/^[0-9a-f]{64}$/.test(token)) {
        tampilkan(
            "Buka kembali tautan lengkap dari email pemulihan atau minta tautan baru.",
        );
        return;
    }

    form.hidden = false;
    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (button.disabled) return;

        alert.hidden = true;
        button.disabled = true;
        button.textContent = "Menyimpan…";
        const data = new FormData(form);
        data.set("token", token);

        try {
            const response = await fetch(form.action, {
                method: "POST",
                body: data,
                headers: { Accept: "application/json" },
            });
            if (response.status === 419)
                return tampilkan(
                    "Sesi berakhir. Buka kembali tautan dari email.",
                );
            if (response.status === 429)
                return tampilkan(
                    "Terlalu banyak percobaan. Coba lagi dalam beberapa menit.",
                );
            if (response.redirected)
                return tampilkan(
                    "Kamu sudah masuk. Logout dahulu lalu buka kembali tautan.",
                );
            const hasil = await response.json();
            if (response.status === 422) return tampilkan(hasil.message);
            if (!response.ok || !hasil.login) throw new Error();
            location.replace(hasil.login);
        } catch {
            tampilkan(
                "Belum bisa memastikan hasil reset. Periksa koneksi dan email sebelum mencoba lagi.",
            );
        } finally {
            button.disabled = false;
            button.textContent = "Simpan password baru";
        }
    });
})();
