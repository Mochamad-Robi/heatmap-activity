<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Upload terlalu besar</title>
    <style>
        body {
            font-family: system-ui, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 2rem 1rem;
        }

        main {
            max-width: 36rem;
            margin: 0 auto;
            background: #fff;
            border-radius: .75rem;
            padding: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .08);
        }

        code {
            background: #f1f5f9;
            padding: 0 .25rem;
            border-radius: .25rem;
        }

        a {
            color: #dc2626;
        }
    </style>
</head>

<body>
    <main>
        <h1 style="font-size:1.25rem;margin-top:0">Upload terlalu besar</h1>
        <p>Ukuran file melebihi batas server PHP, jadi impor dibatalkan. Data yang sudah ada tidak berubah.</p>
        <p>Batas PHP saat ini: <code>post_max_size={{ ini_get('post_max_size') }}</code>,
            <code>upload_max_filesize={{ ini_get('upload_max_filesize') }}</code>.
        </p>
        <p>Administrator: naikkan kedua nilai di php.ini (misal 20M dan 25M), lalu restart Laragon.</p>
        <p><a href="javascript:history.back()">← Kembali</a></p>
    </main>
</body>

</html>