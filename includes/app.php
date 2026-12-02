<?php
// includes/app.php
// Helper URL dinamis dan nama instansi agar portabel di root domain maupun subfolder.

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
