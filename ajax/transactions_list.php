<?php
require_once __DIR__ . '/../auth.php';
$uid = $current_user_id;

$q       = trim($_GET['q'] ?? '');
$type    = $_GET['type'] ?? '';
$cat     = (int)($_GET['category'] ?? 0);
$month   = $_GET['month'] ?? '';

$where  = ['t.user_id = ?'];
$params = [$uid];
$types  = 'i';

if ($q !== '') { $where[] = '(t.description LIKE ? OR c.name LIKE ?)'; $like="%$q%"; $params[]=$like; $params[]=$like; $types.='ss'; }
if (in_array($type,['income','expense'],true)) { $where[]='t.type=?'; $params[]=$type; $types.='s'; }
if ($cat > 0) { $where[]='t.category_id=?'; $params[]=$cat; $types.='i'; }
if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) { $where[]='DATE_FORMAT(t.txn_date,"%Y-%m")=?'; $params[]=$month; $types.='s'; }

$sql = "SELECT t.*, c.name AS category_name FROM transactions t
        JOIN categories c ON c.id=t.category_id
        WHERE ".implode(' AND ',$where)."
        ORDER BY t.txn_date DESC, t.id DESC LIMIT 500";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$out = '';
foreach ($rows as $t) {
    $badge = $t['type']==='income' ? 'success' : 'danger';
    $out .= '<tr>';
    $out .= '<td>'.e($t['txn_date']).'</td>';
    $out .= '<td><span class="badge bg-'.$badge.'">'.e(ucfirst($t['type'])).'</span></td>';
    $out .= '<td>'.e($t['category_name']).'</td>';
    $out .= '<td>'.e($t['description']).'</td>';
    $out .= '<td>'.e($t['payment_method']).'</td>';
    $out .= '<td class="text-end">'.e(money($t['amount'])).'</td>';
    $out .= '<td class="text-end text-nowrap">';
    $out .= '<button class="btn btn-sm btn-outline-secondary" onclick=\'editTxn('.json_encode($t, JSON_HEX_APOS|JSON_HEX_QUOT).')\' data-bs-toggle="modal" data-bs-target="#txnModal">Edit</button> ';
    $out .= '<button class="btn btn-sm btn-outline-danger" onclick="deleteTxn('.(int)$t['id'].')">Delete</button>';
    $out .= '</td></tr>';
}
if (!$out) $out = '<tr><td colspan="7" class="text-center text-muted py-4">No transactions found.</td></tr>';

json_out(['html' => $out, 'count' => count($rows)]);