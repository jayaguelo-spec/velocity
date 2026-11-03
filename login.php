<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once 'config/db.php';

$max_attempts = 5;
$lockout_time = 3600; // 60 minutes (1 hour)

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$notice = $_SESSION['flash_success'] ?? '';
if ($notice) {
    unset($_SESSION['flash_success']);
}
$locked = false;
$lock_remaining = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare("SELECT *, CASE WHEN locked_until IS NOT NULL AND locked_until > NOW() THEN 1 ELSE 0 END AS is_locked, GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), locked_until)) AS remaining_seconds FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && (int)$user['is_locked'] === 1) {
            // Still inside the active lockout window
            $locked = true;
            $lock_remaining = (int)$user['remaining_seconds'];
            $error = 'Account locked. Try again in ' . max(1, (int)ceil($lock_remaining / 60)) . ' minute(s).';
            http_response_code(429);
        } elseif ($user && password_verify($password, $user['password'])) {
            $pdo->prepare("UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE email = ?")->execute([$email]);

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['user_email'] = $user['email'];

            header('Location: index.php');
            exit;
        } elseif ($user) {
            // Restart the counter when a previous lockout has already expired
            $failed = (int)$user['failed_attempts'];
            if (!empty($user['locked_until'])) {
                $failed = 0;
            }
            $new_attempts = $failed + 1;

            if ($new_attempts >= $max_attempts) {
                $pdo->prepare("UPDATE users SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE email = ?")
                    ->execute([$new_attempts, $lockout_time, $email]);
                $locked = true;
                $lock_remaining = $lockout_time;
                $error = 'Too many failed attempts. Account locked for 60 minutes.';
                http_response_code(429);
            } else {
                $pdo->prepare("UPDATE users SET failed_attempts = ?, locked_until = NULL WHERE email = ?")
                    ->execute([$new_attempts, $email]);
                $remaining = $max_attempts - $new_attempts;
                $error = "Invalid email or password. {$remaining} attempt(s) remaining.";
                http_response_code(401);
            }
        } else {
            $error = 'Invalid email or password.';
            http_response_code(401);
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - VelocityRides</title>
    <!-- Google Fonts: Outfit (Headings), Plus Jakarta Sans (UI), Caveat (Signature) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --brand-primary: #0084ff;
            --brand-accent: #00d2ff;
            --brand-cyan: #38bdf8;
            --glow-color: rgba(0, 160, 255, 0.45);
            --text-white: #ffffff;
            --text-muted: #94a3b8;
            --text-sub: #7fa4c6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        h1, h2, h3, h4, .brand-name, .hero-title, .card-title {
            font-family: 'Outfit', sans-serif;
        }

        html, body {
            min-height: 100vh;
            width: 100%;
            background-color: #060e1d;
            color: var(--text-white);
            overflow-x: hidden;
            position: relative;
        }

        /* ── Full Background with Cinematic Cyclists Photograph ── */
        .bg-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background-image:
                linear-gradient(90deg, rgba(3, 9, 18, 0.92) 0%, rgba(4, 12, 24, 0.74) 34%, rgba(4, 12, 24, 0.3) 60%, rgba(4, 12, 24, 0.55) 100%),
                linear-gradient(180deg, rgba(3, 9, 18, 0.5) 0%, rgba(4, 10, 20, 0) 28%, rgba(3, 9, 18, 0.6) 100%),
                url('images/cyclists_bg.jpg');
            background-size: cover, cover, cover;
            background-position: center center, center center, center center;
            background-repeat: no-repeat;
            transform: scale(1.02);
            transition: transform 10s ease;
        }

        .ambient-glow {
            position: fixed;
            top: 20%;
            right: 20%;
            width: 550px;
            height: 550px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 150, 255, 0.22) 0%, rgba(0, 210, 255, 0.05) 50%, transparent 70%);
            z-index: 1;
            pointer-events: none;
            filter: blur(50px);
            animation: pulseAmbient 8s ease-in-out infinite alternate;
        }

        @keyframes pulseAmbient {
            0% { transform: scale(1) translate(0, 0); opacity: 0.8; }
            100% { transform: scale(1.15) translate(20px, -20px); opacity: 1; }
        }

        /* ── Diagonal Corner Ribbon Accents (Top-Left & Bottom-Right) ── */
        .tech-shard-tl {
            position: fixed;
            top: 0;
            left: 0;
            width: 430px;
            height: 320px;
            pointer-events: none;
            z-index: 1;
            filter: drop-shadow(0 0 16px rgba(0, 175, 255, 0.5));
        }

        .tech-shard-br {
            position: fixed;
            bottom: 0;
            right: 0;
            width: 430px;
            height: 320px;
            pointer-events: none;
            z-index: 1;
            filter: drop-shadow(0 0 16px rgba(0, 175, 255, 0.5));
        }

        /* ── Main Layout ── */
        .page-container {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 28px 48px;
            width: 100%;
        }

        /* Brand Logo */
        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            text-decoration: none;
        }

        .logo-mark {
            width: 44px;
            height: 40px;
            flex-shrink: 0;
            filter: drop-shadow(0 0 14px rgba(0, 170, 255, 0.6));
            transition: transform 0.3s ease, filter 0.3s ease;
        }

        .brand-logo-wrap:hover .logo-mark {
            transform: scale(1.06) rotate(-2deg);
            filter: drop-shadow(0 0 20px rgba(90, 225, 255, 0.9));
        }

        .brand-name {
            font-size: 26px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.5px;
        }

        .brand-name span {
            color: var(--brand-accent);
        }

        /* ── Content Grid (Left Hero & Right Login Card) ── */
        .content-grid {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 64px;
            width: 100%;
            max-width: 1380px;
            margin: 0 auto;
        }

        /* ── Left Side: Hero Info ── */
        .hero-left {
            flex: 1;
            max-width: 580px;
            animation: fadeInLeft 0.85s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-24px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .hero-title {
            font-size: clamp(42px, 4.4vw, 64px);
            font-weight: 800;
            line-height: 1.05;
            color: #ffffff;
            margin-bottom: 14px;
            letter-spacing: -1.5px;
        }

        .hero-title .accent-text {
            display: block;
            background: linear-gradient(135deg, #00d2ff 0%, #38bdf8 50%, #60a5fa 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 25px rgba(0, 210, 255, 0.4));
        }

        .hero-description {
            font-size: 16px;
            line-height: 1.6;
            color: var(--text-sub);
            margin-bottom: 26px;
            font-weight: 400;
            max-width: 470px;
        }

        /* Feature Highlights */
        .features-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
            margin-bottom: 24px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 16px;
            cursor: default;
            transition: transform 0.25s ease;
        }

        .feature-item:hover {
            transform: translateX(6px);
        }

        .feature-icon-circle {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: rgba(8, 26, 52, 0.7);
            border: 1.5px solid rgba(0, 190, 255, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brand-accent);
            font-size: 18px;
            box-shadow: 0 0 18px rgba(0, 170, 255, 0.3), inset 0 0 12px rgba(0, 190, 255, 0.12);
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .feature-item:hover .feature-icon-circle {
            background: rgba(0, 140, 255, 0.22);
            border-color: #00e5ff;
            color: #ffffff;
            box-shadow: 0 0 25px rgba(0, 229, 255, 0.6), inset 0 0 14px rgba(0, 229, 255, 0.25);
            transform: scale(1.08);
        }

        .feature-text h4 {
            font-size: 16px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 2px;
            letter-spacing: -0.2px;
        }

        .feature-text p {
            font-size: 13.5px;
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* Signature Slogan */
        .hero-signature {
            position: relative;
            font-family: 'Caveat', cursive;
            font-size: 42px;
            font-weight: 700;
            color: #22d3ee;
            line-height: 1;
            text-shadow: 0 0 22px rgba(0, 210, 255, 0.6);
            transform: rotate(-3deg);
            display: inline-block;
            user-select: none;
            letter-spacing: 0.5px;
        }

        .signature-underline {
            display: block;
            width: 100%;
            height: 20px;
            margin-top: -2px;
            opacity: 0.9;
        }

        /* ── Right Side: Glassmorphism Login Card ── */
        .login-card-wrapper {
            flex-shrink: 0;
            width: 100%;
            max-width: 520px;
            animation: fadeInRight 0.85s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInRight {
            from { opacity: 0; transform: translateX(24px) scale(0.97); }
            to { opacity: 1; transform: translateX(0) scale(1); }
        }

        .glass-card {
            background: linear-gradient(160deg, rgba(10, 27, 48, 0.9) 0%, rgba(6, 18, 34, 0.93) 100%);
            backdrop-filter: blur(26px) saturate(160%);
            -webkit-backdrop-filter: blur(26px) saturate(160%);
            border-radius: 22px;
            border: 1.5px solid rgba(60, 180, 245, 0.55);
            box-shadow:
                0 0 55px rgba(0, 140, 255, 0.32),
                0 34px 70px rgba(0, 0, 0, 0.6),
                inset 0 1px 1px rgba(255, 255, 255, 0.22),
                inset 0 0 40px rgba(0, 160, 255, 0.08);
            padding: 34px 34px 28px;
            position: relative;
            overflow: hidden;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 10%;
            right: 10%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.55), transparent);
        }

        .card-brand {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 16px;
        }

        .card-brand .logo-mark {
            width: 38px;
            height: 34px;
        }

        .card-brand .brand-name {
            font-size: 23px;
        }

        .card-title {
            font-size: 30px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 4px;
            letter-spacing: -0.6px;
        }

        .card-subtitle {
            font-size: 14.5px;
            color: var(--text-sub);
            margin-bottom: 18px;
            line-height: 1.45;
        }

        /* Alerts */
        .alert-box {
            font-size: 13px;
            padding: 10px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            line-height: 1.4;
            backdrop-filter: blur(10px);
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(16, 185, 129, 0.4);
            color: #6ee7b7;
        }

        /* Lockout Banner */
        .lock-countdown-banner {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 11px 14px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 600;
            background: rgba(239, 68, 68, 0.18);
            border: 1.5px solid rgba(239, 68, 68, 0.55);
            color: #fca5a5;
            box-shadow: 0 0 18px rgba(239, 68, 68, 0.35);
            backdrop-filter: blur(10px);
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .lock-countdown-banner i {
            color: #f87171;
            font-size: 14px;
        }

        .lock-countdown-banner .countdown-num {
            color: #ffffff;
            font-weight: 800;
            background: rgba(239, 68, 68, 0.35);
            padding: 2px 7px;
            border-radius: 6px;
            margin-left: 2px;
            font-variant-numeric: tabular-nums;
        }

        /* ── Form Controls ── */
        .form-group {
            margin-bottom: 15px;
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
            background: rgba(6, 19, 36, 0.55);
            border: 1.5px solid rgba(110, 160, 200, 0.35);
            border-radius: 12px;
            padding: 0 17px;
            height: 58px;
            transition: all 0.25s ease;
        }

        .input-box:focus-within {
            border-color: var(--brand-accent);
            background: rgba(8, 26, 48, 0.8);
            box-shadow: 0 0 18px rgba(0, 210, 255, 0.32);
        }

        .input-box .input-icon-left {
            color: #7f9ab8;
            font-size: 15px;
            width: 20px;
            margin-right: 13px;
            flex-shrink: 0;
            text-align: center;
            transition: color 0.2s;
        }

        .input-box:focus-within .input-icon-left {
            color: var(--brand-accent);
        }

        .input-box input {
            flex: 1;
            background: transparent !important;
            border: none;
            outline: none;
            color: #ffffff;
            font-size: 14.5px;
            font-family: inherit;
        }

        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-text-fill-color: #ffffff !important;
            -webkit-box-shadow: 0 0 0px 1000px transparent inset !important;
            box-shadow: 0 0 0px 1000px transparent inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }

        .input-box input::placeholder {
            color: #8ea8c2;
        }

        .eye-toggle-btn {
            background: transparent;
            border: none;
            color: #8ea8c2;
            cursor: pointer;
            padding: 4px;
            font-size: 15px;
            display: flex;
            align-items: center;
            transition: color 0.2s;
        }

        .eye-toggle-btn:hover {
            color: var(--brand-accent);
        }

        /* ── Options Row ── */
        .form-options-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .remember-wrap {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #dbe6f2;
            cursor: pointer;
            user-select: none;
        }

        .remember-wrap input[type="checkbox"] {
            width: 17px;
            height: 17px;
            accent-color: var(--brand-accent);
            cursor: pointer;
            border-radius: 4px;
        }

        .forgot-link {
            color: var(--brand-accent);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }

        .forgot-link:hover {
            color: #38bdf8;
            text-decoration: underline;
        }

        /* ── Sign In Button ── */
        .btn-signin {
            width: 100%;
            height: 54px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(90deg, #1b8cff 0%, #3fd6ff 100%);
            color: #ffffff;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 8px 26px rgba(0, 160, 255, 0.4);
            transition: all 0.25s ease;
            position: relative;
            overflow: hidden;
            font-family: 'Outfit', sans-serif;
            letter-spacing: 0.2px;
        }

        .btn-signin::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.25), transparent);
            transition: left 0.5s ease;
        }

        .btn-signin:hover::before {
            left: 100%;
        }

        .btn-signin:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 28px rgba(0, 210, 255, 0.65);
        }

        .btn-signin:active {
            transform: translateY(1px);
        }

        .btn-signin:disabled {
            opacity: 0.55;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        /* ── Divider ── */
        .or-divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
            color: #7f93a8;
            font-size: 13px;
        }

        .or-divider::before,
        .or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.14);
        }

        .or-divider span {
            padding: 0 10px;
        }

        /* Continue with Google */
        .btn-google {
            width: 100%;
            height: 50px;
            background: rgba(9, 24, 44, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.16);
            border-radius: 10px;
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.25s ease;
            text-decoration: none;
        }

        .btn-google:hover {
            background: rgba(20, 38, 75, 0.85);
            border-color: rgba(0, 180, 255, 0.45);
            box-shadow: 0 0 18px rgba(0, 160, 255, 0.25);
            transform: translateY(-1px);
        }

        .btn-google svg, button.btn-google svg {
            width: 18px !important;
            height: 18px !important;
            min-width: 18px !important;
            min-height: 18px !important;
            max-width: 18px !important;
            max-height: 18px !important;
            flex-shrink: 0;
            display: inline-block;
            vertical-align: middle;
        }

        /* ── Card Footer ── */
        .card-footer {
            text-align: center;
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 18px;
        }

        .card-footer a {
            color: var(--brand-accent);
            text-decoration: none;
            font-weight: 600;
            margin-left: 4px;
            transition: color 0.2s;
        }

        .card-footer a:hover {
            color: #38bdf8;
            text-decoration: underline;
        }

        /* ── Responsive ── */
        @media (max-width: 1024px) {
            .content-grid {
                flex-direction: column;
                align-items: center;
                gap: 44px;
            }
            .hero-left {
                max-width: 560px;
                text-align: center;
            }
            .hero-description {
                margin: 0 auto 32px auto;
            }
            .features-list {
                align-items: center;
            }
            .feature-item {
                text-align: left;
                width: 100%;
                max-width: 400px;
            }
            .login-card-wrapper {
                max-width: 520px;
            }
        }

        @media (max-width: 520px) {
            .page-container {
                padding: 24px 16px;
            }
            .glass-card {
                padding: 24px 20px;
                border-radius: 20px;
            }
            .hero-title {
                font-size: 36px;
            }
            .hero-description {
                font-size: 15px;
            }
            .brand-name {
                font-size: 23px;
            }
            .input-box {
                height: 52px;
            }
            .hero-signature {
                font-size: 34px;
            }
        }
    </style>
</head>
<body>

    <!-- Cinematic Background Image -->
    <div class="bg-wrapper"></div>
    <div class="ambient-glow"></div>

    <!-- Diagonal Corner Ribbon Accents -->
    <svg class="tech-shard-tl" viewBox="0 0 430 320" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMinYMin meet">
        <defs>
            <linearGradient id="ribbonTl" x1="0" y1="320" x2="330" y2="0" gradientUnits="userSpaceOnUse">
                <stop stop-color="#0a6bff" stop-opacity="0"/>
                <stop offset="0.5" stop-color="#18a6ff" stop-opacity="0.9"/>
                <stop offset="1" stop-color="#9beeff" stop-opacity="1"/>
            </linearGradient>
        </defs>
        <path d="M-40 214L214 -40" stroke="url(#ribbonTl)" stroke-width="24" stroke-linecap="round"/>
        <path d="M-40 278L278 -40" stroke="url(#ribbonTl)" stroke-width="13" stroke-linecap="round" opacity="0.85"/>
        <path d="M-40 328L328 -40" stroke="url(#ribbonTl)" stroke-width="6" stroke-linecap="round" opacity="0.6"/>
    </svg>

    <svg class="tech-shard-br" viewBox="0 0 430 320" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMaxYMax meet">
        <defs>
            <linearGradient id="ribbonBr" x1="430" y1="0" x2="100" y2="320" gradientUnits="userSpaceOnUse">
                <stop stop-color="#0a6bff" stop-opacity="0"/>
                <stop offset="0.5" stop-color="#18a6ff" stop-opacity="0.9"/>
                <stop offset="1" stop-color="#9beeff" stop-opacity="1"/>
            </linearGradient>
        </defs>
        <g transform="rotate(180 215 160)">
            <path d="M-40 214L214 -40" stroke="url(#ribbonBr)" stroke-width="24" stroke-linecap="round"/>
            <path d="M-40 278L278 -40" stroke="url(#ribbonBr)" stroke-width="13" stroke-linecap="round" opacity="0.85"/>
            <path d="M-40 328L328 -40" stroke="url(#ribbonBr)" stroke-width="6" stroke-linecap="round" opacity="0.6"/>
        </g>
    </svg>

    <div class="page-container">

        <main class="content-grid">

            <!-- Left Side: Hero Text & Features -->
            <section class="hero-left">
                <a href="index.php" class="brand-logo-wrap">
                    <svg class="logo-mark" viewBox="0 0 46 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="heroMarkGrad" x1="4" y1="2" x2="42" y2="38" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#a5efff"/>
                                <stop offset="0.45" stop-color="#2ec9ff"/>
                                <stop offset="1" stop-color="#0b74ff"/>
                            </linearGradient>
                        </defs>
                        <path d="M5 6L18.5 33L41 5" stroke="url(#heroMarkGrad)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <div class="brand-name">Velocity<span>Rides</span></div>
                </a>

                <h1 class="hero-title">
                    More Rides.
                    <span class="accent-text">Bigger Dreams.</span>
                </h1>
                <p class="hero-description">
                    Join a community of cyclists, track your progress, and explore new routes together.
                </p>

                <div class="features-list">
                    <div class="feature-item">
                        <div class="feature-icon-circle">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Connect with Riders</h4>
                            <p>Find and ride with people near you.</p>
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon-circle">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Discover New Routes</h4>
                            <p>Explore the best trails and roads.</p>
                        </div>
                    </div>

                    <div class="feature-item">
                        <div class="feature-icon-circle">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Track Your Progress</h4>
                            <p>Set goals and achieve more every ride.</p>
                        </div>
                    </div>
                </div>

                <div class="hero-signature">
                    Ride Together.<br>
                    Go Further.
                    <svg class="signature-underline" viewBox="0 0 220 22" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M3 15C41 5 118 2 214 10" stroke="#22d3ee" stroke-width="3" stroke-linecap="round" opacity="0.85"/>
                    </svg>
                </div>
            </section>

            <!-- Right Side: Glassmorphism Login Card -->
            <section class="login-card-wrapper">
                <div class="glass-card">

                    <div class="card-brand">
                        <svg class="logo-mark" viewBox="0 0 46 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="cardMarkGrad" x1="4" y1="2" x2="42" y2="38" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#a5efff"/>
                                    <stop offset="0.45" stop-color="#2ec9ff"/>
                                    <stop offset="1" stop-color="#0b74ff"/>
                                </linearGradient>
                            </defs>
                            <path d="M5 6L18.5 33L41 5" stroke="url(#cardMarkGrad)" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <div class="brand-name">Velocity<span>Rides</span></div>
                    </div>

                    <h2 class="card-title">Welcome Back</h2>
                    <p class="card-subtitle">Sign in to your account and keep riding.</p>

                    <?php if ($notice): ?>
                        <div class="alert-box alert-success">
                            <i class="fa-solid fa-circle-check" style="margin-right:6px;"></i><?php echo htmlspecialchars($notice); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert-box alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <?php if ($locked): ?>
                        <div class="lock-countdown-banner">
                            <i class="fa-solid fa-lock"></i>
                            <span>Account locked</span>
                            <strong id="countdownSeconds" class="countdown-num" data-remaining="<?php echo (int)$lock_remaining; ?>"><?php echo (int)ceil($lock_remaining / 60); ?>m 00s</strong>
                        </div>
                    <?php endif; ?>

                    <form id="loginForm" method="POST" action="login.php">

                        <!-- Field 1: Email Address -->
                        <div class="form-group">
                            <div class="input-box">
                                <i class="fa-regular fa-envelope input-icon-left"></i>
                                <input type="text"
                                       id="emailField"
                                       name="email"
                                       placeholder="Email Address"
                                       autocomplete="username"
                                       required>
                            </div>
                        </div>

                        <!-- Field 2: Password -->
                        <div class="form-group">
                            <div class="input-box">
                                <i class="fa-solid fa-lock input-icon-left"></i>
                                <input type="password"
                                       id="passwordField"
                                       name="password"
                                       placeholder="Password"
                                       autocomplete="off"
                                       required>
                                <button type="button" class="eye-toggle-btn" id="togglePasswordBtn" aria-label="Toggle password visibility">
                                    <i class="fa-regular fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Options -->
                        <div class="form-options-row">
                            <label class="remember-wrap">
                                <input type="checkbox" name="remember" checked>
                                <span>Remember me</span>
                            </label>
                            <a href="#" class="forgot-link" onclick="return false;">Forgot password?</a>
                        </div>

                        <!-- Submit -->
                        <button type="submit" id="submitBtn" class="btn-signin" <?php echo $locked ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : ''; ?>>
                            Sign In <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </form>

                    <div class="or-divider"><span>or</span></div>

                    <button type="button" class="btn-google" onclick="alert('Google Sign-In is not configured for this system yet.');">
                        <svg viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </button>

                    <div class="card-footer">
                        Don't have an account?
                        <a href="register.php">Create Account</a>
                    </div>

                </div>
            </section>

        </main>
    </div>

    <script>
        // Password visibility toggle
        const passwordField = document.getElementById('passwordField');
        const eyeIcon = document.getElementById('eyeIcon');
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');

        togglePasswordBtn.addEventListener('click', function () {
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
                togglePasswordBtn.setAttribute('aria-label', 'Hide password');
            } else {
                passwordField.type = 'password';
                eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
                togglePasswordBtn.setAttribute('aria-label', 'Show password');
            }
        });

        // Lockout countdown (remaining time is rendered by PHP)
        (function () {
            const countdownEl = document.getElementById('countdownSeconds');
            if (!countdownEl) return;

            const submitBtn = document.getElementById('submitBtn');
            const lockBanner = document.querySelector('.lock-countdown-banner');
            let remaining = parseInt(countdownEl.dataset.remaining || '0', 10);

            function format(total) {
                const s = Math.max(0, Math.floor(total));
                const m = Math.floor(s / 60);
                const sec = s % 60;
                return m + 'm ' + (sec < 10 ? '0' : '') + sec + 's';
            }

            function render() {
                countdownEl.textContent = format(remaining);
                if (remaining <= 0) {
                    if (lockBanner) lockBanner.remove();
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '';
                        submitBtn.style.cursor = '';
                        submitBtn.innerHTML = 'Sign In <i class="fa-solid fa-arrow-right"></i>';
                    }
                }
            }

            render();
            const timer = setInterval(function () {
                remaining--;
                render();
                if (remaining <= 0) clearInterval(timer);
            }, 1000);
        })();
    </script>
</body>
</html>
