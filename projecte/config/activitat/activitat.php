<?php
# Funcions de les activitats vinculades a competicions (inscripcions)
# Regla: una sola activitat per competició i usuari, i només de competicions ja disputades.

function Get_CompetitionsForActivity($id_usuari, $id_activitat_actual = 0) {
  # Competicions disputades on l'usuari està inscrit i que encara no tenen activitat.
  # En editar, $id_activitat_actual permet mantenir la competició de l'activitat que es modifica.
  global $conn;
  $sql = "SELECT c.id_competicio, c.nom, c.tipus, c.distancia_km,
                 DATE_FORMAT(c.data, '%d/%m/%Y %H:%i') AS data_fmt
          FROM inscripcio i
          JOIN competicio c ON c.id_competicio = i.id_competicio
          LEFT JOIN activitat a ON a.id_usuari = i.id_usuari AND a.id_competicio = i.id_competicio
          WHERE i.id_usuari = ?
            AND c.data <= NOW()
            AND (a.id_activitat IS NULL OR a.id_activitat = ?)
          ORDER BY c.data DESC";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_activitat_actual);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $competicions = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $competicions;
}

function Get_Disciplines() {
  # Totes les disciplines que es poden registrar (per al desplegable, agrupades per categoria)
  global $conn;
  $result = mysqli_query($conn, "SELECT * FROM disciplina ORDER BY id_disciplina");
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function Get_Discipline($id_disciplina) {
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT * FROM disciplina WHERE id_disciplina = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_disciplina);
  mysqli_stmt_execute($stmt);
  $disciplina = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
  mysqli_stmt_close($stmt);
  return $disciplina ?: null;
}

function Validate_ActivityResult($id_disciplina, $durada, $marca) {
  # Segons la disciplina, el resultat ha de ser un temps (segons) o una marca (metres).
  # Retorna [error, durada, marca] amb el valor que no correspon a NULL.
  # Els missatges d'error són a error.php.
  if ($id_disciplina <= 0) {
    return [missatge_error('camp_buit', 'Disciplina'), null, null];
  }
  $disciplina = Get_Discipline($id_disciplina);
  if (!$disciplina) {
    return [missatge_error('opcio_no_valida', 'Disciplina'), null, null];
  }

  // Disciplina de temps: hores, minuts i segons
  if ($disciplina['tipus_resultat'] === 'temps') {
    $error = error_camps_temps();
    if ($error) {
      return [$error, null, null];
    }
    if ($durada <= 0) {
      return [missatge_error('temps_zero'), null, null];
    }
    return [null, round((float) $durada, 2), null];
  }

  // Disciplina de marca: metres
  $marca = trim((string) $marca);
  if (esta_buit($marca)) {
    return [missatge_error('camp_buit', 'Marca (m)'), null, null];
  }
  if (!es_numero($marca)) {
    return [missatge_error('numero_no_valid', 'Marca (m)'), null, null];
  }
  $marca = (float) str_replace(',', '.', $marca);
  if ($marca <= 0 || $marca >= 1000) {
    return [missatge_error('marca_no_valida'), null, null];
  }
  return [null, null, round($marca, 2)];
}

// Comprova els camps del temps (hores, minuts i segons) tal com s'han escrit al formulari.
// Retorna el text de l'error o null si són correctes.
function error_camps_temps() {
  $hores = trim($_POST['hores'] ?? '');
  $minuts = trim($_POST['minuts'] ?? '');
  $segons = trim($_POST['segons'] ?? '');

  if (esta_buit($hores) && esta_buit($minuts) && esta_buit($segons)) {
    return missatge_error('camp_buit', 'Temps');
  }

  // Cada camp, si s'ha escrit, ha de ser un número
  if (!esta_buit($hores) && !es_numero($hores)) return missatge_error('numero_no_valid', 'Hores');
  if (!esta_buit($minuts) && !es_numero($minuts)) return missatge_error('numero_no_valid', 'Minuts');
  if (!esta_buit($segons) && !es_numero($segons)) return missatge_error('numero_no_valid', 'Segons');

  // I ha d'estar dins dels valors possibles
  if ((float) $hores < 0) return missatge_error('numero_negatiu', 'Hores');
  if ((float) $minuts < 0 || (float) $minuts > 59) return missatge_error('numero_fora_de_rang', 'Minuts', '0 i 59');
  $segons = (float) str_replace(',', '.', $segons);
  if ($segons < 0 || $segons >= 60) return missatge_error('numero_fora_de_rang', 'Segons', '0 i 59,99');

  return null;
}

function Read_ActivityResultFromPost() {
  # Llegeix del formulari el temps (h, min, s amb centèsimes) i la marca (metres).
  # Retorna [durada en segons, marca]; Validate_ActivityResult decideix quin s'usa.
  $hores = (int) ($_POST['hores'] ?? 0);
  $min   = (int) ($_POST['minuts'] ?? 0);
  $seg   = (float) str_replace(',', '.', $_POST['segons'] ?? '0');
  $durada = round($hores * 3600 + $min * 60 + $seg, 2);
  $marca  = str_replace(',', '.', trim($_POST['marca'] ?? ''));
  return [$durada, $marca];
}

function Format_Temps($segons) {
  # 10.52 → "10.52s", 225.3 → "3m45.30s", 3725 → "1h02m05s"
  $segons = (float) $segons;
  $h = intdiv((int) $segons, 3600);
  $m = intdiv((int) $segons % 3600, 60);
  $s = $segons - $h * 3600 - $m * 60;
  $te_centesimes = abs($s - round($s)) >= 0.005;
  $s_txt = $te_centesimes ? number_format($s, 2, '.', '') : (string) (int) round($s);
  if ($h > 0) return sprintf('%dh%02dm%ss', $h, $m, str_pad($s_txt, $te_centesimes ? 5 : 2, '0', STR_PAD_LEFT));
  if ($m > 0) return sprintf('%dm%ss', $m, str_pad($s_txt, $te_centesimes ? 5 : 2, '0', STR_PAD_LEFT));
  return $s_txt . 's';
}

function Format_Distancia($km) {
  # 0.1 → "100 m", 10 → "10 km", 21.097 → "21.1 km"
  if ($km === null || (float) $km <= 0) return '';
  $km = (float) $km;
  if ($km < 1) return round($km * 1000) . ' m';
  return rtrim(rtrim(number_format($km, 1, '.', ''), '0'), '.') . ' km';
}

function Format_Resultat($activitat) {
  # Text del resultat d'una activitat: temps o marca segons la disciplina
  if (($activitat['tipus_resultat'] ?? '') === 'marca') {
    return number_format((float) $activitat['marca'], 2, ',', '') . ' m';
  }
  return Format_Temps($activitat['durada']);
}

function Is_CompetitionAvailableForActivity($id_usuari, $id_competicio, $id_activitat_actual = 0) {
  # Comprova que la competició triada és una de les que es poden vincular a l'activitat
  $ids = array_column(Get_CompetitionsForActivity($id_usuari, $id_activitat_actual), 'id_competicio');
  return in_array((int) $id_competicio, array_map('intval', $ids), true);
}

# Funcions mogudes de config.php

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
function get_SumaryActivitiesKm($id_usuari)
{
  global $conn;
  # Km de les disciplines de temps (la distància la fixa la disciplina)
  $sql = "SELECT COALESCE(SUM(d.distancia_km), 0) AS total
          FROM activitat a
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $row = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return (float) $row['total'];
}

function get_SumaryActivities($id_usuari)
{
  global $conn;
  $sql = "SELECT COUNT(*) AS total FROM activitat WHERE id_usuari = ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $row = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return (float) $row['total'];
}
function get_PBActivitat($id_usuari)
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
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $pb = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return $pb ?: null;
}
function get_NewestActivites($id_usuari)
{
  global $conn;
  $sql = "SELECT a.*, c.nom AS titol, c.data AS data,
                 d.nom AS disciplina, d.categoria, d.tipus_resultat, d.distancia_km AS distancia
          FROM activitat a
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ?
          ORDER BY c.data DESC LIMIT 10";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_usuari);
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
    if ($id_competicio <= 0) {
      return missatge_error('camp_buit', 'Competició');
    }
    if (!Is_CompetitionAvailableForActivity($user, $id_competicio)) {
      return missatge_error('competicio_no_disponible');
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
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if (!$ok) {
      return missatge_error('no_desat');
    }
    return null;
  }
function Get_ActivitiesFromAllUsers($user){
  global $conn;
  $sql = "SELECT a.id_activitat, c.nom AS titol, c.data AS data, a.durada, a.marca,
               d.nom AS disciplina, d.tipus_resultat, d.distancia_km AS distancia,
               u.id_usuari, u.nom, u.cognoms, u.username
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

// L'usuari té alguna activitat registrada en aquesta competició?
// (si en té, no pot cancel·lar la inscripció)
function Has_ActivityInCompetition($id_usuari, $id_competicio) {
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM activitat WHERE id_usuari = ? AND id_competicio = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $id_competicio);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $te_activitat = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $te_activitat;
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

// Últimes activitats dels membres d'un club (per a l'inici del gestor del club)
function Get_ClubRecentActivities($id_club, $limit)
{
  global $conn;
  $sql = "SELECT u.id_usuari, u.nom, u.cognoms, c.nom AS titol, c.data AS data, a.durada, a.marca,
                 d.nom AS disciplina, d.tipus_resultat
          FROM activitat a
          JOIN usuari u ON u.id_usuari = a.id_usuari
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE u.id_club = ?
          ORDER BY c.data DESC
          LIMIT ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_club, $limit);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $activitats = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $activitats;
}
