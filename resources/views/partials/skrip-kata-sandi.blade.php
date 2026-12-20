{{-- Ikon mata tampil/sembunyi kata sandi + pengecekan kesamaan konfirmasi
     kata sandi secara langsung (20 Des 2026). Dipakai lewat
     @push('scripts') @include('partials.skrip-kata-sandi') @endpush.
     Tombol mata: <button data-lihat-kata-sandi> di dalam .input-group
     yang sama dengan input kata sandinya.
     Pengecekan: form diberi data-cek-kata-sandi, pesan tampil pada elemen
     [data-pesan-kata-sandi] di dalam form itu. Validasi server
     (aturan confirmed) tetap berlaku, ini hanya bantuan di layar. --}}
<script>
(function () {
    if (window.__skripKataSandi) return;
    window.__skripKataSandi = true;

    document.querySelectorAll('[data-lihat-kata-sandi]').forEach(function (tombol) {
        var grup = tombol.closest('.input-group');
        var input = grup ? grup.querySelector('input') : null;
        if (!input) return;

        tombol.addEventListener('click', function () {
            var tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            var ikon = tombol.querySelector('i');
            if (ikon) {
                ikon.classList.toggle('bi-eye', !tampil);
                ikon.classList.toggle('bi-eye-slash', tampil);
            }
            input.focus();
        });
    });

    document.querySelectorAll('form[data-cek-kata-sandi]').forEach(function (form) {
        var sandi = form.querySelector('input[name="password"]');
        var konfirmasi = form.querySelector('input[name="password_confirmation"]');
        var pesan = form.querySelector('[data-pesan-kata-sandi]');
        var simpan = form.querySelector('button[type="submit"]');
        if (!sandi || !konfirmasi || !pesan) return;

        function periksa() {
            var cocok = sandi.value === konfirmasi.value;
            // Konfirmasi kosong: pada form wajib (Tambah) aturan required
            // yang menahan; pada form opsional (Edit) kata sandi terisi
            // tanpa konfirmasi pasti ditolak server, jadi tahan di sini.
            var tahan = !cocok && (konfirmasi.value !== '' || !konfirmasi.required);

            konfirmasi.classList.toggle('is-invalid', tahan);
            konfirmasi.classList.toggle('is-valid', cocok && konfirmasi.value !== '');

            if (tahan) {
                pesan.hidden = false;
                pesan.className = 'form-text text-danger fw-bold';
                pesan.innerHTML = '<i class="bi bi-x-circle me-1"></i>Konfirmasi kata sandi tidak sama.';
            } else if (cocok && konfirmasi.value !== '') {
                pesan.hidden = false;
                pesan.className = 'form-text text-success fw-bold';
                pesan.innerHTML = '<i class="bi bi-check-circle me-1"></i>Kata sandi cocok.';
            } else {
                pesan.hidden = true;
                pesan.textContent = '';
            }

            if (simpan) simpan.disabled = tahan;
        }

        sandi.addEventListener('input', periksa);
        konfirmasi.addEventListener('input', periksa);
        periksa();
    });
})();
</script>
