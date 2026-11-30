<?php
session_start();
include "config/koneksi.php";

if (isset($_POST['login'])) {
    $username   = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password   = hash('sha256', $_POST['password']); // Menggunakan enkripsi SHA2 sesuai database UKK
    $role_pilih = mysqli_real_escape_string($koneksi, $_POST['role']); // Menangkap pilihan role dari form

    // Query memeriksa apakah username, password, dan role yang dipilih sudah sesuai di database
    $query = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username' AND password='$password' AND role='$role_pilih' AND status='aktif'");
    
    if (mysqli_num_rows($query) == 1) {
        $user = mysqli_fetch_assoc($query);
        
        // Simpan sesi login
        $_SESSION['id_user']  = $user['id_user'];
        $_SESSION['nama']     = $user['nama_lengkap'];
        $_SESSION['role']     = $user['role'];

        // Arahkan halaman berdasarkan role masing-masing
        if ($user['role'] == 'admin') {
            header("location: admin/index.php");
        } elseif ($user['role'] == 'petugas') {
            header("location: petugas/index.php");
        } elseif ($user['role'] == 'peminjam') {
            header("location: siswa/index.php");
        }
        exit();
    } else {
        echo "<script>alert('Gagal Masuk! Periksa kembali Username, Password, atau pilihan Role Anda.'); window.location='login.php';</script>";
    }
}
?>