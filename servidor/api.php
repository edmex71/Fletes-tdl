<?php
// Backend de acceso de Flete TDL (reemplaza a Supabase). Mismas funciones y mismas respuestas:
// login, validar, admin_listar, admin_guardar, admin_desactivar.
require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function salida($a) { echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); salida(['ok' => false]); }
$fn = $_GET['fn'] ?? '';
$p = json_decode(file_get_contents('php://input'), true);
if (!is_array($p)) { http_response_code(400); salida(['ok' => false]); }
try { $db = tdl_db(); } catch (Throwable $e) { http_response_code(500); salida(['ok' => false, 'error' => 'Servidor sin configurar']); }
try { $db->query('SELECT 1 FROM admin_config LIMIT 1'); } catch (Throwable $e) { http_response_code(500); salida(['ok' => false, 'error' => 'Servidor sin instalar']); }

function s($v) { return is_string($v) ? $v : ''; }
// Clave falsa para igualar el tiempo cuando el usuario no existe
const HASH_FALSO = '$2y$10$XGbMnt1wC3Sz19LXb/0MKul2em7d.CimJqW4rufScUcgU3reNgi.e';

function es_admin($db, $clave) {
    $c = $db->query('SELECT * FROM admin_config WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    if (!$c) return false;
    if ($c['bloqueado_hasta'] && $c['bloqueado_hasta'] > tdl_ahora()) return false;
    if (password_verify($clave, $c['clave_hash'])) {
        $db->exec('UPDATE admin_config SET fallos=0, bloqueado_hasta=NULL WHERE id=1');
        return true;
    }
    if ($c['fallos'] + 1 >= 10) {
        $st = $db->prepare('UPDATE admin_config SET fallos=0, bloqueado_hasta=? WHERE id=1'); $st->execute([tdl_mas(600)]);
    } else {
        $db->exec('UPDATE admin_config SET fallos=fallos+1, bloqueado_hasta=NULL WHERE id=1');
    }
    return false;
}
$ERR_ADMIN = ['ok' => false, 'error' => 'Clave de administrador incorrecta'];

switch ($fn) {
case 'login':
    $u = strtolower(trim(s($p['p_usuario'] ?? ''))); $clave = s($p['p_clave'] ?? '');
    $st = $db->prepare('SELECT * FROM accesos WHERE lower(usuario)=?'); $st->execute([$u]);
    $a = $st->fetch(PDO::FETCH_ASSOC);
    if (!$a) { password_verify($clave, HASH_FALSO); salida(['ok' => false, 'error' => 'Usuario o contraseña incorrectos']); }
    if ($a['bloqueado_hasta'] && $a['bloqueado_hasta'] > tdl_ahora()) salida(['ok' => false, 'error' => 'Demasiados intentos. Espera unos minutos']);
    if (!password_verify($clave, $a['clave_hash'])) {
        if ($a['fallos'] + 1 >= 5) { $st = $db->prepare('UPDATE accesos SET fallos=0, bloqueado_hasta=? WHERE id=?'); $st->execute([tdl_mas(900), $a['id']]); }
        else { $st = $db->prepare('UPDATE accesos SET fallos=fallos+1, bloqueado_hasta=NULL WHERE id=?'); $st->execute([$a['id']]); }
        salida(['ok' => false, 'error' => 'Usuario o contraseña incorrectos']);
    }
    if (!$a['activo']) salida(['ok' => false, 'error' => 'Acceso desactivado']);
    if ($a['vence'] <= tdl_ahora()) salida(['ok' => false, 'error' => 'Tu acceso venció']);
    $exp = min($a['vence'], tdl_mas(7 * 86400));
    $token = bin2hex(random_bytes(24));
    $st = $db->prepare('INSERT INTO sesiones(token_hash, acceso_id, creada, expira) VALUES(?,?,?,?)');
    $st->execute([hash('sha256', $token), $a['id'], tdl_ahora(), $exp]);
    $st = $db->prepare('UPDATE accesos SET fallos=0, bloqueado_hasta=NULL, ultimo_acceso=? WHERE id=?'); $st->execute([tdl_ahora(), $a['id']]);
    salida(['ok' => true, 'token' => $token, 'vence' => $a['vence'], 'expira' => $exp]);

case 'validar':
    $t = s($p['p_token'] ?? '');
    if (!preg_match('/^[0-9a-f]{48}$/', $t)) salida(['ok' => false]);
    $st = $db->prepare('SELECT s.expira, a.vence, a.activo FROM sesiones s JOIN accesos a ON a.id=s.acceso_id WHERE s.token_hash=?');
    $st->execute([hash('sha256', $t)]); $r = $st->fetch(PDO::FETCH_ASSOC);
    $ahora = tdl_ahora();
    if (!$r || !$r['activo'] || $r['expira'] <= $ahora || $r['vence'] <= $ahora) salida(['ok' => false]);
    salida(['ok' => true, 'vence' => $r['vence']]);

case 'admin_listar':
    if (!es_admin($db, s($p['p_admin'] ?? ''))) salida($ERR_ADMIN);
    $rows = $db->query('SELECT a.usuario, a.nota, a.vence, a.activo, a.ultimo_acceso,
        (SELECT COUNT(*) FROM sesiones s WHERE s.acceso_id=a.id) AS entradas FROM accesos a ORDER BY a.creado DESC')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) { $r['activo'] = (bool)$r['activo']; $r['entradas'] = (int)$r['entradas']; } unset($r);
    salida(['ok' => true, 'accesos' => $rows]);

case 'admin_guardar':
    if (!es_admin($db, s($p['p_admin'] ?? ''))) salida($ERR_ADMIN);
    $u = trim(s($p['p_usuario'] ?? '')); $clave = s($p['p_clave'] ?? ''); $vence = tdl_iso(s($p['p_vence'] ?? ''));
    $nota = isset($p['p_nota']) && is_string($p['p_nota']) ? $p['p_nota'] : null;
    if ($u === '' || !$vence) salida(['ok' => false, 'error' => 'Faltan datos']);
    $st = $db->prepare('SELECT id FROM accesos WHERE lower(usuario)=?'); $st->execute([strtolower($u)]);
    $id = $st->fetchColumn();
    if ($id) {
        if ($clave !== '') {
            $st = $db->prepare('UPDATE accesos SET vence=?, activo=1, nota=COALESCE(?,nota), clave_hash=?, fallos=0, bloqueado_hasta=NULL WHERE id=?');
            $st->execute([$vence, $nota, password_hash($clave, PASSWORD_DEFAULT), $id]);
        } else {
            $st = $db->prepare('UPDATE accesos SET vence=?, activo=1, nota=COALESCE(?,nota), fallos=0, bloqueado_hasta=NULL WHERE id=?');
            $st->execute([$vence, $nota, $id]);
        }
    } else {
        if ($clave === '') salida(['ok' => false, 'error' => 'Falta la contraseña']);
        $st = $db->prepare('INSERT INTO accesos(usuario, clave_hash, vence, nota, creado) VALUES(?,?,?,?,?)');
        $st->execute([$u, password_hash($clave, PASSWORD_DEFAULT), $vence, $nota, tdl_ahora()]);
    }
    salida(['ok' => true]);

case 'admin_desactivar':
    if (!es_admin($db, s($p['p_admin'] ?? ''))) salida($ERR_ADMIN);
    $st = $db->prepare('UPDATE accesos SET activo=0 WHERE lower(usuario)=?'); $st->execute([strtolower(trim(s($p['p_usuario'] ?? '')))]);
    salida(['ok' => true]);

default:
    http_response_code(404); salida(['ok' => false]);
}
