<?php
session_start();
include_once("config/config.php");
// Les 2 properes competicions del calendari
$comp = Get_UpcomingCompetitions(2);
$activitats = Get_ActivitiesRecentActivities();

// Qui està mirant la pàgina: el contingut central canvia segons el rol
$id_usuari = (int) ($_SESSION['user'] ?? 0);
$user = $id_usuari > 0 ? get_UserInfo($id_usuari) : null;

?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Inici</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;600;700;800;900&family=Source+Sans+3:wght@400;600&display=swap">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- CAPÇALERA -->
    <?php include("includes/header.php"); ?>

    <div id="wrapper">

        <!-- CONTINGUT PRINCIPAL -->
        <main id="main">

            <?php if (!$user): ?>
                <?php include("includes/inici_visitant.php"); ?>
            <?php else: ?>
                <div class="page-title">
                    <h2>Hola, <?= h($user['nom']) ?></h2>
                    <p>Això és el que tens avui a AthNet</p>
                </div>

                <?php
                // Cada rol afegeix el seu bloc. El d'atleta el veu tothom que ha entrat.
                if (Is_Admin()) {
                    include("includes/inici_admin.php");
                }
                if (Is_ClubAdmin()) {
                    include("includes/inici_club.php");
                }
                include("includes/inici_atleta.php");
                ?>
            <?php endif; ?>

        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Corre amb nosaltres</h2>
                    <p>Connecta, competeix i millora cada dia</p>
                </header>
            </section>

            <section>
                <h2>Properes proves</h2>
                <div class="mini-posts">
                    <?php
                    // Abreviatura de cada mes en català (1 = gener)
                    $mesos = ['', 'Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des'];

                    if (count($comp) === 0) {
                        echo "<p>No hi ha cap prova programada.</p>";
                    }
                    foreach ($comp as $c) {
                        $dia = date("d", strtotime($c['data']));
                        $mes = $mesos[(int) date("n", strtotime($c['data']))];
                        echo "<div class='event-item'>
                            <div class='event-date-mini'>
                                <span class='day'>$dia</span>
                                <span class='month'>$mes</span>
                            </div>
                            <div>
                                <div class='event-name'>" . htmlspecialchars($c['nom']) . "</div>
                                <div class='event-loc'>" . htmlspecialchars($c['ubicacio'] ?? '') . " · " . $c['tipus'] . "</div>
                            </div>
                        </div>";
                    }
                    ?>
                </div>
            </section>

            <section>
                <h2>Activitat recent</h2>
                <ul class="posts">
                     <?php
                    foreach ($activitats as $a) {
                        $resultat = Format_Resultat($a);
                        $detall = htmlspecialchars($a['disciplina']) . ($a['tipus_resultat'] === 'marca' ? ': ' : ' en ') . $resultat;
                        $inicials = strtoupper(mb_substr($a['nom'], 0, 1) . mb_substr($a['cognoms'], 0, 1));
                        $date = strtotime($a['data']);  // Converteix string → timestamp
                        $diferencia =  time() - $date;
                        if ($diferencia < 60) {
                            $antiguitat = $diferencia . ' segons';
                        } elseif ($diferencia < 3600) {
                            $antiguitat = floor($diferencia / 60) . ' minuts';
                        } elseif ($diferencia < 86400) {
                            $antiguitat = floor($diferencia / 3600) . ' hores';
                        } else {
                            $antiguitat = floor($diferencia / 86400) . ' dies';
                        }
                        echo '<li>
                        <span class="avatar" aria-hidden="true">'.htmlspecialchars($inicials).'</span>
                        <p><strong>'.htmlspecialchars($a['nom'] . ' ' . $a['cognoms']).'</strong> ha registrat una activitat nova!
                            <span class="detail">'.$detall.'</span>
                            <span class="when">fa '.$antiguitat.'</span>
                        </p>
                    </li>';
                    }
                    ?>
                </ul>
            </section>

            <section class="blurb">
                <h2>Preparat per córrer?</h2>
                <p>Registra el teu proper entrenament i comparteix-lo amb la comunitat d'atletisme més gran.</p>
                <div class="actions">
                    <a href="afegir_activitat.php" class="button primary fit">Afegir activitat</a>
                </div>
            </section>

            <section id="footer">
                <ul class="links">
                    <li><a href="xarxa.php">Xarxa</a></li>
                    <li><a href="profile.php">Perfil</a></li>
                    <li><a href="mailto:miquelmb11@gmail.com">Contacte</a></li>
                    <li><a href="https://www.instagram.com/accounts/login/" target="_blank" rel="noopener">Instagram</a></li>
                    <li><a href="https://x.com/i/flow/login" target="_blank" rel="noopener">Twitter</a></li>
                    <li><a href="https://www.strava.com/login" target="_blank" rel="noopener">Strava</a></li>
                </ul>
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
