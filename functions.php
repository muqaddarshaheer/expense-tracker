<?php
require_once __DIR__ . '/db.php';

function e($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

function redirect($p) { header('Location: ' . $p); exit; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf($t) {
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t ?? '');
}

function set_flash($type, $msg) { $_SESSION['flash'] = ['type'=>$type, 'msg'=>$msg]; }
function get_flash() {
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

// Pakistani Rupee formatting
function money($amount) {
    return CURRENCY . ' ' . number_format((float)$amount, 2);
}

// Short format: Rs. 12.5K / Rs. 1.2M
function money_short($amount) {
    $a = (float)$amount;
    if ($a >= 10000000) return CURRENCY . ' ' . number_format($a/10000000, 2) . ' Cr';
    if ($a >= 100000)   return CURRENCY . ' ' . number_format($a/100000, 2) . ' Lac';
    if ($a >= 1000)     return CURRENCY . ' ' . number_format($a/1000, 1) . 'K';
    return CURRENCY . ' ' . number_format($a, 2);
}

function valid_date($d) {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

// JSON response helper for AJAX
function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}