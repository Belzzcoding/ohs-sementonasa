<!doctype html>
<html lang="id">
<body style="margin:0;background:#f1f5f9;color:#0f172a;font-family:Arial,sans-serif;line-height:1.6">
    <div style="max-width:500px;margin:24px auto;padding:28px;background:white;border-radius:14px">
        <strong style="color:#1d4ed8">PT. SEMEN TONASA · UNIT OHS</strong>
        <h1 style="font-size:22px;margin-bottom:8px">Atur ulang password</h1>
        <p>Ada permintaan untuk mengganti password akun Dashboard OHS Anda.</p>
        <p>Tautan ini berlaku <strong>{{ $menit }} menit</strong> dan hanya dapat digunakan sekali.</p>
        <a href="{{ $url }}" style="display:inline-block;background:#1d4ed8;color:white;border-radius:8px;text-decoration:none;padding:12px 18px">Buat password baru</a>
        <p>Jika tombol tidak berfungsi, salin seluruh tautan berikut ke browser Anda.</p>
        <p style="font-size:13px;word-break:break-all">{{ $url }}</p>
        <p style="color:#475569;font-size:14px">Jangan bagikan tautan ini. Jika Anda tidak meminta perubahan, abaikan email ini. Password Anda tetap sama.</p>
    </div>
</body>
</html>
