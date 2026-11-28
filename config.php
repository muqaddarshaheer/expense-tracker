<?php
// config.php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'expense_tracker');

define('APP_NAME', 'Expense Tracker');
define('BASE_URL', '/expense-tracker');

// ⬇️⬇️ Ye 3 lines zaroori hain — inke baghair error aayega
define('CURRENCY', 'Rs.');
define('CURRENCY_CODE', 'PKR');

date_default_timezone_set('Asia/Karachi');