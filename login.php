<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Peminjaman Alat RPL</title>
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Lenis CSS untuk Smooth Scrolling -->
    <link rel="stylesheet" href="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.css">
    
    <style>
        :root {
            --bg-dark: #0b0f19;
            --card-bg: rgba(17, 24, 39, 0.7);
            --border-color: rgba(255, 255, 255, 0.08);
            --primary-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            color: #f3f4f6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            margin: 0;
        }

        /* Background Glow Effects */
        .bg-glow {
            position: absolute;
            width: 400px;
            height: 400px;
            background: linear-gradient(180deg, rgba(99, 102, 241, 0.15) 0%, rgba(168, 85, 247, 0.05) 100%);
            filter: blur(80px);
            border-radius: 50%;
            z-index: -1;
        }

        .login-card {
            border: 1px solid var(--border-color);
            border-radius: 1.5rem;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            background: var(--card-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            opacity: 0; /* Untuk animasi GSAP awal */
            transform: translateY(30px);
        }

        .form-control, .form-select {
            background-color: rgba(31, 41, 55, 0.6) !important;
            border: 1px solid var(--border-color) !important;
            color: #fff !important;
            border-radius: 0.75rem;
        }

        .form-control:focus, .form-select:focus {
            background-color: rgba(31, 41, 55, 0.9) !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
            border-color: #6366f1 !important;
        }

        .form-control::placeholder {
            color: #6b7280;
        }

        .input-group-text {
            background-color: rgba(31, 41, 55, 0.8) !important;
            border: 1px solid var(--border-color) !important;
            color: #9ca3af !important;
            border-top-left-radius: 0.75rem;
            border-bottom-left-radius: 0.75rem;
        }

        .btn-primary-custom {
            background: var(--primary-gradient);
            border: none;
            border-radius: 0.75rem;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            opacity: 0.9;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(99, 102, 241, 0.4);
        }

        .icon-box {
            background: var(--primary-gradient);
            width: 70px;
            height: 70px;
            border-radius: 1.25rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
            box-shadow: 0 10px 25px -5px rgba(99, 102, 241, 0.5);
        }
    </style>
</head>
<body>

    <!-- Efek Cahaya Latar Belakang -->
    <div class="bg-glow" style="top: 10%; left: 20%;"></div>
    <div class="bg-glow" style="bottom: 10%; right: 20%;"></div>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card login-card p-4 p-sm-5">
                    
                    <!-- Header / Logo Title -->
                    <div class="text-center mb-4">
                        <div class="icon-box mb-3">
                            <i class="bi bi-cpu-fill"></i>
                        </div>
                        <h3 class="fw-bold text-white mb-1">Portal Peminjaman</h3>
                        <p class=" text-white small">Sistem Inventaris Alat & Barang RPL</p>
                    </div>

                    <!-- Form Login -->
                    <form action="proses_login.php" method="POST">
                        
                        <!-- Pilihan Role -->
                        <div class="mb-3">
                            <label for="role" class="form-label fw-semibold text-light small">
                                <i class="bi bi-person-badge me-1 text-indigo"></i> Hak Akses (Role)
                            </label>
                            <select class="form-select py-2.5" id="role" name="role" required>
                                <option value="" selected disabled class="text-muted">-- Pilih Level Akses --</option>
                                <option value="admin">Administrator</option>
                                <option value="petugas">Petugas Lab</option>
                                <option value="peminjam">Siswa / Peminjam</option>
                            </select>
                        </div>

                        <!-- Username -->
                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold text-light small">
                                <i class="bi bi-person me-1"></i> Username
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-at"></i></span>
                                <input type="text" class="form-control py-2.5" id="username" name="username" placeholder="Masukkan username Anda" required autofocus>
                            </div>
                        </div>
                        
                        <!-- Password -->
                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold text-light small">
                                <i class="bi bi-lock me-1"></i> Password
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control py-2.5" id="password" name="password" placeholder="Masukkan password" required>
                            </div>
                        </div>
                        
                        <!-- Tombol Submit -->
                        <div class="d-grid">
                            <button type="submit" name="login" class="btn btn-primary-custom py-3 shadow-sm">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Masuk ke Sistem
                            </button>
                        </div>
                    </form>

                    <!-- Footer Note -->
                    <div class="text-center mt-4 pt-3 border-top border-secondary opacity-75">
                        <span class="text-light" style="font-size: 0.75rem;">Rekayasa Perangkat Lunak © 2026</span>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- GSAP & Lenis JS CDN untuk Animasi dan Smooth Scrolling -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://unpkg.com/@studio-freight/lenis@1.0.34/dist/lenis.min.js"></script>
    
    <script>
        // 1. Inisialisasi Lenis untuk Smooth Scroll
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

        // 2. Animasi Masuk Menggunakan GSAP
        window.addEventListener('DOMContentLoaded', () => {
            gsap.to(".login-card", {
                duration: 1.2,
                opacity: 1,
                y: 0,
                ease: "power4.out",
                delay: 0.2
            });

            // Efek interaktif tambahan pada card saat kursor mendekat (Motion/GSAP subtle hover)
            const card = document.querySelector('.login-card');
            document.addEventListener('mousemove', (e) => {
                const xAxis = (window.innerWidth / 2 - e.pageX) / 50;
                const yAxis = (window.innerHeight / 2 - e.pageY) / 50;
                gsap.to(card, {
                    rotationY: xAxis,
                    rotationX: yAxis,
                    ease: "power2.out",
                    duration: 0.5
                });
            });
        });
    </script>
    <!-- Bootstrap 5 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>