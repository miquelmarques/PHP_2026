<?php
require_once __DIR__ . '/bootstrap.php';

// Només es pot tancar sessió si n'hi ha una d'iniciada
if ($auth->isLogged()) {
    $auth->logout();
}

redirect('login.php');
