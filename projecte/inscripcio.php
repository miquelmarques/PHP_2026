<?php
require_once __DIR__ . '/bootstrap.php';

use AthNet\Shared\Domain\DomainError;

// Cal haver iniciat sessió per inscriure's
$id_usuari = $auth->requireLogin();
$username = $app->usuariQuery()->perfil($id_usuari)['username'];

$id_competicio = (int) ($_REQUEST['id'] ?? 0);
$competicio = $id_competicio > 0 ? $app->competicioQuery()->detall($id_competicio) : null;
if (!$competicio) {
    redirect('calendari.php');
}

$error = null;
$missatge = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        switch ($_POST['accio'] ?? '') {
            case 'inscriure':
                $app->inscriureUsuari()($id_usuari, $id_competicio);
                $missatge = "Inscripció feta! Ens veiem a la sortida.";
                break;
            case 'cancelar':
                $app->cancelarInscripcio()($id_usuari, $id_competicio);
                $missatge = "Has cancel·lat la inscripció.";
                break;
        }
    } catch (DomainError $e) {
        $error = $e->getMessage();
    }
}

// Dades per a la vista
$passada = strtotime($competicio['data']) <= time();
$inscrit = in_array($id_competicio, $app->competicioQuery()->idsInscritesPerUsuari($id_usuari), true);
$mes = MESOS[(int) $competicio['month']];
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
                <?php if ($auth->isAdmin()): ?><li><a href="admin.php">Admin</a></li><?php endif; ?>
            </ul>
        </nav>
        <nav class="main" aria-label="Compte">
            <ul>
                <li><a href="profile.php"><?= h($username) ?></a></li>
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
                        <h2><?= h($competicio['nom']) ?></h2>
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
                    <p class="no-activities" style="color:#c0392b"><?= h($error) ?></p>
                <?php endif ?>
                <?php if ($missatge): ?>
                    <p class="no-activities" style="color:#27ae60"><?= h($missatge) ?></p>
                <?php endif ?>

                <div class="activity-list">
                    <div class="activity race">
                        <div class="event-date-mini">
                            <span class="day"><?php echo $competicio['dia'] ?></span>
                            <span class="month"><?php echo strtoupper(mb_substr($mes, 0, 3)) ?></span>
                        </div>
                        <div class="body">
                            <strong><?= h($competicio['nom']) ?></strong>
                            <span><?= h($competicio['ubicacio'] ?? '') ?> · <?php echo $competicio['hora'] ?> ·
                                <?php echo $competicio['distancia_km'] ?> km</span>
                        </div>
                        <span class="tag"><?php echo $competicio['tipus'] ?></span>
                    </div>
                </div>

                <form method="post" action="inscripcio.php?id=<?php echo $id_competicio ?>">
                    <div class="actions">
                        <?php if ($inscrit): ?>
                            <span class="button small" aria-disabled="true">✓ Ja hi estàs inscrit/a</span>
                            <?php if ($passada): ?>
                                <a href="afegir_activitat.php" class="button small primary">Registrar el meu resultat</a>
                            <?php else: ?>
                                <button type="submit" name="accio" value="cancelar" class="button small danger"
                                    onclick="return confirm('Segur que vols cancel·lar la inscripció?')">Cancel·lar inscripció</button>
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
