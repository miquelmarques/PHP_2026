<?php
# Funcions d'usuaris: sessió, registre, rols i gestió dels membres d'un club

// Inicia la sessió amb el correu i la contrasenya del formulari.
// Si va bé, va al perfil. Si no, retorna la llista d'errors.
function login_athnet()
{
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $errors = [];

  // 1. Camps buits i format del correu
  if (esta_buit($email)) {
    $errors[] = missatge_error('camp_buit', 'Correu electrònic');
  } elseif (!es_email_valid($email)) {
    $errors[] = missatge_error('email_no_valid');
  }
  if (esta_buit($password)) {
    $errors[] = missatge_error('camp_buit', 'Contrasenya');
  }
  if (count($errors) > 0) {
    return $errors;
  }

  // 2. L'usuari existeix?
  $usuari = Get_UserByEmail($email);
  if (!$usuari) {
    return [missatge_error('usuari_no_existeix', '', $email)];
  }

  // 3. La contrasenya és correcta?
  if (!password_verify($password, $usuari['password'])) {
    return [missatge_error('contrasenya_incorrecta')];
  }

  $_SESSION['user'] = $usuari['id_usuari'];
  header("Location: profile.php");
  exit;
}

// Crea un compte nou amb les dades del formulari de registre.
// Si va bé, retorna una llista buida. Si no, retorna la llista d'errors.
function register_athnet()
{
  global $conn;

  $nom = trim($_POST['nom'] ?? '');
  $cognoms = trim($_POST['cognoms'] ?? '');
  $username = trim($_POST['username'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $password_confirm = $_POST['password_confirm'] ?? '';
  $data_naixement = $_POST['data_naixement'] ?? '';
  $nom_club = trim($_POST['club'] ?? '');
  $errors = [];

  // 1. Nom i cognoms
  if (esta_buit($nom)) {
    $errors[] = missatge_error('camp_buit', 'Nom');
  } elseif (es_massa_llarg($nom, 50)) {
    $errors[] = missatge_error('massa_llarg', 'Nom', 50);
  }
  if (esta_buit($cognoms)) {
    $errors[] = missatge_error('camp_buit', 'Cognoms');
  } elseif (es_massa_llarg($cognoms, 100)) {
    $errors[] = missatge_error('massa_llarg', 'Cognoms', 100);
  }

  // 2. Nom d'usuari: obligatori, sense espais ni símbols estranys, i que no estigui agafat
  if (esta_buit($username)) {
    $errors[] = missatge_error('camp_buit', "Nom d'usuari");
  } elseif (es_massa_llarg($username, 50)) {
    $errors[] = missatge_error('massa_llarg', "Nom d'usuari", 50);
  } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
    $errors[] = missatge_error('username_no_valid');
  } elseif (Exists_Username($username)) {
    $errors[] = missatge_error('username_repetit', '', $username);
  }

  // 3. Correu: obligatori, amb format vàlid, i que no tingui ja un compte
  if (esta_buit($email)) {
    $errors[] = missatge_error('camp_buit', 'Correu electrònic');
  } elseif (!es_email_valid($email)) {
    $errors[] = missatge_error('email_no_valid');
  } elseif (Exists_Email($email)) {
    $errors[] = missatge_error('email_repetit', '', $email);
  }

  // 4. Contrasenya: mínim 8 caràcters i les dues iguals
  if (esta_buit($password)) {
    $errors[] = missatge_error('camp_buit', 'Contrasenya');
  } elseif (mb_strlen($password) < 8) {
    $errors[] = missatge_error('contrasenya_curta');
  } elseif ($password !== $password_confirm) {
    $errors[] = missatge_error('contrasenyes_diferents');
  }

  // 5. Data de naixement: obligatòria, data real i no del futur
  if (esta_buit($data_naixement)) {
    $errors[] = missatge_error('camp_buit', 'Data de naixement');
  } elseif (!es_data_valida($data_naixement)) {
    $errors[] = missatge_error('data_no_valida', 'Data de naixement');
  } elseif ($data_naixement > date('Y-m-d')) {
    $errors[] = missatge_error('data_futura');
  }

  // 6. Club (opcional): si s'escriu, ha d'existir
  $id_club = null;
  if (!esta_buit($nom_club)) {
    $id_club = Get_ClubIdByName($nom_club);
    if ($id_club === null) {
      $errors[] = missatge_error('club_no_existeix', '', $nom_club);
    }
  }

  // 7. Termes i condicions
  if (!isset($_POST['terms'])) {
    $errors[] = missatge_error('termes_no_acceptats');
  }

  if (count($errors) > 0) {
    return $errors;
  }

  // Tot correcte: es desa l'usuari (la contrasenya, xifrada)
  $password_xifrada = password_hash($password, PASSWORD_DEFAULT);
  $sql = "INSERT INTO usuari (nom, cognoms, username, email, password, data_naixement, id_club)
          VALUES (?, ?, ?, ?, ?, ?, ?)";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ssssssi", $nom, $cognoms, $username, $email, $password_xifrada, $data_naixement, $id_club);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);

  if (!$ok) {
    return [missatge_error('no_desat')];
  }
  return [];
}

// Usuari amb aquest correu (id i contrasenya xifrada), o null si no existeix
function Get_UserByEmail($email)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT id_usuari, password FROM usuari WHERE email = ?");
  mysqli_stmt_bind_param($stmt, "s", $email);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $usuari = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $usuari ?: null;
}

// Hi ha algun usuari amb aquest nom d'usuari?
function Exists_Username($username)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM usuari WHERE username = ?");
  mysqli_stmt_bind_param($stmt, "s", $username);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $existeix = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $existeix;
}

// Hi ha algun usuari amb aquest correu?
function Exists_Email($email)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM usuari WHERE email = ?");
  mysqli_stmt_bind_param($stmt, "s", $email);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $existeix = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $existeix;
}

// Id del club amb aquest nom, o null si no existeix
function Get_ClubIdByName($nom)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT id_club FROM club WHERE nom = ?");
  mysqli_stmt_bind_param($stmt, "s", $nom);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $club = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  if (!$club) {
    return null;
  }
  return (int) $club['id_club'];
}
function get_UserInfo($user)
{
  global $conn;
  $sql = "SELECT u.*, c.nom AS nom_club
          FROM usuari u
          LEFT JOIN club c ON u.id_club = c.id_club
          WHERE u.id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $user);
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


# ---------- Perfil públic i seguiment ----------

// Inicials per a l'avatar: "Marc García" → "MG"
function inicials($nom, $cognoms)
{
  return strtoupper(mb_substr($nom, 0, 1) . mb_substr($cognoms, 0, 1));
}

// L'usuari $id_seguidor segueix l'usuari $id_seguit?
function Is_Following($id_seguidor, $id_seguit)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM segueix WHERE id_seguidor = ? AND id_seguit = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_seguidor, $id_seguit);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $segueix = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $segueix;
}

function Follow_User($id_seguidor, $id_seguit)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "INSERT INTO segueix (id_seguidor, id_seguit) VALUES (?, ?)");
  mysqli_stmt_bind_param($stmt, "ii", $id_seguidor, $id_seguit);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

function Unfollow_User($id_seguidor, $id_seguit)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "DELETE FROM segueix WHERE id_seguidor = ? AND id_seguit = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_seguidor, $id_seguit);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

// Quants usuaris segueixen aquest usuari?
function Count_Followers($id_usuari)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM segueix WHERE id_seguit = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $fila = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return (int) $fila['total'];
}


# ---------- Gestió d'usuaris (panell d'administració) ----------

// Usuaris que coincideixen amb la cerca (nom, cognoms, nom d'usuari o correu).
// Amb la cerca buida surten tots. Ordre: primer els administradors, després per cognoms.
function Search_Users($cerca)
{
  global $conn;
  $patro = "%" . $cerca . "%";
  $sql = "SELECT u.id_usuari, u.nom, u.cognoms, u.username, u.email, u.rol,
                 c.nom AS nom_club,
                 ga.id_club AS club_que_gestiona
          FROM usuari u
          LEFT JOIN club c ON c.id_club = u.id_club
          LEFT JOIN club ga ON ga.id_admin = u.id_usuari
          WHERE CONCAT(u.nom, ' ', u.cognoms) LIKE ? OR u.username LIKE ? OR u.email LIKE ?
          ORDER BY u.rol = 'admin' DESC, u.cognoms, u.nom";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "sss", $patro, $patro, $patro);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $usuaris = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $usuaris;
}

// Canvia el rol d'un usuari ('usuari' o 'admin')
function Update_UserRole($id_usuari, $rol)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "UPDATE usuari SET rol = ? WHERE id_usuari = ?");
  mysqli_stmt_bind_param($stmt, "si", $rol, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

// Xifres del resum del panell: usuaris, administradors i inscripcions
function Get_AdminSummary()
{
  global $conn;
  $sql = "SELECT (SELECT COUNT(*) FROM usuari) AS usuaris,
                 (SELECT COUNT(*) FROM usuari WHERE rol = 'admin') AS administradors,
                 (SELECT COUNT(*) FROM inscripcio) AS inscripcions,
                 (SELECT COUNT(*) FROM club) AS clubs,
                 (SELECT COUNT(*) FROM competicio) AS competicions";
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_assoc($result);
}

// Tots els clubs, amb el nom de qui els gestiona ara (si en tenen)
function Get_ClubsWithAdmin()
{
  global $conn;
  $sql = "SELECT c.id_club, c.nom, c.id_admin, u.nom AS gestor_nom, u.cognoms AS gestor_cognoms
          FROM club c
          LEFT JOIN usuari u ON u.id_usuari = c.id_admin
          ORDER BY c.nom";
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Fa que l'usuari gestioni el club $id_club (0 = no en gestiona cap).
// Cada club té un sol gestor: si en tenia un altre, deixa de ser-ho.
// El gestor passa a ser membre del club que gestiona.
function Set_ClubManager($id_usuari, $id_club)
{
  global $conn;

  // 1. L'usuari deixa de gestionar el club que tenia (només en pot gestionar un)
  $stmt = mysqli_prepare($conn, "UPDATE club SET id_admin = NULL WHERE id_admin = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  if (!$ok || $id_club === 0) {
    return $ok;
  }

  // 2. Passa a ser el gestor del club nou
  $stmt = mysqli_prepare($conn, "UPDATE club SET id_admin = ? WHERE id_club = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_club);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  if (!$ok) {
    return false;
  }

  // 3. I a ser-ne membre
  $stmt = mysqli_prepare($conn, "UPDATE usuari SET id_club = ? WHERE id_usuari = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_club, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

// Crea un club nou (sense gestor: s'assigna després des de la llista d'usuaris)
function New_Club($nom, $ciutat)
{
  global $conn;
  $stmt = mysqli_prepare($conn, "INSERT INTO club (nom, ciutat) VALUES (?, ?)");
  mysqli_stmt_bind_param($stmt, "ss", $nom, $ciutat);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

// Els últims usuaris que s'han registrat (per a l'inici de l'administrador)
function Get_LatestUsers($limit)
{
  global $conn;
  $sql = "SELECT u.id_usuari, u.nom, u.cognoms, u.username, u.data_registre, c.nom AS nom_club
          FROM usuari u
          LEFT JOIN club c ON c.id_club = u.id_club
          ORDER BY u.data_registre DESC, u.id_usuari DESC
          LIMIT ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $limit);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $usuaris = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $usuaris;
}


# ---------- Editar el propi perfil (edit_profile.php) ----------

// Desa les dades personals de l'usuari. Retorna la llista d'errors (buida si tot ha anat bé).
function update_profile_athnet($id_usuari)
{
  global $conn;
  $actual = get_UserInfo($id_usuari);

  $nom = trim($_POST['nom'] ?? '');
  $cognoms = trim($_POST['cognoms'] ?? '');
  $username = trim($_POST['username'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $data_naixement = $_POST['data_naixement'] ?? '';
  $errors = [];

  // 1. Nom i cognoms
  if (esta_buit($nom)) {
    $errors[] = missatge_error('camp_buit', 'Nom');
  } elseif (es_massa_llarg($nom, 50)) {
    $errors[] = missatge_error('massa_llarg', 'Nom', 50);
  }
  if (esta_buit($cognoms)) {
    $errors[] = missatge_error('camp_buit', 'Cognoms');
  } elseif (es_massa_llarg($cognoms, 100)) {
    $errors[] = missatge_error('massa_llarg', 'Cognoms', 100);
  }

  // 2. Nom d'usuari: només es mira si està repetit quan l'ha canviat
  if (esta_buit($username)) {
    $errors[] = missatge_error('camp_buit', "Nom d'usuari");
  } elseif (es_massa_llarg($username, 50)) {
    $errors[] = missatge_error('massa_llarg', "Nom d'usuari", 50);
  } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
    $errors[] = missatge_error('username_no_valid');
  } elseif (strtolower($username) !== strtolower($actual['username']) && Exists_Username($username)) {
    $errors[] = missatge_error('username_repetit', '', $username);
  }

  // 3. Correu
  if (esta_buit($email)) {
    $errors[] = missatge_error('camp_buit', 'Correu electrònic');
  } elseif (!es_email_valid($email)) {
    $errors[] = missatge_error('email_no_valid');
  } elseif (strtolower($email) !== strtolower($actual['email']) && Exists_Email($email)) {
    $errors[] = missatge_error('email_repetit', '', $email);
  }

  // 4. Data de naixement
  if (esta_buit($data_naixement)) {
    $errors[] = missatge_error('camp_buit', 'Data de naixement');
  } elseif (!es_data_valida($data_naixement)) {
    $errors[] = missatge_error('data_no_valida', 'Data de naixement');
  } elseif ($data_naixement > date('Y-m-d')) {
    $errors[] = missatge_error('data_futura');
  }

  // 5. Club: qui gestiona un club no el pot canviar (ha de continuar sent-ne membre)
  if (Get_ClubFromAdmin($id_usuari)) {
    $id_club = $actual['id_club'];
  } else {
    $id_club = (int) ($_POST['id_club'] ?? 0);
    if ($id_club === 0) {
      $id_club = null;   // sense club
    } elseif (!in_array($id_club, array_column(Get_ClubsWithAdmin(), 'id_club'))) {
      $errors[] = missatge_error('opcio_no_valida', 'Club');
    }
  }

  if (count($errors) > 0) {
    return $errors;
  }

  $sql = "UPDATE usuari SET nom = ?, cognoms = ?, username = ?, email = ?, data_naixement = ?, id_club = ?
          WHERE id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "sssssii", $nom, $cognoms, $username, $email, $data_naixement, $id_club, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);

  if (!$ok) {
    return [missatge_error('no_desat')];
  }
  return [];
}

// Canvia la contrasenya: cal escriure l'actual i la nova dues vegades.
function change_password_athnet($id_usuari)
{
  global $conn;
  $usuari = get_UserInfo($id_usuari);

  $actual = $_POST['password_actual'] ?? '';
  $nova = $_POST['password'] ?? '';
  $repetida = $_POST['password_confirm'] ?? '';

  if (esta_buit($actual)) return [missatge_error('camp_buit', 'Contrasenya actual')];
  if (!password_verify($actual, $usuari['password'])) return [missatge_error('contrasenya_actual')];
  if (esta_buit($nova)) return [missatge_error('camp_buit', 'Contrasenya nova')];
  if (mb_strlen($nova) < 8) return [missatge_error('contrasenya_curta')];
  if ($nova !== $repetida) return [missatge_error('contrasenyes_diferents')];

  $xifrada = password_hash($nova, PASSWORD_DEFAULT);
  $stmt = mysqli_prepare($conn, "UPDATE usuari SET password = ? WHERE id_usuari = ?");
  mysqli_stmt_bind_param($stmt, "si", $xifrada, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);

  if (!$ok) {
    return [missatge_error('no_desat')];
  }
  return [];
}
