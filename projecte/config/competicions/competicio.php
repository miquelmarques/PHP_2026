<?php
# Funcions de competicions i inscripcions

// Properes competicions (de les que encara no s'han disputat, la més propera primer).
// $limit: quantes se'n volen.
function Get_UpcomingCompetitions($limit)
{
  global $conn;
  $sql = "SELECT * FROM competicio
          WHERE data >= NOW()
          ORDER BY data
          LIMIT ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $limit);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $competicions = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $competicions;
}

// Properes competicions on l'usuari està inscrit (la més propera primer)
function Get_UpcomingCompetitionsFromUser($id_usuari, $limit)
{
  global $conn;
  $sql = "SELECT c.* FROM competicio c
          JOIN inscripcio i ON i.id_competicio = c.id_competicio
          WHERE i.id_usuari = ? AND c.data >= NOW()
          ORDER BY c.data
          LIMIT ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $limit);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $competicions = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $competicions;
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

# funcions d'administració de competicions

// Totes les competicions: primer les properes i després les ja disputades
function Get_AllCompetitions() {
  global $conn;
  $sql = "SELECT c.*, DATE_FORMAT(c.data, '%d/%m/%Y') AS data_fmt, DATE_FORMAT(c.data, '%H:%i') AS hora,
                 DATE_FORMAT(c.data, '%Y-%m-%dT%H:%i') AS data_input,
                 " . Sql_DisciplinesCompeticio() . " AS disciplines
          FROM competicio c
          ORDER BY c.data < NOW(), ABS(TIMESTAMPDIFF(SECOND, NOW(), c.data))";
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function New_Competition($nom, $data_sql, $ubicacio, $distancia, $tipus, $id_club = null) {
  # $id_club: club que l'organitza (null si la crea l'administrador general)
  global $conn;
  $sql = "INSERT INTO competicio (nom, data, ubicacio, distancia_km, tipus, id_club) VALUES (?, ?, ?, ?, ?, ?)";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "sssdsi", $nom, $data_sql, $ubicacio, $distancia, $tipus, $id_club);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  if (!$ok) {
    return false;
  }
  # Retorna l'id de la competició nova per poder-hi desar les disciplines
  $result = mysqli_query($conn, "SELECT LAST_INSERT_ID() AS id");
  $fila = mysqli_fetch_assoc($result);
  return (int) $fila['id'];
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

function Get_TipusCompeticio() {
  # Tipus de prova que accepta l'aplicació (valor => etiqueta)
  return ['Ruta' => 'Ruta', 'Pista' => 'Pista', 'Cros' => 'Cros (XC)', 'Trail' => 'Trail'];
}

// Valida les dades del formulari de competició; retorna un array de dades o un missatge d'error
// Retorna [nom, data, ubicació, distància, tipus] si tot és correcte,
// o el text del primer error que troba (els missatges són a error.php).
function validar_competicio($tipus_valids) {
    $nom = trim($_POST['nom'] ?? '');
    $data = trim($_POST['data'] ?? '');
    $ubicacio = trim($_POST['ubicacio'] ?? '');
    $distancia = trim($_POST['distancia_km'] ?? '');
    $tipus = $_POST['tipus'] ?? '';

    // Nom: obligatori i com a màxim 150 caràcters
    if (esta_buit($nom)) return missatge_error('camp_buit', 'Nom de la prova');
    if (es_massa_llarg($nom, 150)) return missatge_error('massa_llarg', 'Nom de la prova', 150);

    // Data i hora: obligatòria i amb format de data real
    if (esta_buit($data)) return missatge_error('camp_buit', 'Data i hora');
    if (!es_data_valida($data, 'Y-m-d\TH:i')) return missatge_error('data_no_valida', 'Data i hora');

    // Ubicació: opcional, com a màxim 150 caràcters
    if (es_massa_llarg($ubicacio, 150)) return missatge_error('massa_llarg', 'Ubicació', 150);

    // Distància: opcional, però si s'escriu ha de ser un número positiu
    if (!esta_buit($distancia)) {
        if (!es_numero($distancia)) return missatge_error('numero_no_valid', 'Distància (km)');
        $distancia = (float) str_replace(',', '.', $distancia);
        if ($distancia < 0) return missatge_error('numero_negatiu', 'Distància (km)');
    } else {
        $distancia = null;
    }

    // Tipus: ha de ser un dels de la llista
    if (!isset($tipus_valids[$tipus])) return missatge_error('opcio_no_valida', 'Tipus');

    // Tot correcte: la data es passa al format de MySQL
    $data_sql = str_replace('T', ' ', $data) . ':00';
    if ($ubicacio === '') {
        $ubicacio = null;
    }
    return [$nom, $data_sql, $ubicacio, $distancia, $tipus];
}

// Hi ha una altra competició amb el mateix nom el mateix dia i hora?
// $id_exclosa: en modificar, la mateixa competició no compta com a repetida.
function Exists_Competition($nom, $data_sql, $id_exclosa = 0) {
  global $conn;
  $sql = "SELECT 1 FROM competicio WHERE nom = ? AND data = ? AND id_competicio <> ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ssi", $nom, $data_sql, $id_exclosa);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $existeix = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $existeix;
}

// Quantes inscripcions té la competició? (no es pot eliminar si en té)
function Count_CompetitionInscriptions($id_competicio) {
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM inscripcio WHERE id_competicio = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_competicio);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $fila = mysqli_fetch_assoc($result);
  mysqli_stmt_close($stmt);
  return (int) $fila['total'];
}

# ---------- Disciplines de cada competició ----------

function Get_TipusCategories() {
  # Categories de disciplina que es poden disputar en cada tipus de prova
  return [
    'Pista' => ['Velocitat', 'Tanques', 'Mig fons', 'Fons', 'Marxa', 'Salts', 'Llançaments', 'Ciclisme'],
    'Ruta'  => ['Ruta', 'Marxa', 'Ciclisme'],
    'Cros'  => ['Cros'],
    'Trail' => ['Trail'],
  ];
}

function Sql_DisciplinesCompeticio() {
  # Subconsulta amb els noms de les disciplines de la competició c (separats per comes)
  return "(SELECT GROUP_CONCAT(d.nom ORDER BY d.id_disciplina SEPARATOR ', ')
           FROM competicio_disciplina cd
           JOIN disciplina d ON d.id_disciplina = cd.id_disciplina
           WHERE cd.id_competicio = c.id_competicio)";
}

// Valida les disciplines triades al formulari de competició segons el tipus de prova.
// Retorna l'array d'ids de disciplina o un missatge d'error.
function validar_disciplines_competicio($tipus) {
    $permeses = Get_TipusCategories()[$tipus] ?? [];
    $categoria_de = [];
    $nom_de = [];
    foreach (Get_Disciplines() as $d) {
        $categoria_de[(int) $d['id_disciplina']] = $d['categoria'];
        $nom_de[(int) $d['id_disciplina']] = $d['nom'];
    }
    $ids = [];
    foreach ((array) ($_POST['disciplines'] ?? []) as $id) {
        $id = (int) $id;
        if (!isset($categoria_de[$id])) return missatge_error('disciplina_no_existeix');
        if (!in_array($categoria_de[$id], $permeses, true)) {
            return missatge_error('disciplina_no_permesa', '', $nom_de[$id]);
        }
        $ids[$id] = $id;
    }
    if (!$ids) return missatge_error('disciplina_buida');
    return $ids;
}

// Disciplines que han de sortir marcades en un formulari de competició.
// Si aquest formulari s'acaba d'enviar i ha donat error, es mantenen les que l'usuari havia marcat;
// si no, es mostren les de $per_defecte (les desades a la BD, o cap si és una competició nova).
function disciplines_marcades($accio_formulari, $per_defecte) {
    if (($_POST['accio'] ?? '') === $accio_formulari) {
        return array_map('intval', (array) ($_POST['disciplines'] ?? []));
    }
    return $per_defecte;
}

function Get_CompetitionDisciplineIds($id_competicio) {
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT id_disciplina FROM competicio_disciplina WHERE id_competicio = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_competicio);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $ids = array_map('intval', array_column(mysqli_fetch_all($result, MYSQLI_ASSOC), 'id_disciplina'));
  mysqli_stmt_close($stmt);
  return $ids;
}

function Set_CompetitionDisciplines($id_competicio, $ids) {
  # Substitueix les disciplines de la competició per les de $ids
  global $conn;
  $stmt = mysqli_prepare($conn, "DELETE FROM competicio_disciplina WHERE id_competicio = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_competicio);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  $stmt = mysqli_prepare($conn, "INSERT INTO competicio_disciplina (id_competicio, id_disciplina) VALUES (?, ?)");
  foreach ($ids as $id_disciplina) {
    mysqli_stmt_bind_param($stmt, "ii", $id_competicio, $id_disciplina);
    $ok = mysqli_stmt_execute($stmt) && $ok;
  }
  mysqli_stmt_close($stmt);
  return $ok;
}

# ---------- Competicions d'un club ----------

function Get_CompetitionsFromClub($id_club) {
  # Competicions organitzades pel club, amb el nombre d'inscrits
  global $conn;
  $sql = "SELECT c.*, DATE_FORMAT(c.data, '%d/%m/%Y') AS data_fmt, DATE_FORMAT(c.data, '%H:%i') AS hora,
                 DATE_FORMAT(c.data, '%Y-%m-%dT%H:%i') AS data_input,
                 (SELECT COUNT(*) FROM inscripcio i WHERE i.id_competicio = c.id_competicio) AS inscrits,
                 " . Sql_DisciplinesCompeticio() . " AS disciplines
          FROM competicio c
          WHERE c.id_club = ?
          ORDER BY c.data";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_club);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $competicions = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $competicions;
}

function Is_ClubCompetition($id_competicio, $id_club) {
  # Comprova que la competició l'organitza el club (un club només gestiona les seves)
  global $conn;
  $stmt = mysqli_prepare($conn, "SELECT 1 FROM competicio WHERE id_competicio = ? AND id_club = ?");
  mysqli_stmt_bind_param($stmt, "ii", $id_competicio, $id_club);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $ok = mysqli_num_rows($result) > 0;
  mysqli_stmt_close($stmt);
  return $ok;
}

function Delete_Competition($id_competicio) {
  # Elimina la competició; les inscripcions i les activitats vinculades s'eliminen en cascada
  global $conn;
  $stmt = mysqli_prepare($conn, "DELETE FROM competicio WHERE id_competicio = ?");
  mysqli_stmt_bind_param($stmt, "i", $id_competicio);
  $ok = mysqli_stmt_execute($stmt);
  mysqli_stmt_close($stmt);
  return $ok;
}
