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

<<<<<<< HEAD
    <?php
        $currentRoles = session()->get("user_session")["roles"] ?? [];
        $isKaprodi = in_array("kaprodi", $currentRoles);
    ?>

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
           NOTIFICATION DROPDOWN KHUSUS KAPRODI
        ========================= */
        <?php if ($isKaprodi) : ?>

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

        <?php else : ?>
        /* Tampilan notifikasi awal untuk role selain Kaprodi */
        .notif-header {
            background-color: #ffffff !important;
            border-bottom: 1px solid #e3e6f0 !important;
            padding: 12px 16px !important;
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            color: #3a3b45 !important;
        }
        .notif-item-link {
            display: block;
            padding: 12px 16px;
            border-bottom: 1px solid #e3e6f0;
            text-decoration: none !important;
            transition: all 0.2s;
        }
        .notif-item-link:hover { background-color: #f8f9fc !important; }
        .notif-scroll-area { max-height: 350px; overflow-y: auto; }
        .notif-footer-link {
            display: block; text-align: center; padding: 12px;
            color: #1cc88a !important; font-weight: bold;
            font-size: 0.85rem; background: #ffffff;
            border-top: 1px solid #e3e6f0;
        }
        .notif-unread {
            background-color: #ffffff;
            font-weight: bold;
            border-left: 4px solid #4e73df;
        }
        .notif-read {
            background-color: #f4f6f9;
            opacity: 0.7;
            border-left: 4px solid transparent;
        }
        <?php endif; ?>

        #userDropdown { position: relative; z-index: 1060; }
        .dropdown-menu { z-index: 1050; }
    </style>
=======
>>>>>>> 1ebf9e3 (Implement security headers and CSP report-only)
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
                            <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown"
                               role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-bell fa-fw"></i>
                                <span class="badge badge-danger badge-counter notif-count-hidden" id="navbar-notif-count">0</span>
                            </a>

                            <?php if ($isKaprodi) : ?>
                                <!-- Desain notifikasi khusus Kaprodi / US-66 -->
                                <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                     aria-labelledby="alertsDropdown" id="navbar-notif-list">
                                    <div class="text-center py-4 small text-gray-500">
                                        <i class="fas fa-spinner fa-spin mr-1"></i> Memuat notifikasi...
                                    </div>
                                </div>
                            <?php else : ?>
                                <!-- Dropdown notifikasi awal untuk role lainnya -->
                                <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                                     aria-labelledby="alertsDropdown"
                                     style="min-width: 320px; padding: 0 !important; border: none !important;">
                                    <div id="navbar-notif-list">
                                        <div class="p-3 text-center small text-gray-500">Memuat...</div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in notif-dropdown-menu"
                            aria-labelledby="alertsDropdown">
                                <div id="navbar-notif-list"
                                data-fetch-url="<?= esc(base_url('TenagaKependidikan/fetchNotif')) ?>"
                                data-mark-read-url="<?= esc(base_url('TenagaKependidikan/markAsRead')) ?>"
                                data-all-notif-url="<?= esc(base_url('TenagaKependidikan/semua_notifikasi')) ?>">
                                <div class="p-3 text-center small text-gray-500">Memuat...</div>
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
<?php if ($isKaprodi) : ?>
<script>
    // UI notifikasi khusus Kaprodi (US-66).
    $(document).ready(function () {
        let notifData = [];
        let activeNotifTab = 'semua';

        function escapeNotifHtml(value) {
            return $('<div>').text(value ?? '').html();
        }

        function renderNotif() {
            let filtered = notifData.filter(function (item) {
                if (activeNotifTab === 'semua') return true;

                let category = String(item.kategori || item.category || '').toLowerCase();

                if (activeNotifTab === 'tugasakhir') {
                    return category.includes('tugas') ||
                           category.includes('sempro') ||
                           category.includes('skripsi') ||
                           category.includes('pendaftaran');
                }

                if (activeNotifTab === 'dosen') {
                    return category.includes('dosen') ||
                           category.includes('pembimbing') ||
                           category.includes('reviewer');
                }

                return true;
            });

            let unread = notifData.filter(item => item.is_read_admin != 1).length;

            let html = `
                <div class="notif-header">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="d-flex align-items-center">
                                <span class="notif-header-title mr-2">Notifikasi</span>
                                ${unread > 0 ? `<span class="notif-new-badge">${unread} Baru</span>` : ''}
                            </div>
                            <div class="notif-header-subtitle">
                                Pembaruan seminar & bimbingan tugas akhir
                            </div>
                        </div>
                        <a href="javascript:void(0)" id="btn-mark-all" class="notif-mark-all">
                            Tandai sudah<br>dibaca
                        </a>
                    </div>
                </div>

                <div class="notif-tabs">
                    <button class="notif-tab ${activeNotifTab === 'semua' ? 'active' : ''}" data-tab="semua">Semua</button>
                    <button class="notif-tab ${activeNotifTab === 'tugasakhir' ? 'active' : ''}" data-tab="tugasakhir">Tugas Akhir</button>
                    <button class="notif-tab ${activeNotifTab === 'dosen' ? 'active' : ''}" data-tab="dosen">Dosen</button>
                </div>

                <div class="notif-scroll-area">
            `;

            if (filtered.length) {
                filtered.forEach(function (item) {
                    let isRead = item.is_read_admin == 1;
                    let category = String(item.kategori || item.category || 'Sempro');
                    let lower = category.toLowerCase();

                    let iconClass = 'notif-icon-default';
                    let icon = 'fa-bell';

                    if (lower.includes('sempro') ||
                        lower.includes('proposal') ||
                        lower.includes('pendaftaran') ||
                        lower.includes('skripsi')) {
                        iconClass = 'notif-icon-sempro';
                        icon = 'fa-file-alt';
                    } else if (lower.includes('dosen') ||
                               lower.includes('pembimbing') ||
                               lower.includes('reviewer')) {
                        iconClass = 'notif-icon-dosen';
                        icon = 'fa-user-check';
                    } else if (lower.includes('jadwal')) {
                        iconClass = 'notif-icon-jadwal';
                        icon = 'fa-calendar';
                    }

                    let message = escapeNotifHtml(item.pesan || 'Pembaruan notifikasi');
                    let time = escapeNotifHtml(item.waktu || item.created_at || '');
                    let link = escapeNotifHtml(item.link || '#');

                    html += `
                        <a class="notif-item-link ${isRead ? 'notif-read' : 'notif-unread'}" href="${link}">
                            <div class="notif-icon ${iconClass}">
                                <i class="fas ${icon}"></i>
                            </div>
                            <div class="notif-content">
                                <div class="notif-title">${message}</div>
                                <div class="notif-description">
                                    Klik untuk melihat detail notifikasi.
                                </div>
                                <div class="notif-meta">
                                    <span class="notif-time">
                                        <i class="far fa-clock mr-1"></i>${time}
                                    </span>
                                    <span class="text-muted">•</span>
                                    <span class="notif-category">${escapeNotifHtml(category)}</span>
                                </div>
                            </div>
                            ${!isRead ? '<span class="notif-unread-dot"></span>' : ''}
                        </a>
                    `;
                });
            } else {
                html += `
                    <div class="text-center py-5">
                        <i class="far fa-bell text-gray-400 fa-2x mb-3"></i>
                        <div class="text-gray-500 small">Belum ada notifikasi</div>
                    </div>
                `;
            }

            html += `
                </div>
                <a class="notif-footer-link" href="<?= base_url('Kaprodi/semua_notifikasi') ?>">
                    Lihat Semua Notifikasi
                    <i class="fas fa-chevron-right ml-1"></i>
                </a>
            `;

            $('#navbar-notif-list').html(html);
        }

        function refreshNotif() {
            $.ajax({
                url: "<?= base_url('Kaprodi/fetchNotif') ?>",
                type: "GET",
                dataType: "JSON",
                success: function(response) {
                    notifData = response.list || [];

                    if (response.unread > 0) {
                        $('#navbar-notif-count')
                            .text(response.unread)
                            .show();
                    } else {
                        $('#navbar-notif-count').hide();
                    }

                    renderNotif();
                },
                error: function(xhr) {
                    console.error(
                        'Gagal mengambil notifikasi Kaprodi:',
                        xhr.status,
                        xhr.responseText
                    );
                }
            });
        }

        refreshNotif();
        setInterval(refreshNotif, 10000);

        $(document).on('click', '.notif-tab', function () {
            activeNotifTab = $(this).data('tab');
            renderNotif();
        });

        $(document).on('click', '#btn-mark-all', function () {
            $.ajax({
                url: "<?= base_url('Kaprodi/markAsRead') ?>",
                type: "POST",
                dataType: "JSON",
                data: {
                    '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                },
                success: function(response) {
                    if (response.status === 'success') {
                        refreshNotif();
                    }
                },
                error: function(xhr) {
                    console.error(
                        'Gagal menandai notifikasi:',
                        xhr.status,
                        xhr.responseText
                    );
                }
            });
        });
    });
</script>

<?php else : ?>

<script>
    // Script notifikasi awal dipertahankan untuk role selain Kaprodi.
    $(document).ready(function() {
        function refreshNotif() {
            $.ajax({
                url: "<?= base_url('TenagaKependidikan/fetchNotif') ?>",
                type: "GET",
                dataType: "JSON",
                success: function(response) {
                    if (response.unread > 0) {
                        $('#navbar-notif-count').text(response.unread).show();
                    } else {
                        $('#navbar-notif-count').hide();
                    }

                    let htmlOutput = `
                        <div class="notif-header">
                            <span class="font-weight-bold">Notifications</span>
                            <a href="javascript:void(0)" id="btn-mark-all"
                               class="text-success small font-weight-bold">
                               Mark all read
                            </a>
                        </div>
                        <div class="notif-scroll-area">
                    `;

                    if (response.list && response.list.length > 0) {
                        response.list.forEach(function(item) {
                            let statusClass = (item.is_read_admin == 1)
                                ? 'notif-read'
                                : 'notif-unread';

                            htmlOutput += `
                                <a class="notif-item-link ${statusClass}" href="${item.link}">
                                    <div class="text-dark small mb-1">${item.pesan}</div>
                                    <div class="small text-gray-500">Klik untuk detail</div>
                                </a>
                            `;
                        });
                    } else {
                        htmlOutput += `
                            <div class="p-4 text-center small text-gray-500">
                                Belum ada pengajuan baru
                            </div>
                        `;
                    }

                    htmlOutput += `</div>`;

                    htmlOutput += `
                        <a class="notif-footer-link"
                           href="<?= base_url('TenagaKependidikan/semua_notifikasi') ?>">
                           Lihat Semua Notifikasi
                        </a>
                    `;

                    $('#navbar-notif-list').html(htmlOutput);
                },
                error: function() {
                    console.log("Error fetching notifications");
                }
            });
        }

        refreshNotif();
        setInterval(refreshNotif, 10000);

        $(document).on('click', '#btn-mark-all', function() {
            $.get(
                "<?= base_url('TenagaKependidikan/markAsRead') ?>",
                function() {
                    refreshNotif();
                }
            );
        });
    });
</script>

<?php endif; ?>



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
    <script src="<?= base_url('assets/js/layout.js') ?>"></script>
    <script src="<?= base_url('assets/js/notifikasi.js') ?>"></script>
    <script src="<?= base_url('assets/js/flashdata.js') ?>"></script>

<?= $this->renderSection('scripts'); ?>

</body>
</html>
