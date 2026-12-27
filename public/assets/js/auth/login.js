$(function () {

  $("#formLogin").validate({

    rules: {

      username: {

        required: true,

      },

      password: {

        required: true,

      },

    },

    errorClass: "text-danger",

    errorElement: "small",

    submitHandler: function (form) {

      form.submit();

    },

  });

  const togglePassword = document.getElementById("togglePassword");
  if (togglePassword) {
    togglePassword.addEventListener("click", function () {
      const password = document.getElementById("password");
      const icon = document.getElementById("passwordIcon");
      const isHidden = password.type === "password";

      password.type = isHidden ? "text" : "password";
      icon.classList.toggle("fa-eye", !isHidden);
      icon.classList.toggle("fa-eye-slash", isHidden);
      this.setAttribute(
        "aria-label",
        isHidden ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"
      );
    });
  }

  if ($("#flashdata").data("open") == true) {

    Swal.fire(
      $("#flashdata #title").text(),

      $("#flashdata #text").text(),

      $("#flashdata #icon").text().trim()
    );

  }

});

