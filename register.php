<?php
session_start();
require_once 'config/db.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    if ($fullName) {
        $parts = preg_split('/\s+/', $fullName, 2);
        $firstName = $parts[0];
        $lastName  = $parts[1] ?? $parts[0];
    } else {
        $firstName = trim($_POST['firstName'] ?? '');
        $lastName  = trim($_POST['lastName'] ?? '');
    }
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '09123456789');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirmPassword'] ?? '';
    $gender    = trim($_POST['gender'] ?? '');
    $autoStep  = 1;

    if (!$firstName || !$email || !$password || !$confirm) {
        $error = 'Please fill in all fields.';
    } elseif (!in_array($gender, ['Male', 'Female'], true)) {
        $error   = 'Please select your gender.';
        $autoStep = 2;
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        // Check if email already exists
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            $error = 'This email is already registered.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, gender, email, phone, password) VALUES (?, ?, ?, ?, ?, ?)");
            try {
                $stmt->execute([$firstName, $lastName, $gender, $email, $phone, $hashed]);
                // Registrasi sukses -> langsung lempar ke halaman login dengan pesan sukses
                $_SESSION['flash_success'] = 'Account created successfully! You can now sign in.';
                header('Location: login.php');
                exit;
            } catch (PDOException $e) {
                if (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1062) {
                    $error = 'This email is already registered.';
                } else {
                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VelocityRides - Create Your Account</title>
    <!-- Google Fonts: Outfit (Headings), Plus Jakarta Sans (UI), Caveat (Signature) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --brand-primary: #0084ff;
            --brand-accent: #00d2ff;
            --brand-cyan: #38bdf8;
            --glow-color: rgba(0, 160, 255, 0.45);
            --card-bg: rgba(9, 23, 49, 0.72);
            --input-bg: rgba(12, 28, 58, 0.72);
            --text-white: #ffffff;
            --text-muted: #94a3b8;
            --text-sub: #7fa4c6;
            --border-glow: rgba(0, 170, 255, 0.55);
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

        /* ── Full Cinematic Cyclists Background ── */
        .bg-wrapper {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background-image:
                linear-gradient(135deg, rgba(5, 12, 24, 0.82) 0%, rgba(8, 22, 46, 0.48) 48%, rgba(6, 14, 28, 0.8) 100%),
                url('images/cyclists_bg.jpg');
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            transform: scale(1.02);
            transition: transform 10s ease;
        }

        /* Ambient Glow & Radial Lighting */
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

        /* ── High-Tech Diagonal Corner Shards (Top-Left & Bottom-Right) ── */
        .tech-shard-tl {
            position: fixed;
            top: -40px;
            left: -40px;
            width: 320px;
            height: 320px;
            pointer-events: none;
            z-index: 1;
        }

        .tech-shard-br {
            position: fixed;
            bottom: -50px;
            right: -50px;
            width: 360px;
            height: 360px;
            pointer-events: none;
            z-index: 1;
        }

        /* ── Main Layout Container ── */
        .page-container {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 24px;
            width: 100%;
        }

        .content-grid {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 55px;
            width: 100%;
            max-width: 1140px;
            margin: 0 auto;
        }

        /* ── Left Side: Brand & Hero Showcase ── */
        .hero-left {
            flex: 1;
            max-width: 500px;
            animation: fadeInLeft 0.85s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInLeft {
            from { opacity: 0; transform: translateX(-24px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Logo Component */
        .brand-logo-wrap {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            text-decoration: none;
        }

        .logo-box {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #0077ff 0%, #00d2ff 100%);
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 800;
            color: #ffffff;
            box-shadow: 0 0 20px rgba(0, 160, 255, 0.65), inset 0 1px 1px rgba(255, 255, 255, 0.4);
            flex-shrink: 0;
            font-family: 'Outfit', sans-serif;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .brand-logo-wrap:hover .logo-box {
            transform: scale(1.05) rotate(-2deg);
            box-shadow: 0 0 28px rgba(0, 210, 255, 0.85);
        }

        .brand-name {
            font-size: 23px;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: -0.4px;
        }

        .brand-name span {
            color: var(--brand-accent);
        }

        /* Hero Typography */
        .hero-title {
            font-size: 46px;
            font-weight: 800;
            line-height: 1.12;
            color: #ffffff;
            margin-bottom: 12px;
            letter-spacing: -0.8px;
        }

        .hero-title .accent-text {
            display: block;
            background: linear-gradient(135deg, #00d2ff 0%, #38bdf8 50%, #60a5fa 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 25px rgba(0, 210, 255, 0.4));
        }

        .hero-description {
            font-size: 14.5px;
            line-height: 1.6;
            color: var(--text-sub);
            margin-bottom: 24px;
            font-weight: 400;
            max-width: 440px;
        }

        /* 3 Feature Highlights */
        .features-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin-bottom: 26px;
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
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: rgba(10, 30, 64, 0.65);
            border: 1.5px solid rgba(0, 180, 255, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--brand-accent);
            font-size: 17px;
            box-shadow: 0 0 16px rgba(0, 160, 255, 0.25), inset 0 0 10px rgba(0, 180, 255, 0.1);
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
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 1px;
            letter-spacing: -0.2px;
        }

        .feature-text p {
            font-size: 12.5px;
            color: var(--text-muted);
            line-height: 1.35;
        }

        /* Signature Slogan */
        .hero-signature {
            font-family: 'Caveat', cursive;
            font-size: 34px;
            font-weight: 700;
            color: #00d2ff;
            line-height: 1.05;
            text-shadow: 0 0 20px rgba(0, 210, 255, 0.55);
            transform: rotate(-4deg);
            display: inline-block;
            user-select: none;
            letter-spacing: 0.5px;
        }

        /* ── Right Side: Glassmorphism Card Container ── */
        .card-wrapper {
            flex-shrink: 0;
            width: 100%;
            max-width: 440px;
            animation: fadeInRight 0.85s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInRight {
            from { opacity: 0; transform: translateX(24px) scale(0.97); }
            to { opacity: 1; transform: translateX(0) scale(1); }
        }

        .glass-card {
            background: var(--card-bg);
            backdrop-filter: blur(28px) saturate(180%);
            -webkit-backdrop-filter: blur(28px) saturate(180%);
            border-radius: 24px;
            border: 1.5px solid var(--border-glow);
            box-shadow:
                0 0 35px rgba(0, 140, 255, 0.3),
                0 30px 65px rgba(0, 0, 0, 0.75),
                inset 0 1px 1px rgba(255, 255, 255, 0.25),
                inset 0 0 16px rgba(0, 160, 255, 0.12);
            padding: 24px 28px;
            position: relative;
            overflow: hidden;
        }

        /* Specular Top Glow */
        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 10%;
            right: 10%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.6), transparent);
        }

        /* Card Brand Header */
        .card-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .card-brand .logo-box {
            width: 36px;
            height: 36px;
            font-size: 19px;
            border-radius: 10px;
        }

        .card-brand .brand-name {
            font-size: 20px;
        }

        .card-title {
            font-size: 24px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 3px;
            letter-spacing: -0.4px;
        }

        .card-subtitle {
            font-size: 12.5px;
            color: var(--text-sub);
            margin-bottom: 15px;
            line-height: 1.4;
        }

        /* Alerts */
        .alert-box {
            font-size: 12px;
            padding: 8px 12px;
            border-radius: 10px;
            margin-bottom: 12px;
            line-height: 1.35;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 8px;
            animation: fadeIn 0.3s ease;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid rgba(239, 68, 68, 0.45);
            color: #fca5a5;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(16, 185, 129, 0.45);
            color: #6ee7b7;
        }

        /* Form Controls */
        .form-group {
            margin-bottom: 10px;
        }

        .field-label {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 11.5px;
            font-weight: 600;
            color: #cbd5e1;
            margin-bottom: 4px;
        }

        .field-label i {
            color: #7fa4c6;
            font-size: 11.5px;
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
            background: var(--input-bg);
            border: 1.5px solid rgba(0, 130, 255, 0.35);
            border-radius: 10px;
            padding: 0 12px;
            height: 40px;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .input-box:focus-within {
            border-color: var(--brand-accent);
            box-shadow: 0 0 18px rgba(0, 210, 255, 0.35), inset 0 0 8px rgba(0, 210, 255, 0.15);
            background: rgba(14, 34, 72, 0.85);
        }

        .input-box .input-icon-left {
            color: #64748b;
            font-size: 13px;
            margin-right: 10px;
            flex-shrink: 0;
            transition: color 0.2s;
        }

        .input-box:focus-within .input-icon-left {
            color: var(--brand-accent);
        }

        .input-box input {
            flex: 1;
            background: transparent;
            border: none;
            outline: none;
            color: #ffffff;
            font-size: 13.5px;
            font-family: inherit;
        }

        .input-box input::placeholder {
            color: #64748b;
        }

        .eye-toggle-btn {
            background: transparent;
            border: none;
            color: #64748b;
            cursor: pointer;
            padding: 4px;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s;
        }

        .eye-toggle-btn:hover {
            color: var(--brand-accent);
        }

        /* Password Strength Bar */
        .password-strength-wrap {
            margin-top: 5px;
            display: none;
            gap: 4px;
        }

        .strength-bar {
            flex: 1;
            height: 3px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .strength-text {
            font-size: 10.5px;
            color: var(--text-muted);
            margin-top: 2px;
            text-align: right;
            display: none;
        }

        /* Terms and Checkbox */
        .terms-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-top: 8px;
            margin-bottom: 14px;
            font-size: 11.5px;
            color: #cbd5e1;
            line-height: 1.35;
            cursor: pointer;
            user-select: none;
        }

        .terms-row input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: var(--brand-primary);
            cursor: pointer;
            border-radius: 4px;
            margin-top: 1px;
            flex-shrink: 0;
        }

        .terms-row a {
            color: var(--brand-accent);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        .terms-row a:hover {
            color: #38bdf8;
            text-decoration: underline;
        }

        /* ── 2-Step Registration Progress Bar ── */
        .progress-steps {
            display: flex;
            gap: 8px;
            margin-bottom: 18px;
        }

        .pstep {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 6px;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--text-muted);
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .pstep .pnum {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 800;
            background: rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
        }

        .pstep.active {
            color: #ffffff;
            background: rgba(0, 160, 255, 0.16);
            border-color: rgba(0, 210, 255, 0.55);
            box-shadow: 0 0 14px rgba(0, 180, 255, 0.28);
        }

        .pstep.active .pnum {
            background: linear-gradient(135deg, #0077ff, #00d4ff);
            color: #ffffff;
            box-shadow: 0 0 10px rgba(0, 200, 255, 0.6);
        }

        .pstep.done .pnum {
            background: #10b981;
            color: #ffffff;
            box-shadow: 0 0 10px rgba(16, 185, 129, 0.55);
        }

        /* ── Form Steps (Step 1 / Step 2) ── */
        .form-step {
            display: none;
        }

        .form-step.active {
            display: block;
            animation: stepIn 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes stepIn {
            from { opacity: 0; transform: translateX(14px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        /* ── Gender Picker (Step 2) ── */
        .gender-grid {
            display: flex;
            gap: 10px;
        }

        .gender-option {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 11px 8px;
            border-radius: 11px;
            border: 1.5px solid rgba(0, 130, 255, 0.35);
            background: rgba(10, 24, 52, 0.45);
            color: var(--text-muted);
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
            transition: all 0.22s ease;
        }

        .gender-option i {
            font-size: 15px;
            color: var(--brand-accent);
        }

        .gender-option:hover {
            border-color: rgba(0, 210, 255, 0.6);
            transform: translateY(-1px);
        }

        .gender-option input {
            position: absolute;
            width: 1px;
            height: 1px;
            opacity: 0;
            margin: 0;
            pointer-events: none;
        }

        .gender-option:focus-within {
            border-color: var(--brand-accent);
            box-shadow: 0 0 16px rgba(0, 190, 255, 0.35);
        }

        .gender-option.selected {
            border-color: var(--brand-accent);
            background: rgba(0, 160, 255, 0.18);
            color: #ffffff;
            box-shadow: 0 0 16px rgba(0, 190, 255, 0.35);
        }

        .gender-option.selected i {
            color: #ffffff;
        }

        .field-error {
            font-size: 11.5px;
            color: #f87171;
            margin-top: 6px;
            font-weight: 600;
        }

        /* ── Step Navigation Buttons ── */
        .btn-step-back {
            width: 100%;
            height: 40px;
            margin-top: 10px;
            background: transparent;
            border: 1.5px solid rgba(255, 255, 255, 0.16);
            border-radius: 11px;
            color: var(--text-muted);
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.22s ease;
        }

        .btn-step-back:hover {
            border-color: rgba(0, 180, 255, 0.5);
            color: #ffffff;
        }

        /* Primary Action Button */
        .btn-primary-action {
            width: 100%;
            height: 42px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(90deg, #0077ff 0%, #00d4ff 100%);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            box-shadow: 0 4px 22px rgba(0, 160, 255, 0.45);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            overflow: hidden;
            font-family: 'Outfit', sans-serif;
            letter-spacing: 0.2px;
        }

        .btn-primary-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-primary-action:hover::before {
            left: 100%;
        }

        .btn-primary-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 28px rgba(0, 210, 255, 0.65);
        }

        .btn-primary-action:active {
            transform: translateY(1px);
        }

        /* Divider */
        .or-divider {
            display: flex;
            align-items: center;
            margin: 11px 0;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .or-divider::before,
        .or-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: rgba(255, 255, 255, 0.12);
        }

        .or-divider span {
            padding: 0 10px;
        }

        /* Google Continue Button */
        .btn-google {
            width: 100%;
            height: 40px;
            background: rgba(14, 28, 56, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 11px;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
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

        /* Card Footer */
        .card-footer {
            text-align: center;
            font-size: 12.5px;
            color: var(--text-muted);
            margin-top: 12px;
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

        /* ── Responsive Styling ── */
        @media (max-width: 1024px) {
            .content-grid {
                flex-direction: column;
                align-items: center;
                gap: 45px;
            }
            .hero-left {
                max-width: 520px;
                text-align: center;
            }
            .hero-description {
                margin: 0 auto 35px auto;
            }
            .features-list {
                align-items: center;
            }
            .feature-item {
                text-align: left;
                width: 100%;
                max-width: 380px;
            }
            .card-wrapper {
                max-width: 480px;
            }
        }

        @media (max-width: 520px) {
            .page-container {
                padding: 24px 16px;
            }
            .glass-card {
                padding: 28px 20px;
                border-radius: 22px;
            }
            .hero-title {
                font-size: 38px;
            }
            .brand-name {
                font-size: 22px;
            }
            .hero-signature {
                font-size: 30px;
            }
        }
    </style>
</head>
<body>

    <!-- Cinematic Background Image -->
    <div class="bg-wrapper"></div>
    <div class="ambient-glow"></div>

    <!-- Tech Corner Diagonal Prism Accents (Top-Left & Bottom-Right) -->
    <svg class="tech-shard-tl" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M-30 80L80 -30L110 -30L-30 110Z" fill="url(#tlGrad1)" opacity="0.6"/>
        <path d="M-30 130L130 -30L165 -30L-30 165Z" fill="url(#tlGrad2)" opacity="0.85"/>
        <path d="M-30 180L180 -30L195 -30L-30 195Z" fill="url(#tlGrad1)" opacity="0.4"/>
        <defs>
            <linearGradient id="tlGrad1" x1="-30" y1="-30" x2="150" y2="150" gradientUnits="userSpaceOnUse">
                <stop stop-color="#0066ff" stop-opacity="0.8"/>
                <stop offset="1" stop-color="#00d2ff" stop-opacity="0"/>
            </linearGradient>
            <linearGradient id="tlGrad2" x1="-30" y1="-30" x2="180" y2="180" gradientUnits="userSpaceOnUse">
                <stop stop-color="#0088ff" stop-opacity="0.9"/>
                <stop offset="1" stop-color="#00f0ff" stop-opacity="0"/>
            </linearGradient>
        </defs>
    </svg>

    <svg class="tech-shard-br" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M230 120L120 230L90 230L230 90Z" fill="url(#brGrad1)" opacity="0.6"/>
        <path d="M230 70L70 230L35 230L230 35Z" fill="url(#brGrad2)" opacity="0.85"/>
        <path d="M230 20L20 230L5 230L230 5Z" fill="url(#brGrad1)" opacity="0.4"/>
        <defs>
            <linearGradient id="brGrad1" x1="230" y1="230" x2="50" y2="50" gradientUnits="userSpaceOnUse">
                <stop stop-color="#0066ff" stop-opacity="0.8"/>
                <stop offset="1" stop-color="#00d2ff" stop-opacity="0"/>
            </linearGradient>
            <linearGradient id="brGrad2" x1="230" y1="230" x2="20" y2="20" gradientUnits="userSpaceOnUse">
                <stop stop-color="#0088ff" stop-opacity="0.9"/>
                <stop offset="1" stop-color="#00f0ff" stop-opacity="0"/>
            </linearGradient>
        </defs>
    </svg>

    <div class="page-container">

        <main class="content-grid">

            <!-- ── Left Side: Hero Info & Features ── -->
            <section class="hero-left">

                <a href="index.php" class="brand-logo-wrap">
                    <div class="logo-box">V</div>
                    <div class="brand-name">Velocity<span>Rides</span></div>
                </a>

                <h1 class="hero-title">
                    More Rides.
                    <span class="accent-text">Bigger Dreams.</span>
                </h1>

                <p class="hero-description">
                    Join a community of cyclists, track your progress, and explore new routes together.
                </p>

                <!-- 3 Feature Highlight Badges -->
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

                <!-- Stylish Signature Slogan -->
                <div class="hero-signature">
                    Ride Together.<br>
                    Go Further.
                </div>

            </section>

            <!-- ── Right Side: Glassmorphism Register Card ── -->
            <section class="card-wrapper">
                <div class="glass-card">

                    <!-- Inner Card Brand -->
                    <div class="card-brand">
                        <div class="logo-box">V</div>
                        <div class="brand-name">Velocity<span>Rides</span></div>
                    </div>

                    <h2 class="card-title">Create Your Account</h2>
                    <p class="card-subtitle">Join our growing community and start your cycling journey today.</p>

                    <?php if ($error): ?>
                        <div class="alert-box alert-error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert-box alert-success">
                            <i class="fa-solid fa-circle-check"></i>
                            <span><?php echo htmlspecialchars($success); ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Registration Form -->
                    <form id="registerForm" method="POST" action="register.php">

                        <!-- Step Progress Bar -->
                        <div class="progress-steps">
                            <div class="pstep active" id="pstep1"><span class="pnum">1</span> Account</div>
                            <div class="pstep" id="pstep2"><span class="pnum">2</span> Profile</div>
                        </div>

                        <!-- ===== STEP 1: ACCOUNT DETAILS ===== -->
                        <div class="form-step active" id="step1">

                        <!-- Field 1: Full Name -->
                        <div class="form-group">
                            <div class="field-label">
                                <i class="fa-solid fa-user"></i>
                                <span>Full Name</span>
                            </div>
                            <div class="input-box">
                                <i class="fa-regular fa-user input-icon-left"></i>
                                <input type="text"
                                       id="fullName"
                                       name="fullName"
                                       placeholder="Enter your full name"
                                       value="<?php echo htmlspecialchars($_POST['fullName'] ?? ''); ?>"
                                       autocomplete="name"
                                       required>
                            </div>
                        </div>

                        <!-- Field 2: Email Address -->
                        <div class="form-group">
                            <div class="field-label">
                                <i class="fa-solid fa-envelope"></i>
                                <span>Email Address</span>
                            </div>
                            <div class="input-box">
                                <i class="fa-regular fa-envelope input-icon-left"></i>
                                <input type="email"
                                       id="email"
                                       name="email"
                                       placeholder="you@example.com"
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                       autocomplete="email"
                                       required>
                            </div>
                        </div>

                        <!-- Field 3: Password -->
                        <div class="form-group">
                            <div class="field-label">
                                <i class="fa-solid fa-lock"></i>
                                <span>Password</span>
                            </div>
                            <div class="input-box">
                                <i class="fa-solid fa-lock input-icon-left"></i>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       placeholder="Create a strong password"
                                       autocomplete="new-password"
                                       required>
                                <button type="button" class="eye-toggle-btn" id="togglePasswordBtn" aria-label="Toggle password visibility">
                                    <i class="fa-regular fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                            <div class="password-strength-wrap" id="strengthWrap">
                                <div class="strength-bar" id="bar1"></div>
                                <div class="strength-bar" id="bar2"></div>
                                <div class="strength-bar" id="bar3"></div>
                                <div class="strength-bar" id="bar4"></div>
                            </div>
                            <div class="strength-text" id="strengthText"></div>
                        </div>

                        <!-- Field 4: Confirm Password -->
                        <div class="form-group">
                            <div class="field-label">
                                <i class="fa-solid fa-lock"></i>
                                <span>Confirm Password</span>
                            </div>
                            <div class="input-box">
                                <i class="fa-solid fa-lock input-icon-left"></i>
                                <input type="password"
                                       id="confirmPassword"
                                       name="confirmPassword"
                                       placeholder="Re-enter your password"
                                       autocomplete="new-password"
                                       required>
                                <button type="button" class="eye-toggle-btn" id="toggleConfirmBtn" aria-label="Toggle confirm password visibility">
                                    <i class="fa-regular fa-eye" id="eyeConfirmIcon"></i>
                                </button>
                            </div>
                        </div>

                            <!-- Continue to Step 2 -->
                            <button type="button" id="nextBtn" class="btn-primary-action">
                                Continue <i class="fa-solid fa-arrow-right"></i>
                            </button>

                        </div><!-- /#step1 -->

                        <!-- ===== STEP 2: RIDER PROFILE ===== -->
                        <div class="form-step" id="step2">

                            <!-- Field 5: Gender -->
                            <div class="form-group">
                                <div class="field-label">
                                    <i class="fa-solid fa-venus-mars"></i>
                                    <span>Gender</span>
                                </div>
                                <div class="gender-grid" id="genderGroup">
                                    <label class="gender-option" for="genderMale">
                                        <input type="radio" name="gender" id="genderMale" value="Male" <?php echo (($_POST['gender'] ?? '') === 'Male') ? 'checked' : ''; ?>>
                                        <i class="fa-solid fa-person"></i>
                                        <span>Male</span>
                                    </label>
                                    <label class="gender-option" for="genderFemale">
                                        <input type="radio" name="gender" id="genderFemale" value="Female" <?php echo (($_POST['gender'] ?? '') === 'Female') ? 'checked' : ''; ?>>
                                        <i class="fa-solid fa-person-dress"></i>
                                        <span>Female</span>
                                    </label>
                                </div>
                                <div class="field-error" id="genderError" style="display:none;">
                                    <i class="fa-solid fa-circle-exclamation"></i> Please select your gender.
                                </div>
                            </div>

                            <!-- Terms & Conditions Checkbox -->
                            <label class="terms-row">
                                <input type="checkbox" id="termsCheck" name="terms" checked required>
                                <span>I agree to the <a href="#" onclick="return false;">Terms of Service</a> and <a href="#" onclick="return false;">Privacy Policy</a></span>
                            </label>

                            <!-- Submit Button -->
                            <button type="submit" id="submitBtn" class="btn-primary-action">
                                <i class="fa-solid fa-user-plus"></i> Create Account <i class="fa-solid fa-arrow-right"></i>
                            </button>

                            <!-- Back to Step 1 -->
                            <button type="button" id="backBtn" class="btn-step-back">
                                <i class="fa-solid fa-arrow-left"></i> Back to account details
                            </button>

                        </div><!-- /#step2 -->

                    </form>

                    <!-- OR Divider -->
                    <div class="or-divider"><span>or</span></div>

                    <!-- Continue with Google Button -->
                    <button type="button" class="btn-google" onclick="alert('Google Sign-In integration ready.');">
                        <svg viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </button>

                    <!-- Footer Link -->
                    <div class="card-footer">
                        Already have an account? <a href="login.php">Sign In</a>
                    </div>

                </div>
            </section>

        </main>
    </div>

    <!-- Scripts: Visibility toggles & Password Strength -->
    <script>
        // Password Visibility Toggles
        function setupToggle(inputEl, btnEl, iconEl) {
            btnEl.addEventListener('click', () => {
                if (inputEl.type === 'password') {
                    inputEl.type = 'text';
                    iconEl.classList.replace('fa-eye', 'fa-eye-slash');
                } else {
                    inputEl.type = 'password';
                    iconEl.classList.replace('fa-eye-slash', 'fa-eye');
                }
            });
        }

        const passInput = document.getElementById('password');
        const passToggleBtn = document.getElementById('togglePasswordBtn');
        const eyeIcon = document.getElementById('eyeIcon');
        setupToggle(passInput, passToggleBtn, eyeIcon);

        const confirmInput = document.getElementById('confirmPassword');
        const confirmToggleBtn = document.getElementById('toggleConfirmBtn');
        const eyeConfirmIcon = document.getElementById('eyeConfirmIcon');
        setupToggle(confirmInput, confirmToggleBtn, eyeConfirmIcon);

        // Password Strength Evaluator
        const strengthWrap = document.getElementById('strengthWrap');
        const strengthText = document.getElementById('strengthText');
        const bar1 = document.getElementById('bar1');
        const bar2 = document.getElementById('bar2');
        const bar3 = document.getElementById('bar3');
        const bar4 = document.getElementById('bar4');

        passInput.addEventListener('input', () => {
            const val = passInput.value;
            if (!val) {
                strengthWrap.style.display = 'none';
                strengthText.style.display = 'none';
                return;
            }
            strengthWrap.style.display = 'flex';
            strengthText.style.display = 'block';

            let score = 0;
            if (val.length >= 6) score++;
            if (val.length >= 8) score++;
            if (/[0-9]/.test(val) && /[a-zA-Z]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;

            const bars = [bar1, bar2, bar3, bar4];
            bars.forEach(b => {
                b.style.background = 'rgba(255,255,255,0.15)';
                b.style.boxShadow = 'none';
            });

            if (score === 1) {
                bar1.style.background = '#ef4444';
                bar1.style.boxShadow = '0 0 8px #ef4444';
                strengthText.textContent = 'Weak password';
                strengthText.style.color = '#f87171';
            } else if (score === 2) {
                bar1.style.background = bar2.style.background = '#f59e0b';
                bar2.style.boxShadow = '0 0 8px #f59e0b';
                strengthText.textContent = 'Fair password';
                strengthText.style.color = '#fbbf24';
            } else if (score === 3) {
                bar1.style.background = bar2.style.background = bar3.style.background = '#06b6d4';
                bar3.style.boxShadow = '0 0 8px #06b6d4';
                strengthText.textContent = 'Good password';
                strengthText.style.color = '#22d3ee';
            } else if (score >= 4) {
                bars.forEach(b => {
                    b.style.background = '#10b981';
                    b.style.boxShadow = '0 0 8px #10b981';
                });
                strengthText.textContent = 'Strong password';
                strengthText.style.color = '#34d399';
            }
        });

        // ===== 2-Step Registration Wizard =====
        const formStep1 = document.getElementById('step1');
        const formStep2 = document.getElementById('step2');
        const pStep1 = document.getElementById('pstep1');
        const pStep2 = document.getElementById('pstep2');
        const regForm = document.getElementById('registerForm');
        const genderError = document.getElementById('genderError');

        function goToStep(n) {
            const onStep2 = (parseInt(n, 10) === 2);
            formStep1.classList.toggle('active', !onStep2);
            formStep2.classList.toggle('active', onStep2);
            pStep1.classList.toggle('active', !onStep2);
            pStep2.classList.toggle('active', onStep2);
            pStep1.classList.toggle('done', onStep2);
        }

        // Step 1 -> Step 2 (validasi field wajib dulu, biar browser yang ngomong)
        document.getElementById('nextBtn').addEventListener('click', () => {
            const required = formStep1.querySelectorAll('input[required]');
            for (const el of required) {
                if (!el.checkValidity()) {
                    el.reportValidity();
                    return;
                }
            }
            goToStep(2);
        });

        // Step 2 -> Step 1
        document.getElementById('backBtn').addEventListener('click', () => goToStep(1));

        // Gender card highlight + hapus pesan error saat user memilih
        document.querySelectorAll('.gender-option').forEach(opt => {
            opt.addEventListener('click', () => {
                document.querySelectorAll('.gender-option').forEach(o => o.classList.remove('selected'));
                opt.classList.add('selected');
                genderError.style.display = 'none';
            });
        });

        // Sinkronkan state saat halaman dirender ulang (server error / back button)
        const checkedGender = document.querySelector('.gender-option input:checked');
        if (checkedGender) {
            checkedGender.closest('.gender-option').classList.add('selected');
        }

        // Validasi terakhir sebelum submit
        regForm.addEventListener('submit', (e) => {
            if (!document.querySelector('.gender-option input:checked')) {
                e.preventDefault();
                genderError.style.display = 'block';
                goToStep(2);
                return;
            }
            if (!document.getElementById('termsCheck').checked) {
                e.preventDefault();
                return;
            }
        });

        // Buka di step yang tepat (contoh: server nolak karena gender belum dipilih)
        goToStep(<?php echo (int)($autoStep ?? 1); ?>);
    </script>
</body>
</html>
