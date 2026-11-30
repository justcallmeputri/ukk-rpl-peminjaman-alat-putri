<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("location: ../login.php");
    exit();
}
include "../config/koneksi.php";

// 1. PROSES TAMBAH / EDIT ALAT
if (isset($_POST['simpan_alat'])) {
    $id_alat      = $_POST['id_alat'];
    $id_kategori  = mysqli_real_escape_string($koneksi, $_POST['id_kategori']);
    $kode_alat    = mysqli_real_escape_string($koneksi, $_POST['kode_alat']);
    
    // Solusi: Jika input barcode dikosongkan, otomatis isi menyamai kode_alat agar valid
    $barcode      = trim($_POST['barcode']);
    if ($barcode == "") {
        $barcode = $kode_alat;
    }
    $barcode      = mysqli_real_escape_string($koneksi, $barcode);

    $nama_alat    = mysqli_real_escape_string($koneksi, $_POST['nama_alat']);
    $stok         = (int)$_POST['stok'];
    $kondisi      = mysqli_real_escape_string($koneksi, $_POST['kondisi']);

    if ($id_alat == "") {
        // Tambah Data
        $query = "INSERT INTO alat (id_kategori, kode_alat, barcode, nama_alat, stok, kondisi) VALUES ('$id_kategori', '$kode_alat', '$barcode', '$nama_alat', '$stok', '$kondisi')";
        $aksi_log = "TAMBAH ALAT";
        $ket_log  = "Menambahkan alat baru: $nama_alat (Barcode: $barcode)";
    } else {
        // Edit Data
        $query = "UPDATE alat SET id_kategori='$id_kategori', kode_alat='$kode_alat', barcode='$barcode', nama_alat='$nama_alat', stok='$stok', kondisi='$kondisi' WHERE id_alat='$id_alat'";
        $aksi_log = "EDIT ALAT";
        $ket_log  = "Mengubah data alat ID: $id_alat ($nama_alat)";
    }

    if (mysqli_query($koneksi, $query)) {
        $id_user_aktif = $_SESSION['id_user'];
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user_aktif', '$aksi_log', '$ket_log')");
        
        $_SESSION['notif'] = "Data alat berhasil disimpan!";
        header("location: data_alat.php");
        exit();
    }
}

// 2. PROSES HAPUS ALAT
if (isset($_GET['hapus'])) {
    $id_alat = $_GET['hapus'];
    $q_nama = mysqli_query($koneksi, "SELECT nama_alat FROM alat WHERE id_alat='$id_alat'");
    $d_nama = mysqli_fetch_assoc($q_nama);
    
    if (mysqli_query($koneksi, "DELETE FROM alat WHERE id_alat='$id_alat'")) {
        $id_user_aktif = $_SESSION['id_user'];
        $nama_terhapus = $d_nama['nama_alat'] ?? 'Alat';
        mysqli_query($koneksi, "INSERT INTO log_aktivitas (id_user, aktivitas, keterangan) VALUES ('$id_user_aktif', 'HAPUS ALAT', 'Menghapus alat: $nama_terhapus')");
        
        $_SESSION['notif'] = "Data alat berhasil dihapus!";
        header("location: data_alat.php");
        exit();
    }
}

// Ambil data kategori
$q_kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Ambil data alat & kategori
$query = mysqli_query($koneksi, "
    SELECT a.*, k.nama_kategori 
    FROM alat a 
    JOIN kategori k ON a.id_kategori = k.id_kategori 
    ORDER BY a.id_alat ASC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Alat - Admin Pastel</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <!-- Lenis Smooth Scroll CSS -->
    <link rel="stylesheet" href="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.css">

    <!-- CDN JsBarcode -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>

    <style>
        :root {
            --bg-canvas: #fff5f7; /* Soft Ivory / Pinkish Cream */
            --bg-surface: #ffffff;
            --bg-surface-hover: #ffe4e6;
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
            box-shadow: 4px 0 24px rgba(244, 114, 182, 0.05);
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

        /* Styling Kartu Barang Pastel (Grid Layout) */
        .item-card {
            background-color: #ffffff;
            border: 1px solid var(--border-subtle);
            border-radius: 1.25rem;
            padding: 1.25rem;
            transition: all 0.25s ease;
            box-shadow: 0 4px 15px rgba(244, 114, 182, 0.04);
        }
        .item-card:hover {
            box-shadow: 0 8px 25px rgba(244, 114, 182, 0.12);
            border-color: #f472b6;
            transform: translateY(-2px);
        }
        .barcode-box {
            background-color: #fffafb;
            border: 1px dashed #fbcfe8;
            border-radius: 0.75rem;
            padding: 0.5rem;
            text-align: center;
        }

        .highlight-card {
            border: 2px solid var(--accent-rose) !important;
            background-color: var(--pastel-pink-light) !important;
            transform: scale(1.02);
            transition: all 0.3s ease;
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
            <a href="data_alat.php" class="nav-item-custom active"><i class="bi bi-pc-display"></i> Kelola Data Alat</a>
            <a href="cetak_label.php" class="nav-item-custom">
                <i class="bi bi-upc-scan"></i> Cetak Label
            </a>
            <a href="data_peminjaman.php" class="nav-item-custom"><i class="bi bi-arrow-left-right"></i> Data Peminjaman</a>
            <a href="data_user.php" class="nav-item-custom"><i class="bi bi-people"></i> Kelola Pengguna</a>
            <a href="log_aktivitas.php" class="nav-item-custom"><i class="bi bi-clock-history"></i> Log Aktivitas</a>
        </nav>

        <div class="pt-3 border-top border-light">
            <div class="d-flex align-items-center gap-2 px-2 mb-3">
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 36px; height: 36px; font-size: 0.85rem; background: var(--pastel-pink);">
                    <?= strtoupper(substr($_SESSION['nama'], 0, 1)); ?>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-truncate" style="font-size: 0.85rem; color: var(--text-primary);"><?= htmlspecialchars($_SESSION['nama']); ?></div>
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
                <h2 class="fw-bold fs-4 mb-1" style="color: var(--text-primary);"><i class="bi bi-bag-heart-fill me-2" style="color: var(--accent-rose);"></i> Daftar Barang Tersedia</h2>
                <p class="text-secondary small mb-0">Kelola inventaris alat lab dalam bentuk kartu produk interaktif bersuasana lembut.</p>
            </div>
            <div class="d-flex gap-2">
                <!-- Input Pencarian / Target Scan Barcode -->
                <input type="text" id="scanInput" class="form-control form-control-sm" placeholder="Cari nama barang / barcode..." style="width: 240px;">
                <button type="button" class="btn btn-primary px-3 py-2 rounded-3 shadow-sm fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#modalAlat" onclick="resetForm()">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Alat
                </button>
            </div>
        </header>

        <!-- Container Grid Kartu Barang -->
        <div class="row g-3" id="listBarang">
            <?php if (mysqli_num_rows($query) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                <div class="col-xl-4 col-md-6 item-wrapper" data-barcode="<?= htmlspecialchars($row['barcode']); ?>" data-kode="<?= htmlspecialchars($row['kode_alat']); ?>" data-nama="<?= strtolower(htmlspecialchars($row['nama_alat'])); ?>">
                    <div class="item-card h-100 d-flex flex-column justify-content-between">
                        <div>
                            <!-- Header Kartu: Nama Alat & Badge Stok -->
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h5 class="fw-bold mb-1" style="color: var(--text-primary);"><?= htmlspecialchars($row['nama_alat']); ?></h5>
                                    <span class="badge px-2 py-1" style="font-size: 0.72rem; background-color: var(--pastel-pink-light); color: var(--accent-rose); border: 1px solid #fbcfe8;">
                                        <?= htmlspecialchars($row['nama_kategori']); ?> • <span class="text-uppercase"><?= htmlspecialchars($row['kondisi']); ?></span>
                                    </span>
                                </div>
                                <span class="badge bg-white text-dark border px-2 py-1 fw-semibold shadow-sm" style="font-size: 0.8rem; border-color: #fbcfe8 !important;">
                                    Stok: <?= $row['stok']; ?>
                                </span>
                            </div>

                            <!-- Area Barcode -->
                            <div class="barcode-box my-3">
                                <svg class="barcode-render w-100" style="max-height: 55px;" data-barcode="<?= htmlspecialchars($row['barcode']); ?>"></svg>
                                <div class="text-muted font-monospace" style="font-size: 0.68rem;"><?= htmlspecialchars($row['kode_alat']); ?></div>
                            </div>
                        </div>

                        <!-- Footer Kartu: Informasi & Tombol Aksi (Edit & Hapus) -->
                        <div class="pt-2 border-top border-light d-flex justify-content-between align-items-center mt-2">
                            <span class="text-secondary small">ID: #<?= $row['id_alat']; ?></span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-secondary px-3" style="border-color: #fbcfe8; color: var(--text-primary);" onclick='editAlat(<?= json_encode($row); ?>)'>
                                    Edit
                                </button>
                                <a href="data_alat.php?hapus=<?= $row['id_alat']; ?>" class="btn btn-outline-danger px-3" onclick="return confirm('Yakin ingin menghapus alat ini?')">
                                    Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center text-secondary py-5">
                    <i class="bi bi-inbox fs-1 d-block mb-2 text-pink"></i>
                    Belum ada data barang / alat inventaris yang tersimpan.
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Form Tambah / Edit Alat -->
    <div class="modal fade" id="modalAlat" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4" style="background-color: #ffffff;">
                <form action="data_alat.php" method="POST">
                    <div class="modal-header border-bottom px-4 py-3" style="border-color: #fce7f3 !important;">
                        <h5 class="modal-title fw-bold" style="color: var(--text-primary);" id="modalTitle">Tambah Data Alat</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" name="id_alat" id="id_alat">
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Kategori Alat</label>
                            <select name="id_kategori" id="id_kategori" class="form-select" required>
                                <option value="" disabled selected>-- Pilih Kategori --</option>
                                <?php mysqli_data_seek($q_kategori, 0); while($kat = mysqli_fetch_assoc($q_kategori)): ?>
                                    <option value="<?= $kat['id_kategori']; ?>"><?= htmlspecialchars($kat['nama_kategori']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-secondary">Kode Alat</label>
                                <input type="text" name="kode_alat" id="kode_alat" class="form-control" placeholder="Contoh: ALT-001" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-secondary">Nomor Barcode (Bisa Dikosongkan)</label>
                                <input type="text" name="barcode" id="barcode" class="form-control" placeholder="Kosongkan = ikuti kode alat">
                                <div class="form-text" style="font-size: 0.7rem;">Jika kosong, otomatis sama dengan kode alat.</div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">Nama Alat</label>
                            <input type="text" name="nama_alat" id="nama_alat" class="form-control" placeholder="Masukkan nama alat" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-secondary">Jumlah Stok (Unit)</label>
                                <input type="number" name="stok" id="stok" class="form-control" min="0" placeholder="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small text-secondary">Kondisi Alat</label>
                                <select name="kondisi" id="kondisi" class="form-select" required>
                                    <option value="baik">Baik</option>
                                    <option value="rusak ringan">Rusak Ringan</option>
                                    <option value="rusak berat">Rusak Berat</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3" style="border-color: #fce7f3 !important;">
                        <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_alat" class="btn btn-primary px-4 fw-semibold">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Notifikasi Elegan -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1055;">
        <div id="liveToast" class="toast align-items-center border-0 shadow-lg" role="alert" aria-live="assertive" aria-atomic="true" style="background-color: #fdf2f8; color: var(--accent-rose); border: 1px solid #fbcfe8 !important;">
            <div class="d-flex">
                <div class="toast-body fw-bold py-3">
                    <i class="bi bi-heart-fill me-2"></i> <span id="toastMessage"><?= $_SESSION['notif'] ?? ''; ?></span>
                </div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <!-- GSAP, Lenis & JsBarcode Execution JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.min.js"></script>
    <script type="module">
        import { animate } from "https://cdn.jsdelivr.net/npm/motion@11.11.13/+esm";

        const lenis = new Lenis({ duration: 1.2, smooth: true });
        function raf(time) { lenis.raf(time); requestAnimationFrame(raf); }
        requestAnimationFrame(raf);

        gsap.from(".hero-header", { y: -15, opacity: 0, duration: 0.7, ease: "power2.out" });
        gsap.from(".item-wrapper", { y: 20, opacity: 0, duration: 0.6, stagger: 0.05, ease: "power2.out", delay: 0.1 });
    </script>

    <!-- Script Inisialisasi JsBarcode, Scanner & Toast -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Tampilkan Toast jika ada session notif
            <?php if (isset($_SESSION['notif'])): ?>
                var toastEl = document.getElementById('liveToast');
                var toast = new bootstrap.Toast(toastEl, { delay: 3500 });
                toast.show();
                <?php unset($_SESSION['notif']); ?>
            <?php endif; ?>

            // Render Barcode
            document.querySelectorAll(".barcode-render").forEach(function(element) {
                let code = element.getAttribute("data-barcode");
                if (code) {
                    try {
                        JsBarcode(element, code, {
                            format: "CODE128",
                            lineColor: "#4a2832",
                            width: 1.5,
                            height: 30,
                            displayValue: true,
                            fontSize: 11,
                            margin: 0
                        });
                    } catch (e) {
                        console.error("Gagal render barcode:", e);
                    }
                }
            });

            // Deteksi input otomatis secara real-time untuk scanner fisik & pencarian nama
            const scanInput = document.getElementById('scanInput');
            scanInput.focus();

            scanInput.addEventListener('input', function() {
                let keyword = this.value.trim().toLowerCase();
                let cards = document.querySelectorAll("#listBarang .item-wrapper");

                if (keyword.length === 0) {
                    cards.forEach(card => card.style.display = '');
                    return;
                }

                cards.forEach(card => {
                    let barcode = (card.getAttribute('data-barcode') || "").toLowerCase();
                    let kode = (card.getAttribute('data-kode') || "").toLowerCase();
                    let nama = (card.getAttribute('data-nama') || "").toLowerCase();

                    if (barcode.includes(keyword) || kode.includes(keyword) || nama.includes(keyword)) {
                        card.style.display = '';
                        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        let cardBox = card.querySelector('.item-card');
                        cardBox.classList.add('highlight-card');
                        setTimeout(() => {
                            cardBox.classList.remove('highlight-card');
                        }, 2500);
                    } else {
                        card.style.display = 'none';
                    }
                });
            });

            scanInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                }
            });
        });

        function resetForm() {
            document.getElementById('modalTitle').innerText = "Tambah Data Alat";
            document.getElementById('id_alat').value = "";
            document.getElementById('id_kategori').value = "";
            document.getElementById('kode_alat').value = "";
            document.getElementById('barcode').value = "";
            document.getElementById('nama_alat').value = "";
            document.getElementById('stok').value = "";
            document.getElementById('kondisi').value = "baik";
        }

        function editAlat(data) {
            document.getElementById('modalTitle').innerText = "Ubah Data Alat";
            document.getElementById('id_alat').value = data.id_alat;
            document.getElementById('id_kategori').value = data.id_kategori;
            document.getElementById('kode_alat').value = data.kode_alat;
            document.getElementById('barcode').value = data.barcode;
            document.getElementById('nama_alat').value = data.nama_alat;
            document.getElementById('stok').value = data.stok;
            document.getElementById('kondisi').value = data.kondisi;

            var myModal = new bootstrap.Modal(document.getElementById('modalAlat'));
            myModal.show();
        }
    </script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>