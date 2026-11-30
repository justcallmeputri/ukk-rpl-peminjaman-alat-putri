<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("location: ../login.php");
    exit();
}
include "../config/koneksi.php";

// Menangkap filter role jika dipilih oleh admin
$filter_role = isset($_GET['role']) ? $_GET['role'] : '';

// Menyusun query berdasarkan filter
if ($filter_role != '' && in_array($filter_role, ['admin', 'petugas', 'peminjam'])) {
    $stmt = mysqli_prepare($koneksi, "
        SELECT l.*, u.nama_lengkap, u.role 
        FROM log_aktivitas l 
        LEFT JOIN users u ON l.id_user = u.id_user 
        WHERE u.role = ? 
        ORDER BY l.waktu DESC
    ");
    mysqli_stmt_bind_param($stmt, "s", $filter_role);
    mysqli_stmt_execute($stmt);
    $query_log = mysqli_stmt_get_result($stmt);
} else {
    // Jika tidak ada filter, tampilkan semua log aktivitas
    $query_log = mysqli_query($koneksi, "
        SELECT l.*, u.nama_lengkap, u.role 
        FROM log_aktivitas l 
        LEFT JOIN users u ON l.id_user = u.id_user 
        ORDER BY l.waktu DESC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas Sistem - TokoPutri Retail</title>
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

        .content-card {
            background-color: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: 1.25rem; padding: 1.5rem; box-shadow: 0 4px 20px rgba(244, 114, 182, 0.04);
        }

        .table-custom { color: var(--text-primary); margin-bottom: 0; }
        .table-custom th { background-color: #fffafb; color: var(--text-secondary); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; border-bottom: 1px solid var(--border-subtle); padding: 1rem; letter-spacing: 0.05em; }
        .table-custom td { border-bottom: 1px solid var(--border-subtle); padding: 1rem; vertical-align: middle; font-size: 0.875rem; color: #4a2832; }

        .badge-soft {
            padding: 0.4em 0.75em;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.75rem;
            background-color: var(--pastel-pink-light);
            color: var(--accent-rose);
            border: 1px solid #fbcfe8;
        }

        .filter-btn {
            background-color: #ffffff;
            border: 1px solid #fbcfe8;
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 0.5rem 1.1rem;
            border-radius: 0.85rem;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 5px rgba(244, 114, 182, 0.03);
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--pastel-pink-light);
            color: var(--accent-rose);
            border-color: var(--pastel-pink);
        }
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
            <div class="text-uppercase text-secondary fw-semibold px-3 mb-2" style="font-size: 0.68rem;">Menu Utama</div>
            <a href="index.php" class="nav-item-custom">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
            <a href="data_alat.php" class="nav-item-custom">
                <i class="bi bi-pc-display"></i> Kelola Data Alat
            </a>
            <a href="cetak_label.php" class="nav-item-custom">
                <i class="bi bi-upc-scan"></i> Cetak Label
            </a>
            <a href="data_peminjaman.php" class="nav-item-custom">
                <i class="bi bi-arrow-left-right"></i> Data Peminjaman
            </a>
            <a href="data_user.php" class="nav-item-custom">
                <i class="bi bi-people"></i> Kelola Pengguna
            </a>
            <a href="log_aktivitas.php" class="nav-item-custom active">
                <i class="bi bi-clock-history"></i> Log Aktivitas
            </a>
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
            <a href="../logout.php" class="nav-item-custom text-danger mb-0" style="background: rgba(239, 68, 68, 0.06);">
                <i class="bi bi-box-arrow-left"></i> Keluar Sistem
            </a>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="main-wrapper">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 hero-header">
            <div>
                <h2 class="fw-bold fs-4 mb-1" style="color: var(--text-primary);"><i class="bi bi-clock-history me-2" style="color: var(--accent-rose);"></i> Riwayat Log Aktivitas</h2>
                <p class="text-secondary small mb-0">Pantau seluruh rekam jejak aktivitas berdasarkan interaksi Admin, Petugas, dan Siswa[cite: 17].</p>
            </div>
            
            <!-- Tombol Filter Berdasarkan Role -->
            <div class="d-flex flex-wrap gap-2">
                <a href="log_aktivitas.php" class="filter-btn <?= ($filter_role == '') ? 'active' : ''; ?>">Semua</a>
                <a href="log_aktivitas.php?role=admin" class="filter-btn <?= ($filter_role == 'admin') ? 'active' : ''; ?>">Admin</a>
                <a href="log_aktivitas.php?role=petugas" class="filter-btn <?= ($filter_role == 'petugas') ? 'active' : ''; ?>">Petugas</a>
                <a href="log_aktivitas.php?role=peminjam" class="filter-btn <?= ($filter_role == 'peminjam') ? 'active' : ''; ?>">Siswa</a>
            </div>
        </div>

        <div class="content-card">
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>ID Log</th>
                            <th>Waktu Sistem</th>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Aktivitas</th>
                            <th>Keterangan Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query_log) > 0): ?>
                            <?php while ($log = mysqli_fetch_assoc($query_log)): ?>
                                <tr>
                                    <td class="text-secondary">#<?= $log['id_log']; ?></td>
                                    <td class="text-secondary text-nowrap"><?= date('d/m/Y H:i:s', strtotime($log['waktu'])); ?></td>
                                    <td class="fw-semibold" style="color: var(--text-primary);"><?= htmlspecialchars($log['nama_lengkap'] ?? 'Sistem / Tamu'); ?></td>
                                    <td>
                                        <?php if (!empty($log['role'])): ?>
                                            <span class="badge 
                                                <?= ($log['role'] == 'admin') ? 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' : (($log['role'] == 'petugas') ? 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25' : 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25'); ?> text-capitalize">
                                                <?= $log['role']; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-secondary">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge-soft">
                                            <?= htmlspecialchars($log['aktivitas']); ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary"><?= htmlspecialchars($log['keterangan']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-4">Belum ada data log aktivitas untuk filter role ini[cite: 17].</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- GSAP & Lenis JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.min.js"></script>
    <script>
        const lenis = new Lenis({ duration: 1.2, smooth: true });
        function raf(time) { lenis.raf(time); requestAnimationFrame(raf); }
        requestAnimationFrame(raf);

        gsap.from(".hero-header", { y: -15, opacity: 0, duration: 0.7, ease: "power2.out" });
        gsap.from(".content-card", { y: 20, opacity: 0, duration: 0.8, ease: "power2.out", delay: 0.15 });
    </script>
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>