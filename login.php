<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - Staff System รพ.บ้านนา</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --hr-primary: #e84a76;
            --hr-primary-dark: #d13562;
            --hr-primary-light: #ff7597;
            --hr-primary-soft: #fff0f4;
            --hr-primary-border: #ffd6e2;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(circle at 15% 20%, rgba(255, 182, 203, 0.45) 0%, transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(232, 74, 118, 0.16) 0%, transparent 45%),
                linear-gradient(135deg, #fff8fa 0%, #f7f2f5 100%);
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }

        .login-card {
            border: 1px solid rgba(255, 214, 226, 0.8);
            border-radius: 24px;
            background: rgba(255, 255, 255, 0.96);
            box-shadow: 0 20px 50px rgba(232, 74, 118, 0.12), 0 4px 12px rgba(15, 23, 42, 0.04);
            padding: 36px 32px 28px;
        }

        .logo-badge {
            width: 88px;
            height: 88px;
            margin: 0 auto 14px;
            background: var(--hr-primary-soft);
            border: 1px solid var(--hr-primary-border);
            border-radius: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 10px;
        }

        .logo-badge img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .login-title {
            color: var(--hr-primary);
            font-weight: 700;
            font-size: 1.55rem;
            letter-spacing: 0.02em;
            margin-bottom: 4px;
        }

        .login-subtitle {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 24px;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
        }

        .input-group-custom {
            display: flex;
            align-items: center;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            background: #ffffff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
            overflow: hidden;
        }

        .input-group-custom:focus-within {
            border-color: var(--hr-primary);
            box-shadow: 0 0 0 0.22rem rgba(232, 74, 118, 0.15);
        }

        .input-icon {
            padding: 0 14px;
            color: #94a3b8;
            font-size: 0.95rem;
        }

        .input-group-custom input {
            border: none;
            outline: none;
            box-shadow: none !important;
            padding: 12px 12px 12px 0;
            width: 100%;
            font-size: 0.95rem;
            background: transparent;
        }

        .toggle-pw {
            border: none;
            background: transparent;
            color: #94a3b8;
            padding: 0 14px;
            cursor: pointer;
        }

        .toggle-pw:hover {
            color: var(--hr-primary);
        }

        .btn-login {
            background: linear-gradient(135deg, var(--hr-primary) 0%, var(--hr-primary-light) 100%);
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 700;
            font-size: 1rem;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(232, 74, 118, 0.28);
            transition: all 0.2s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, var(--hr-primary-dark) 0%, var(--hr-primary) 100%);
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(232, 74, 118, 0.35);
            color: #ffffff;
        }

        .alert-timeout {
            background-color: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
            border-radius: 14px;
            font-size: 0.88rem;
        }

        .login-footer {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            color: #94a3b8;
            font-size: 0.78rem;
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <?php if (isset($_GET['error']) && $_GET['error'] == 'timeout'): ?>
        <div class="alert alert-timeout text-center mb-3 shadow-sm p-3">
            <i class="fa-solid fa-clock-rotate-left me-2"></i>
            <strong>เซสชันหมดอายุ:</strong> เนื่องจากไม่มีการใช้งานนานเกินไป กรุณาเข้าสู่ระบบใหม่อีกครั้ง
        </div>
    <?php endif; ?>

    <div class="login-card">
        <div class="text-center">
            <div class="logo-badge">
                <img src="img/logo.png" alt="Logo รพ.บ้านนา">
            </div>
            <h1 class="login-title">STAFF SYSTEM</h1>
            <p class="login-subtitle">ระบบบริหารจัดการบุคลากร โรงพยาบาลบ้านนา</p>
        </div>

        <form action="check_login.php" method="POST">
            <div class="mb-3">
                <label class="form-label">ชื่อผู้ใช้งาน (Username)</label>
                <div class="input-group-custom">
                    <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="username" placeholder="กรอกชื่อผู้ใช้งาน" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">รหัสผ่าน (Password)</label>
                <div class="input-group-custom">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password" id="passwordInput" placeholder="กรอกรหัสผ่าน" required>
                    <button type="button" class="toggle-pw" id="togglePwBtn" aria-label="แสดงรหัสผ่าน">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-login w-100 mb-3">
                <i class="fa-solid fa-right-to-bracket me-2"></i>เข้าสู่ระบบ
            </button>

            <div class="text-center">
                <small class="text-muted">
                    <i class="fa-solid fa-headset me-1" style="color: var(--hr-primary);"></i>
                    พบปัญหาการใช้งาน ติดต่องานเทคโนโลยีสารสนเทศ
                </small>
            </div>
        </form>

        <div class="login-footer">
            &copy; <?php echo date('Y'); ?> โรงพยาบาลบ้านนา &bull; งานเทคโนโลยีสารสนเทศ
        </div>
    </div>
</div>

<script>
    const togglePwBtn = document.getElementById('togglePwBtn');
    const passwordInput = document.getElementById('passwordInput');
    if (togglePwBtn && passwordInput) {
        togglePwBtn.addEventListener('click', function () {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            this.innerHTML = isPassword
                ? '<i class="fa-solid fa-eye-slash"></i>'
                : '<i class="fa-solid fa-eye"></i>';
        });
    }
</script>

</body>
</html>
