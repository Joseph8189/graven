<?php
$install = file_exists(__DIR__ . '/config/connect.php');

if ($install == false) {
    header("location:application/install/index.php");
} else {
    session_start();
    error_reporting(E_ALL);
    $day   = date("d");
    $month = date("m");
    $year  = date("Y");
    $datein = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    include "config/connect.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>Lime360 | Sign In</title>

    <?php
    $call = mysqli_query($link, "SELECT * FROM systemset");
    if (mysqli_num_rows($call) > 0) {
        $srow = mysqli_fetch_assoc($call);
        $_SESSION['systemId'] = $srow['sysid'] ?? $srow['id'] ?? null;
    }
    ?>
    <link href="assets/sysimages/limefavi1.png" rel="icon" type="image/png">

    <!-- Bootstrap 3 -->
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <!-- AdminLTE -->
    <link rel="stylesheet" href="dist/css/AdminLTE.min.css">
    <!-- iCheck -->
    <link rel="stylesheet" href="plugins/iCheck/square/blue.css">
    <!-- Grazuri Premium Theme -->
    <link rel="stylesheet" href="dist/css/grazuri-theme.css">

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        *, *::before, *::after { box-sizing: border-box; font-family: 'Inter', sans-serif; }
        html, body { height: 100%; margin: 0; padding: 0; }

        body.graz-login {
            min-height: 100vh;
            background: linear-gradient(135deg, #00308a 0%, #001a55 45%, #002266 70%, #050520 100%);
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; position: relative;
        }

        /* Animated blobs */
        .graz-blob {
            position: fixed; border-radius: 50%; pointer-events: none;
            background: radial-gradient(circle, rgba(134,198,98,.18) 0%, transparent 70%);
            animation: blobMove 9s ease-in-out infinite;
        }
        .graz-blob:nth-child(2) { animation-duration: 12s; animation-delay: -4s; background: radial-gradient(circle, rgba(134,198,98,.1) 0%, transparent 70%); }
        @keyframes blobMove { 0%,100%{transform:translate(0,0) scale(1);} 50%{transform:translate(40px,30px) scale(1.1);} }

        /* Card */
        .graz-card {
            display: flex; width: 880px; max-width: 96vw; min-height: 540px;
            border-radius: 22px; overflow: hidden; position: relative; z-index: 10;
            box-shadow: 0 40px 80px rgba(0,0,0,.55), 0 0 0 1px rgba(255,255,255,.07);
            animation: cardIn .65s cubic-bezier(0.4,0,0.2,1);
        }
        @keyframes cardIn { from{opacity:0;transform:translateY(28px) scale(.97);} to{opacity:1;transform:none;} }

        /* Hero */
        .graz-hero {
            flex: 1; position: relative;
            background: linear-gradient(160deg, rgba(134,198,98,.22) 0%, rgba(0,26,85,.4) 60%, rgba(0,5,25,.7) 100%),
                        linear-gradient(135deg, #001a55 0%, #003380 100%);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: 44px 32px; overflow: hidden;
        }
        .graz-hero-bg {
            position: absolute; inset: 0;
            background: url('image/GRAZURI2.jpg') center/cover no-repeat;
            opacity: .25; mix-blend-mode: luminosity;
        }
        .graz-hero-inner { position: relative; z-index: 2; text-align: center; }
        .graz-hero-icon {
            width: 78px; height: 78px; border-radius: 18px; margin: 0 auto 22px;
            background: rgba(134,198,98,.15); border: 2px solid rgba(134,198,98,.4);
            display: flex; align-items: center; justify-content: center;
            backdrop-filter: blur(10px); box-shadow: 0 8px 28px rgba(134,198,98,.2);
        }
        .graz-hero-icon img { width: 52px; height: auto; object-fit: contain; }
        .graz-hero h1 { color: #fff; font-size: 24px; font-weight: 800; margin: 0 0 10px; letter-spacing: -.4px; }
        .graz-hero p  { color: rgba(255,255,255,.62); font-size: 13.5px; line-height: 1.7; margin: 0; }

        .graz-stats { display: flex; gap: 14px; margin-top: 34px; justify-content: center; }
        .graz-stat {
            background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12);
            border-radius: 12px; padding: 14px 18px; text-align: center;
            backdrop-filter: blur(10px); transition: transform .3s;
        }
        .graz-stat:hover { transform: translateY(-3px); }
        .graz-stat-n { color: #86c662; font-size: 20px; font-weight: 800; }
        .graz-stat-l { color: rgba(255,255,255,.5); font-size: 10.5px; margin-top: 3px; font-weight: 600; letter-spacing: .04em; }

        /* Form panel */
        .graz-form-panel {
            width: 390px; background: rgba(255,255,255,.97);
            display: flex; flex-direction: column; justify-content: center;
            padding: 44px 38px; position: relative;
        }
        html.dark .graz-form-panel { background: rgba(15,23,42,.97); }

        .graz-logos { display: flex; align-items: center; gap: 10px; margin-bottom: 28px; }
        .graz-logos img { height: 26px; object-fit: contain; }
        .graz-sep { width: 1px; height: 22px; background: rgba(0,0,0,.14); margin: 0 2px; }
        html.dark .graz-sep { background: rgba(255,255,255,.15); }

        .graz-form-panel h2 { font-size: 24px; font-weight: 800; color: #1e293b; margin: 0 0 5px; letter-spacing: -.3px; }
        html.dark .graz-form-panel h2 { color: #f1f5f9; }
        .graz-sub { color: #64748b; font-size: 13px; margin: 0 0 24px; }
        html.dark .graz-sub { color: #94a3b8; }

        .graz-company {
            background: linear-gradient(135deg, #00308a, #002266); color: rgba(255,255,255,.85);
            border-radius: 8px; padding: 9px 14px; font-size: 11.5px; font-weight: 600;
            letter-spacing: .02em; margin-bottom: 18px; display: flex; align-items: center; gap: 8px;
        }
        .graz-company i { color: #86c662; }

        /* Alert boxes */
        .graz-alert-err {
            background: rgba(239,68,68,.08); border: 1px solid rgba(239,68,68,.25);
            border-left: 4px solid #ef4444; border-radius: 8px;
            padding: 10px 14px; color: #991b1b; font-size: 13px; font-weight: 500; margin-bottom: 16px;
        }
        .graz-alert-ok {
            background: rgba(134,198,98,.1); border: 1px solid rgba(134,198,98,.3);
            border-left: 4px solid #86c662; border-radius: 8px;
            padding: 10px 14px; color: #166534; font-size: 13px; font-weight: 500; margin-bottom: 16px;
        }

        /* Fields */
        .gz-field { margin-bottom: 16px; }
        .gz-field label { display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 5px; letter-spacing: .06em; text-transform: uppercase; }
        html.dark .gz-field label { color: #94a3b8; }
        .gz-wrap { position: relative; }
        .gz-wrap .gz-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 13px; pointer-events: none; transition: color .25s; }
        .gz-wrap input {
            width: 100%; padding: 11px 14px 11px 38px; border: 1.5px solid #e2e8f0;
            border-radius: 10px; font-size: 13.5px; color: #1e293b; background: #f8fafc;
            font-family: 'Inter', sans-serif; transition: all .3s; outline: none;
        }
        html.dark .gz-wrap input { background: #1e293b; border-color: #334155; color: #f1f5f9; }
        .gz-wrap input:focus { border-color: #86c662; background: #fff; box-shadow: 0 0 0 3px rgba(134,198,98,.2); }
        html.dark .gz-wrap input:focus { background: #0f172a; }
        .gz-wrap input:focus ~ .gz-icon { color: #86c662; }

        /* Disabled org field */
        .gz-wrap input:disabled { opacity: .65; cursor: not-allowed; }

        /* Login button */
        .gz-btn {
            width: 100%; padding: 13px; background: linear-gradient(135deg, #00308a, #002266);
            color: #fff; border: none; border-radius: 10px; font-size: 14.5px; font-weight: 700;
            font-family: 'Inter', sans-serif; cursor: pointer; margin-top: 6px;
            transition: all .3s cubic-bezier(0.4,0,0.2,1); position: relative; overflow: hidden; letter-spacing: .02em;
        }
        .gz-btn::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,.18), transparent); transition: left .45s; }
        .gz-btn:hover::before { left: 100%; }
        .gz-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(0,48,138,.45); }
        .gz-btn:active { transform: none; }

        /* Reset link */
        .gz-reset { text-align: center; margin-top: 14px; font-size: 12.5px; color: #64748b; }
        .gz-reset a { color: #00308a; font-weight: 600; text-decoration: none; transition: color .2s; }
        .gz-reset a:hover { color: #86c662; }

        /* Footer */
        .gz-foot { margin-top: 26px; padding-top: 18px; border-top: 1px solid #e2e8f0; text-align: center; color: #94a3b8; font-size: 11px; line-height: 1.7; }
        html.dark .gz-foot { border-color: #334155; }

        /* Dark toggle */
        .gz-dark-btn {
            position: fixed; top: 16px; right: 16px; z-index: 100;
            background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22);
            color: #fff; border-radius: 20px; padding: 8px 16px; font-size: 12.5px; font-weight: 600;
            cursor: pointer; display: flex; align-items: center; gap: 7px;
            backdrop-filter: blur(12px); transition: all .3s; font-family: 'Inter',sans-serif;
            text-decoration: none;
        }
        .gz-dark-btn:hover { background: rgba(255,255,255,.24); transform: translateY(-1px); color: #fff; }

        @media (max-width: 680px) { .graz-hero { display: none; } .graz-form-panel { width: 100%; padding: 36px 26px; } }
    </style>

    <script>
        // Apply saved dark mode before render
        if (localStorage.getItem('darkMode') === 'true') {
            document.documentElement.classList.add('dark');
        }
        function grazToggleDark() {
            var isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('darkMode', isDark);
            var btn = document.getElementById('gz-dt');
            if (btn) btn.innerHTML = isDark
                ? '<i class="fa fa-sun-o"></i> Light Mode'
                : '<i class="fa fa-moon-o"></i> Dark Mode';
        }
    </script>
</head>
<body class="graz-login hold-transition">

<!-- Background blobs -->
<div class="graz-blob" style="width:500px;height:500px;top:-180px;left:-150px;"></div>
<div class="graz-blob" style="width:380px;height:380px;bottom:-120px;right:-100px;"></div>

<!-- Dark mode toggle -->
<a id="gz-dt" class="gz-dark-btn" href="javascript:void(0)" onclick="grazToggleDark()">
    <i class="fa fa-moon-o"></i> Dark Mode
</a>

<div class="graz-card">
    <!-- ── Hero Panel ── -->
    <div class="graz-hero">
        <div class="graz-hero-bg"></div>
        <div class="graz-hero-inner">
            <div class="graz-hero-icon">
                <img src="assets/sysimages/grazlogo1.jpg" alt="Grazuri"
                     onerror="this.parentElement.innerHTML='<span style=\'font-size:32px;font-weight:800;color:#86c662;\'>G</span>'">
            </div>
            <h1>Grazuri Investment</h1>
            <p>Haven Grazuri Investment Ltd<br>Loan Management System</p>
            <div class="graz-stats">
                <div class="graz-stat"><div class="graz-stat-n">360°</div><div class="graz-stat-l">Full View</div></div>
                <div class="graz-stat"><div class="graz-stat-n"><i class="fa fa-shield"></i></div><div class="graz-stat-l">Secure</div></div>
                <div class="graz-stat"><div class="graz-stat-n"><i class="fa fa-bolt"></i></div><div class="graz-stat-l">Fast</div></div>
            </div>
        </div>
    </div>

    <!-- ── Form Panel ── -->
    <div class="graz-form-panel">
        <div class="graz-logos">
            <img src="assets/sysimages/limelogo.PNG" alt="Lime360" onerror="this.style.display='none'">
            <div class="graz-sep"></div>
            <img src="assets/sysimages/grazlogo1.jpg" alt="Grazuri" onerror="this.style.display='none'">
        </div>

        <h2>Welcome Back</h2>
        <p class="graz-sub">Sign in to your Lime360 account</p>

        <div class="graz-company">
            <i class="fa fa-building"></i>
            COMPANY: HAVEN GRAZURI INVESTMENT LTD
        </div>

        <form method="post" enctype="multipart/form-data">
            <?php
            if (isset($_POST['submit'])) {
                $username     = mysqli_real_escape_string($link, $_POST['username']);
                $pass         = mysqli_real_escape_string($link, $_POST['pass']);
                $encrypt      = base64_encode($pass);
                // Try email first, then username, then login column — whichever exists
                $query = mysqli_query($link, "SELECT * FROM user WHERE email = '$username'") or die(mysqli_error($link));
                if (mysqli_num_rows($query) == 0) {
                    $col_check = mysqli_query($link, "SELECT GROUP_CONCAT(COLUMN_NAME) as cols FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user' AND COLUMN_NAME IN ('username','login')");
                    $col_row   = mysqli_fetch_assoc($col_check);
                    if (!empty($col_row['cols'])) {
                        $login_col = explode(',', $col_row['cols'])[0]; // use first match
                        $query = mysqli_query($link, "SELECT * FROM user WHERE `$login_col` = '$username'") or die(mysqli_error($link));
                    }
                }
                $numberOfRows = mysqli_num_rows($query);
                if ($numberOfRows == 0) {
                    echo '<div class="graz-alert-err"><i class="fa fa-exclamation-circle"></i>&nbsp; Invalid Username or Password. Please try again.</div>';
                } else {
                    $user_row = mysqli_fetch_array($query);
                    $userid   = $user_row['userid'] ?? $user_row['id'] ?? null;
                    $branch   = $user_row['branch'] ?? null;
                    echo '<div class="graz-alert-ok"><i class="fa fa-check-circle"></i>&nbsp; Login successful! Redirecting&hellip;</div>';
                    $_SESSION['tid']    = $userid;
                    $_SESSION['branch'] = $branch;
                    echo "<script>window.location='loader.php?tid=" . $_SESSION['tid'] . "';</script>";
                }
            }
            ?>

            <div class="gz-field">
                <label>Username / Email</label>
                <div class="gz-wrap">
                    <input name="username" type="text" placeholder="Enter your username or email" required>
                    <i class="fa fa-envelope gz-icon"></i>
                </div>
            </div>

            <div class="gz-field">
                <label>Password</label>
                <div class="gz-wrap">
                    <input name="pass" type="password" placeholder="Enter your password" required>
                    <i class="fa fa-lock gz-icon"></i>
                </div>
            </div>

            <button name="submit" type="submit" class="gz-btn">
                <i class="fa fa-sign-in"></i>&nbsp; Sign In
            </button>
        </form>

        <p class="gz-reset">
            Forgot password? <a href="forgetpassword.php"><i class="fa fa-key"></i> Reset Password</a>
        </p>

        <div class="gz-foot">
            Product of: <strong>New Technologies</strong> &bull; <br>
            Licensed to: GRAZURI INVESTMENT LTD &copy; <?= date('Y'); ?>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="plugins/jQuery/jquery-2.2.3.min.js"></script>
<!-- Bootstrap -->
<script src="plugins/bootstrap/js/bootstrap.min.js"></script>
<!-- iCheck -->
<script src="plugins/iCheck/icheck.min.js"></script>
<script>
$(function () {
    $('input').iCheck({ checkboxClass: 'icheckbox_square-blue', radioClass: 'iradio_square-blue', increaseArea: '20%' });
    // Sync dark toggle label
    var btn = document.getElementById('gz-dt');
    if (btn && document.documentElement.classList.contains('dark')) {
        btn.innerHTML = '<i class="fa fa-sun-o"></i> Light Mode';
    }
});
</script>
</body>
</html>
<?php } ?>
