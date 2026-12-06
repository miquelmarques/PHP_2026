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
  $disciplina = Get_Discipline($id_disciplina);
  if (!$disciplina) {
    return ["Has de triar una disciplina vàlida.", null, null];
  }
  if ($disciplina['tipus_resultat'] === 'temps') {
    if ($durada <= 0) {
      return ["El temps ha de ser més gran que 0.", null, null];
    }
    return [null, round((float) $durada, 2), null];
  }
  $marca = str_replace(',', '.', trim((string) $marca));
  if (!is_numeric($marca) || (float) $marca <= 0 || (float) $marca >= 1000) {
    return ["La marca ha de ser un número de metres més gran que 0.", null, null];
  }
  return [null, null, round((float) $marca, 2)];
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
