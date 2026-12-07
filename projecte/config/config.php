<?php
$url = "localhost";
$userbd = "root";
$passwodb = "";
$nombredb = "athnet";
$conn = mysqli_connect($url, $userbd, $passwodb, $nombredb) or die("Problemas con la connexion BD");
global $conn;

require_once __DIR__ . "/usuari/usuari.php";
require_once __DIR__ . "/competicions/competicio.php";
require_once __DIR__ . "/activitat/activitat.php";
require_once __DIR__ . "/administracio/administracio.php";

function h($v) {
  # Escapa un valor per mostrar-lo en HTML
  return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
