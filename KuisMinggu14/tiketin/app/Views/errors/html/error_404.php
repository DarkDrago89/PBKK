<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Halaman tidak ditemukan · TIKETIN</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/tiketin.css" rel="stylesheet">
</head>
<body class="d-grid" style="min-height:100vh;place-items:center">
<div class="text-center p-4" style="max-width:520px">
    <div class="brand justify-content-center mb-4"><span class="brand-mark"><i class="bi bi-ticket-perforated-fill"></i></span>TIKETIN</div>
    <div class="display-1 fw-bold" style="background:var(--tk-gradient);-webkit-background-clip:text;background-clip:text;color:transparent">404</div>
    <h1 class="h4 fw-bold">Halaman tidak ditemukan</h1>
    <p class="text-muted"><?= ENVIRONMENT !== 'production' && isset($message) ? nl2br(esc($message)) : 'Halaman yang Anda cari tidak tersedia atau Anda tidak memiliki akses.' ?></p>
    <a href="/" class="btn btn-primary">Kembali ke Beranda</a>
</div>
</body>
</html>
