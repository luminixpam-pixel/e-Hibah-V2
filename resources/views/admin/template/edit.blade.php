@extends('layouts.app')

@section('title', 'Edit Isi Template')

@section('content')
<h4 class="fw-bold">Edit Isi Template — {{ $labelJenis }}</h4>
<p class="text-muted">
    Ubah isi template langsung di sini, lalu klik <strong>Simpan Isi Template</strong>.
    Pratinjau dan unduhan template akan memakai isi terbaru ini (unduhan dibuatkan berkas .docx).
    Berkas unggahan lama tetap tersimpan sebagai cadangan.
</p>

<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-1 mb-2" role="toolbar" aria-label="Format teks">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="bold"><b>B</b></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="italic"><i>I</i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="underline"><u>U</u></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-blok="h2">Judul Besar</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-blok="h3">Judul</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-blok="p">Paragraf</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="insertUnorderedList">Daftar •</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="insertOrderedList">Daftar 1.</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnSisipTabel">Sisipkan Tabel</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="removeFormat">Hapus Format</button>
        </div>

        <div id="editorTemplate" contenteditable="true"
             style="border:1px solid #d8e2da;border-radius:10px;padding:22px 26px;min-height:55vh;background:#fff;font-family:Georgia,'Times New Roman',serif;font-size:15px;line-height:1.7;overflow-y:auto;">
            {!! $isiHtml !!}
        </div>

        <form action="{{ route('admin.template.update-isi', $template->id) }}" method="POST" id="formSimpanTemplate" class="mt-3">
            @csrf
            @method('PUT')
            <input type="hidden" name="isi_html" id="isiHtmlInput">
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-success fw-bold">
                    <i class="bi bi-save me-1"></i> Simpan Isi Template
                </button>
                <a href="{{ route('admin.template.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var editor = document.getElementById('editorTemplate');
    document.querySelectorAll('[data-format]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            editor.focus();
            document.execCommand(btn.getAttribute('data-format'), false, null);
        });
    });
    document.querySelectorAll('[data-blok]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            editor.focus();
            document.execCommand('formatBlock', false, btn.getAttribute('data-blok'));
        });
    });
    document.getElementById('btnSisipTabel').addEventListener('click', function () {
        editor.focus();
        var tabel = '<table style="width:100%;border-collapse:collapse;margin:10px 0;">'
            + '<tr><th style="border:1px solid #d8e2da;padding:6px 9px;">Kolom 1</th>'
            + '<th style="border:1px solid #d8e2da;padding:6px 9px;">Kolom 2</th></tr>'
            + '<tr><td style="border:1px solid #d8e2da;padding:6px 9px;">&nbsp;</td>'
            + '<td style="border:1px solid #d8e2da;padding:6px 9px;">&nbsp;</td></tr></table><p></p>';
        document.execCommand('insertHTML', false, tabel);
    });
    document.getElementById('formSimpanTemplate').addEventListener('submit', function () {
        document.getElementById('isiHtmlInput').value = editor.innerHTML;
    });
})();
</script>
@endsection
