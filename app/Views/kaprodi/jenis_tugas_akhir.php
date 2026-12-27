<?= $this->extend("layout/template"); ?>
<?= $this->section("content"); ?>

<h1 class="h3 mb-2 text-gray-800"><?= esc($title) ?></h1>
<div class="card shadow mb-4">
    <div class="card-header py-3"><?= esc($title) ?></div>
    <div class="card-body">
        <div class="d-flex justify-content-start mb-3">
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#tambahJenisTugasAkhir">
                Tambahkan Jenis Tugas Akhir
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered" width="100%" cellspacing="0">
                <thead><tr><th>No</th><th>Nama Jenis Tugas Akhir</th><th>Status Jenis TA</th><th>Status Rubrik</th><th>Aksi</th></tr></thead>
                <tbody id="dataJenisTugasAkhir"><tr><td colspan="5" class="text-center">Memuat data...</td></tr></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="tambahJenisTugasAkhir" tabindex="-1" role="dialog" aria-hidden="true">
 <div class="modal-dialog" role="document"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Tambah Jenis Tugas Akhir</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <form id="formTambahJenisTugasAkhir"><div class="modal-body">
   <?= csrf_field() ?>
   <div class="form-group"><label for="namaJenisTugasAkhir">Nama Jenis Tugas Akhir</label><input type="text" class="form-control" id="namaJenisTugasAkhir" name="nama_jenis_tugas_akhir" maxlength="100" placeholder="Masukkan nama jenis tugas akhir" required><small class="text-danger error-nama"></small></div>
  </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="btnSimpanJenisTugasAkhir">Simpan</button></div></form>
 </div></div>
</div>

<div class="modal fade" id="editJenisTugasAkhir" tabindex="-1" role="dialog" aria-hidden="true">
 <div class="modal-dialog" role="document"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title">Edit Jenis Tugas Akhir</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
  <form id="formEditJenisTugasAkhir"><div class="modal-body">
   <input type="hidden" id="editIdJenisTugasAkhir">
   <div class="form-group"><label for="editNamaJenisTugasAkhir">Nama Jenis Tugas Akhir</label><input type="text" class="form-control" id="editNamaJenisTugasAkhir" maxlength="100" placeholder="Masukkan nama jenis tugas akhir" required><small class="text-danger error-nama"></small></div>
  </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="btnUpdateJenisTugasAkhir">Simpan Perubahan</button></div></form>
 </div></div>
</div>
<?= $this->endSection(); ?>

<?= $this->section("scripts"); ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(document).ready(function () {
    const apiUrl = "<?= base_url('api/kaprodi/jenis-tugas-akhir') ?>";
    const csrfName = '<?= csrf_token() ?>';
    let csrfHash = '<?= csrf_hash() ?>';

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }
    function clearError(form) {
        $(form).find('.error-nama').text('');
        $(form).find('input[type="text"]').removeClass('is-invalid');
    }
    function showError(form, message) {
        $(form).find('input[type="text"]').addClass('is-invalid');
        $(form).find('.error-nama').text(message || 'Terjadi kesalahan.');
    }
    function updateCsrf(response) {
        if (response && response.csrfHash) csrfHash = response.csrfHash;
    }

    function loadData() {
        $.ajax({url: apiUrl, type: 'GET', dataType: 'JSON'})
        .done(function (response) {
            let html = '';
            if (response.status === 'success' && Array.isArray(response.data) && response.data.length) {
                response.data.forEach(function (item, index) {
                    const aktif = (item.status || 'aktif') === 'aktif';
                    const statusRubrik = (item.status_rubrik || 'belum dibuat').toLowerCase();
                    const labelRubrik = statusRubrik === 'arsip' ? 'Nonaktif' : (statusRubrik === 'aktif' ? 'Aktif' : (statusRubrik === 'draft' ? 'Draft' : 'Belum dibuat'));
                    html += `<tr>
                        <td>${index + 1}</td>
                        <td>${escapeHtml(item.nama_jenis_tugas_akhir)}</td>
                        <td><span class="badge ${aktif ? 'badge-success' : 'badge-secondary'}">${aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                        <td>${labelRubrik}</td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-primary btn-sm btn-edit" title="Edit" data-id="${escapeHtml(item.id_jenis_tugas_akhir)}" data-nama="${escapeHtml(item.nama_jenis_tugas_akhir)}"><i class="fas fa-edit"></i></button>
                            <button type="button" class="btn ${aktif ? 'btn-warning' : 'btn-success'} btn-sm btn-toggle-status" title="${aktif ? 'Nonaktifkan' : 'Aktifkan'}" data-id="${escapeHtml(item.id_jenis_tugas_akhir)}" data-status="${aktif ? 'nonaktif' : 'aktif'}"><i class="fas ${aktif ? 'fa-ban' : 'fa-check'}"></i></button>
                            <button type="button" class="btn btn-danger btn-sm btn-hapus" title="Hapus" data-id="${escapeHtml(item.id_jenis_tugas_akhir)}" data-nama="${escapeHtml(item.nama_jenis_tugas_akhir)}"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                });
            } else {
                html = '<tr><td colspan="5" class="text-center">Belum ada jenis tugas akhir.</td></tr>';
            }
            $('#dataJenisTugasAkhir').html(html);
        })
        .fail(function (xhr) {
            let message = 'Gagal mengambil data jenis tugas akhir.';
            if (xhr.status === 401) message = 'Silakan login sebagai Kaprodi.';
            else if (xhr.status === 403) message = 'Akses ditolak atau program studi tidak ditemukan.';
            $('#dataJenisTugasAkhir').html(`<tr><td colspan="5" class="text-center text-danger">${escapeHtml(message)}</td></tr>`);
        });
    }

    $('#formTambahJenisTugasAkhir').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        const name = $('#namaJenisTugasAkhir').val().trim();
        clearError(form);
        if (!name) return showError(form, 'Nama jenis tugas akhir wajib diisi.');
        const button = $('#btnSimpanJenisTugasAkhir').prop('disabled', true).text('Menyimpan...');
        const payload = $(form).serializeArray();
        if (csrfName) payload.push({name: csrfName, value: csrfHash});
        $.ajax({url: apiUrl, type: 'POST', data: $.param(payload), dataType: 'JSON'})
        .done(function (response) {
            updateCsrf(response); $('#tambahJenisTugasAkhir').modal('hide'); form.reset(); loadData();
            Swal.fire('Berhasil!', response.message || 'Jenis tugas akhir berhasil ditambahkan.', 'success');
        }).fail(function (xhr) {
            const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Jenis tugas akhir gagal ditambahkan.';
            showError(form, msg);
        }).always(function () { button.prop('disabled', false).text('Simpan'); });
    });

    $(document).on('click', '.btn-edit', function () {
        $('#editIdJenisTugasAkhir').val($(this).data('id'));
        $('#editNamaJenisTugasAkhir').val($(this).attr('data-nama'));
        clearError('#formEditJenisTugasAkhir');
        $('#editJenisTugasAkhir').modal('show');
    });

    $('#formEditJenisTugasAkhir').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        const id = $('#editIdJenisTugasAkhir').val();
        const name = $('#editNamaJenisTugasAkhir').val().trim();
        clearError(form);
        if (!name) return showError(form, 'Nama jenis tugas akhir wajib diisi.');
        const button = $('#btnUpdateJenisTugasAkhir').prop('disabled', true).text('Menyimpan...');
        const body = {nama_jenis_tugas_akhir: name};
        if (csrfName) body[csrfName] = csrfHash;
        $.ajax({url: apiUrl + '/' + encodeURIComponent(id), type: 'PUT', contentType: 'application/json', data: JSON.stringify(body), dataType: 'JSON'})
        .done(function (response) {
            updateCsrf(response); $('#editJenisTugasAkhir').modal('hide'); loadData();
            Swal.fire('Berhasil!', response.message || 'Jenis tugas akhir berhasil diperbarui.', 'success');
        }).fail(function (xhr) {
            const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Jenis tugas akhir gagal diperbarui.';
            showError(form, msg);
        }).always(function () { button.prop('disabled', false).text('Simpan Perubahan'); });
    });

    $(document).on('click', '.btn-toggle-status', function () {
        const id = $(this).data('id');
        const status = $(this).data('status');
        const action = status === 'aktif' ? 'mengaktifkan' : 'menonaktifkan';
        Swal.fire({title: 'Ubah status?', text: `Anda akan ${action} jenis tugas akhir ini. Status rubrik tidak ikut berubah.`, icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal'}).then(function (result) {
            if (!result.isConfirmed) return;
            const body = {status: status};
            if (csrfName) body[csrfName] = csrfHash;
            $.ajax({url: apiUrl + '/' + encodeURIComponent(id) + '/status', type: 'PUT', contentType: 'application/json', data: JSON.stringify(body), dataType: 'JSON'})
            .done(function (response) { updateCsrf(response); loadData(); Swal.fire('Berhasil!', response.message, 'success'); })
            .fail(function (xhr) { const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Status gagal diubah.'; Swal.fire('Gagal!', msg, 'error'); });
        });
    });

    $(document).on('click', '.btn-hapus', function () {
        const id = $(this).data('id');
        const nama = $(this).attr('data-nama');
        Swal.fire({title: 'Apakah Anda yakin?', text: `Jenis tugas akhir "${nama}" akan dihapus jika belum digunakan dan belum memiliki riwayat rubrik.`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#e74a3b', cancelButtonColor: '#858796', confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal'})
        .then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({url: apiUrl + '/' + encodeURIComponent(id), type: 'DELETE', dataType: 'JSON'})
            .done(function (response) { loadData(); Swal.fire('Berhasil!', response.message || 'Jenis tugas akhir berhasil dihapus.', 'success'); })
            .fail(function (xhr) { const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Jenis tugas akhir gagal dihapus.'; Swal.fire('Gagal!', msg, 'error'); });
        });
    });

    $('#tambahJenisTugasAkhir').on('hidden.bs.modal', function () { $('#formTambahJenisTugasAkhir')[0].reset(); clearError('#formTambahJenisTugasAkhir'); });
    $('#editJenisTugasAkhir').on('hidden.bs.modal', function () { $('#formEditJenisTugasAkhir')[0].reset(); $('#editIdJenisTugasAkhir').val(''); clearError('#formEditJenisTugasAkhir'); });
    $('#namaJenisTugasAkhir, #editNamaJenisTugasAkhir').on('input', function () { $(this).removeClass('is-invalid').closest('.form-group').find('.error-nama').text(''); });
    loadData();
});
</script>
<?= $this->endSection(); ?>
