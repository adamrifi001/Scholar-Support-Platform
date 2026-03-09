<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/constants.php';

require_once __DIR__ . '/config.db.php';

require_once __DIR__ . '/functions.php';

require_once __DIR__ . '/db.php';

require_once __DIR__ . '/auth.php';

$db = new Database();
$auth = new Auth($db);