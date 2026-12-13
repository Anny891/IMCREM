<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Acceso restringido · IMCREM</title>
    <style>
        :root{font-family:Inter,Segoe UI,Arial,sans-serif;color:#102a63;background:#f4f8ff}
        *{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:24px}
        .card{width:min(520px,100%);padding:42px;border:1px solid #d8e5fb;border-radius:24px;background:#fff;box-shadow:0 20px 55px #1e3a8a1c;text-align:center}
        .mark{width:58px;height:58px;margin:0 auto 22px;border-radius:18px;display:grid;place-items:center;background:linear-gradient(145deg,#2563eb,#1e3a8a);color:#fff;font-size:25px;font-weight:800}
        .code{margin:0;color:#2563eb;font-size:13px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
        h1{margin:10px 0 12px;font-size:28px;color:#0f234f}p{margin:0 auto 26px;max-width:390px;line-height:1.6;color:#58709b}
        a{display:inline-flex;padding:12px 18px;border-radius:12px;background:#2563eb;color:#fff;text-decoration:none;font-weight:700}
    </style>
</head>
<body><main class="card"><div class="mark">!</div><p class="code">Error 403</p><h1>Acceso restringido</h1><p>{{ $message ?? 'No tienes autorización para consultar esta sección.' }}</p><a href="{{ url('/dashboard') }}">Volver al inicio</a></main></body>
</html>
