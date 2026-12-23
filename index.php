<?php
require_once __DIR__ . '/core/bootstrap.php';
sec_session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (login_check($mysqli) === true) {
    header('Location: ' . admin_url('todos'));
    exit;
}

$siteSetting = get_site_settings();
$siteName = $siteSetting['site_name'] ?: 'Admin Starter';
$logoUrl = !empty($siteSetting['logo']) ? 'uploads/logos/' . $siteSetting['logo'] : 'images/logo/logo2.png';
$faviconUrl = !empty($siteSetting['favicon']) ? 'uploads/logos/' . $siteSetting['favicon'] : 'images/logo/fav.png';

$errorType = $_GET['error'] ?? '';
$errorMsg = '';
if ($errorType === 'inactive') {
    $errorMsg = 'Your account is currently inactive. Contact an administrator.';
} elseif ($errorType === 'locked') {
    $errorMsg = 'Too many failed login attempts. Please try again later.';
} elseif ($errorType !== '') {
    $errorMsg = 'Invalid email/username or password. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#3a86ff">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<title>Sign In | <?php echo esc($siteName); ?></title>
<link rel="manifest" href="manifest.php">
<link rel="apple-touch-icon" href="images/pwa/icon-192.png">
<link rel="icon" type="image/png" href="<?php echo esc($faviconUrl); ?>">
<style>
  :root {
    --in-oklab: ;
    --p-amber: #ffbe0b;
    --p-orange: #fb5607;
    --p-pink: #ff006e;
    --p-purple: #8338ec;
    --p-blue: #3a86ff;
    --p-blue-deep: #1e5fd6;
    --text-primary: #0f172a;
    --text-secondary: #475569;
    --border-input: #cbd5e1;
    --border-subtle: #e2e8f0;
    --danger-bg: #fff1f5;
    --danger-border: #ff006e;
    --danger-text: #9f0045;
    --focus-ring: #3a86ff;
  }
  @supports (background: linear-gradient(in oklab, white, black)) { :root { --in-oklab: in oklab; } }
  *, *::before, *::after { box-sizing: border-box; }
  html, body {
    margin: 0; padding: 0; min-height: 100%;
    font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    line-height: 1.5; color: var(--text-primary); background-color: #f4f7ff; -webkit-font-smoothing: antialiased;
  }
  .stage {
    position: relative; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center;
    padding: 1.75rem 1rem; overflow: hidden; isolation: isolate;
    background:
      radial-gradient(circle at 12% 16%, rgba(58, 134, 255, 0.20) 0%, transparent 44%),
      radial-gradient(circle at 88% 18%, rgba(255, 190, 11, 0.18) 0%, transparent 40%),
      radial-gradient(circle at 86% 84%, rgba(131, 56, 236, 0.20) 0%, transparent 46%),
      radial-gradient(circle at 16% 82%, rgba(255, 0, 110, 0.14) 0%, transparent 42%),
      linear-gradient(145deg var(--in-oklab), #f8faff 0%, #eef4ff 48%, #f4eeff 100%);
  }
  .stage-grid {
    position: absolute; inset: -15% -25% -40% -25%; z-index: -4;
    background-image: linear-gradient(to right, rgba(58, 134, 255, 0.08) 1px, transparent 1px), linear-gradient(to bottom, rgba(131, 56, 236, 0.08) 1px, transparent 1px);
    background-size: 52px 52px; transform: perspective(900px) rotateX(64deg) translateY(20%);
    mask-image: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.75) 12%, transparent 72%); pointer-events: none;
  }
  .orb { position: absolute; border-radius: 50%; z-index: -3; pointer-events: none; filter: drop-shadow(0 24px 32px rgba(15, 23, 42, 0.16)); }
  .orb-sky { width: clamp(130px, 16vw, 220px); aspect-ratio: 1; top: 8%; left: 6%; background: radial-gradient(circle at 30% 28%, #dbeafe 0%, var(--p-blue) 48%, var(--p-purple) 95%); box-shadow: inset -14px -16px 28px rgba(15, 23, 42, 0.22), inset 10px 10px 22px rgba(255, 255, 255, 0.7); }
  .orb-amber { width: clamp(100px, 13vw, 175px); aspect-ratio: 1; bottom: 9%; right: 7%; background: radial-gradient(circle at 32% 28%, #fef3c7 0%, var(--p-amber) 40%, var(--p-orange) 92%); box-shadow: inset -12px -14px 24px rgba(154, 52, 18, 0.28), inset 8px 8px 18px rgba(255, 255, 255, 0.75); }
  .orb-mini { width: 68px; height: 68px; bottom: 22%; left: 16%; background: radial-gradient(circle at 32% 28%, #ffe4ef 0%, var(--p-pink) 52%, var(--p-purple) 96%); }
  .card-scene { width: 100%; max-width: 446px; perspective: 1200px; }
  .login-card {
    position: relative; background: #ffffff;
    border-radius: 26px; padding: 2.25rem 2.1rem 2rem; border: 1px solid rgba(58, 134, 255, 0.18);
    box-shadow: 0 10px 0 #dbeafe, 0 28px 60px -14px rgba(15, 23, 42, 0.22);
  }
  .login-card::before {
    content: ""; position: absolute; top: 0; left: 28px; right: 28px; height: 6px; border-radius: 0 0 10px 10px;
    background: linear-gradient(90deg, var(--p-amber) 0%, var(--p-orange) 25%, var(--p-pink) 50%, var(--p-purple) 75%, var(--p-blue) 100%);
  }
  .brand-header { text-align: center; margin-block-end: 1.6rem; }
  .suite-pill {
    display: inline-flex; align-items: center; gap: 0.45rem; padding: 0.28rem 0.9rem; border-radius: 999px;
    background-color: #eef4ff; border: 1px solid #c2daff; color: var(--p-blue-deep);
    font-size: 0.75rem; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; margin-block-end: 1rem;
  }
  .status-dot { width: 8px; height: 8px; border-radius: 50%; background: linear-gradient(135deg, var(--p-pink), var(--p-purple)); display: inline-block; }
  .logo-plaque {
    display: inline-flex; align-items: center; justify-content: center; padding: 0.8rem 1.35rem; border-radius: 18px;
    background: linear-gradient(145deg, #ffffff 0%, #f4f7ff 100%); border: 1.5px solid #dbeafe;
    box-shadow: 0 5px 0 #dbeafe, 0 12px 22px -8px rgba(58, 134, 255, 0.2); margin-block-end: 1.15rem;
  }
  .logo-plaque img { display: block; max-width: 205px; width: 100%; height: auto; }
  .card-title { margin: 0 0 0.25rem; font-size: 1.5rem; font-weight: 800; color: var(--text-primary); }
  .card-subtitle { margin: 0; font-size: 0.94rem; color: var(--text-secondary); }
  .alert-error {
    display: flex; align-items: flex-start; gap: 0.65rem; padding: 0.85rem 1rem; margin-block-end: 1.25rem;
    border-radius: 14px; background-color: var(--danger-bg); border: 1.5px solid var(--danger-border); color: var(--danger-text);
    font-size: 0.92rem; font-weight: 600;
  }
  .form-group { display: flex; flex-direction: column; gap: 0.4rem; margin-block-end: 1.2rem; }
  .form-label { font-size: 0.92rem; font-weight: 700; color: var(--text-primary); display: inline-flex; align-items: center; gap: 0.25rem; }
  .req-mark { color: var(--p-pink); font-weight: 700; }
  .input-wrap { position: relative; display: flex; align-items: center; }
  .input-icon { position: absolute; inset-inline-start: 0.95rem; color: var(--p-blue); pointer-events: none; display: flex; align-items: center; }
  .form-input {
    width: 100%; min-height: 48px; font: inherit; color: var(--text-primary);
    background: #f8faff;
    border: 1.5px solid var(--border-input); border-radius: 14px; padding: 0.7rem 1rem 0.7rem 2.75rem;
  }
  .form-input.has-toggle { padding-inline-end: 3.1rem; }
  .form-input:focus-visible { outline: 3px solid rgba(58, 134, 255, 0.28); outline-offset: 1px; border-color: var(--p-blue); background: #ffffff; }
  .toggle-pw {
    position: absolute; inset-inline-end: 0.25rem; min-width: 44px; min-height: 44px; display: inline-flex; align-items: center;
    justify-content: center; background: transparent; border: 0; border-radius: 10px; color: #475569; cursor: pointer;
  }
  .toggle-pw .icon-eye-off { display: none; }
  .toggle-pw[aria-pressed="true"] .icon-eye { display: none; }
  .toggle-pw[aria-pressed="true"] .icon-eye-off { display: block; }
  .btn-3d {
    width: 100%; min-height: 52px; margin-block-start: 0.25rem; padding: 0.85rem 1.5rem;
    border: 0; border-radius: 14px; font: inherit; font-size: 1.05rem; font-weight: 700;
    color: #ffffff; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 0.55rem;
    background: linear-gradient(135deg, var(--p-blue) 0%, var(--p-purple) 100%);
    box-shadow: 0 5px 0 var(--p-blue-deep), 0 14px 24px -6px rgba(58, 134, 255, 0.40);
    transition: transform 0.12s ease, filter 0.15s ease;
  }
  .btn-3d:hover { filter: brightness(1.06); transform: translateY(-1px); }
  .btn-3d:active { transform: translateY(2px); }
  .card-footer { margin-block-start: 1.4rem; padding-block-start: 1rem; border-top: 1px solid var(--border-subtle); text-align: center; font-size: 0.85rem; color: var(--text-secondary); font-weight: 600; }
</style>
</head>
<body>
<main class="stage">
    <div class="stage-grid" aria-hidden="true"></div>
    <div class="orb orb-sky" aria-hidden="true"></div>
    <div class="orb orb-amber" aria-hidden="true"></div>
    <div class="orb orb-mini" aria-hidden="true"></div>

    <div class="card-scene">
        <section class="login-card" aria-labelledby="login-heading">
            <header class="brand-header">
                <div class="suite-pill">
                    <span class="status-dot" aria-hidden="true"></span>
                    <span>Personal Workspace</span>
                </div>
                <div>
                    <a href="<?php echo esc(app_root_url()); ?>" class="logo-plaque" aria-label="<?php echo esc($siteName); ?> Home">
                        <img src="<?php echo esc($logoUrl); ?>" alt="<?php echo esc($siteName); ?>">
                    </a>
                </div>
                <h1 id="login-heading" class="card-title">Welcome Back</h1>
                <p class="card-subtitle">Sign in to access your personal tasks and dashboard</p>
            </header>

            <?php if ($errorMsg !== '') { ?>
                <div class="alert-error" role="alert" aria-live="polite">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span><?php echo esc($errorMsg); ?></span>
                </div>
            <?php } ?>

            <form action="admin/process_login.php" method="POST" id="loginForm">
                <div class="form-group">
                    <label for="email" class="form-label">Email or Username <span class="req-mark">*</span></label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="4" width="20" height="16" rx="3"></rect>
                                <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                            </svg>
                        </span>
                        <input id="email" name="email" type="text" class="form-input" placeholder="admin@gmail.com" autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password <span class="req-mark">*</span></label>
                    <div class="input-wrap">
                        <span class="input-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input id="password" name="password" type="password" class="form-input has-toggle" placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" id="toggle-password" class="toggle-pw" aria-pressed="false" aria-label="Show password">
                            <svg class="icon-eye" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-eye-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"></path>
                                <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"></path>
                                <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.6 7 10 7a9.74 9.74 0 0 0 5.39-1.61"></path>
                                <line x1="2" y1="2" x2="22" y2="22"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-3d" id="submitBtn">
                    <span>Sign In</span>
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                        <path d="M5 12h14"></path>
                        <path d="m12 5 7 7-7 7"></path>
                    </svg>
                </button>
            </form>

            <footer class="card-footer">
                Protected Access &bull; <?php echo esc($siteName); ?>
            </footer>
        </section>
    </div>
</main>
<script>
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
    (function () {
        const pwInput = document.getElementById('password');
        const toggleBtn = document.getElementById('toggle-password');
        if (pwInput && toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                const isShown = pwInput.type === 'text';
                pwInput.type = isShown ? 'password' : 'text';
                toggleBtn.setAttribute('aria-pressed', String(!isShown));
            });
        }
    })();
</script>
<script src="admin/assets/js/pwa.js?v=1"></script>
</body>
</html>
