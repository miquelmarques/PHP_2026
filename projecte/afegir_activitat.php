<?php
include_once("includes/header.php");
include_once("config/config.php");




$user = get_UserInfo($_SESSION['user']);
if (!$user) {
    header("Location: login.php");
    exit;
}
$username = $user['username'];

// Competicions on l'usuari està inscrit (l'activitat s'hi ha de vincular)
$competicions = Get_CompetitionsForActivity($_SESSION['user']);
$disciplines = Get_Disciplines();
$error = null;

// Valors del formulari (es mantenen si hi ha error)
$v_disciplina = (int) ($_POST['id_disciplina'] ?? 0);
$v_hores = $_POST['hores'] ?? '';
$v_min   = $_POST['minuts'] ?? '';
$v_seg   = $_POST['segons'] ?? '';
$v_marca = $_POST['marca'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_competicio = (int) ($_POST['id_competicio'] ?? 0);
    [$durada, $marca] = Read_ActivityResultFromPost();
    // La data de l'activitat és la de la competició; la distància, la de la disciplina
    $error = NewActivity($_SESSION['user'], $id_competicio, $v_disciplina, $durada, $marca);
    if (!isset($error)) {
        header("Location: profile.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Afegir activitat</title>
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
                <li><a href="profile.php"><?php echo "$username"?></a></li>
            </ul>
        </nav>
    </header>

    <div id="wrapper">

        <!-- FORMULARI -->
        <main id="main" class="narrow">
            <article class="post">
                <header>
                    <div class="title">
                        <h2>Afegir activitat</h2>
                        <p>Registra un entrenament nou</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <p class="hint" style="color:#c0392b"><?php echo $error ?></p>
                <?php endif ?>

                <?php if (empty($competicions)): ?>
                    <p>No tens cap competició disputada pendent d'activitat. Només pots afegir una activitat per competició, un cop s'ha disputat i si hi estaves inscrit/a.</p>
                    <div class="actions">
                        <a href="calendari.php" class="button primary">Veure el calendari</a>
                        <a href="profile.php" class="button">Cancel·lar</a>
                    </div>
                <?php else: ?>
                <form method="post" action="afegir_activitat.php">
                    <div class="field">
                        <label for="id_competicio">Competició</label>
                        <select id="id_competicio" name="id_competicio" required>
                            <?php foreach ($competicions as $c): ?>
                                <option value="<?php echo $c['id_competicio'] ?>" <?php echo (isset($id_competicio) && $id_competicio == $c['id_competicio']) ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($c['nom']) ?> (<?php echo $c['data_fmt'] ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                        <p class="hint">La data de l'activitat és la de la competició.</p>
                    </div>
                    <?php include("includes/camps_resultat.php"); ?>

                    <div class="actions">
                        <button type="submit" class="button primary">Desar</button>
                        <a href="profile.php" class="button">Cancel·lar</a>
                    </div>
                </form>
                <?php endif ?>
            </article>
        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Nova marca</h2>
                    <p>Cada quilòmetre compta per al teu resum i per a la xarxa</p>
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
