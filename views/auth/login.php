<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Basha 2.0 — Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f0f7fc;
            padding: 20px;
            color: #0f172a;
        }
        .login-card {
            background: #ffffff;
            width: 100%;
            max-width: 400px;
            padding: 36px 30px;
            border-radius: 20px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        }
        .logo-wrap {
            text-align: center;
            margin-bottom: 10px;
            overflow: hidden;
        }
        .logo-wrap img {
            width: 100%;
            max-width: 220px;
            height: auto;
            display: inline-block;
            transform: scale(1.2);
            margin: -14px 0;
        }
        .logo-fallback { font-size: 24px; font-weight: 800; color: #0284c7; letter-spacing: 0.5px; }
        h1 { text-align: center; font-size: 26px; font-weight: 800; color: #0f172a; margin-bottom: 6px; }
        .subtitle { text-align: center; font-size: 14px; color: #64748b; margin-bottom: 24px; }
        .alert {
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 16px;
            text-align: center;
        }
        .alert-error { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .input-wrap { position: relative; }
        .input-wrap i.left-icon {
            position: absolute; left: 13px; top: 50%; transform: translateY(-50%);
            color: #94a3b8; font-size: 14px;
        }
        .input-wrap input {
            width: 100%;
            padding: 11px 40px 11px 38px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 14px;
            color: #0f172a;
            outline: none;
            transition: border-color 0.2s;
        }
        .input-wrap input:focus { border-color: #0284c7; }
        .toggle-pw {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 14px;
        }
        .remember-row {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; color: #475569; margin-bottom: 20px;
        }
        .remember-row input { width: 15px; height: 15px; accent-color: #0284c7; cursor: pointer; }
        .btn-primary {
            width: 100%;
            padding: 12px;
            background: #0b7bb5;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-primary:hover { background: #075985; }
        .divider { height: 1px; background: #e2e8f0; margin: 22px 0; }
        .signup-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            background: #f8fafc;
            color: #0f172a;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: border-color 0.2s, background 0.2s;
        }
        .signup-link:hover { border-color: #0284c7; background: #f0f9ff; }
        .signup-link .left { display: flex; align-items: center; gap: 9px; }
        .signup-link .left i { color: #0284c7; font-size: 16px; }
        .signup-link .arrow { color: #64748b; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="logo-wrap">
            <img src="assets/basha-logo.png" alt="Basha 2.0" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
            <div class="logo-fallback" style="display:none;">BASHA 2.0</div>
        </div>

        <h1>Welcome back!</h1>
        <p class="subtitle">Log in to your smart hostel portal</p>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'invalid'): ?>
            <div class="alert alert-error">Invalid username/email or password.</div>
        <?php endif; ?>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'registered'): ?>
            <div class="alert alert-success">Account created! Please log in to continue.</div>
        <?php endif; ?>

        <form action="index.php?action=login" method="POST">
            <div class="form-group">
                <label for="username">Student ID / Email Address</label>
                <div class="input-wrap">
                    <i class="fa-regular fa-user left-icon"></i>
                    <input type="text" id="username" name="username" required placeholder="e.g., student@basha.com">
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="fa-solid fa-lock left-icon"></i>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                    <button type="button" class="toggle-pw" onclick="togglePassword()" aria-label="Show password">
                        <i class="fa-regular fa-eye" id="pw-icon"></i>
                    </button>
                </div>
            </div>

            <label class="remember-row">
                <input type="checkbox" name="remember" value="1">
                <span>Remember me on this device</span>
            </label>

            <button type="submit" class="btn-primary">Log In to Portal &rarr;</button>
        </form>

        <div class="divider"></div>

        <a href="index.php?action=signup" class="signup-link">
            <span class="left">
                <i class="fa-solid fa-user-graduate"></i>
                <span>New to Basha? Sign up as a New Student</span>
            </span>
            <i class="fa-solid fa-chevron-right arrow"></i>
        </a>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('pw-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>