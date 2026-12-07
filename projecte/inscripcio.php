<?php
session_start();
include("config/config.php");

// Cal haver iniciat sessió per inscriure's
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$id_competicio = isset($_REQUEST['id']) ? (int) $_REQUEST['id'] : 0;
$competicio = $id_competicio > 0 ? Get_Competition($id_competicio) : null;
if (!$competicio) {
    header("Location: calendari.php");
    exit;
}

$user = get_UserInfo($_SESSION['user']);
$username = $user['username'];
$id_usuari = (int) $_SESSION['user'];
$passada = strtotime($competicio['data']) < time();
$error = null;
$missatge = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accio = $_POST['accio'] ?? '';
    if ($accio === 'inscriure') {
        if ($passada) {
            $error = "Aquesta prova ja s'ha disputat, no t'hi pots inscriure.";
        } elseif (Is_UserInscrit($id_usuari, $id_competicio)) {
            $error = "Ja estàs inscrit/a a aquesta prova.";
        } elseif (New_Inscripcio($id_usuari, $id_competicio)) {
            $missatge = "Inscripció feta! Ens veiem a la sortida.";
        } else {
            $error = "No s'ha pogut fer la inscripció. Torna-ho a provar.";
        }
    } elseif ($accio === 'cancelar') {
        if (Delete_Inscripcio($id_usuari, $id_competicio)) {
            $missatge = "Has cancel·lat la inscripció.";
        } else {
            $error = "No s'ha pogut cancel·lar la inscripció.";
        }
    }
}

$inscrit = Is_UserInscrit($id_usuari, $id_competicio);

$CALENDAR_LIB = [
    1 => 'Gener', 2 => 'Febrer', 3 => 'Març', 4 => 'Abril', 5 => 'Maig', 6 => 'Juny',
    7 => 'Juliol', 8 => 'Agost', 9 => 'Setembre', 10 => 'Octubre', 11 => 'Novembre', 12 => 'Desembre'
];
$mes = $CALENDAR_LIB[(int) $competicio['month']];
$any = date('Y', strtotime($competicio['data']));
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Inscripció</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;600;700;800;900&family=Source+Sans+3:wght@400;600&display=swap">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <header id="header">
        <h1><a href="index.php"><img src="images/logo.jfif" alt="AthNet"></a></h1>
        <nav class="links" aria-label="Navegació principal">
            <ul>
                <li><a href="index.php">Inici</a></li>
                <li><a href="xarxa.php">Xarxa</a></li>
                <li><a href="calendari.php" class="active">Calendari</a></li>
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
        <main id="main">

            <div class="page-title">
                <h2>Inscripció</h2>
                <p>Confirma la teva inscripció a la prova</p>
            </div>

            <article class="post">
                <header>
                    <div class="title">
                        <h2><?php echo $competicio['nom'] ?></h2>
                    </div>
                    <div class="meta">
                        <span class="published"><?php echo $competicio['dia'] . " " . $mes . " " . $any ?></span>
                        <span class="author"><span class="name">
                            <?php if ($passada): ?>Inscripcions <b>Tancades</b>
                            <?php else: ?>Inscripcions <b>Obertes</b><?php endif ?>
                        </span></span>
                    </div>
                </header>

                <?php if ($error): ?>
                    <p class="no-activities" style="color:#c0392b"><?php echo $error ?></p>
                <?php endif ?>
                <?php if ($missatge): ?>
                    <p class="no-activities" style="color:#27ae60"><?php echo $missatge ?></p>
                <?php endif ?>

                <div class="activity-list">
                    <div class="activity race">
                        <div class="event-date-mini">
                            <span class="day"><?php echo $competicio['dia'] ?></span>
                            <span class="month"><?php echo strtoupper(mb_substr($mes, 0, 3)) ?></span>
                        </div>
                        <div class="body">
                            <strong><?php echo $competicio['nom'] ?></strong>
                            <span><?php echo $competicio['ubicacio'] ?? '' ?> · <?php echo $competicio['hora'] ?> ·
                                <?php echo $competicio['distancia_km'] ?> km</span>
                        </div>
                        <span class="tag"><?php echo $competicio['tipus'] ?></span>
                    </div>
                </div>

                <form method="post" action="inscripcio.php?id=<?php echo $id_competicio ?>">
                    <div class="actions">
                        <?php if ($inscrit): ?>
                            <span class="button small" aria-disabled="true">✓ Ja hi estàs inscrit/a</span>
                            <?php if (!$passada): ?>
                                <button type="submit" name="accio" value="cancelar" class="button small danger"
                                    onclick="return confirm('Segur que vols cancel·lar la inscripció? També s\'eliminaran les activitats vinculades a aquesta competició.')">Cancel·lar inscripció</button>
                            <?php endif ?>
                        <?php elseif (!$passada): ?>
                            <button type="submit" name="accio" value="inscriure" class="button primary">Confirmar inscripció</button>
                        <?php endif ?>
                        <a href="calendari.php?any=<?php echo $any ?>" class="button small">Tornar al calendari</a>
                    </div>
                </form>
            </article>

        </main>
    </div>

</body>

</html>
