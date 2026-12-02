/* ========================================
   SISTEM INFORMASI ARSIP SURAT KELUAR
   JavaScript Interaksi
   ======================================== */

document.addEventListener('DOMContentLoaded', function () {

    // ============ Auto-hide alerts setelah 5 detik ============
    const alerts = document.querySelectorAll('.alert-success, .alert-error');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .5s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 5000);
    });

    // ============ Konfirmasi hapus (fallback jika onclick tidak ada) ============
    document.querySelectorAll('a[href*="hapus="]').forEach(function (link) {
        if (link.hasAttribute('onclick')) return;
        link.addEventListener('click', function (e) {
            if (!confirm('Yakin ingin menghapus data ini?')) {
                e.preventDefault();
            }
        });
    });

    // ============ Validasi form surat sebelum submit ============
    const formSurat = document.querySelector('form[action="surat_store.php"]');
    if (formSurat) {
        formSurat.addEventListener('submit', function (e) {
            const tujuan = formSurat.querySelector('input[name="tujuan"]').value.trim();
            const perihal = formSurat.querySelector('input[name="perihal"]').value.trim();
            if (tujuan.length < 3 || perihal.length < 3) {
                e.preventDefault();
                alert('Tujuan dan perihal minimal 3 karakter.');
                return false;
            }
            const btn = formSurat.querySelector('button[type="submit"]');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        });
    }

    // ============ Uppercase otomatis input kode kategori (. , / - _ diizinkan) ============
    const inputKode = document.querySelector('input[name="kode"]');
    if (inputKode) {
        inputKode.addEventListener('input', function () {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9.,\/_\-]/g, '');
        });
    }

    // ============ Toggle sidebar mobile ============
    const toggleBtn = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // ============ Preview nama file upload ============
    const fileInput = document.querySelector('input[type="file"]');
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            const fileName = this.files[0] ? this.files[0].name : '';
            let info = this.parentElement.querySelector('.file-info');
            if (!info) {
                info = document.createElement('small');
                info.className = 'file-info';
                info.style.color = '#7f8c8d';
                info.style.display = 'block';
                info.style.marginTop = '-10px';
                info.style.marginBottom = '12px';
                this.parentElement.appendChild(info);
            }
            if (fileName) {
                const sizeMB = (this.files[0].size / 1024 / 1024).toFixed(2);
                info.textContent = '📎 ' + fileName + ' (' + sizeMB + ' MB)';
                if (this.files[0].size > 5 * 1024 * 1024) {
                    info.textContent += ' — ⚠️ File terlalu besar (maks 5 MB)';
                    info.style.color = '#e74c3c';
                    this.value = '';
                } else {
                    info.style.color = '#27ae60';
                }
            } else {
                info.textContent = '';
            }
        });
    }

    // ============ Filter tanggal laporan: validasi ============
    const formLaporan = document.querySelector('.filter-bar');
    if (formLaporan) {
        formLaporan.addEventListener('submit', function (e) {
            const awal  = formLaporan.querySelector('input[name="tgl_awal"]').value;
            const akhir = formLaporan.querySelector('input[name="tgl_akhir"]').value;
            if (awal && akhir && new Date(awal) > new Date(akhir)) {
                e.preventDefault();
                alert('Tanggal awal tidak boleh lebih besar dari tanggal akhir.');
            }
        });
    }

    // ============ Highlight baris tabel saat klik (opsional) ============
    document.querySelectorAll('table tbody tr').forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.tagName === 'A' || e.target.tagName === 'BUTTON') return;
            document.querySelectorAll('table tbody tr').forEach(r => r.classList.remove('row-selected'));
            this.classList.add('row-selected');
        });
    });

});
