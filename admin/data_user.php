<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("location: ../login.php");
    exit();
}
include "../config/koneksi.php";

// 1. PROSES TAMBAH / EDIT USER
if (isset($_POST['simpan_user'])) {
    $id_user  = $_POST['id_user'];
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $role     = mysqli_real_escape_string($koneksi, $_POST['role']);
    
    // Password opsional saat edit (jika kosong, tidak diubah)
    $password_input = $_POST['password'];

    if ($id_user == "") {
        $password = md5($password_input); 
        $query = "INSERT INTO users (nama_lengkap, username, password, role) VALUES ('$nama', '$username', '$password', '$role')";
        $aksi_log = "TAMBAH USER";
        $ket_log  = "Menambahkan pengguna baru: $username ($role)";
    } else {
        if (!empty($password_input)) {
            $password = md5($password_input);
            $query = "UPDATE users SET nama_lengkap='$nama', username='$username', password='$password', role='$role' WHERE id_user='$id_user'";
        } else {
            $query = "UPDATE users SET nama_lengkap='$nama', username='$username', role='$role' WHERE id_user='$id_user'";
        }
        $aksi_log = "EDIT USER";
        $ket_log  = "Mengubah data pengguna ID: $id_user ($username)";
    }

    if (mysqli_query($koneksi, $query)) {
        $id_user_aktif = $_SESSION['id_user'];
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user_aktif', '$aksi_log', '$ket_log')");
        
        $_SESSION['notif'] = "Data pengguna berhasil disimpan!";
        header("location: data_user.php");
        exit();
    } else {
        $_SESSION['notif'] = "Gagal menyimpan data pengguna!";
        header("location: data_user.php");
        exit();
    }
}

// 2. PROSES HAPUS USER
if (isset($_GET['hapus'])) {
    $id_user = $_GET['hapus'];
    $q_user = mysqli_query($koneksi, "SELECT username FROM users WHERE id_user='$id_user'");
    $d_user = mysqli_fetch_assoc($q_user);
    
    if (mysqli_query($koneksi, "DELETE FROM users WHERE id_user='$id_user'")) {
        $id_user_aktif = $_SESSION['id_user'];
        $username_terhapus = $d_user['username'] ?? 'User';
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user_aktif', 'HAPUS USER', 'Menghapus pengguna: $username_terhapus')");
        
        $_SESSION['notif'] = "Data pengguna berhasil dihapus!";
        header("location: data_user.php");
        exit();
    }
}

// Ambil data seluruh pengguna
$query = mysqli_query($koneksi, "SELECT * FROM users ORDER BY id_user DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengguna - TokoPutri Retail</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <!-- Lenis Smooth Scroll CSS -->
    <link rel="stylesheet" href="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.css">

    <style>
        :root {
            --bg-canvas: #fff5f7;          /* Soft ivory / pinkish cream */
            --bg-surface: #ffffff;         /* Putih bersih */
            --bg-surface-hover: #fdf2f8;
            --border-subtle: #fce7f3;      /* Garis batas halus pink pastel */
            --text-primary: #4a2832;       /* Coklat tua lembut */
            --text-secondary: #885c6a;     /* Mauve sekunder */
            --pastel-pink: #f472b6;
            --pastel-pink-light: #fdf2f8;
            --accent-rose: #db2777;
        }

        body {
            font-family: 'Quicksand', sans-serif;
            background-color: var(--bg-canvas);
            color: var(--text-primary);
            overflow-x: hidden;
            margin: 0;
        }

        h1, h2, h3, h4, h5, .brand-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .sidebar {
            width: 260px;
            min-height: 100vh;
            background-color: var(--bg-surface);
            border-right: 1px solid var(--border-subtle);
            position: fixed;
            top: 0;
            left: 0;
            padding: 1.5rem 1rem;
            display: flex;
            flex-direction: column;
            z-index: 100;
            box-shadow: 4px 0 24px rgba(244, 114, 182, 0.04);
        }

        .main-wrapper {
            margin-left: 260px;
            padding: 2rem 2.5rem;
            min-height: 100vh;
        }

        @media (max-width: 991.98px) {
            .sidebar { width: 100%; min-height: auto; position: relative; border-right: none; border-bottom: 1px solid var(--border-subtle); }
            .main-wrapper { margin-left: 0; padding: 1.5rem; }
        }

        .nav-item-custom {
            display: flex; align-items: center; gap: 12px; padding: 0.75rem 1rem; color: var(--text-secondary); text-decoration: none; border-radius: 1rem; font-size: 0.9rem; font-weight: 600; transition: all 0.2s ease; margin-bottom: 0.35rem;
        }
        .nav-item-custom:hover { background-color: var(--pastel-pink-light); color: var(--accent-rose); }
        .nav-item-custom.active { background: var(--pastel-pink-light); color: var(--accent-rose); font-weight: 700; border: 1px solid #fbcfe8; }

        .btn-primary {
            background-color: var(--pastel-pink) !important;
            border-color: var(--pastel-pink) !important;
            color: #ffffff !important;
            border-radius: 0.85rem !important;
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background-color: var(--accent-rose) !important;
            border-color: var(--accent-rose) !important;
        }

        .form-control, .form-select {
            border-color: #fbcfe8;
            border-radius: 0.75rem;
            background-color: #fffafb;
            color: var(--text-primary);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--pastel-pink);
            box-shadow: 0 0 0 0.25rem rgba(244, 114, 182, 0.15);
            background-color: #ffffff;
        }

        .content-card {
            background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 1.25rem; padding: 1.5rem; box-shadow: 0 4px 20px rgba(244, 114, 182, 0.04);
        }

        .table-custom { color: var(--text-primary); margin-bottom: 0; }
        .table-custom th { background-color: #fffafb; color: var(--text-secondary); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; border-bottom: 1px solid var(--border-subtle); padding: 1rem; }
        .table-custom td { border-bottom: 1px solid var(--border-subtle); padding: 1rem; vertical-align: middle; font-size: 0.875rem; color: #4a2832; }
    </style>
</head>
<body>

    <!-- Sidebar Navigasi -->
    <aside class="sidebar">
        <div class="d-flex align-items-center gap-3 px-2 mb-4 pb-3 border-bottom border-light">
            <div class="text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 40px; height: 40px; background: linear-gradient(135deg, #f472b6, #db2777);">
                <i class="bi bi-heart-fill fs-5"></i>
            </div>
            <div>
                <div class="brand-title fw-bold fs-6" style="color: var(--accent-rose);">TokoPutri Retail</div>
                <div class="text-secondary" style="font-size: 0.72rem;">Panel Administrator</div>
            </div>
        </div>

        <nav class="flex-grow-1">
            <div class="text-uppercase text-secondary fw-semibold px-3 mb-2" style="font-size: 0.68rem; letter-spacing: 0.08em;">Menu Utama</div>
            <a href="index.php" class="nav-item-custom"><i class="bi bi-grid-1x2-fill"></i> Dashboard</a>
            <a href="data_alat.php" class="nav-item-custom"><i class="bi bi-pc-display"></i> Kelola Data Alat</a>
            <a href="cetak_label.php" class="nav-item-custom">
                <i class="bi bi-upc-scan"></i> Cetak Label
            </a>
            <a href="data_peminjaman.php" class="nav-item-custom"><i class="bi bi-arrow-left-right"></i> Data Peminjaman</a>
            <a href="data_user.php" class="nav-item-custom active"><i class="bi bi-people"></i> Kelola Pengguna</a>
            <a href="log_aktivitas.php" class="nav-item-custom"><i class="bi bi-clock-history"></i> Log Aktivitas</a>
        </nav>

        <div class="pt-3 border-top border-light">
            <div class="d-flex align-items-center gap-2 px-2 mb-3">
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 36px; height: 36px; font-size: 0.85rem; background: var(--pastel-pink);">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-truncate" style="font-size: 0.85rem; color: var(--text-primary);"><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                    <div class="text-secondary text-capitalize" style="font-size: 0.72rem;"><?= htmlspecialchars($_SESSION['role']); ?></div>
                </div>
            </div>
            <a href="../logout.php" class="nav-item-custom text-danger mb-0" style="background: rgba(239, 68, 68, 0.06);"><i class="bi bi-box-arrow-left"></i> Keluar Sistem</a>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="main-wrapper">
        <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 hero-header">
            <div>
                <h2 class="fw-bold fs-4 mb-1" style="color: var(--text-primary);"><i class="bi bi-people-fill me-2" style="color: var(--accent-rose);"></i> Manajemen Pengguna Sistem</h2>
                <p class="text-secondary small mb-0">Kelola akun administrator dan siswa/peminjam laboratorium RPL.</p>
            </div>
            <div>
                <button type="button" class="btn btn-primary px-3 py-2 rounded-3 shadow-sm fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalUser" onclick="resetFormUser()">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
                </button>
            </div>
        </header>

        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap</th>
                            <th>Username / Akun</th>
                            <th>Role / Hak Akses</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($query)): ?>
                            <tr>
                                <td class="text-secondary">#<?= $row['id_user']; ?></td>
                                <td class="fw-semibold" style="color: var(--text-primary);"><?= htmlspecialchars($row['nama_lengkap'] ?? $row['nama'] ?? '-'); ?></td>
                                <td><?= htmlspecialchars($row['username']); ?></td>
                                <td>
                                    <?php 
                                        $role = strtolower($row['role']);
                                        $badgeClass = ($role == 'admin') ? 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
                                    ?>
                                    <span class="badge <?= $badgeClass; ?> px-2 py-1 text-capitalize"><?= htmlspecialchars($row['role']); ?></span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-light border px-2 py-1 me-1" style="border-color: #fbcfe8 !important; color: var(--accent-rose);" onclick='editUser(<?= json_encode($row); ?>)' title="Ubah Pengguna">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <?php if ($row['id_user'] != $_SESSION['id_user']): ?>
                                    <a href="data_user.php?hapus=<?= $row['id_user']; ?>" class="btn btn-sm btn-light border text-danger px-2 py-1" onclick="return confirm('Yakin ingin menghapus pengguna ini?')" title="Hapus Pengguna">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-secondary py-4">Belum ada data pengguna yang terdaftar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Modal Form Tambah / Edit Pengguna -->
    <div class="modal fade" id="modalUser" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4" style="background-color: #ffffff;">
                <form action="data_user.php" method="POST">
                    <div class="modal-header border-bottom px-4 py-3" style="border-color: #fce7f3 !important;">
                        <h5 class="modal-title fw-bold" style="color: var(--text-primary);" id="modalTitle">Tambah Pengguna Baru</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" name="id_user" id="id_user">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Nama Lengkap</label>
                            <input type="text" name="nama" id="nama" class="form-control" placeholder="Contoh: Budi Santoso" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Username</label>
                            <input type="text" name="username" id="username" class="form-control" placeholder="Contoh: budi123" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Password</label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Minimal 6 karakter">
                            <div class="form-text" id="passHelp" style="font-size: 0.7rem;">Kosongkan jika tidak ingin mengubah password saat edit.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Role / Hak Akses</label>
                            <select name="role" id="role" class="form-select" required>
                                <option value="" disabled selected>-- Pilih Role --</option>
                                <option value="admin">Admin</option>
                                <option value="peminjam">Peminjam / Siswa</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3" style="border-color: #fce7f3 !important;">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_user" class="btn btn-primary px-4 fw-semibold">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Notifikasi -->
    <?php if (isset($_SESSION['notif'])): ?>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1055;">
        <div id="liveToast" class="toast align-items-center border-0 shadow-lg show" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: #fdf2f8; color: var(--accent-rose); border: 1px solid #fbcfe8 !important;">
            <div class="d-flex">
                <div class="toast-body fw-bold py-3">
                    <i class="bi bi-heart-fill me-2"></i> <?= $_SESSION['notif']; unset($_SESSION['notif']); ?>
                </div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- GSAP & Lenis JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.min.js"></script>
    <script>
        const lenis = new Lenis({ duration: 1.2, smooth: true });
        function raf(time) { lenis.raf(time); requestAnimationFrame(raf); }
        requestAnimationFrame(raf);

        gsap.from(".hero-header", { y: -15, opacity: 0, duration: 0.7, ease: "power2.out" });
        gsap.from(".content-card", { y: 20, opacity: 0, duration: 0.8, ease: "power2.out", delay: 0.15 });

        function resetFormUser() {
            document.getElementById('modalTitle').innerText = "Tambah Pengguna Baru";
            document.getElementById('id_user').value = "";
            document.getElementById('nama').value = "";
            document.getElementById('username').value = "";
            document.getElementById('password').value = "";
            document.getElementById('role').value = "";
            document.getElementById('passHelp').innerText = "Masukkan password untuk akun baru.";
        }

        function editUser(data) {
            document.getElementById('modalTitle').innerText = "Ubah Data Pengguna";
            document.getElementById('id_user').value = data.id_user;
            document.getElementById('nama').value = data.nama_lengkap || data.nama || "";
            document.getElementById('username').value = data.username;
            document.getElementById('password').value = "";
            document.getElementById('role').value = data.role;
            document.getElementById('passHelp').innerText = "Kosongkan jika tidak ingin mengubah password.";

            var myModal = new bootstrap.Modal(document.getElementById('modalUser'));
            myModal.show();
        }
    </script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>