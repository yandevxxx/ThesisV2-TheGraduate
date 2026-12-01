<?php

/*
 |--------------------------------------------------------------------------
 | STAGING ENVIRONMENT
 |--------------------------------------------------------------------------
 | Staging dipakai untuk uji coba akhir sebelum rilis ke server production.
 | Perilakunya sengaja dibuat sama dengan production (error tidak
 | ditampilkan ke pengguna, Debug Toolbar mati) agar hasil uji di staging
 | mencerminkan kondisi production. Detail error tetap tercatat di
 | writable/logs sesuai logger.threshold pada .env staging.
 |
 | Tanpa file ini, CI_ENVIRONMENT = staging membuat CodeIgniter berhenti
 | dengan "The application environment is not set correctly." (HTTP 503).
 */
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_USER_NOTICE & ~E_USER_DEPRECATED);

/*
 |--------------------------------------------------------------------------
 | DEBUG MODE
 |--------------------------------------------------------------------------
 | Dimatikan seperti production, sehingga Debug Toolbar tidak dimuat.
 */
defined('CI_DEBUG') || define('CI_DEBUG', false);
