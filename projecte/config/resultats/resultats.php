<?php
/*
 * RESULTATS I CLASSIFICACIONS (resultats.php i classificacio.php)
 *
 * Tot surt de les activitats que registren els usuaris:
 *   - el nom i la data venen de la competició;
 *   - la distància, de la disciplina;
 *   - el resultat és un temps (durada, en segons) o una marca (metres).
 */


/* ---------- Resultats de les proves ---------- */

// Competicions que tenen algun resultat registrat, la més recent primer
function Get_CompetitionsWithResults()
{
  global $conn;
  $sql = "SELECT c.id_competicio, c.nom, c.data, c.ubicacio, c.tipus,
                 COUNT(a.id_activitat) AS participants
          FROM competicio c
          JOIN activitat a ON a.id_competicio = c.id_competicio
          GROUP BY c.id_competicio
          ORDER BY c.data DESC, c.nom";
  $result = mysqli_query($conn, $sql);
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

// Resultats d'una competició, ordenats per disciplina i del millor al pitjor.
// En les disciplines de temps guanya el temps més petit (durada ASC);
// en les de marca, la marca més gran (marca DESC).
function Get_CompetitionResults($id_competicio)
{
  global $conn;
  $sql = "SELECT a.id_usuari, a.durada, a.marca,
                 d.nom AS disciplina, d.tipus_resultat, d.distancia_km AS distancia,
                 u.nom, u.cognoms, cl.nom AS nom_club
          FROM activitat a
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          JOIN usuari u ON u.id_usuari = a.id_usuari
          LEFT JOIN club cl ON cl.id_club = u.id_club
          WHERE a.id_competicio = ?
          ORDER BY d.id_disciplina, a.durada, a.marca DESC";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $id_competicio);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $resultats = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $resultats;
}

// Últims resultats d'un usuari, amb la posició que va fer a la seva disciplina.
// La posició és: quants han fet millor resultat que jo, més 1.
function Get_UserResults($id_usuari, $limit)
{
  global $conn;
  $sql = "SELECT c.id_competicio, c.nom AS titol, c.data,
                 a.durada, a.marca,
                 d.nom AS disciplina, d.tipus_resultat, d.distancia_km AS distancia,
                 (SELECT COUNT(*) + 1 FROM activitat a2
                   WHERE a2.id_competicio = a.id_competicio
                     AND a2.id_disciplina = a.id_disciplina
                     AND (a2.durada < a.durada OR a2.marca > a.marca)) AS posicio
          FROM activitat a
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE a.id_usuari = ?
          ORDER BY c.data DESC
          LIMIT ?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "ii", $id_usuari, $limit);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $resultats = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $resultats;
}


/* ---------- Classificacions d'una temporada (un any) ---------- */

// Atletes amb activitats l'any $any.
// $ordre: 'km' (més quilòmetres primer) o 'activitats' (més activitats primer)
function Get_RankingAthletes($any, $ordre)
{
  global $conn;
  // L'ORDER BY es tria entre dos textos fixos: mai s'hi posa el que escriu l'usuari
  if ($ordre === 'activitats') {
    $ordre_sql = "activitats DESC, km DESC";
  } else {
    $ordre_sql = "km DESC, activitats DESC";
  }
  $sql = "SELECT u.id_usuari, u.nom, u.cognoms, cl.nom AS nom_club,
                 COUNT(a.id_activitat) AS activitats,
                 COALESCE(SUM(d.distancia_km), 0) AS km
          FROM activitat a
          JOIN usuari u ON u.id_usuari = a.id_usuari
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          LEFT JOIN club cl ON cl.id_club = u.id_club
          WHERE YEAR(c.data) = ?
          GROUP BY u.id_usuari, cl.nom
          ORDER BY " . $ordre_sql . ", u.cognoms";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $any);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $atletes = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $atletes;
}

// Millor temps en 10 km de cada atleta (només ruta i pista: cros i trail no es poden comparar)
function Get_Ranking10K($any)
{
  global $conn;
  $sql = "SELECT u.id_usuari, u.nom, u.cognoms, cl.nom AS nom_club,
                 MIN(a.durada) AS millor_temps
          FROM activitat a
          JOIN usuari u ON u.id_usuari = a.id_usuari
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          LEFT JOIN club cl ON cl.id_club = u.id_club
          WHERE YEAR(c.data) = ? AND d.distancia_km = 10 AND d.categoria IN ('Ruta', 'Fons')
          GROUP BY u.id_usuari, cl.nom
          ORDER BY millor_temps, u.cognoms";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $any);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $atletes = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $atletes;
}

// Quilòmetres que sumen els membres de cada club
function Get_RankingClubs($any)
{
  global $conn;
  $sql = "SELECT cl.nom,
                 COUNT(DISTINCT u.id_usuari) AS atletes,
                 COUNT(a.id_activitat) AS activitats,
                 COALESCE(SUM(d.distancia_km), 0) AS km
          FROM club cl
          JOIN usuari u ON u.id_club = cl.id_club
          JOIN activitat a ON a.id_usuari = u.id_usuari
          JOIN competicio c ON c.id_competicio = a.id_competicio
          JOIN disciplina d ON d.id_disciplina = a.id_disciplina
          WHERE YEAR(c.data) = ?
          GROUP BY cl.id_club
          ORDER BY km DESC, activitats DESC, cl.nom";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, "i", $any);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);
  $clubs = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_stmt_close($stmt);
  return $clubs;
}


/* ---------- Com es mostren els números ---------- */

// 1234.5 → "1.234,5"   10 → "10"
function Format_Km($km)
{
  $text = number_format((float) $km, 1, ',', '.');
  // Si acaba en ",0" es treu
  return rtrim(rtrim($text, '0'), ',');
}

// Ritme per quilòmetre: 1050 segons en 5 km → "3:30 /km".
// Per a distàncies de menys d'1 km (velocitat) no té sentit i es mostra "—".
function Format_Ritme($durada, $distancia)
{
  if ($distancia === null || (float) $distancia < 1 || $durada === null) {
    return '—';
  }
  $segons_per_km = (int) round((float) $durada / (float) $distancia);
  return sprintf('%d:%02d /km', intdiv($segons_per_km, 60), $segons_per_km % 60);
}

// Posició escrita en català: 1 → "1r", 2 → "2n", 3 → "3r", 4 → "4t", 5 → "5è"
function Format_Posicio($posicio)
{
  $posicio = (int) $posicio;
  if ($posicio === 1 || $posicio === 3) return $posicio . 'r';
  if ($posicio === 2) return $posicio . 'n';
  if ($posicio === 4) return $posicio . 't';
  return $posicio . 'è';
}
