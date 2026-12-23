<?php
require_once __DIR__ . '/core/bootstrap.php';

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$siteSetting = get_site_settings();
$siteName = trim((string)($siteSetting['site_name'] ?: 'Todo List'));
$shortName = mb_strlen($siteName) > 14 ? 'Todo App' : $siteName;
$base = app_base_path();

$manifest = [
    'id'               => $base . 'admin/todos',
    'name'             => $siteName,
    'short_name'       => $shortName,
    'description'      => 'Personal Todo List & Daily Task Manager',
    'start_url'        => $base . 'admin/todos',
    'scope'            => $base,
    'display'          => 'standalone',
    'orientation'      => 'portrait-primary',
    'background_color' => '#f4f7fc',
    'theme_color'      => '#3a86ff',
    'icons'            => [
        [
            'src'     => $base . 'images/pwa/icon-192.png',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => $base . 'images/pwa/icon-512.png',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => $base . 'images/pwa/icon-512.png',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
];

echo json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
