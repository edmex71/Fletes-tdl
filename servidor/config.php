<?php
// Ruta de la base de datos SQLite.
// 1) Preferida: carpeta tdl_datos FUERA de la carpeta publica del sitio (nadie la puede abrir desde internet).
// 2) Respaldo: carpeta datos/ junto a este archivo, protegida con .htaccess.
function tdl_db_path() {
    $raiz = rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/');
    if ($raiz !== '') {
        $fuera = dirname($raiz) . '/tdl_datos';
        if ((is_dir($fuera) && is_writable($fuera)) || (!is_dir($fuera) && @mkdir($fuera, 0700))) {
            return $fuera . '/accesos.sqlite';
        }
    }
    $dentro = __DIR__ . '/datos';
    if (!is_dir($dentro)) { @mkdir($dentro, 0700); }
    @file_put_contents($dentro . '/.htaccess', "Require all denied\nDeny from all\n");
    return $dentro . '/accesos.sqlite';
}
function tdl_db() {
    $db = new PDO('sqlite:' . tdl_db_path());
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    return $db;
}
function tdl_ahora() { return gmdate('Y-m-d\TH:i:s\Z'); }
function tdl_mas($seg) { return gmdate('Y-m-d\TH:i:s\Z', time() + $seg); }
function tdl_iso($txt) { // texto de fecha cualquiera -> UTC ISO, o null
    try { return (new DateTime($txt))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'); }
    catch (Exception $e) { return null; }
}
