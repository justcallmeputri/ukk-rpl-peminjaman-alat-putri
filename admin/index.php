<?php
session_start();
// Validasi pengamanan halaman khusus Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("location: ../login.php");
    exit();
}
include "../config/koneksi.php";

// Mengambil data statistik langsung dari database
$q_alat = mysqli_query($koneksi, "SELECT COUNT(*) AS total, SUM(stok) AS total_stok FROM alat");
$d_alat = mysqli_fetch_assoc($q_alat);

$q_pinjam = mysqli_query($koneksi, "SELECT COUNT(*) AS aktif FROM peminjaman WHERE status IN ('menunggu', 'disetujui', 'Pending', 'Dipinjam')");
$d_pinjam = mysqli_fetch_assoc($q_pinjam);

$q_user = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users");
$d_user = mysqli_fetch_assoc($q_user);

$q_denda = mysqli_query($koneksi, "SELECT COALESCE(SUM(denda), 0) AS total_denda FROM pengembalian");
$d_denda = mysqli_fetch_assoc($q_denda);

// Mengambil 5 aktivitas terbaru dari log_aktivitas
$q_log = mysqli_query($koneksi, "
    SELECT l.*, u.nama_lengkap as nama_lengkap 
    FROM log_aktivitas l 
    LEFT JOIN users u ON l.id_user = u.id_user 
    ORDER BY l.id_log DESC LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - TokoPutri Retail</title>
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
            --bg-canvas: #fff5f7;          /* Latar belakang soft ivory / pinkish cream */
            --bg-surface: #ffffff;         /* Latar kartu putih bersih */
            --bg-surface-hover: #fdf2f8;
            --border-subtle: #fce7f3;      /* Garis batas halus pink pastel */
            --text-primary: #4a2832;       /* Teks utama coklat tua lembut */
            --text-secondary: #885c6a;     /* Teks sekunder nuansa mauve */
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
            .sidebar {
                width: 100%;
                min-height: auto;
                position: relative;
                border-right: none;
                border-bottom: 1px solid var(--border-subtle);
            }
            .main-wrapper {
                margin-left: 0;
                padding: 1.5rem;
            }
        }

        .nav-item-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.75rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 1rem;
            font-size: 0.9rem;
            font-weight: 600;
            transition: all 0.2s ease;
            margin-bottom: 0.35rem;
        }

        .nav-item-custom:hover {
            background-color: var(--pastel-pink-light);
            color: var(--accent-rose);
        }

        .nav-item-custom.active {
            background: var(--pastel-pink-light);
            color: var(--accent-rose);
            font-weight: 700;
            border: 1px solid #fbcfe8;
        }

        .stat-card, .content-card {
            background-color: var(--bg-surface);
            border: 1px solid var(--border-subtle);
            border-radius: 1.25rem;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(244, 114, 182, 0.04);
            transition: all 0.2s ease;
        }

        .stat-card:hover {
            box-shadow: 0 8px 25px rgba(244, 114, 182, 0.1);
            transform: translateY(-2px);
        }

        .icon-pill {
            width: 46px;
            height: 46px;
            border-radius: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            background-color: var(--pastel-pink-light);
            color: var(--accent-rose);
        }

        .table-custom {
            color: var(--text-primary);
            margin-bottom: 0;
        }

        .table-custom th {
            background-color: #fffafb;
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.9rem 1rem;
        }

        .table-custom td {
            border-bottom: 1px solid var(--border-subtle);
            padding: 1rem;
            vertical-align: middle;
            font-size: 0.875rem;
            color: #4a2832;
        }

        .badge-soft {
            padding: 0.4em 0.75em;
            border-radius: 0.5rem;
            font-weight: 600;
            font-size: 0.75rem;
            background-color: var(--pastel-pink-light);
            color: var(--accent-rose);
            border: 1px solid #fbcfe8;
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
            <div class="text-uppercase text-secondary fw-semibold px-3 mb-2" style="font-size: 0.68rem; letter-spacing: 0.08em;">Menu Utama</div>
            <a href="index.php" class="nav-item-custom active">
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
            <a href="log_aktivitas.php" class="nav-item-custom">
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

    <!-- Konten Utama Dashboard -->
    <main class="main-wrapper">
        <header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-2 hero-header">
            <div>
                <h2 class="fw-bold fs-4 mb-1" style="color: var(--text-primary);">Ringkasan Sistem</h2>
                <p class="text-secondary small mb-0">Selamat datang kembali, <span class="fw-semibold" style="color: var(--accent-rose);"><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></span>.</p>
            </div>
            <span class="badge bg-white border text-secondary px-3 py-2 rounded-pill fw-normal shadow-sm" style="border-color: #fbcfe8 !important;">
                <i class="bi bi-calendar3 me-2" style="color: var(--accent-rose);"></i><?= date('d M Y'); ?>
            </span>
        </header>

        <!-- Kartu Statistik -->
        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="icon-pill"><i class="bi bi-box-seam"></i></div>
                        <span class="badge bg-white text-secondary border" style="border-color: #fbcfe8 !important;">Aset</span>
                    </div>
                    <div class="text-secondary small mb-1">Total Alat</div>
                    <h3 class="fw-bold mb-0" style="color: var(--text-primary);"><?= $d_alat['total'] ?? 0; ?> <span class="fs-6 fw-normal text-secondary">unit</span></h3>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="icon-pill"><i class="bi bi-arrow-left-right"></i></div>
                        <span class="badge bg-white text-secondary border" style="border-color: #fbcfe8 !important;">Aktif</span>
                    </div>
                    <div class="text-secondary small mb-1">Peminjaman Berjalan</div>
                    <h3 class="fw-bold mb-0" style="color: var(--text-primary);"><?= $d_pinjam['aktif'] ?? 0; ?></h3>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="icon-pill"><i class="bi bi-person-check"></i></div>
                        <span class="badge bg-white text-secondary border" style="border-color: #fbcfe8 !important;">User</span>
                    </div>
                    <div class="text-secondary small mb-1">Pengguna Terdaftar</div>
                    <h3 class="fw-bold mb-0" style="color: var(--text-primary);"><?= $d_user['total'] ?? 0; ?></h3>
                </div>
            </div>
            <div class="col-sm-6 col-xl-3">
                <div class="stat-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="icon-pill"><i class="bi bi-cash-stack"></i></div>
                        <span class="badge bg-white text-secondary border" style="border-color: #fbcfe8 !important;">Denda</span>
                    </div>
                    <div class="text-secondary small mb-1">Total Denda</div>
                    <h3 class="fw-bold mb-0" style="color: var(--text-primary);">Rp <?= number_format($d_denda['total_denda'] ?? 0, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>

        <!-- Tabel Log Aktivitas Terbaru -->
        <div class="content-card">
            <h5 class="fw-bold fs-6 mb-3" style="color: var(--text-primary);"><i class="bi bi-clock-history me-2" style="color: var(--accent-rose);"></i> Log Aktivitas Terbaru</h5>
            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aktivitas</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($q_log) > 0): ?>
                            <?php while ($log = mysqli_fetch_assoc($q_log)): ?>
                            <tr>
                                <td class="text-secondary"><?= date('d/m H:i', strtotime($log['waktu'] ?? 'now')); ?></td>
                                <td class="fw-medium" style="color: var(--text-primary);"><?= htmlspecialchars($log['nama_lengkap'] ?? 'Sistem'); ?></td>
                                <td><span class="badge-soft"><?= htmlspecialchars($log['aktivitas']); ?></span></td>
                                <td class="text-secondary"><?= htmlspecialchars($log['keterangan']); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center text-secondary py-4">Belum ada aktivitas terekam.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- GSAP & Lenis JS CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.min.js"></script>
    
    <!-- Animasi GSAP -->
    <script type="module">
        import { animate, hover } from "https://cdn.jsdelivr.net/npm/motion@11.11.13/+esm";

        const lenis = new Lenis({
            duration: 1.2,
            easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
            smooth: true
        });

        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }
        requestAnimationFrame(raf);

        gsap.from(".stat-card", {
            y: 15,
            opacity: 0,
            duration: 0.6,
            stagger: 0.1,
            ease: "power2.out"
        });

        hover(".stat-card", (element) => {
            animate(element, { y: -3 }, { duration: 0.2, ease: "easeOut" });
            return () => animate(element, { y: 0 }, { duration: 0.2, ease: "easeOut" });
        });
    </script>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>