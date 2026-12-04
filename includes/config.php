<?php
/**
 * Application configuration.
 *
 * Values can be overridden with environment variables (recommended on shared
 * hosting via SetEnv in the vhost) or by creating includes/config.local.php
 * that returns an array with the keys you want to change, e.g.
 *
 *   <?php return ['db' => ['pass' => 'secret'], 'debug' => false];
 *
 * config.local.php is ignored by git – never commit real credentials.
 */
defined('APP_ROOT') || exit;

$config = [
    'app_name'  => 'South Asian Journal of Socio-Political Studies',
    'app_short' => 'SAJOSPS',

    // Leave base_path null to auto-detect (works for both "/" and "/sajosps_php").
    'base_path' => getenv('SAJOSPS_BASE_PATH') !== false ? getenv('SAJOSPS_BASE_PATH') : null,

    // true  => /issues/jan-2026   (needs mod_rewrite + .htaccess)
    // false => /index.php?r=issues/jan-2026
    'pretty_urls' => getenv('SAJOSPS_PRETTY_URLS') !== false ? getenv('SAJOSPS_PRETTY_URLS') === '1' : true,

    'debug' => getenv('SAJOSPS_DEBUG') === '1',

    'db' => [
        'host'    => getenv('SAJOSPS_DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('SAJOSPS_DB_PORT') ?: 3306),
        'name'    => getenv('SAJOSPS_DB_NAME') ?: 'sajosps',
        'user'    => getenv('SAJOSPS_DB_USER') ?: 'root',
        'pass'    => getenv('SAJOSPS_DB_PASS') !== false ? getenv('SAJOSPS_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name'         => 'sajosps_sid',
        'idle_timeout' => 1800, // seconds of inactivity before an admin is logged out
    ],

    'login' => [
        'max_attempts'   => 5,   // failed attempts ...
        'window_minutes' => 15,  // ... within this window lock the IP/username
    ],

    'uploads' => [
        'max_image_bytes' => 5 * 1024 * 1024,
        'max_pdf_bytes'   => 25 * 1024 * 1024,
    ],

    'admin_per_page'   => 10,
    'archive_per_page' => 12,

    'contact' => [
        'email'     => 'mrbijueditor@yahoo.com',
        'phone_top' => '09847432062, 8281032062',
        'phones'    => [
            '+91-474-2765171 (Office)',
            '+91 8281032062 / 9847432062 (Editor)',
            '+91 9447094790 (Executive Editor)',
            'Helpline: +91 9447094790',
        ],
        'address'   => ['SAJOSPS', '‘Jayam’, 399-A, Vaidyasala Nagar,', 'Asramom (Post), Kollam,', 'Kerala, India – 691 002'],
        'map_embed' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3941.7622239791126!2d76.58853331403706!3d8.901684393609239!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3b05fdab2404f245%3A0x5f86f92ce8510845!2sKerala+691002!5e0!3m2!1sen!2sin!4v1545935033984',
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace_recursive($config, $override);
    }
}

return $config;
