<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $template->nama_template }}</title>
    <style>
        body { font-family: Georgia, 'Times New Roman', serif; color: #26352c; margin: 0; padding: 28px 36px; font-size: 15px; }
        .catatan { font-family: system-ui, sans-serif; font-size: 12px; color: #6c7a6e; background: #eef6f1; border: 1px solid #cfe3d6; border-radius: 10px; padding: 10px 14px; margin-bottom: 22px; }
    </style>
</head>
<body>
    <div class="catatan">Pratinjau isi template. Tata letak persisnya dilihat dari berkas asli setelah diunduh.</div>
    {!! $isiHtml !!}
</body>
</html>
