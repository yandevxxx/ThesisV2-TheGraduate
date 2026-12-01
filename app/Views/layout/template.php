
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta http-Equiv="Cache-Control" Content="no-cache" />
    <meta http-Equiv="Pragma" Content="no-cache" />
    <meta http-Equiv="Expires" Content="0" />

    <title><?= $title ?> | TheSIS</title>

    <link href="<?= base_url("assets/vendor/fontawesome-free/css/all.min.css") ?>" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i" rel="stylesheet">
    <link href="<?= base_url("assets/css/sb-admin-2.min.css") ?>" rel="stylesheet">

    <link href="<?= base_url("assets/vendor/datatables/DataTables-1.12.1/css/dataTables.bootstrap4.min.css") ?>" rel="stylesheet">
    <link href="<?= base_url("assets/vendor/datatables/Buttons-2.2.3/css/buttons.bootstrap4.min.css") ?>" rel="stylesheet">
    <link href="<?= base_url("assets/vendor/fullcalendar/main.css") ?>" rel="stylesheet" />
    <link href="<?= base_url("assets/vendor/daterangepicker/daterangepicker.css") ?>" rel="stylesheet" />
    <link href="<?= base_url("assets/css/style.css") ?>" rel="stylesheet">

    <style>
        h1, h2, h3, h4, h5, h6 {
            color: #000;
        }

        /* DATA TABLE SORT ICON */
        table.dataTable thead>tr>th.sorting:before,
        table.dataTable thead>tr>th.sorting:after {
            opacity: .4;
        }

        table.dataTable thead>tr>th.sorting_asc:before,
        table.dataTable thead>tr>th.sorting_desc:after {
            opacity: 1;
        }

        /* =========================
           NOTIFICATION DROPDOWN
        ========================= */

        #alertsDropdown {
            position: relative;
        }

        #navbar-notif-list {
            width: 515px;
            max-width: calc(100vw - 25px);
            padding: 0 !important;
            border: none !important;
            border-radius: 14px !important;
            overflow: hidden;
            background: #fff;
        }

        .notif-header {
            background: #fff;
            padding: 18px 22px;
            border-bottom: 1px solid #edf0f5;
        }

        .notif-header-title {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
        }

        .notif-header-subtitle {
            font-size: 12px;
            color: #6b7280;
            margin-top: 3px;
        }

        .notif-new-badge {
            background: #dbeafe;
            color: #2563eb;
            border-radius: 20px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
        }

        .notif-mark-all {
            color: #2563eb !important;
            font-size: 12px;
            text-align: right;
            text-decoration: none !important;
            line-height: 1.5;
        }

        /* TAB */
        .notif-tabs {
            display: flex;
            gap: 8px;
            padding: 12px 20px;
            border-bottom: 1px solid #edf0f5;
            background: #fff;
        }

        .notif-tab {
            border: none;
            background: transparent;
            color: #64748b;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 13px;
            cursor: pointer;
            transition: .2s;
        }

        .notif-tab:hover {
            background: #f1f5f9;
        }

        .notif-tab.active {
            background: #2563eb;
            color: #fff;
        }

        /* LIST */
        .notif-scroll-area {
            max-height: 420px;
            overflow-y: auto;
            background: #fff;
        }

        .notif-item-link {
            display: flex;
            gap: 14px;
            padding: 18px 20px;
            border-bottom: 1px solid #edf0f5;
            text-decoration: none !important;
            position: relative;
            transition: background .2s;
        }

        .notif-item-link:hover {
            background: #f8fafc;
        }

        .notif-unread {
            background: #fff;
        }

        .notif-read {
            background: #fff;
            opacity: .7;
        }

        /* ICON */
        .notif-icon {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .notif-icon-sempro {
            background: #dbeafe;
            color: #2563eb;
        }

        .notif-icon-dosen {
            background: #fef3c7;
            color: #d97706;
        }

        .notif-icon-jadwal {
            background: #d1fae5;
            color: #059669;
        }

        .notif-icon-default {
            background: #f1f5f9;
            color: #64748b;
        }

        /* CONTENT */
        .notif-content {
            flex: 1;
            min-width: 0;
        }

        .notif-title {
            font-weight: 600;
            font-size: 14px;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .notif-description {
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }

        .notif-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 8px;
            font-size: 12px;
        }

        .notif-time {
            color: #2563eb;
        }

        .notif-category {
            padding: 3px 9px;
            border-radius: 6px;
            background: #eff6ff;
            color: #2563eb;
        }

        .notif-unread-dot {
            width: 9px;
            height: 9px;
            background: #2563eb;
            border-radius: 50%;
            position: absolute;
            right: 20px;
            top: 24px;
        }

        /* FOOTER */
        .notif-footer-link {
            display: block;
            text-align: center;
            padding: 15px;
            color: #2563eb !important;
            font-size: 13px;
            background: #fff;
            border-top: 1px solid #edf0f5;
            text-decoration: none !important;
        }

        .notif-footer-link:hover {
            background: #f8fafc;
        }

        /* MOBILE */
        @media (max-width: 576px) {
            #navbar-notif-list {
                width: calc(100vw - 25px);
            }

            .notif-tabs {
                padding: 10px;
                gap: 4px;
            }

            .notif-tab {
                padding: 7px 10px;
            }

            .notif-item-link {
                padding: 14px;
            }
        }

        #userDropdown {
            position: relative;
            z-index: 1060;
        }

        .dropdown-menu {
            z-index: 1050;
        }
    </style>
</head>

<body id="page-top">

    <div id="wrapper">

        <?= $this->include("layout/sidebar_baru"); ?>

        <div id="content-wrapper" class="d-flex flex-column">

            <div id="content">

                <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>

                    <?php
                        $topbarRoles = session()->get("user_session")['roles'] ?? [];
                    ?>

                    <?php if (! empty($topbarRoles)) : ?>
                        <a href="<?= base_url('graduate/choose') ?>"
                           class="btn btn-primary btn-sm rounded-pill shadow-sm ml-1 mr-2">
                            <i class="fas fa-book fa-fw"></i>
                            <span class="d-none d-md-inline">Menu Utama</span>
                        </a>
                    <?php endif; ?>

                    <ul class="navbar-nav ml-auto">

                        <!-- NOTIFICATION -->
                        <li class="nav-item dropdown no-arrow mx-1">

                            <a class="nav-link dropdown-toggle"
                               href="#"
                               id="alertsDropdown"
                               role="button"
                               data-toggle="dropdown"
                               aria-haspopup="true"
                               aria-expanded="false">

                                <i class="fas fa-bell fa-fw"></i>

                                <span class="badge badge-danger badge-counter"
                                      id="navbar-notif-count"
                                      style="display:none;">
                                    0
                                </span>
                            </a>

                            <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                 aria-labelledby="alertsDropdown"
                                 id="navbar-notif-list">

                                <div class="text-center py-4 small text-gray-500">
                                    <i class="fas fa-spinner fa-spin mr-1"></i>
                                    Memuat notifikasi...
                                </div>

                            </div>

                        </li>

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <!-- USER PROFILE -->
                        <li class="nav-item dropdown no-arrow">

                            <a class="nav-link dropdown-toggle"
                               href="#"
                               id="userDropdown"
                               role="button"
                               data-toggle="dropdown"
                               aria-haspopup="true"
                               aria-expanded="false">

                                <span class="mr-2 d-none d-lg-inline text-gray-600 small">
                                    <?= esc(session()->get("user_session")['nama'] ?? '') ?>
                                </span>

                                <img class="img-profile rounded-circle"
                                     src="<?= base_url("assets/img/undraw_profile.svg") ?>">
                            </a>

                            <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                 aria-labelledby="userDropdown">

                                <?php
                                    $roles = session()->get("user_session")['roles'] ?? [];
                                    $profileLink = "#";

                                    if (in_array("mahasiswa", $roles) || in_array("wisudawan", $roles)) {
                                        $profileLink = base_url("Mahasiswa/profile");
                                    } elseif (in_array("dosen", $roles) || in_array("dospem eksternal", $roles)) {
                                        $profileLink = base_url("Dosen/profile");
                                    } elseif (in_array("tendik", $roles)) {
                                        $profileLink = base_url("TenagaKependidikan/profile");
                                    } elseif (in_array("kaprodi", $roles)) {
                                        $profileLink = base_url("Kaprodi/profile");
                                    } elseif (in_array("fakultas", $roles)) {
                                        $profileLink = base_url("Fakultas/profile");
                                    } elseif (in_array("admin", $roles)) {
                                        $profileLink = base_url("admin/dashboard");
                                    }
                                ?>

                                <?php if(!in_array("tamu", $roles)): ?>

                                    <a class="dropdown-item" href="<?= $profileLink ?>">
                                        <i class="fas fa-user-cog fa-sm fa-fw mr-2 text-gray-400"></i>
                                        Ubah Data Diri
                                    </a>

                                <?php endif; ?>

                                <div class="dropdown-divider"></div>

                                <a class="dropdown-item"
                                   href="#"
                                   data-toggle="modal"
                                   data-target="#logoutModal">

                                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                    Logout
                                </a>

                            </div>

                        </li>

                    </ul>

                </nav>

                <div class="container-fluid">
                    <?= $this->renderSection('content'); ?>
                </div>

            </div>

            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span><strong class="text-dark">© Thesis-NG</strong></span>
                    </div>
                </div>
            </footer>

        </div>

    </div>

    <!-- LOGOUT MODAL -->
    <div class="modal fade"
         id="logoutModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="exampleModalLabel"
         aria-hidden="true">

        <div class="modal-dialog" role="document">

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">
                        Yakin ingin keluar?
                    </h5>

                    <button class="close"
                            type="button"
                            data-dismiss="modal"
                            aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>

                <div class="modal-body">
                    Pilih "Logout" di bawah jika Anda siap untuk mengakhiri sesi saat ini.
                </div>

                <div class="modal-footer">

                    <button class="btn btn-secondary"
                            type="button"
                            data-dismiss="modal">
                        Batal
                    </button>

                    <form action="<?= base_url('auth/logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary">
                            Logout
                        </button>
                    </form>

                </div>

            </div>

        </div>

    </div>

    <!-- JAVASCRIPT -->
    <script src="<?= base_url("assets/vendor/jquery/jquery.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/bootstrap/js/bootstrap.bundle.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-easing/jquery.easing.min.js") ?>"></script>
    <script src="<?= base_url("assets/js/sb-admin-2.min.js") ?>"></script>

    <script src="<?= base_url("assets/js/constant.js") ?>"></script>

    <script src="<?= base_url("assets/vendor/datatables/DataTables-1.12.1/js/jquery.dataTables.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/datatables/DataTables-1.12.1/js/dataTables.bootstrap4.min.js") ?>"></script>

    <script src="<?= base_url("assets/vendor/sweetalert2/sweetalert2.all.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-validate/jquery.validate.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-validate/additional-methods.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/jquery-validate/localization/messages_id.js") ?>"></script>

    <script src="<?= base_url("assets/vendor/moment/moment.min.js") ?>"></script>
    <script src="<?= base_url("assets/vendor/daterangepicker/daterangepicker.js") ?>"></script>

    <script>
        $(document).ready(function () {
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>

    <!-- NOTIFICATION SCRIPT -->
    <script>
        $(document).ready(function () {

            let notifData = [];
            let activeNotifTab = 'semua';

            function escapeNotifHtml(text) {
                return $('<div>').text(text ?? '').html();
            }

            function renderNotif() {

                let filtered = notifData.filter(function (item) {

                    if (activeNotifTab === 'semua') {
                        return true;
                    }

                    let kategori = (item.kategori || item.category || '').toLowerCase();

                    if (activeNotifTab === 'tugasakhir') {
                        return kategori.includes('tugas') ||
                               kategori.includes('sempro') ||
                               kategori.includes('skripsi') ||
                               kategori.includes('pendaftaran');
                    }

                    if (activeNotifTab === 'dosen') {
                        return kategori.includes('dosen') ||
                               kategori.includes('pembimbing') ||
                               kategori.includes('reviewer');
                    }

                    return true;
                });

                let unreadCount = notifData.filter(function (item) {
                    return item.is_read_admin != 1;
                }).length;

                let html = `
                    <div class="notif-header">
                        <div class="d-flex justify-content-between align-items-start">

                            <div>
                                <div class="d-flex align-items-center">
                                    <span class="notif-header-title mr-2">
                                        Notifikasi
                                    </span>

                                    ${unreadCount > 0
                                        ? `<span class="notif-new-badge">${unreadCount} Baru</span>`
                                        : ''}
                                </div>

                                <div class="notif-header-subtitle">
                                    Pembaruan seminar & bimbingan tugas akhir
                                </div>
                            </div>

                            <a href="javascript:void(0)"
                               id="btn-mark-all"
                               class="notif-mark-all">
                                Tandai sudah<br>dibaca
                            </a>

                        </div>
                    </div>

                    <div class="notif-tabs">

                        <button class="notif-tab ${activeNotifTab === 'semua' ? 'active' : ''}"
                                data-tab="semua">
                            Semua
                        </button>

                        <button class="notif-tab ${activeNotifTab === 'tugasakhir' ? 'active' : ''}"
                                data-tab="tugasakhir">
                            Tugas Akhir
                        </button>

                        <button class="notif-tab ${activeNotifTab === 'dosen' ? 'active' : ''}"
                                data-tab="dosen">
                            Dosen
                        </button>

                    </div>

                    <div class="notif-scroll-area">
                `;

                if (filtered.length > 0) {

                    filtered.forEach(function (item) {

                        let isRead = item.is_read_admin == 1;

                        let kategori = item.kategori || item.category || 'Sempro';

                        let iconClass = 'notif-icon-default';
                        let icon = 'fa-bell';

                        let kategoriLower = kategori.toLowerCase();

                        if (
                            kategoriLower.includes('sempro') ||
                            kategoriLower.includes('proposal') ||
                            kategoriLower.includes('pendaftaran') ||
                            kategoriLower.includes('skripsi')
                        ) {
                            iconClass = 'notif-icon-sempro';
                            icon = 'fa-file-alt';
                        } else if (
                            kategoriLower.includes('dosen') ||
                            kategoriLower.includes('pembimbing') ||
                            kategoriLower.includes('reviewer')
                        ) {
                            iconClass = 'notif-icon-dosen';
                            icon = 'fa-user-check';
                        } else if (kategoriLower.includes('jadwal')) {
                            iconClass = 'notif-icon-jadwal';
                            icon = 'fa-calendar';
                        }

                        let pesan = escapeNotifHtml(item.pesan || 'Pembaruan notifikasi');
                        let waktu = escapeNotifHtml(item.waktu || item.created_at || '');
                        let link = escapeNotifHtml(item.link || '#');

                        html += `
                            <a class="notif-item-link ${isRead ? 'notif-read' : 'notif-unread'}"
                               href="${link}">

                                <div class="notif-icon ${iconClass}">
                                    <i class="fas ${icon}"></i>
                                </div>

                                <div class="notif-content">

                                    <div class="notif-title">
                                        ${pesan}
                                    </div>

                                    <div class="notif-description">
                                        Klik untuk melihat detail notifikasi.
                                    </div>

                                    <div class="notif-meta">

                                        <span class="notif-time">
                                            <i class="far fa-clock mr-1"></i>
                                            ${waktu}
                                        </span>

                                        <span class="text-muted">•</span>

                                        <span class="notif-category">
                                            ${escapeNotifHtml(kategori)}
                                        </span>

                                    </div>

                                </div>

                                ${!isRead
                                    ? '<span class="notif-unread-dot"></span>'
                                    : ''}

                            </a>
                        `;
                    });

                } else {

                    html += `
                        <div class="text-center py-5">

                            <i class="far fa-bell text-gray-400 fa-2x mb-3"></i>

                            <div class="text-gray-500 small">
                                Belum ada notifikasi
                            </div>

                        </div>
                    `;
                }

                html += `
                    </div>

                    <a class="notif-footer-link"
                       href="<?= base_url('TenagaKependidikan/semua_notifikasi') ?>">

                        Lihat Semua Notifikasi
                        <i class="fas fa-chevron-right ml-1"></i>

                    </a>
                `;

                $('#navbar-notif-list').html(html);
            }

            function refreshNotif() {

                $.ajax({
                    url: "<?= base_url('TenagaKependidikan/fetchNotif') ?>",
                    type: "GET",
                    dataType: "JSON",

                    success: function (response) {

                        notifData = response.list || [];

                        let unread = response.unread || 0;

                        if (unread > 0) {
                            $('#navbar-notif-count').text(unread).show();
                        } else {
                            $('#navbar-notif-count').hide();
                        }

                        renderNotif();
                    },

                    error: function () {

                        $('#navbar-notif-count').hide();

                        $('#navbar-notif-list').html(`
                            <div class="notif-header">

                                <div class="notif-header-title">
                                    Notifikasi
                                </div>

                                <div class="notif-header-subtitle">
                                    Pembaruan seminar & bimbingan tugas akhir
                                </div>

                            </div>

                            <div class="notif-tabs">
                                <button class="notif-tab active">Semua</button>
                                <button class="notif-tab">Tugas Akhir</button>
                                <button class="notif-tab">Dosen</button>
                            </div>

                            <div class="notif-scroll-area">

                                <div class="text-center py-5">
                                    <i class="far fa-bell text-gray-400 fa-2x mb-3"></i>

                                    <div class="text-gray-500 small">
                                        Notifikasi belum tersedia.
                                    </div>
                                </div>

                            </div>
                        `);
                    }
                });
            }

            $(document).on('click', '.notif-tab', function () {
                activeNotifTab = $(this).data('tab');
                renderNotif();
            });

            $(document).on('click', '#btn-mark-all', function () {

                $.get("<?= base_url('TenagaKependidikan/markAsRead') ?>", function () {
                    refreshNotif();
                });

            });

            refreshNotif();

            setInterval(refreshNotif, 10000);

        });
    </script>

    <!-- FLASHDATA NOTIFICATION -->
    <script>
        $(document).ready(function () {

            const flashdata = $('#flashdata');

            if (flashdata.length && flashdata.data('open') === true) {

                const icon = $('#icon').text().trim();
                const title = $('#title').text().trim();
                const text = $('#text').text().trim();

                Swal.fire({
                    icon: icon || 'info',
                    title: title,
                    text: text,
                    confirmButtonText: 'OK'
                });
            }

        });
    </script>

    <?= $this->renderSection('scripts'); ?>

</body>
</html>