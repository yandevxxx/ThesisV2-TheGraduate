
$(function () {
  const urlSearchParams = new URLSearchParams(window.location.search);
  const kodeSemester = urlSearchParams.get("semester");
  if (kodeSemester != null) $(`#semesterOption`).val(kodeSemester);

  $("#semesterOption").on("change", function () {
    $("#semesterForm").submit();
  });

  $("#formPenilaianSempro").validate({
    rules: {
      komentar: {
        required: true,
      },
      status: {
        required: true,
      },
    },

    errorClass: "text-danger",
    errorElement: "small",

    errorPlacement: function (error, element) {
      if (element.attr("name") == "status") {
        error.insertAfter(element.parent().parent());
      } else {
        error.insertAfter(element);
      }
    },

    submitHandler: function (form) {
      form.submit();
    },
  });

  $("#jadwalPengujiSempro .buat-nilai").on("click", function () {
    const idSempro = $(this).data("id");

    const status = $(this).parent().parent().children(".status").text();

    const komentar = $(this).parent().parent().children(".komentar").text();

    $("#penilaianSempro").modal("show");

    if (status == "DITERIMA" || status == "DITOLAK" || status == "REVISI") {
      $("#formPenilaianSempro #status").val(status);
    }

    $("#formPenilaianSempro #komentar").text(komentar);

    $(`#formPenilaianSempro input[type="radio"]`).prop("checked", false);

    $(`#formPenilaianSempro input[value="${status}"]`).prop("checked", true);

    $("#formPenilaianSempro").attr(
      "action",
      `${BASE_URL}dosen/insertPenilaianSempro/${idSempro}`
    );
  });

  // Untuk SweetAlert
  if ($("#flashdata").data("open") == true) {
    Swal.fire(
      $("#flashdata #title").text(),
      $("#flashdata #text").text(),
      $("#flashdata #icon").text().trim()
    );
  }

  $("#jadwalPengujiSempro").DataTable({
    dom:
      "<'row mt-3'<'col-sm-12 col-md-4'B><'col-sm-12 col-md-4'l><'col-sm-12 col-md-4'f>>" +
      "<'row'<'col-sm-12'tr>>" +
      "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",

    buttons: [
      {
        extend: "excelHtml5",
        className: "btn-dark",
        exportOptions: {
          columns: ":visible",
        },
      },
      {
        extend: "pdfHtml5",
        className: "btn-dark",
        orientation: "landscape",
        exportOptions: {
          columns: ":visible",
        },
      },
      {
        extend: "colvis",
        className: "btn-dark",
      },
    ],

    columnDefs: [
      {
        targets: [0, 1, 4, 5, 6, 7, 8, 9, 10, 12, 13],
        className: "text-center",
      },
      {
        targets: 13,
        searchable: false,
        orderable: false,
      },
      {
        targets: "_all",
        className: "align-middle",
      },
    ],
  });
});
