<?php
# Funcions d'usuaris: sessió, registre, rols i gestió dels membres d'un club

function login_athnet()
{
  global $conn;
  if (!isset($_POST["email"], $_POST["password"])) {
    return 1;
  }

  $stmt = mysqli_prepare($conn, "SELECT id_usuari, password FROM usuari WHERE email = ?");
  if (!$stmt) {
    die("Problemes en iniciar sessió: " . mysqli_error($conn));
  }

  mysqli_stmt_bind_param($stmt, "s", $_POST["email"]);
  if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    die("Problemes en iniciar sessió: " . $error);
  }

  mysqli_stmt_bind_result($stmt, $id_usuari, $password_hash);
  if (mysqli_stmt_fetch($stmt) && password_verify($_POST["password"], $password_hash)) {
    $_SESSION["user"] = $id_usuari;
    mysqli_stmt_close($stmt);
    header("Location: profile.php");
    exit;
  }

  mysqli_stmt_close($stmt);
  return 1;
}
function register_athnet()
{
  global $conn;

  $required = ['nom', 'cognoms', 'username', 'email', 'password', 'password_confirm', 'data_naixement'];
  foreach ($required as $field) {
    if (empty($_POST[$field])) {
      return 0;
    }
  }

  if ($_POST['password'] !== $_POST['password_confirm']) {
    return 0;
  }

  $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
  $club = isset($_POST['grup']) ? $_POST['grup'] : "N/A";

  $sql = "INSERT INTO usuari (nom, cognoms, username, email, password, data_naixement, id_club)
            VALUES (?, ?, ?, ?, ?, ?, (SELECT id_club FROM club WHERE nom = ?))";

  $stmt = mysqli_prepare($conn, $sql);
  if (!$stmt) {
    return 0;
  }

  mysqli_stmt_bind_param(
    $stmt,
    "sssssss",
    $_POST['nom'],
    $_POST['cognoms'],
    $_POST['username'],
    $_POST['email'],
    $password,
    $_POST['data_naixement'],
    $club
  );

  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);

  return $ok ? 1 : 0;
}
function get_UserInfo()
{
  global $conn;
  $sql = "SELECT u.*, c.nom AS nom_club
          FROM usuari u
          LEFT JOIN club c ON u.id_club = c.id_club
          WHERE u.id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $var = mysqli_fetch_array($result);
  mysqli_stmt_close($stmt);
  return $var;
}

function Is_Admin() {
  # Retorna true si l'usuari amb sessió iniciada té rol d'administrador
  global $conn;
  if (session_status() === PHP_SESSION_NONE) session_start();
  if (!isset($_SESSION['user'])) return false;
  $stmt = mysqli_prepare($conn, "SELECT rol FROM usuari WHERE id_usuari = ?");
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  mysqli_stmt_bind_result($stmt, $rol);
  $ok = mysqli_stmt_fetch($stmt) && in_array(strtolower(trim($rol)), ['admin', 'administrador'], true);
  mysqli_stmt_close($stmt);
  return $ok;
}

# ---------- Administració de clubs ----------
# L'administrador d'un club és l'usuari indicat a club.id_admin

function Is_ClubAdmin() {
  # Retorna true si l'usuari amb sessió iniciada administra un club
  global $conn;
  if (session_status() === PHP_SESSION_NONE) session_start();
  if (!isset($_SESSION['user'])) return false;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM club WHERE id_admin = ?");
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $ok = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $ok;
}

function Get_ClubFromAdmin($id_usuari) {
  # Club que administra l'usuari (o null si no n'administra cap)
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT * FROM club WHERE id_admin = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $club = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $club ?: null;
}

function Get_ClubMembers($id_club) {
  # Usuaris que formen part del club, amb el nombre d'activitats de cadascun
  global $conn;
  $sql = "SELECT u.id_usuari, u.nom, u.cognoms, u.username, u.email,
                 DATE_FORMAT(u.data_registre, '%d/%m/%Y') AS data_registre_fmt,
                 (SELECT COUNT(*) FROM activitat a WHERE a.id_usuari = u.id_usuari) AS activitats
          FROM usuari u
          WHERE u.id_club = ?
          ORDER BY u.cognoms, u.nom";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_club);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $membres = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $membres;
}

function Get_UserByUsername($username) {
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT id_usuari, nom, cognoms, username, id_club FROM usuari WHERE username = ?");
  mysqli_stmt_bind_param($stmt, "s", $username);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $usuari = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $usuari ?: null;
}

function Is_ClubMember($id_usuari, $id_club) {
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM usuari WHERE id_usuari = ? AND id_club = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_club);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $ok = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $ok;
}

function Add_UserToClub($id_usuari, $id_club) {
  # Només s'afegeixen usuaris que encara no tenen club
  global $conn;
  $stmt = mysqli_prepare($conn, "UPDATE usuari SET id_club = ? WHERE id_usuari = ? AND id_club IS NULL");
  mysqli_stmt_bind_param($stmt, "ii", $id_club, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

function Remove_UserFromClub($id_usuari, $id_club) {
  global $conn;
  $stmt = mysqli_prepare($conn, "UPDATE usuari SET id_club = NULL WHERE id_usuari = ? AND id_club = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_club);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}
