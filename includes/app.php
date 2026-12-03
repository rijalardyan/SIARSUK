<?php
// includes/app.php
// Helper versi aplikasi, URL dinamis, nama instansi, dan label role.

if (!defined('APP_VERSION')) {
    define('APP_VERSION', 'v1.04');
}

if (!function_exists('base_url')) {
    function base_url($path = '')
    {
        if (defined('BASE_URL') && BASE_URL !== '') {
            $base = rtrim(BASE_URL, '/');
        } else {
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
            $dir = str_replace('\\', '/', dirname($scriptName));
            $dir = preg_replace('#/(auth|pages)$#', '', $dir);
            $base = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        }

        $path = ltrim($path, '/');
        return $path === '' ? ($base === '' ? '/' : $base) : $base . '/' . $path;
    }
}

if (!function_exists('app_instansi')) {
    function app_instansi()
    {
        return defined('APP_INSTANSI') && APP_INSTANSI !== '' ? APP_INSTANSI : 'Instansi';
    }
}

if (!function_exists('role_label')) {
    function role_label($role)
    {
        $map = [
            'admin_tu' => 'Administrator',
            'kepsek'   => 'Kepala/Pimpinan',
            'staf'     => 'Staf',
        ];
        return $map[$role] ?? ucwords(str_replace('_', ' ', (string) $role));
    }
}
