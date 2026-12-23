<?php
require_once dirname(__DIR__, 3) . '/core/bootstrap.php';
testing_loggin();
require_permission('setting_management');
if (!request_is_post()) {
    redirect_admin('settings/general');
}
require_valid_csrf();

$siteName = post_str('site_name');
$tagline = post_str('tagline');
$footerText = post_str('footer_text');

if ($siteName === '') {
    set_validation_errors(['site_name' => 'Site / Application Name is required.'], $_POST);
    set_flash('error', 'Site / Application Name is required.');
    redirect_admin('settings/general');
}

$existing = db_fetch_one("SELECT * FROM settings ORDER BY id ASC LIMIT 1");
$logo = $existing['logo'] ?? null;
$favicon = $existing['favicon'] ?? null;

if (!empty($_FILES['logo']['tmp_name'])) {
    $uploaded = upload_logo_image($_FILES['logo'], 'logo');
    if ($uploaded) {
        delete_uploaded_logo($logo);
        $logo = $uploaded;
    }
}

if (!empty($_FILES['favicon']['tmp_name'])) {
    $uploaded = upload_logo_image($_FILES['favicon'], 'favicon');
    if ($uploaded) {
        delete_uploaded_logo($favicon);
        $favicon = $uploaded;
    }
}

if ($existing) {
    db_execute(
        "UPDATE settings SET site_name = ?, tagline = ?, logo = ?, favicon = ?, footer_text = ? WHERE id = ?",
        'sssssi',
        [$siteName, $tagline, $logo, $favicon, $footerText, (int)$existing['id']]
    );
} else {
    db_execute(
        "INSERT INTO settings (site_name, tagline, logo, favicon, footer_text) VALUES (?, ?, ?, ?, ?)",
        'sssss',
        [$siteName, $tagline, $logo, $favicon, $footerText]
    );
}

set_flash('success', 'Settings updated successfully.');
redirect_admin('settings/general');
