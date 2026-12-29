<?php
require_once __DIR__ . '/../config/Database.php';
date_default_timezone_set('Asia/Dhaka');

function h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function money($cents) { return number_format($cents / 100, 2); }
function amountCents($value) {
    if (!is_string($value) && !is_int($value)) throw new InvalidArgumentException('Enter a valid amount.');
    $value = trim((string)$value);
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/D', $value)) throw new InvalidArgumentException('Enter an amount from 0 to 9,999,999.99 with at most two decimal places.');
    $parts = explode('.', $value);
    return ((int)$parts[0] * 100) + (int)str_pad($parts[1] ?? '', 2, '0');
}
function validDate($value) {
    if (!is_string($value)) throw new InvalidArgumentException('Enter a valid date.');
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value);
    if (!$d || $d->format('Y-m-d') !== $value) throw new InvalidArgumentException('Enter a valid date.');
    return $value;
}
function requiredText($value, $label, $max = 2000) {
    if (!is_string($value)) throw new InvalidArgumentException($label . ' is invalid.');
    $value = trim($value);
    if ($value === '' || strlen($value) > $max) throw new InvalidArgumentException($label . ' is required (maximum ' . $max . ' characters).');
    return $value;
}
function positiveId($value) {
    if (filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]) === false) throw new InvalidArgumentException('Invalid record ID.');
    return (int)$value;
}
function queryRows(PDO $db, $sql, $params = []) { $s=$db->prepare($sql); $s->execute($params); return $s->fetchAll(); }
function executeSql(PDO $db, $sql, $params = []) { $s=$db->prepare($sql); $s->execute($params); return $s; }
function lockSuffix(PDO $db) { return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : ''; }
function atomic(PDO $db, callable $fn) {
    $db->beginTransaction();
    try { $result=$fn(); $db->commit(); return $result; }
    catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
}
function userWithRole(PDO $db, $id, array $roles) {
    $u=queryRows($db, 'SELECT user_id,name,role FROM users WHERE user_id=?', [positiveId($id)])[0] ?? null;
    if (!$u || !in_array($u['role'],$roles,true)) throw new InvalidArgumentException('The selected user does not have the required role.');
    return $u;
}
function featureUser(PDO $db, array $roles) {
    if (empty($_SESSION['user_id'])) { header('Location: index.php?action=login'); exit; }
    try { $u=userWithRole($db,$_SESSION['user_id'],$roles); }
    catch (InvalidArgumentException $e) { http_response_code(403); exit('Access denied.'); }
    $_SESSION['role']=$u['role'];
    return $u;
}
function csrfToken() { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrfField() { return '<input type="hidden" name="csrf" value="'.h(csrfToken()).'">'; }
function requirePost() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); header('Allow: POST'); exit('POST required.'); }
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrfToken(),$_POST['csrf'])) { http_response_code(403); exit('The form expired. Reload and try again.'); }
}
function flash($type,$message) { $_SESSION['feature_flash']=['type'=>$type,'message'=>$message]; }
function redirectFeature($action,$id=null) { header('Location: index.php?action='.$action.($id ? '&id='.(int)$id : '')); exit; }
function renderFeature($view,array $data=[]) {
    extract($data, EXTR_SKIP);
    require __DIR__.'/../views/templates/header.php';
    require __DIR__.'/../views/templates/feature_header.php';
    require __DIR__.'/../views/'.$view.'.php';
    require __DIR__.'/../views/templates/footer.php';
}
