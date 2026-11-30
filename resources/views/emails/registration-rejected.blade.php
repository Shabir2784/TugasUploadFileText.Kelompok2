<!DOCTYPE html>
<html lang="id">
<body>
    <h1>Pendaftaran EventRent ditolak</h1>
    <p>Mohon maaf, pendaftaran Anda tidak dapat disetujui setelah pemeriksaan KTP.</p>
    @if ($reason)
        <p>Alasan: {{ $reason }}</p>
    @endif
    <p>Silakan lakukan registrasi ulang untuk mengajukan kembali pendaftaran Anda.</p>
</body>
</html>
