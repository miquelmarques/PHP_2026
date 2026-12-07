<?php
include_once("includes/header.php");
include_once("config/config.php");

$user = get_UserInfo($_SESSION['user']);
if (!$user) {
    header("Location: login.php");
    exit;
}
$username = $user['username'];
$id_usuari = (int) $_SESSION['user'];

// Només es pot editar una activitat pròpia
$id_activitat = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$activitat = Get_ActivityFromUser($id_activitat, $id_usuari);
if (!$activitat) {
    header("Location: profile.php");
    exit;
}

$error = null;
$competicions = Get_CompetitionsForActivity($id_usuari, $id_activitat);
$disciplines = Get_Disciplines();

// Valors per omplir el formulari a partir de l'activitat desada
$v_disciplina = (int) $activitat['id_disciplina'];
$v_hores = $v_min = $v_seg = $v_marca = '';
if ($activitat['durada'] !== null) {
    $segons_total = (float) $activitat['durada'];
    $v_hores = intdiv((int) $segons_total, 3600);
    $v_min   = intdiv((int) $segons_total % 3600, 60);
    $v_seg   = rtrim(rtrim(number_format($segons_total - $v_hores * 3600 - $v_min * 60, 2, '.', ''), '0'), '.');
}
if ($activitat['marca'] !== null) {
    $v_marca = rtrim(rtrim(number_format((float) $activitat['marca'], 2, '.', ''), '0'), '.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accio'] ?? '') === 'eliminar') {
    if (Delete_Activity($id_activitat, $id_usuari)) {
        header("Location: profile.php");
        exit;
    }
    $error = "No s'ha pogut eliminar l'activitat. Torna-ho a provar.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_competicio = (int) ($_POST['id_competicio'] ?? 0);
    $id_disciplina = (int) ($_POST['id_disciplina'] ?? 0);
    [$durada, $marca] = Read_ActivityResultFromPost();

    if (!Is_CompetitionAvailableForActivity($id_usuari, $id_competicio, $id_activitat)) {
        $error = "Has de triar una competició disputada, on estiguis inscrit/a i que encara no tingui activitat.";
    } else {
        // Temps o marca segons la disciplina; la data és la de la competició
        [$error, $durada, $marca] = Validate_ActivityResult($id_disciplina, $durada, $marca);
        if (!$error) {
            if (Update_Activity($id_activitat, $id_usuari, $id_competicio, $id_disciplina, $durada, $marca)) {
                header("Location: profile.php");
                exit;
            }
            $error = "No s'ha pogut desar l'activitat. Torna-ho a provar.";
        }
    }

    // Si hi ha error, es mantenen els valors que ha escrit l'usuari
    $activitat['id_competicio'] = $id_competicio;
    $v_disciplina = $id_disciplina;
    $v_hores = $_POST['hores'] ?? '';
    $v_min   = $_POST['minuts'] ?? '';
    $v_seg   = $_POST['segons'] ?? '';
    $v_marca = $_POST['marca'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Modificar activitat</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;600;700;800;900&family=Source+Sans+3:wght@400;600&display=swap">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- CAPÇALERA -->
    <header id="header">
        <h1><a href="index.php"><img src="images/logo.jfif" alt="AthNet"></a></h1>
        <nav class="links" aria-label="Navegació principal">
            <ul>
                <li><a href="index.php">Inici</a></li>
                <li><a href="xarxa.php">Xarxa</a></li>
                <li><a href="calendari.php">Calendari</a></li>
                <li><a href="resultats.php">Resultats</a></li>
                <li><a href="classificacio.php">Classificació</a></li>
                <?php if (Is_Admin()): ?><li><a href="admin.php">Admin</a></li><?php endif; ?>
                <?php if (Is_ClubAdmin()): ?><li><a href="admin_club.php">Club</a></li><?php endif; ?>
            </ul>
        </nav>
        <nav class="main" aria-label="Compte">
            <ul>
                <li><a href="profile.php"><?php echo $username ?></a></li>
            </ul>
        </nav>
    </header>

    <div id="wrapper">

        <!-- FORMULARI -->
        <main id="main" class="narrow">
            <article class="post">
                <header>
                    <div class="title">
                        <h2>Modificar activitat</h2>
                        <p><?php echo htmlspecialchars($activitat['disciplina']) ?></p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <p class="hint" style="color:#c0392b"><?php echo $error ?></p>
                <?php endif ?>

                <form method="post" action="editar_activitat.php?id=<?php echo $id_activitat ?>">
                    <div class="field">
                        <label for="id_competicio">Competició</label>
                        <select id="id_competicio" name="id_competicio" required>
                            <?php foreach ($competicions as $c): ?>
                                <option value="<?php echo $c['id_competicio'] ?>" <?php echo $activitat['id_competicio'] == $c['id_competicio'] ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($c['nom']) ?> (<?php echo $c['data_fmt'] ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                        <p class="hint">La data de l'activitat és la de la competició.</p>
                    </div>
                    <?php include("includes/camps_resultat.php"); ?>

                    <div class="actions">
                        <button type="submit" class="button primary">Desar canvis</button>
                        <a href="profile.php" class="button">Cancel·lar</a>
                    </div>
                </form>

                <form method="post" action="editar_activitat.php?id=<?php echo $id_activitat ?>"
                    onsubmit="return confirm('Segur que vols eliminar aquesta activitat? No es pot desfer.')">
                    <div class="actions">
                        <button type="submit" name="accio" value="eliminar" class="button small danger">Eliminar activitat</button>
                    </div>
                </form>
            </article>
        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Corregeix la teva marca</h2>
                    <p>Els canvis s'actualitzen al teu resum i a la xarxa</p>
                </header>
            </section>

            <section id="footer">
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
