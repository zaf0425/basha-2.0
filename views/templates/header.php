<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Basha 2.0</title>
    <!-- Font Awesome for crisp blue dashboard icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            min-height: 100vh;
            background-color: #dceef8;
            color: #111827;
            display: flex;
            flex-direction: column;
        }
        /* Minimal Top Bar */
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 40px;
            background: #ffffff;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .top-bar .brand {
            font-size: 19px;
            font-weight: 700;
            color: #0284c7;
            text-decoration: none;
        }
        .top-bar nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
        }
        .top-bar nav a {
            margin-left: 18px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            color: #374151;
            transition: color 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .top-bar nav a:hover {
            color: #0284c7;
        }
        .top-bar nav a.logout {
            color: #dc2626;
        }
        .notif-badge {
            background: #0284c7;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 999px;
            line-height: 1.2;
        }

        /* Main Container */
        .container {
            width: 92%;
            max-width: 1140px;
            margin: 0 auto 40px auto;
            flex: 1;
        }

        /* 4-Card Bento Grid (Student & Authority) */
        .bento-4 {
            display: grid;
            grid-template-columns: 280px 1fr 310px;
            grid-template-rows: auto auto;
            gap: 22px;
        }
        .bento-4 .pos-1 { grid-column: 1 / 3; grid-row: 1 / 2; }
        .bento-4 .pos-2 { grid-column: 3 / 4; grid-row: 1 / 3; display: flex; flex-direction: column; justify-content: space-between; }
        .bento-4 .pos-3 { grid-column: 1 / 2; grid-row: 2 / 3; }
        .bento-4 .pos-4 { grid-column: 2 / 3; grid-row: 2 / 3; }

        /* 3-Card Bento Grid (Warden) */
        .bento-3 {
            display: grid;
            grid-template-columns: 1fr 320px;
            grid-template-rows: auto auto;
            gap: 22px;
        }
        .bento-3 .pos-1 { grid-column: 1 / 2; grid-row: 1 / 2; }
        .bento-3 .pos-2 { grid-column: 2 / 3; grid-row: 1 / 3; }
        .bento-3 .pos-3 { grid-column: 1 / 2; grid-row: 2 / 3; }

        /* 2-Card Bento Grid (Kitchen & Maintenance Staff) */
        .bento-2 {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 22px;
        }

        /* Card Styling */
        .bento-card {
            background: #ffffff;
            border-radius: 26px;
            padding: 28px 26px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        }
        .bento-card h2 {
            text-align: center;
            font-size: 22px;
            font-weight: 700;
            color: #000000;
            margin-bottom: 24px;
        }

        /* Icon Grids inside Cards */
        .icons-multi {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
            gap: 22px 12px;
            justify-items: center;
        }
        .icons-stack {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        /* Individual Clickable Icon Item */
        .menu-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            text-decoration: none;
            color: #111827;
            padding: 10px 8px;
            border-radius: 14px;
            width: 100%;
            max-width: 170px;
            margin: 0 auto;
            transition: transform 0.18s ease, background-color 0.18s ease;
        }
        .menu-item:hover {
            transform: translateY(-3px);
            background-color: #f0f9ff;
        }
        .menu-item i {
            font-size: 35px;
            color: #0b84c6;
            margin-bottom: 11px;
        }
        .menu-item span {
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.35;
        }

        /* Inner Pages White Wrapper */
        .content-box {
            background: #ffffff;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
        }

        @media (max-width: 920px) {
            .bento-4, .bento-3, .bento-2 {
                grid-template-columns: 1fr;
                grid-template-rows: auto;
            }
            .bento-4 .pos-1, .bento-4 .pos-2, .bento-4 .pos-3, .bento-4 .pos-4,
            .bento-3 .pos-1, .bento-3 .pos-2, .bento-3 .pos-3 {
                grid-column: auto;
                grid-row: auto;
            }
        }
    </style>
</head>
<body>
    <?php $notifCount = (int)($_SESSION['student_notif_count'] ?? 0); ?>
    <header class="top-bar">
        <a href="index.php?action=home" class="brand">Basha 2.0</a>
        <nav>
            <span style="font-size: 13px; color: #6b7280; margin-right: 12px;">
                Logged in as <strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></strong> 
                (<?php echo ucfirst($_SESSION['role'] ?? ''); ?>)
            </span>
            <a href="index.php?action=home">Home</a>
            <?php if (($_SESSION['role'] ?? '') === 'student'): ?>
                <a href="index.php?action=notifications">
                    Notifications
                    <?php if ($notifCount > 0): ?>
                        <span class="notif-badge"><?php echo $notifCount; ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <a href="index.php?action=logout" class="logout">Logout</a>
        </nav>
    </header>