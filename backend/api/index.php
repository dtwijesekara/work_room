<?php
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
header('Content-Type: application/json; charset=utf-8');
// The frontend uses a same-origin relative API URL, so CORS is not required.
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/database.php';

function respond($success, $message, $data = null, $errors = null, $code = 200) {
    http_response_code($code);
    echo json_encode(['success'=>$success, 'message'=>$message, 'data'=>$data, 'errors'=>$errors]);
    exit;
}
function body() {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function needLogin() {
    if (empty($_SESSION['user'])) respond(false, 'Please log in.', null, ['auth'=>'Login required'], 401);
    global $pdo;
    $user = getOne($pdo, "SELECT auth_id,email,user_role AS role,freelancer_id,client_id,staff_id FROM auth_account WHERE auth_id=?", [$_SESSION['user']['auth_id']]);
    if (!$user || !activeAccount($pdo, $user)) {
        unset($_SESSION['user']);
        respond(false, 'Account is unavailable.', null, null, 403);
    }
    return $user;
}
function activeAccount($pdo, $user) {
    if ($user['role'] === 'Client') {
        $row = getOne($pdo, "SELECT account_status FROM client WHERE client_id=?", [$user['client_id']]);
    } elseif ($user['role'] === 'Freelancer') {
        $row = getOne($pdo, "SELECT account_status FROM freelancer WHERE freelancer_id=?", [$user['freelancer_id']]);
    } else {
        $row = getOne($pdo, "SELECT staff_role FROM staff_member WHERE staff_id=?", [$user['staff_id']]);
        return $row && $row['staff_role'] === $user['role'];
    }
    return $row && $row['account_status'] === 'Active';
}
function needRole($roles) {
    $u = needLogin();
    if (!in_array($u['role'], (array)$roles, true)) respond(false, 'You are not allowed to do this.', null, ['role'=>'Permission denied'], 403);
    return $u;
}
function csrfCheck() {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token))
        respond(false, 'Security token is missing or invalid.', null, ['csrf'=>'Refresh the page and try again'], 403);
}
function cleanText($value, $max, $field) {
    $value = trim((string)$value);
    $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    if ($value === '' || $length > $max) respond(false, 'Please check the form.', null, [$field=>"Required, maximum {$max} characters"], 422);
    return $value;
}
function idValue($value, $field) {
    if (filter_var($value, FILTER_VALIDATE_INT) === false || (int)$value < 1) respond(false, 'Invalid ID.', null, [$field=>'A positive number is required'], 422);
    return (int)$value;
}
function moneyValue($value) {
    if (!is_scalar($value) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/', (string)$value) || (float)$value <= 0)
        respond(false,'Enter a positive LKR amount with up to two decimal places.',null,null,422);
    return (string)$value;
}
function runOut($pdo, $sql, $params, $outName) {
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_values($params));
    do { $stmt->fetchAll(); } while ($stmt->nextRowset());
    $stmt->closeCursor();
    $result = $pdo->query("SELECT " . $outName . " AS new_id")->fetch();
    return (int)$result['new_id'];
}
function getOne($pdo, $sql, $params=[]) {
    $s=$pdo->prepare($sql); $s->execute($params); return $s->fetch();
}
function getAll($pdo, $sql, $params=[]) {
    $s=$pdo->prepare($sql); $s->execute($params); return $s->fetchAll();
}

$method = $_SERVER['REQUEST_METHOD'];
$path = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$parts = explode('/', $path);
$resource = $_GET['route'] ?? end($parts);
$input = body();

try {
    // Route files are split by team member (see backend/api/routes/).
    require __DIR__ . '/routes/auth.php';
    require __DIR__ . '/routes/public.php';
    require __DIR__ . '/routes/client.php';
    require __DIR__ . '/routes/freelancer.php';
    require __DIR__ . '/routes/staff.php';

    respond(false,'Endpoint not found.',null,null,404);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $debug = isset($config) && !empty($config['debug']);
    $msg = $e instanceof PDOException ? 'The database rejected the request. Check the database schema, stored procedures, and submitted values.' : 'The server could not complete the request.';
    if ($e instanceof PDOException && in_array((string)$e->getCode(), ['45000','23000','22001','22003','22007'], true)) {
        $rule = (string)$e->getCode()==='45000' ? ($e->errorInfo[2] ?? 'Business rule rejected the request.') : 'Invalid or duplicate data. Check the submitted values.';
        respond(false,$rule,null,null,422);
    }
    $details = $debug ? $e->getMessage() : $msg;
    respond(false,$msg,null,['request'=>$details],500);
}
