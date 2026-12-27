<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <title>Login | TheSIS</title>

    <link href="<?= base_url("assets/vendor/fontawesome-free/css/all.min.css") ?>" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="<?= base_url("assets/css/sb-admin-2.min.css") ?>" rel="stylesheet">
    <link href="<?= base_url("assets/css/login.css") ?>" rel="stylesheet">
</head>

<body class="bg-gradient-dark login-screen">
    <main class="container login-container">
        <div class="row justify-content-center">
            <?php if (session()->getFlashdata("message")) : ?>
                <div id="flashdata" data-open="true">
                    <p id="icon" hidden><?= session()->getFlashdata("message")["icon"]; ?></p>
                    <p id="title" hidden><?= session()->getFlashdata("message")["title"]; ?></p>
                    <p id="text" hidden><?= session()->getFlashdata("message")["text"]; ?></p>
                </div>
            <?php elseif (session()->getFlashdata("error")) : ?>
                <div id="flashdata" data-open="true">
                    <p id="icon" hidden>error</p>
                    <p id="title" hidden>Permintaan Ditolak</p>
                    <p id="text" hidden><?= esc(session()->getFlashdata("error")); ?></p>
                </div>
            <?php endif; ?>

            <div class="col-12 login-card-column">
                <div class="card o-hidden border-0 shadow-lg login-card">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-12 col-md-6 d-none d-md-block login-hero-panel">
                                <img
                                    class="login-hero-image"
                                    src="<?= base_url("assets/img/hero_login_baru.png") ?>"
                                    alt="Ilustrasi sistem informasi akademik">
                            </div>

                            <div class="col-12 col-md-6">
                                <div class="p-3 login-content">
                                    <div class="text-center">
                                        <h1 class="h5 text-gray-900 mb-3">Login</h1>
                                    </div>

                                    <form id="formLogin" class="login-form" method="post" action="<?= base_url("auth/signInAccount") ?>">
                                        <?= csrf_field() ?>

                                        <div class="alert alert-light border small text-left login-info" role="alert">
                                            <i class="fas fa-shield-alt text-primary fa-fw"></i>
                                            Kata sandi dicek ke LDAP kampus terlebih dahulu. Jika LDAP gagal,
                                            kata sandi lokal dapat dipakai sebagai cadangan.
                                        </div>

                                        <div class="form-group">
                                            <label for="username" class="form-label">Username</label>
                                            <div class="input-group">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-user" aria-hidden="true"></i>
                                                    </span>
                                                </div>
                                                <input type="text" class="form-control" id="username" name="username"
                                                       value="<?= esc(session()->getFlashdata('login_username') ?? '') ?>"
                                                       autocomplete="username" required autofocus>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="password" class="form-label">Kata Sandi</label>
                                            <div class="input-group">
                                                <div class="input-group-prepend">
                                                    <span class="input-group-text">
                                                        <i class="fas fa-lock" aria-hidden="true"></i>
                                                    </span>
                                                </div>
                                                <input type="password" class="form-control" id="password" name="password"
                                                       autocomplete="current-password" required>
                                                <div class="input-group-append">
                                                    <button type="button" class="btn btn-outline-secondary"
                                                            id="togglePassword" aria-label="Tampilkan kata sandi">
                                                        <i class="fas fa-eye" id="passwordIcon" aria-hidden="true"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input"
                                                       id="use_local_password" name="use_local_password" value="1"
                                                       <?= session()->getFlashdata('login_use_local') ? 'checked' : '' ?>>
                                                <label class="custom-control-label" for="use_local_password">
                                                    Gunakan kata sandi lokal (cadangan)
                                                </label>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-primary btn-block">
                                            Login
                                        </button>
                                    </form>

                                    <div class="login-links">
                                        <a href="<?= base_url('auth/pendaftaranTamu') ?>">Daftar sebagai tamu</a>
                                        <span class="link-separator">|</span>
                                        <a href="<?= base_url('auth/forgotPassword') ?>">Lupa kata sandi?</a>
                                    </div>

                                </div>
                            </div>
                        </main>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= base_url("assets/vendor/jquery/jquery.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/bootstrap/js/bootstrap.bundle.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-easing/jquery.easing.min.js") ?>"></script>
    <script src="<?= base_url("assets/js/sb-admin-2.min.js") ?>"></script>
    <script src="<?= base_url("assets/js/constant.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/sweetalert2/sweetalert2.all.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-validate/jquery.validate.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-validate/localization/messages_id.js") ?>"></script>
    <script src="<?= base_url("assets/js/auth/login.js") ?>"></script>
</body>

</html>
