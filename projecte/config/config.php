<?php
$url = "localhost";
$userbd = "root";
$passwodb = "";
$nombredb = "athnet";
$conn = mysqli_connect($url, $userbd, $passwodb, $nombredb) or die("Problemas con la connexion BD");
global $conn;

require_once __DIR__ . "/activitat/activitat.php";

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
function get_CompetitionInfo()
{
  global $conn;
  $sql = "SELECT * FROM competicio LIMIT 2";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $var = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $var;
}
function get_ActivitiesUser()
{
  # Activitats que realitza el usuar
  global $conn;
  $sql = "SELECT a.*, c.nom AS titol, c.data AS data,
                 d.nom AS disciplina, d.categoria, d.tipus_resultat, d.distancia_km AS distancia
          FROM activitat a
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $var = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $var;
}
function get_SumaryActivitiesKm()
{
  global $conn;
  # Km de les disciplines de temps (la distància la fixa la disciplina)
  $sql = "SELECT COALESCE(SUM(d.distancia_km), 0) AS total
          FROM activitat a
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $row = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return (float) $row['total'];
}

function get_SumaryActivities()
{
  global $conn;
  $sql = "SELECT COUNT(*) AS total FROM activitat WHERE id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $row = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return (float) $row['total'];
}
function get_PBActivitat()
{
  # PB de l'usuari: l'activitat de temps amb millor ritme (durada / distància de la disciplina)
  global $conn;
  $sql = "SELECT a.id_activitat, a.durada, a.marca, c.data AS data,
                 d.nom AS disciplina, d.tipus_resultat, d.distancia_km AS distancia
          FROM activitat a
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ? AND d.tipus_resultat = 'temps'
          ORDER BY a.durada / d.distancia_km ASC
          LIMIT 1";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $pb = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $pb ?: null;
}
function get_NewestActivites()
{
  global $conn;
  $sql = "SELECT a.*, c.nom AS titol, c.data AS data,
                 d.nom AS disciplina, d.categoria, d.tipus_resultat, d.distancia_km AS distancia
          FROM activitat a
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ?
          ORDER BY c.data LIMIT 10";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $_SESSION['user']);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $var = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $var;
}
  function NewActivity($user, $id_competicio, $id_disciplina, $durada, $marca)
  {
    # Tota activitat ha d'anar vinculada a una inscripció de l'usuari.
    # La data de l'activitat és la de la competició (es llegeix de competicio.data).
    # La disciplina fixa la distància i diu si es guarda un temps o una marca.
    global $conn;
    if (!Is_CompetitionAvailableForActivity($user, $id_competicio)) {
      return "Has de triar una competició disputada, on estiguis inscrit/a i que encara no tingui activitat.";
    }
    [$error, $durada, $marca] = Validate_ActivityResult($id_disciplina, $durada, $marca);
    if ($error) {
      return $error;
    }
    $stmt = mysqli_prepare(
      $conn,
      "INSERT INTO activitat (id_usuari, id_competicio, id_disciplina, durada, marca)
           VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, "iiidd", $user, $id_competicio, $id_disciplina, $durada, $marca);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return null;
  }
function Get_ActivitiesFromAllUsers($user){
  global $conn;
  $sql = "SELECT a.id_activitat, c.nom AS titol, c.data AS data, a.durada, a.marca,
               d.nom AS disciplina, d.tipus_resultat, d.distancia_km AS distancia,
               u.nom, u.cognoms, u.username
        FROM activitat a
        JOIN usuari u ON u.id_usuari = a.id_usuari
        JOIN competicio c ON c.id_competicio = a.id_competicio
        JOIN disciplina d ON d.id_disciplina = a.id_disciplina
        WHERE a.id_usuari <> ?
        ORDER BY c.data DESC
        LIMIT 50";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $user);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $activitats = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $activitats;
}
function Get_ActivitiesRecentActivities(){
  # Obté les 5 primeres activitats dels usuaris
  global $conn;
  $sql = "SELECT a.id_activitat, c.nom AS titol, c.data AS data, a.durada, a.marca,
               d.nom AS disciplina, d.tipus_resultat, d.distancia_km AS distancia,
               u.nom, u.cognoms, u.username
        FROM activitat a
        JOIN usuari u ON u.id_usuari = a.id_usuari
        JOIN competicio c ON c.id_competicio = a.id_competicio
        JOIN disciplina d ON d.id_disciplina = a.id_disciplina
        ORDER BY c.data DESC
        LIMIT 5";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $activitats = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $activitats;
}

function Get_Calendar(){
    global $conn;
  $sql = "SELECT * 
        FROM competicio";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $calendar = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $calendar;
}

function Get_CalendarByMonth($month, $year, $tipus){
  global $conn;
  $sql = "SELECT *, DAY(data) as dia, HOUR(data) as hora FROM competicio WHERE MONTH(data) = ? AND YEAR(data) = ? AND tipus = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "iis", $month, $year, $tipus);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $calendar = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $calendar;
}
function Get_CalendarByMonthAll($month, $year){
  global $conn;
  $sql = "SELECT *, DAY(data) as dia, HOUR(data) as hora FROM competicio WHERE MONTH(data) = ? AND YEAR(data) = ? ORDER BY data";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $month, $year);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $calendar = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $calendar;
}

function Get_CompetitionsFromUser($id) {
  global $conn;
  $sql = "SELECT c.*, DAY(c.data) as dia, MONTH(c.data) as month FROM competicio c JOIN inscripcio i ON c.id_competicio = i.id_competicio WHERE i.id_usuari = ? LIMIT 2";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $competition_user = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $competition_user;
}

function Get_Competition($id_competicio) {
  # Obtenir informació de la competició
  global $conn;
  $sql = "SELECT *, DAY(data) as dia, MONTH(data) as month, DATE_FORMAT(data, '%H:%i') as hora FROM competicio WHERE id_competicio = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_competicio);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $competicio = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $competicio;
}

function Get_InscripcioIdsFromUser($id_usuari) {
  # Obtenir inscripcions del usuari per poder comprobar el estat 
  global $conn;
  $sql = "SELECT id_competicio FROM inscripcio WHERE id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $ids = array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'id_competicio');
  mysqli_stmt_close($stmt);
  return $ids;
}

function Is_UserInscrit($id_usuari, $id_competicio) {
  # verifica si el usuari esta inscrit a una competició 
  global $conn;
  $sql = "SELECT 1 FROM inscripcio WHERE id_usuari = ? AND id_competicio = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_competicio);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $inscrit = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $inscrit;
}

function New_Inscripcio($id_usuari, $id_competicio) {
  # Insereix una inscripció
  global $conn;
  $sql = "INSERT INTO inscripcio (id_usuari, id_competicio) VALUES (?, ?)";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_competicio);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

function Delete_Inscripcio($id_usuari, $id_competicio) {
  global $conn;
  $sql = "DELETE FROM inscripcio WHERE id_usuari = ? AND id_competicio = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_competicio);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

# funcions per gestionar activitats ja creades
function Get_ActivityFromUser($id_activitat, $id_usuari) {
  global $conn;
  $sql = "SELECT a.*, c.nom AS titol, c.data AS data,
                 d.nom AS disciplina, d.categoria, d.tipus_resultat, d.distancia_km AS distancia
          FROM activitat a
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_activitat = ? AND a.id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_activitat, $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $activitat = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $activitat;
}

function Update_Activity($id_activitat, $id_usuari, $id_competicio, $id_disciplina, $durada, $marca) {
  # $durada o $marca ha de ser NULL segons la disciplina (vegeu Validate_ActivityResult)
  global $conn;
  $sql = "UPDATE activitat SET id_competicio = ?, id_disciplina = ?, durada = ?, marca = ? WHERE id_activitat = ? AND id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "iiddii", $id_competicio, $id_disciplina, $durada, $marca, $id_activitat, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

function Delete_Activity($id_activitat, $id_usuari) {
  global $conn;
  $sql = "DELETE FROM activitat WHERE id_activitat = ? AND id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_activitat, $id_usuari);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

# funcions d'administració de competicions

function Get_AllCompetitions() {
  global $conn;
  $sql = "SELECT *, DATE_FORMAT(data, '%d/%m/%Y') AS data_fmt, DATE_FORMAT(data, '%H:%i') AS hora,
                 DATE_FORMAT(data, '%Y-%m-%dT%H:%i') AS data_input
          FROM competicio ORDER BY data";
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function New_Competition($nom, $data_sql, $ubicacio, $distancia, $tipus) {
  global $conn;
  $sql = "INSERT INTO competicio (nom, data, ubicacio, distancia_km, tipus) VALUES (?, ?, ?, ?, ?)";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "sssds", $nom, $data_sql, $ubicacio, $distancia, $tipus);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}

function Update_Competition($id_competicio, $nom, $data_sql, $ubicacio, $distancia, $tipus) {
  global $conn;
  $sql = "UPDATE competicio SET nom = ?, data = ?, ubicacio = ?, distancia_km = ?, tipus = ? WHERE id_competicio = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "sssdsi", $nom, $data_sql, $ubicacio, $distancia, $tipus, $id_competicio);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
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
