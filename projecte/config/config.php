<?php
// Gestió d'errors: s'ha de carregar primer, perquè si la connexió falla es mostri la pàgina d'error
require_once __DIR__ . "/../error.php";

$url = "localhost";
$userbd = "root";
$passwodb = "";
$nombredb = "athnet";
$conn = mysqli_connect($url, $userbd, $passwodb, $nombredb);
if (!$conn) {
    header("Location: error.php?codi=bd");
    exit;
}
global $conn;

require_once __DIR__ . "/usuari/usuari.php";
require_once __DIR__ . "/competicions/competicio.php";
require_once __DIR__ . "/activitat/activitat.php";
require_once __DIR__ . "/administracio/administracio.php";
require_once __DIR__ . "/resultats/resultats.php";

function h($v) {
  # Escapa un valor per mostrar-lo en HTML
  return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
