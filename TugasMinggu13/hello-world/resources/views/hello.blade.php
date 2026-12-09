<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hello {{ $nama }} | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: "Segoe UI", system-ui, sans-serif;
            background: #fdfdfc;
            color: #1b1b18;
        }
        .kartu {
            width: min(560px, 92vw);
            padding: 40px 44px;
            border: 1px solid #e3e3e0;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        }
        .label {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            background: #fff2f2;
            color: #f53003;
            font-size: 13px;
            font-weight: 600;
        }
        h1 { margin: 16px 0 8px; font-size: 44px; }
        h1 span { color: #f53003; }
        p { margin: 0 0 24px; color: #706f6c; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        td { padding: 8px 0; border-top: 1px solid #eee; }
        td:first-child { color: #706f6c; width: 45%; }
        code { font-family: Consolas, monospace; }
    </style>
</head>
<body>
    <main class="kartu">
        <span class="label">Tugas Minggu 13 · Laravel</span>

        {{-- {{ }} meng-escape output, jadi /hello/<script> tidak bisa menyisipkan HTML --}}
        <h1>Hello <span>{{ $nama }}</span>!</h1>
        <p>Halaman ini dikirim oleh <code>HelloController</code> dan dirender oleh view Blade <code>hello.blade.php</code>.</p>

        <table>
            <tr><td>URL</td><td><code>{{ request()->path() }}</code></td></tr>
            <tr><td>Nama route</td><td><code>{{ request()->route()->getName() }}</code></td></tr>
            <tr><td>Versi Laravel</td><td>{{ app()->version() }}</td></tr>
            <tr><td>Versi PHP</td><td>{{ PHP_VERSION }}</td></tr>
        </table>
    </main>
</body>
</html>
