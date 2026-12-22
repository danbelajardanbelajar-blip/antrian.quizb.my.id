<?php
require __DIR__ . '/includes/app.php';
if (dikirim()) {
    $_SESSION = [];
    session_destroy();
    if (isset($_POST['masuk'])) {
        ke('login.php');
    }
}
ke('index.php');
