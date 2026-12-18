<?php
// Instalador de una sola vez: crea la base de datos y la clave del administrador.
// Despues de usarlo, BORRA este archivo del hosting.
require __DIR__ . '/config.php';
const HASH_CODIGO = '87b9c162b7cabbeda4cc38d7c76c700280aed8d65b2edf4da54f370bd7e84f2e'; // sha256 del codigo de instalacion
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
function pag($t) { echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:sans-serif;max-width:420px;margin:20px auto;padding:0 12px">' . $t; exit; }
try { $db = tdl_db(); } catch (Throwable $e) { pag('<h3>No se pudo crear la base de datos</h3><p>' . htmlspecialchars($e->getMessage()) . '</p>'); }
$ya = false;
try { $ya = (bool)$db->query('SELECT 1 FROM admin_config WHERE id=1')->fetchColumn(); } catch (Throwable $e) {}
if ($ya) pag('<h3>Ya está instalado</h3><p>Borra <b>instalar.php</b> del hosting.</p>');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $cod = strtoupper(trim($_POST['codigo'] ?? '')); $clave = (string)($_POST['clave'] ?? '');
    if (!hash_equals(HASH_CODIGO, hash('sha256', $cod))) pag('<h3>Código de instalación incorrecto</h3><a href="">Volver</a>');
    if (strlen($clave) < 8) pag('<h3>La contraseña debe tener al menos 8 caracteres</h3><a href="">Volver</a>');
    $db->exec('CREATE TABLE IF NOT EXISTS accesos(id INTEGER PRIMARY KEY AUTOINCREMENT, usuario TEXT NOT NULL UNIQUE COLLATE NOCASE, clave_hash TEXT NOT NULL, nota TEXT, vence TEXT NOT NULL, activo INTEGER NOT NULL DEFAULT 1, fallos INTEGER NOT NULL DEFAULT 0, bloqueado_hasta TEXT, ultimo_acceso TEXT, creado TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS sesiones(token_hash TEXT PRIMARY KEY, acceso_id INTEGER NOT NULL REFERENCES accesos(id) ON DELETE CASCADE, creada TEXT NOT NULL, expira TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS admin_config(id INTEGER PRIMARY KEY CHECK(id=1), clave_hash TEXT NOT NULL, fallos INTEGER NOT NULL DEFAULT 0, bloqueado_hasta TEXT);');
    // El administrador entra con usuario edmex71 y esta contraseña (se guarda cifrada, igual que antes: hash de "edmex71:contraseña")
    $st = $db->prepare('INSERT INTO admin_config(id, clave_hash) VALUES(1, ?)'); $st->execute([password_hash('edmex71:' . $clave, PASSWORD_DEFAULT)]);
    @chmod(tdl_db_path(), 0600);
    $borrado = @unlink(__FILE__);
    pag('<h3>Listo ✅</h3><p>Entra a la herramienta con usuario <b>edmex71</b> y la contraseña que acabas de escribir.</p>' . ($borrado ? '<p>Este instalador se borró solo.</p>' : '<p><b>Borra instalar.php</b> del hosting ahora.</p>'));
}
pag('<h3>Instalar Flete TDL</h3><form method="post"><p>Código de instalación<br><input name="codigo" style="width:100%;font-size:16px" autocomplete="off"></p><p>Contraseña nueva del administrador (mínimo 8)<br><input name="clave" type="password" style="width:100%;font-size:16px" autocomplete="new-password"></p><button style="font-size:16px;padding:8px 16px">Instalar</button></form>');
