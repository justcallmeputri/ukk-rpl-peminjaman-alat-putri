<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("location: ../login.php");
    exit();
}
include "../config/koneksi.php";

// Proses ubah status peminjaman jika diperlukan
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $aksi = $_GET['aksi'];
    
    if ($aksi == 'setuju') {
        $status = 'Dipinjam';
        $ket_log = "Menyetujui peminjaman ID: $id";
    } elseif ($aksi == 'selesai') {
        $status = 'Kembali';
        $ket_log = "Menyelesaikan peminjaman ID: $id (Alat dikembalikan)";
    } elseif ($aksi == 'tolak') {
        $status = 'Ditolak';
        $ket_log = "Menolak peminjaman ID: $id";
    }

    if (isset($status)) {
        mysqli_query($koneksi, "UPDATE peminjaman SET status='$status' WHERE id_peminjaman='$id'");
        $id_user_aktif = $_SESSION['id_user'];
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user_aktif', 'UPDATE PEMINJAMAN', '$ket_log')");
        
        $_SESSION['notif'] = "Status peminjaman berhasil diperbarui!";
        header("location: data_peminjaman.php");
        exit();
    }
}

// Ambil data peminjaman digabung dengan data user dan alat
$query = mysqli_query($koneksi, "
    SELECT p.*, 
           COALESCE(u.username, u.nama_lengkap, 'User') as nama_peminjam, 
           a.nama_alat, 
           a.kode_alat 
    FROM peminjaman p 
    JOIN users u ON p.id_user = u.id_user 
    JOIN alat a ON p.id_alat = a.id_alat 
    ORDER BY p.id_peminjaman DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Peminjaman - TokoPutri Retail</title>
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
        .table-custom th { background-color: #fffafb; color: var(--text-secondary); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; border-bottom: 1px solid var(--border-subtle); padding: 1rem; }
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
            <a href="data_peminjaman.php" class="nav-item-custom active"><i class="bi bi-arrow-left-right"></i> Data Peminjaman</a>
            <a href="data_user.php" class="nav-item-custom"><i class="bi bi-people"></i> Kelola Pengguna</a>
            <a href="log_aktivitas.php" class="nav-item-custom"><i class="bi bi-clock-history"></i> Log Aktivitas</a>
        </nav>

        <div class="pt-3 border-top border-light mt-auto">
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
                <h2 class="fw-bold fs-4 mb-1" style="color: var(--text-primary);"><i class="bi bi-arrow-left-right me-2" style="color: var(--accent-rose);"></i> Data Peminjaman Alat</h2>
                <p class="text-secondary small mb-0">Kelola persetujuan serta status peminjaman alat laboratorium[cite: 17].</p>
            </div>
        </header>

        <!-- Area Tabel Peminjaman -->
        <div class="content-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: var(--text-primary);"><i class="bi bi-file-text me-2" style="color: var(--accent-rose);"></i> Daftar Transaksi Peminjaman</h5>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Peminjam</th>
                            <th>Alat</th>
                            <th>Tgl Pinjam</th>
                            <th>Jatuh Tempo</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($query)): 
                                $tgl_pinjam = $row['tanggal_pinjam'] ?? ($row['tgl_pinjam'] ?? ($row['tanggal_peminjaman'] ?? '-'));
                                $tgl_kembali = $row['tanggal_kembali'] ?? ($row['tgl_kembali'] ?? '-');
                                $st = strtolower(trim($row['status']));
                            ?>
                            <tr>
                                <td class="text-secondary">#<?= $row['id_peminjaman']; ?></td>
                                <td class="fw-medium" style="color: var(--text-primary);"><?= htmlspecialchars($row['nama_peminjam']); ?></td>
                                <td>
                                    <span class="fw-semibold d-block" style="color: var(--text-primary);"><?= htmlspecialchars($row['nama_alat']); ?></span>
                                    <small class="text-muted"><?= htmlspecialchars($row['kode_alat']); ?></small>
                                </td>
                                <td><?= htmlspecialchars($tgl_pinjam); ?></td>
                                <td><?= htmlspecialchars($tgl_kembali); ?></td>
                                <td><span class="badge bg-white text-dark border px-2 py-1" style="border-color: #fbcfe8 !important;"><?= $row['jumlah']; ?> Unit</span></td>
                                <td>
                                    <?php 
                                        $badgeClass = 'bg-light text-secondary border';
                                        if ($st == 'pending' || $st == 'menunggu') $badgeClass = 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25';
                                        elseif ($st == 'dipinjam' || $st == 'disetujui') $badgeClass = 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25';
                                        elseif ($st == 'kembali' || $st == 'dikembalikan') $badgeClass = 'bg-success bg-opacity-10 text-success border border-success border-opacity-25';
                                        elseif ($st == 'ditolak') $badgeClass = 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25';
                                    ?>
                                    <span class="badge <?= $badgeClass; ?> px-2 py-2 fw-semibold text-capitalize" style="font-size: 0.75rem;"><?= htmlspecialchars($row['status']); ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($st == 'pending' || $st == 'menunggu' || $st == 'dipinjam' || $st == 'disetujui'): ?>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border px-2 py-1 dropdown-toggle" type="button" data-bs-toggle="dropdown" style="border-color: #fbcfe8 !important;">
                                            Aksi
                                        </button>
                                        <ul class="dropdown-menu shadow-sm border-0" style="background-color: #ffffff; border: 1px solid #fce7f3;">
                                            <?php if ($st == 'pending' || $st == 'menunggu'): ?>
                                                <li><a class="dropdown-item text-primary small" href="data_peminjaman.php?aksi=setuju&id=<?= $row['id_peminjaman']; ?>"><i class="bi bi-check-lg me-1"></i> Setujui</a></li>
                                                <li><a class="dropdown-item text-danger small" href="data_peminjaman.php?aksi=tolak&id=<?= $row['id_peminjaman']; ?>"><i class="bi bi-x-lg me-1"></i> Tolak</a></li>
                                            <?php elseif ($st == 'dipinjam' || $st == 'disetujui'): ?>
                                                <li><a class="dropdown-item text-success small" href="data_peminjaman.php?aksi=selesai&id=<?= $row['id_peminjaman']; ?>"><i class="bi bi-arrow-return-left me-1"></i> Selesaikan (Kembali)</a></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                    <?php else: ?>
                                        <span class="text-muted small">- Selesai -</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-secondary py-4">Belum ada data peminjaman alat.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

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
    </script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>