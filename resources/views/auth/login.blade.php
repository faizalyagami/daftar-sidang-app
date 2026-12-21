<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIPASKA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #a5b4fc;
            --accent: #8b5cf6;
            --bg-1: #0f172a;
            --bg-2: #1e1b4b;
            --text-muted: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, var(--bg-1) 0%, var(--bg-2) 50%, #312e81 100%);
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* ==========================================
           ANIMATED BACKGROUND
        ========================================== */
        .bg-animation {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.5;
            animation: float 22s infinite ease-in-out;
        }

        .orb-1 {
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, #6366f1 0%, transparent 70%);
            top: -180px;
            left: -180px;
            animation-delay: 0s;
        }

        .orb-2 {
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, #8b5cf6 0%, transparent 70%);
            bottom: -250px;
            right: -200px;
            animation-delay: 7s;
        }

        .orb-3 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, #ec4899 0%, transparent 70%);
            top: 40%;
            left: 55%;
            animation-delay: 14s;
            opacity: 0.35;
        }

        @keyframes float {

            0%,
            100% {
                transform: translate(0, 0) scale(1);
            }

            33% {
                transform: translate(40px, -50px) scale(1.1);
            }

            66% {
                transform: translate(-30px, 30px) scale(0.95);
            }
        }

        /* Grid pattern overlay */
        .bg-grid {
            position: fixed;
            inset: 0;
            z-index: 0;
            background-image:
                linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
            mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 30%, transparent 80%);
        }

        /* ==========================================
           LAYOUT
        ========================================== */
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 1;
            padding: 24px;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 28px;
            box-shadow:
                0 0 0 1px rgba(255, 255, 255, 0.1),
                0 25px 50px -12px rgba(0, 0, 0, 0.5),
                0 0 80px -20px rgba(99, 102, 241, 0.4);
            overflow: hidden;
            animation: cardIn 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes cardIn {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.96);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* ==========================================
           HEADER
        ========================================== */
        .login-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            padding: 36px 36px 32px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -30%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.2) 0%, transparent 70%);
            border-radius: 50%;
        }

        .login-header::after {
            content: '';
            position: absolute;
            bottom: -60%;
            left: -20%;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.12) 0%, transparent 70%);
            border-radius: 50%;
        }

        .logo-badge {
            position: relative;
            z-index: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 68px;
            height: 68px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 20px;
            margin-bottom: 18px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .logo-badge i {
            font-size: 34px;
            color: #fff;
        }

        .login-header h1 {
            position: relative;
            z-index: 1;
            font-size: 24px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }

        .login-header p {
            position: relative;
            z-index: 1;
            font-size: 13px;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.85);
            margin: 0;
        }

        /* ==========================================
           BODY
        ========================================== */
        .login-body {
            padding: 32px 36px 28px;
        }

        .welcome-text {
            margin-bottom: 24px;
        }

        .welcome-text h2 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 4px;
        }

        .welcome-text p {
            font-size: 13px;
            color: var(--text-muted);
            margin: 0;
        }

        /* Alert */
        .alert-error {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: 14px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 500;
            animation: shake 0.4s ease;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        .alert-error i {
            font-size: 16px;
            flex-shrink: 0;
        }

        /* Form Fields */
        .form-field {
            margin-bottom: 18px;
        }

        .form-field label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            transition: all 0.2s ease;
        }

        .input-wrap:focus-within {
            background: #fff;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.12);
        }

        .input-wrap>i {
            position: absolute;
            left: 16px;
            font-size: 17px;
            color: #94a3b8;
            transition: color 0.2s ease;
            pointer-events: none;
        }

        .input-wrap:focus-within>i {
            color: var(--primary);
        }

        .input-wrap input {
            width: 100%;
            height: 50px;
            padding: 0 46px 0 46px;
            background: transparent;
            border: none;
            outline: none;
            font-size: 14px;
            font-weight: 500;
            color: #1e293b;
            font-family: inherit;
        }

        .input-wrap input::placeholder {
            color: #94a3b8;
            font-weight: 400;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: transparent;
            border: none;
            border-radius: 8px;
            color: #94a3b8;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 16px;
        }

        .toggle-password:hover {
            background: #e2e8f0;
            color: #475569;
        }

        .hint {
            display: flex;
            align-items: center;
            gap: 5px;
            margin-top: 8px;
            font-size: 11.5px;
            color: #94a3b8;
        }

        .hint i {
            font-size: 12px;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            height: 50px;
            margin-top: 8px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-size: 15px;
            font-weight: 700;
            font-family: inherit;
            letter-spacing: 0.01em;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.25s ease;
            box-shadow: 0 10px 20px -8px rgba(99, 102, 241, 0.6);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 24px -8px rgba(99, 102, 241, 0.7);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit:disabled {
            opacity: 0.85;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .spinner {
            width: 18px;
            height: 18px;
            border: 2.5px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* ==========================================
           FOOTER
        ========================================== */
        .login-footer {
            padding: 18px 36px 24px;
            text-align: center;
            border-top: 1px solid #f1f5f9;
            background: #fafbfc;
        }

        .login-footer p {
            font-size: 11.5px;
            color: #94a3b8;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .login-footer p+p {
            margin-top: 4px;
        }

        .login-footer i {
            color: var(--primary);
        }

        /* ==========================================
           RESPONSIVE
        ========================================== */
        @media (max-width: 480px) {
            .login-header {
                padding: 28px 24px 24px;
            }

            .login-body {
                padding: 26px 24px 22px;
            }

            .login-footer {
                padding: 16px 24px 20px;
            }

            .logo-badge {
                width: 60px;
                height: 60px;
            }

            .logo-badge i {
                font-size: 28px;
            }

            .login-header h1 {
                font-size: 21px;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    <!-- Animated Background -->
    <div class="bg-animation">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>
    <div class="bg-grid"></div>

    <!-- Login Card -->
    <div class="login-wrapper">
        <div class="login-card">

            <!-- Header -->
            <div class="login-header">
                <div class="logo-badge">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <h1>SIPASKA</h1>
                <p>Sistem Pendaftaran Sidang Skripsi</p>
            </div>

            <!-- Body -->
            <div class="login-body">
                <div class="welcome-text">
                    <h2>Selamat Datang 👋</h2>
                    <p>Silakan masuk untuk melanjutkan</p>
                </div>

                @if ($errors->any())
                    <div class="alert-error">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="form-field">
                        <label for="username">Username / NPM</label>
                        <div class="input-wrap">
                            <i class="bi bi-person"></i>
                            <input type="text" id="username" name="username" value="{{ old('username') }}"
                                placeholder="Masukkan NPM atau username" autocomplete="username" autofocus required>
                        </div>
                        <div class="hint">
                            <i class="bi bi-info-circle"></i>
                            <span>Gunakan NPM untuk login sebagai mahasiswa</span>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <i class="bi bi-lock"></i>
                            <input type="password" id="password" name="password" placeholder="Masukkan password"
                                autocomplete="current-password" required>
                            <button type="button" class="toggle-password" id="togglePassword"
                                aria-label="Tampilkan password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="bi bi-box-arrow-in-right"></i>
                        <span>Masuk</span>
                    </button>
                </form>
            </div>

            <!-- Footer -->
            <div class="login-footer">
                <p>
                    <i class="bi bi-shield-check"></i>
                    Sistem Informasi Pendaftaran Sidang Skripsi
                </p>
                <p>Fakultas Psikologi — Universitas Islam Bandung</p>
            </div>
        </div>
    </div>

    <script>
        (function() {
            'use strict';

            const form = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('togglePassword');

            // Loading state saat submit
            if (form) {
                form.addEventListener('submit', function() {
                    if (submitBtn.disabled) return;
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner"></span><span>Memproses...</span>';
                });
            }

            // Toggle tampilkan/sembunyikan password
            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';

                    const icon = this.querySelector('i');
                    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';

                    this.setAttribute(
                        'aria-label',
                        isPassword ? 'Sembunyikan password' : 'Tampilkan password'
                    );

                    passwordInput.focus();
                });
            }

            // Fokus otomatis ke field pertama jika username kosong
            const usernameInput = document.getElementById('username');
            if (usernameInput && !usernameInput.value) {
                usernameInput.focus();
            }
        })();
    </script>
</body>

</html>
