<?php
// CONTROL D'ACCÉS: s'inclou al principi de les pàgines internes.
// Si no s'ha iniciat sessió, es redirigeix al login.
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}
