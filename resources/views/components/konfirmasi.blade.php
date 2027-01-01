{{-- Satu dialog untuk semua <form data-konfirmasi="judul" data-isi data-tombol data-bahaya>.
     {kolom} pada teks diganti isian formulir. data-nonaktif-konfirmasi/-isi dipakai saat saklar "aktif" dimatikan. --}}
<dialog id="dialog-konfirmasi" role="dialog" aria-modal="true" aria-labelledby="judul-konfirmasi" aria-describedby="isi-konfirmasi" class="dialog max-w-md">
    <div class="p-5">
        <h2 id="judul-konfirmasi" class="judul text-[17px] break-words"></h2>
        <p id="isi-konfirmasi" class="mt-2 text-[13px] leading-relaxed break-words whitespace-pre-line text-slate-600"></p>
        <p id="macet-konfirmasi" role="alert" hidden class="mt-3 text-[13px] leading-relaxed font-semibold text-amber-700">Penyimpanan belum selesai. Periksa Daftar Layanan sebelum mengirim ulang agar data tidak tercatat dua kali.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" id="batal-konfirmasi" data-tutup class="btn-garis">Batal</button>
            <button type="button" id="ya-konfirmasi" class="btn-primer"></button>
        </div>
    </div>
</dialog>
<script>
    (() => {
        const el = (id) => document.getElementById(id);
        const dialog = el('dialog-konfirmasi'), ya = el('ya-konfirmasi'), batal = el('batal-konfirmasi'), macet = el('macet-konfirmasi');
        let form, asal, tunggu, mengirim = false;

        const lepas = () => {
            clearTimeout(tunggu);
            mengirim = ya.disabled = batal.disabled = false;
        };

        const isian = (nama) => {
            let k = form.elements[nama];
            if (k instanceof RadioNodeList) return [...k].find((r) => r.checked)?.closest('label').textContent.trim() ?? '';
            if (k.tagName === 'SELECT') return k.selectedOptions[0]?.dataset.nama ?? k.selectedOptions[0]?.text ?? '';
            return k.type === 'date' ? k.value.split('-').reverse().join('-') : k.value.trim();
        };
        const isi = (teks = '') => teks.replace(/\{(\w+)\}/g, (_, nama) => isian(nama));

        // Event submit baru muncul setelah validasi bawaan browser lolos, jadi dialog tidak pernah mendahului galat isian.
        document.addEventListener('submit', (e) => {
            if (e.defaultPrevented || !e.target.dataset.konfirmasi) return;
            e.preventDefault();
            if (mengirim || dialog.open) return;
            form = e.target;
            asal = e.submitter;
            const d = form.dataset, nonaktif = d.nonaktifKonfirmasi && !form.elements.aktif.checked, bahaya = Boolean(nonaktif || d.bahaya);
            el('judul-konfirmasi').textContent = isi(nonaktif ? d.nonaktifKonfirmasi : d.konfirmasi);
            el('isi-konfirmasi').textContent = isi(nonaktif ? d.nonaktifIsi : d.isi);
            el('isi-konfirmasi').hidden = !el('isi-konfirmasi').textContent;
            macet.hidden = true;
            ya.textContent = nonaktif ? 'Ya, Nonaktifkan' : d.tombol;
            ya.className = bahaya ? 'btn-bahaya' : 'btn-primer';
            dialog.showModal();
            (bahaya ? batal : ya).focus();
        });
        ya.addEventListener('click', (e) => {
            if (mengirim || e.detail > 1) return; // klik ganda pada tombol simpan tidak boleh langsung mengonfirmasi
            const tulisan = ya.textContent;
            mengirim = ya.disabled = batal.disabled = macet.hidden = true;
            ya.textContent = 'Menyimpan...';
            form.submit();
            // Masih di halaman ini setelah 8 detik: koneksi lambat, atau pengguna menekan Stop di browser.
            tunggu = setTimeout(() => {
                lepas();
                ya.textContent = tulisan;
                macet.hidden = false;
            }, 8000);
        });
        // Enter yang masih ditahan sejak di formulir tidak boleh ikut menekan tombol di dialog.
        dialog.addEventListener('keydown', (e) => { if (e.repeat && e.key === 'Enter') e.preventDefault(); });
        dialog.addEventListener('cancel', (e) => { if (mengirim) e.preventDefault(); });
        dialog.addEventListener('close', () => asal?.focus());
        // Kembali lewat tombol Back: halaman dari cache masih menyimpan keadaan "Menyimpan...".
        window.addEventListener('pageshow', (e) => {
            if (!e.persisted) return;
            lepas();
            dialog.close();
        });
    })();
</script>
