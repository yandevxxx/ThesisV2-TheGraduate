
$(function () {

  // =========================================
  // VALIDASI FORM PENGAJUAN
  // =========================================

  $("#formDataPersetujuanSkripsi").validate({
    ignore: ":hidden:not(#dropdownWajib input[type='checkbox']):not(#dropdownSedang input[type='checkbox'])",

    rules: {

      sks_lulus: {
        required: true,
        digits: true,
        min: 1,
        max: 140,
      },

      pembimbing_akademik: {
        required: true,
      },

      jenis_ta: {
        required: true,
      },

      "mk_sedang_diambil[]": {
        required: true,
      },

      "mk_wajib_sudah_lulus[]": {
      required: true,
    },
      inputKhs: {
        required: true,
        extension: "pdf",
        filesize: 10000000,
      },

      inputKrs: {
        required: true,
        extension: "pdf",
        filesize: 10000000,
      },

      inputPersetujuanSkripsi: {
        required: true,
        extension: "pdf",
        filesize: 10000000,
      },

    },

    messages: {

      jenis_ta: {
        required: "Kolom ini harus diisi.",
      },

      "mk_sedang_diambil[]": {
        required: "Kolom ini harus diisi.",
      },

      "mk_wajib_sudah_lulus[]": {
  required: "Kolom ini harus diisi.",
},
      inputKhs: {
        extension: "File harus berekstensi PDF",
        filesize: "File tidak boleh melebihi 10MB",
      },

      inputKrs: {
        extension: "File harus berekstensi PDF",
        filesize: "File tidak boleh melebihi 10MB",
      },

      inputPersetujuanSkripsi: {
        extension: "File harus berekstensi PDF",
        filesize: "File tidak boleh melebihi 10MB",
      },

    },

    errorClass: "text-danger",
    errorElement: "small",

    errorPlacement: function (error, element) {

      if (element.attr("type") == "file") {

        error.insertAfter(element.parent().parent());

      } else if (element.attr("name") == "jenis_ta") {

        error.insertAfter(element);

      } else if (element.attr("name") == "mk_wajib_sudah_lulus[]") {

      error.insertAfter($("#dropdownWajib"));

      } else if (element.attr("name") == "mk_sedang_diambil[]") {

        error.insertAfter($("#dropdownSedang"));

      } else {

        error.insertAfter(element);

      }

    },

    submitHandler: function (form) {

    // Hitung total SKS dari mata kuliah yang sudah lulus.
    let totalSKS = 0;

    const semuaMK = document.querySelectorAll(
        '#dropdownWajib .dropdown-mk-option input[type="checkbox"]'
    );

    semuaMK.forEach(function (checkbox) {
        if (checkbox.checked) {
            totalSKS += parseInt(checkbox.dataset.sks || '0', 10);
        }
    });

    // Periksa mata kuliah wajib yang belum lulus.
    const mkWajibBelumLulus = [];

    semuaMK.forEach(function (checkbox) {
        if (
            checkbox.dataset.kategori.trim().toLowerCase() === 'wajib' &&
            !checkbox.checked
        ) {
            const label = checkbox.closest('.dropdown-mk-option');
            const namaMK = label.querySelector('span span');

            if (namaMK) {
                mkWajibBelumLulus.push(namaMK.textContent.trim());
            }
        }
    });

    const peringatan = [];

      if (totalSKS < 130) {
          peringatan.push(
              'SKS Anda saat ini: ' + totalSKS +
              ' dari 130 SKS (kurang ' + (130 - totalSKS) + ' SKS).'
          );
      }

      if (mkWajibBelumLulus.length > 0) {
          peringatan.push(
              'Mata kuliah wajib belum lulus: ' +
              mkWajibBelumLulus.join(', ') + '.'
          );
      }

    // Jika ada kekurangan, tampilkan pop-up peringatan.
    if (peringatan.length > 0) {

        Swal.fire({
        icon: 'warning',
        title: 'Perhatian!',
        text: peringatan.join(' '),
        showCancelButton: true,
        confirmButtonText: 'Tetap Kirim Pengajuan',
        cancelButtonText: 'Periksa Kembali',
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        iconColor: '#dc3545'
    }).then(function (result) {
        if (result.isConfirmed) {
            form.submit();
        }
    });
    } else {

        // Tidak ada peringatan, langsung kirim pengajuan.
        form.submit();

    }

},

  });


  // =========================================
  // VALIDASI UKURAN FILE
  // =========================================

  jQuery.validator.addMethod(
    "filesize",
    function (value, element, param) {
      return this.optional(element) || element.files[0].size <= param;
    },
    "Ukuran file melebihi batas"
  );


  // =========================================
  // TINJAU FILE KHS
  // =========================================

  // BASE_URL didapatkan dari constant.js

  $("#tinjauKhs").on("click", function () {

    const file = $(this).parent().parent().children("input").val();
    const npm = $(this).data("npm");

    $("#filePreview").modal("show");
    $("#filePreviewLabel").text("Tinjau File KHS");

    $("#previewContainer iframe").attr(
      "src",
      `${BASE_URL}folderKHS/${file}`
    );

    $("#filePreview #formHapus").attr(
      "action",
      `${BASE_URL}mahasiswa/deleteKhs/${npm}`
    );

    $("#filePreview #formUnduh").attr(
      "action",
      `${BASE_URL}mahasiswa/downloadKhs/${npm}`
    );

  });


  // =========================================
  // TINJAU FILE KRS
  // =========================================

  $("#tinjauKrs").on("click", function () {

    const file = $(this).parent().parent().children("input").val();
    const npm = $(this).data("npm");

    $("#filePreview").modal("show");
    $("#filePreviewLabel").text("Tinjau File KRS");

    $("#previewContainer iframe").attr(
      "src",
      `${BASE_URL}folderKRS/${file}`
    );

    $("#filePreview #formHapus").attr(
      "action",
      `${BASE_URL}mahasiswa/deleteKrs/${npm}`
    );

    $("#filePreview #formUnduh").attr(
      "action",
      `${BASE_URL}mahasiswa/downloadKrs/${npm}`
    );

  });


  // =========================================
  // TINJAU FILE PERSETUJUAN
  // =========================================

  $("#tinjauPersetujuan").on("click", function () {

    const file = $(this).parent().parent().children("input").val();
    const npm = $(this).data("npm");

    $("#filePreview").modal("show");

    $("#filePreviewLabel").text(
      "Tinjau File Persetujuan Penulisan Skripsi"
    );

    $("#previewContainer iframe").attr(
      "src",
      `${BASE_URL}folderPersetujuanSkripsi/${file}`
    );

    $("#filePreview #formHapus").attr(
      "action",
      `${BASE_URL}mahasiswa/deletePersetujuanSkripsi/${npm}`
    );

    $("#filePreview #formUnduh").attr(
      "action",
      `${BASE_URL}mahasiswa/downloadPersetujuanSkripsi/${npm}`
    );

  });


  // =========================================
  // MENAMPILKAN NAMA FILE
  // =========================================

  $("input[type='file']").on("change", function (e) {

    if (e.target.files.length > 0) {
      $(`label[for="${e.target.id}"]`).text(e.target.files[0].name);
    }

  });


  // =========================================
// SWEETALERT
// =========================================

const flashdata = document.querySelector("#flashdata");

if (flashdata && flashdata.dataset.open === "true") {
    const title = flashdata.querySelector("#title")?.textContent.trim() || "";
    const text = flashdata.querySelector("#text")?.textContent.trim() || "";
    const icon = flashdata.querySelector("#icon")?.textContent.trim() || "info";

    Swal.fire({
        icon: icon,
        title: title,
        text: text
    });
}

});
