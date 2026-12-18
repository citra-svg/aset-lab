<?php
// Konfigurasi aplikasi. Ubah sesuai lingkungan Anda.
return [
    // Koneksi database (akun khusus aplikasi dibuat oleh database.sql)
    'db_host'  => '127.0.0.1',
    'db_port'  => 3306,
    'db_nama'  => 'db_aset_lab',
    'db_user'  => 'app_publik',
    'db_sandi' => 'TfNm8fYSttMgzdf8iq28ScFg',

    // Akun basis data per peran (fitur 19). Hak minimum untuk tiap peran; 'publik' dipakai sebelum masuk.
    'akun_db' => [
        'publik' => ['user' => 'app_publik', 'sandi' => 'TfNm8fYSttMgzdf8iq28ScFg'],
        'peminjam' => ['user' => 'app_peminjam', 'sandi' => '7Pury0rUghF6awl42mobsQiR'],
        'teknisi' => ['user' => 'app_teknisi', 'sandi' => '7WLmZBXB5yGmxZOUdXqljVTk'],
        'kepala' => ['user' => 'app_kepala', 'sandi' => 'sTgmMgf8pmTnhEa9x9fyPKCm'],
        'admin' => ['user' => 'app_admin', 'sandi' => 'bX33y5yWR1apyix9Qq5eP7xm'],
    ],


    // Mode demo: panel "Masuk cepat" dan login_cepat.php.
    // WAJIB diubah menjadi false sebelum dipakai sungguhan.
    'mode_demo' => false,

    // Keamanan login
    'sesi_menit'        => 120,  // masa berlaku sesi
    'gagal_maksimum'    => 5,    // gagal beruntun sebelum akun dikunci
    'kunci_menit'       => 15,   // lama akun dikunci
    'token_reset_menit' => 30,   // tautan reset kata sandi
    'token_masuk_menit' => 15,   // tautan masuk sekali pakai
    'token_verifikasi_menit' => 1440, // tautan verifikasi surel (24 jam)

    // Kunci enkripsi rahasia verifikasi dua langkah. Jangan dibagikan; jika hilang, pengguna harus mengaktifkan ulang.
    'kunci_enkripsi' => '1da36ef1fa71f12cf161782ccaaf8c788b3f4af7a56e1fb3c4d504ef66296eea',

    // Batas percobaan masuk per alamat jaringan (IP)
    'gagal_ip_maksimum' => 20,
    'jendela_ip_menit'  => 15,
    'kunci_ip_menit'    => 15,

    // Awalan alamat bila aplikasi tidak berada di akar server (mis. '/aset-lab'). Kosongkan agar dideteksi otomatis.
    'url_dasar' => '',

    'zona_waktu' => 'Asia/Jakarta',
];
