<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Basha 2.0 — New Student Sign Up</title>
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
        .card {
            background: #fff;
            width: 100%;
            max-width: 420px;
            padding: 32px 28px;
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
        h1 { text-align: center; font-size: 22px; font-weight: 800; margin-bottom: 4px; }
        .subtitle { text-align: center; font-size: 13px; color: #64748b; margin-bottom: 20px; }
        .alert-error {
            background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca;
            padding: 10px; border-radius: 10px; font-size: 13px; font-weight: 600;
            margin-bottom: 14px; text-align: center;
        }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 5px; color: #1e293b; }
        input, select {
            width: 100%; padding: 10px 12px; border: 1.5px solid #cbd5e1;
            border-radius: 10px; font-size: 14px; outline: none; background: #fff;
        }
        input:focus, select:focus { border-color: #0284c7; }
        .btn-primary {
            width: 100%; padding: 12px; background: #0b7bb5; color: #fff;
            border: none; border-radius: 10px; font-size: 15px; font-weight: 700;
            cursor: pointer; margin-top: 6px;
        }
        .btn-primary:hover { background: #075985; }
        .back-link {
            display: block; text-align: center; margin-top: 16px;
            font-size: 13px; color: #0284c7; text-decoration: none; font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo-wrap">
            <img src="assets/basha-logo.png" alt="Basha 2.0">
        </div>
        <h1>New Student Sign Up</h1>
        <p class="subtitle">Create your account to view occupancy &amp; request a room</p>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'exists'): ?>
            <div class="alert-error">An account with this email already exists.</div>
        <?php elseif (isset($_GET['error']) && $_GET['error'] === 'empty'): ?>
            <div class="alert-error">Please fill in all required fields.</div>
        <?php endif; ?>

        <form action="index.php?action=signup" method="POST">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g., Ayesha Rahman">
            </div>
            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">-- Select Gender --</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" required placeholder="e.g., student@basha.com">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="4" placeholder="Create a password">
            </div>
            <button type="submit" class="btn-primary">Create Student Account &rarr;</button>
        </form>

        <a href="index.php?action=login" class="back-link">&larr; Already have an account? Log In</a>
    </div>
</body>
</html>