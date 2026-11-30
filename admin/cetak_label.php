<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("location: ../login.php");
    exit();
}
include "../config/koneksi.php";

// Ambil ID alat dari URL jika ada spesifik yang ingin dicetak, atau ambil semua
$id_alat = isset($_GET['id']) ? mysqli_real_escape_string($koneksi, $_GET['id']) : '';

if ($id_alat != '') {
    $query = mysqli_query($koneksi, "
        SELECT a.*, k.nama_kategori 
        FROM alat a 
        JOIN kategori k ON a.id_kategori = k.id_kategori 
        WHERE a.id_alat = '$id_alat'
    ");
} else {
    $query = mysqli_query($koneksi, "
        SELECT a.*, k.nama_kategori 
        FROM alat a 
        JOIN kategori k ON a.id_kategori = k.id_kategori 
        ORDER BY a.id_alat ASC
    ");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Label Barcode Alat - TokoPutri Retail</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@500;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
    <!-- Lenis Smooth Scroll CSS -->
    <link rel="stylesheet" href="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.css">
    <!-- CDN JsBarcode -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

    <style>
        :root {
            --bg-canvas: #fff5f7;          
            --bg-surface: #ffffff;         
            --bg-surface-hover: #fdf2f8;
            --border-subtle: #fce7f3;      
            --text-primary: #4a2832;       
            --text-secondary: #885c6a;     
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

        .no-print {
            display: block;
        }

        /* Layout Grid Label Sticker di Browser */
        .label-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .label-card {
            background-color: var(--bg-surface);
            border: 2px dashed #f472b6;
            border-radius: 1rem;
            padding: 1.25rem;
            text-align: center;
            box-shadow: 0 4px 15px rgba(244, 114, 182, 0.05);
            width: 100%;
            max-width: 320px;
            page-break-inside: avoid;
        }

        .label-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            color: var(--text-primary);
            margin-bottom: 0.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .label-category {
            font-size: 0.75rem;
            color: var(--text-secondary);
            margin-bottom: 0.75rem;
        }

        .barcode-box {
            background-color: #fffafb;
            border: 1px solid #fbcfe8;
            border-radius: 0.5rem;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
        }

        /* Mode Cetak Khusus Printer Thermal Epson (Posisi Tengah & Muncul Semua Data) */
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            body {
                background-color: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .sidebar {
                display: none !important;
            }
            .main-wrapper {
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .container {
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .label-container {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: flex-start !important;
                width: 100% !important;
                margin: 0 auto !important;
                padding: 5mm 0 !important;
            }
            .label-card {
                border: 1px dashed #000 !important;
                box-shadow: none !important;
                width: 70mm !important; /* Lebar optimal untuk kertas thermal 80mm */
                max-width: 70mm !important;
                margin: 0 auto 8mm auto !important; /* Jarak antar label ke bawah */
                padding: 8px !important;
                page-break-inside: avoid; /* Mencegah kartu terpotong di tengah baris */
            }
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigasi -->
    <aside class="sidebar">
        <!-- Brand / Header Sidebar -->
        <div class="d-flex align-items-center gap-3 px-2 mb-4 pb-3 border-bottom border-light">
            <div class="text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 40px; height: 40px; background: linear-gradient(135deg, #f472b6, #db2777);">
                <i class="bi bi-heart-fill fs-5"></i>
            </div>
            <div>
                <div class="brand-title fw-bold fs-6" style="color: var(--accent-rose);">TokoPutri Retail</div>
                <div class="text-secondary" style="font-size: 0.72rem;">Panel Administrator</div>
            </div>
        </div>

        <!-- Menu Utama -->
        <nav class="flex-grow-1">
            <div class="text-uppercase text-secondary fw-semibold px-3 mb-2" style="font-size: 0.68rem; letter-spacing: 0.08em;">Menu Utama</div>
            <a href="index.php" class="nav-item-custom">
                <i class="bi bi-grid-1x2-fill"></i> Dashboard
            </a>
            <a href="data_alat.php" class="nav-item-custom">
                <i class="bi bi-pc-display"></i> Kelola Data Alat
            </a>
            <a href="cetak_label.php" class="nav-item-custom active">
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

        <!-- Bagian Bawah: Profil & Tombol Keluar -->
        <div class="pt-3 border-top border-light mt-auto">
            <div class="d-flex align-items-center gap-2 px-2 mb-3">
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 36px; height: 36px; font-size: 0.85rem; background: var(--pastel-pink);">
                    <?= strtoupper(substr($_SESSION['nama'] ?? 'A', 0, 1)); ?>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-truncate" style="font-size: 0.85rem; color: var(--text-primary);"><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></div>
                    <div class="text-secondary text-capitalize" style="font-size: 0.72rem;"><?= htmlspecialchars($_SESSION['role'] ?? 'admin'); ?></div>
                </div>
            </div>
            <a href="../logout.php" class="nav-item-custom text-danger mb-0" style="background: rgba(239, 68, 68, 0.06);">
                <i class="bi bi-box-arrow-left"></i> Keluar Sistem
            </a>
        </div>
    </aside>

    <!-- Konten Utama -->
    <main class="main-wrapper">
        <!-- Header Tombol Aksi -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
            <div>
                <h2 class="fw-bold fs-4 mb-1" style="color: var(--text-primary);"><i class="bi bi-upc-scan me-2" style="color: var(--accent-rose);"></i> Cetak Label & Barcode Alat</h2>
                <p class="text-secondary small mb-0">Label siap cetak untuk ditempelkan pada fisik unit barang inventaris.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="data_alat.php" class="btn btn-light border px-3 py-2 fw-semibold" style="border-color: #fbcfe8 !important; color: var(--text-secondary);">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
                <button onclick="window.print()" class="btn btn-primary px-4 py-2 rounded-3 shadow-sm fw-semibold" style="background-color: var(--pastel-pink); border-color: var(--pastel-pink); color: #fff;">
                    <i class="bi bi-printer me-1"></i> Cetak Label Sekarang
                </button>
            </div>
        </div>

        <!-- Container Daftar Label -->
        <div class="container px-0">
            <div class="label-container">
                <?php if (mysqli_num_rows($query) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($query)): ?>
                    <div class="label-card">
                        <div style="font-size: 0.65rem; text-transform: uppercase; font-weight: 700; color: var(--accent-rose); letter-spacing: 0.5px;">TOKO PUTRI RETAIL</div>
                        <div class="label-title"><?= htmlspecialchars($row['nama_alat']); ?></div>
                        <div class="label-category"><?= htmlspecialchars($row['nama_kategori']); ?> • Kondisi: <?= ucfirst($row['kondisi']); ?></div>
                        
                        <div class="barcode-box">
                            <svg class="barcode-render w-100" style="max-height: 50px;" data-barcode="<?= htmlspecialchars($row['barcode']); ?>"></svg>
                        </div>

                        <div class="d-flex justify-content-between align-items-center px-1" style="font-size: 0.72rem; color: var(--text-secondary);">
                            <span>Kode: <strong><?= htmlspecialchars($row['kode_alat']); ?></strong></span>
                            <span>Stok: <strong><?= $row['stok']; ?></strong></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center text-secondary py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        Belum ada data alat untuk dicetak labelnya.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Script Inisialisasi JsBarcode -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll(".barcode-render").forEach(function(element) {
                let code = element.getAttribute("data-barcode");
                if (code) {
                    try {
                        JsBarcode(element, code, {
                            format: "CODE128",
                            lineColor: "#4a2832",
                            width: 1.4,
                            height: 35,
                            displayValue: true,
                            fontSize: 10,
                            margin: 0
                        });
                    } catch (e) {
                        console.error("Gagal render barcode:", e);
                    }
                }
            });
        });
    </script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>