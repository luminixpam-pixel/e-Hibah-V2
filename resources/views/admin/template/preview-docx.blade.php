<!DOCTYPE html>
<html lang="id">
<head>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $template->nama_template }}</title>
    <style>
        body { font-family: Georgia, 'Times New Roman', serif; color: #26352c; margin: 0; padding: 24px; font-size: 15px; line-height: 1.6; background: #eef1ee; }
        .halaman { background: #fff; max-width: 820px; margin: 0 auto; padding: 48px 56px; box-shadow: 0 2px 14px rgba(0,0,0,.12); border-radius: 4px; }
        .halaman table { border-collapse: collapse; width: 100%; margin: 14px 0; font-size: 14px; }
        .halaman td, .halaman th { border: 1px solid #b9c4ba; padding: 6px 9px; vertical-align: top; }
        .halaman p { margin: 0 0 10px; text-align: justify; }
        .catatan { font-family: system-ui, sans-serif; font-size: 12px; color: #6c7a6e; background: #eef6f1; border: 1px solid #cfe3d6; border-radius: 10px; padding: 10px 14px; margin-bottom: 22px; }
    </style>
</head>
<body>
    <div class="halaman">
        <div class="catatan">Pratinjau isi dokumen. Tata letak persisnya dilihat dari berkas asli setelah diunduh.</div>
        {!! $isiHtml !!}
    </div>
</body>
</html>
