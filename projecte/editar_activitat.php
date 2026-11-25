<?php
include_once("includes/header.php");
include_once("config/config.php");

$user = get_UserInfo();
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accio'] ?? '') === 'eliminar') {
    if (Delete_Activity($id_activitat, $id_usuari)) {
        header("Location: profile.php");
        exit;
    }
    $error = "No s'ha pogut eliminar l'activitat. Torna-ho a provar.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titol = trim($_POST['titol'] ?? '');
    $data  = $_POST['data'] ?? '';
    $dist  = str_replace(',', '.', $_POST['distancia'] ?? '');
    $hores = (int) ($_POST['hores'] ?? 0);
    $min   = (int) ($_POST['minuts'] ?? 0);
    $seg   = (int) ($_POST['segons'] ?? 0);
    $durada = $hores * 3600 + $min * 60 + $seg; // es guarda en segons

    if ($titol === '' || mb_strlen($titol) > 25) {
        $error = "El títol és obligatori i ha de tenir com a màxim 25 caràcters.";
    } elseif (!is_numeric($dist) || (float) $dist < 0) {
        $error = "La distància no és vàlida.";
    } elseif ($durada <= 0) {
        $error = "El temps ha de ser més gran que 0.";
    } elseif (!strtotime($data)) {
        $error = "La data no és vàlida.";
    } else {
        $data_sql = date('Y-m-d H:i:s', strtotime($data));
        if (Update_Activity($id_activitat, $id_usuari, $titol, $data_sql, $durada, (float) $dist)) {
            header("Location: profile.php");
            exit;
        }
        $error = "No s'ha pogut desar l'activitat. Torna-ho a provar.";
    }

    // Si hi ha error, es mantenen els valors que ha escrit l'usuari
    $activitat['titol'] = $titol;
    $activitat['distancia'] = $dist;
    $activitat['data'] = $data;
    $activitat['durada'] = $durada;
}

// Valors per omplir el formulari
$segons_total = (int) $activitat['durada'];
$v_hores = intdiv($segons_total, 3600);
$v_min   = intdiv($segons_total % 3600, 60);
$v_seg   = $segons_total % 60;
$v_data  = $activitat['data'] ? date('Y-m-d\TH:i', strtotime($activitat['data'])) : '';
$v_dist  = rtrim(rtrim(number_format((float) $activitat['distancia'], 2, '.', ''), '0'), '.');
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
                        <p><?php echo $activitat['tipus'] ?></p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <p class="hint" style="color:#c0392b"><?php echo $error ?></p>
                <?php endif ?>

                <form method="post" action="editar_activitat.php?id=<?php echo $id_activitat ?>">
                    <div class="field">
                        <label for="titol">Nom de l'activitat</label>
                        <input type="text" id="titol" name="titol" maxlength="25" value="<?php echo $activitat['titol'] ?>" required>
                    </div>
                    <div class="fields">
                        <div class="field">
                            <label for="distancia">Distància (km)</label>
                            <input type="text" id="distancia" name="distancia" inputmode="decimal" value="<?php echo $v_dist ?>" required>
                        </div>
                        <div class="field">
                            <label for="data">Data i hora</label>
                            <input type="datetime-local" id="data" name="data" value="<?php echo $v_data ?>" required>
                        </div>
                        <div class="field full">
                            <label for="hores">Temps</label>
                            <div class="fields triple">
                                <input type="number" id="hores" name="hores" min="0" value="<?php echo $v_hores ?>" aria-label="Hores" required>
                                <input type="number" name="minuts" min="0" max="59" value="<?php echo $v_min ?>" aria-label="Minuts" required>
                                <input type="number" name="segons" min="0" max="59" value="<?php echo $v_seg ?>" aria-label="Segons" required>
                            </div>
                            <p class="hint">Hores, minuts i segons.</p>
                        </div>
                    </div>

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
