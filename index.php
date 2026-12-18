<?php
require __DIR__ . '/includes/bootstrap.php';
alihkan(url(pengguna_saat_ini() ? 'dashboard.php' : 'login.php'));
