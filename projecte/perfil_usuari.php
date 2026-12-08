<?php
// Perfil públic d'un altre atleta: perfil_usuari.php?id=ID
// header.php obliga a haver iniciat sessió
include_once("includes/header.php");
include_once("config/config.php");

$id_usuari = (int) $_SESSION['user'];
$user = get_UserInfo($id_usuari);

// Quin atleta es vol veure
$id_atleta = (int) ($_GET['id'] ?? 0);
if ($id_atleta === $id_usuari) {
    // El teu propi perfil té la seva pàgina
    header("Location: profile.php");
    exit;
}
$atleta = $id_atleta > 0 ? get_UserInfo($id_atleta) : null;
$error = $atleta ? null : missatge_error('usuari_no_trobat');

// Botons "Seguir" i "Deixar de seguir"
if ($atleta && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $accio = $_POST['accio'] ?? '';
    $ok = false;
    if ($accio === 'seguir') {
        if (Is_Following($id_usuari, $id_atleta)) {
            $error = missatge_error('ja_el_segueixes');
        } else {
            $ok = Follow_User($id_usuari, $id_atleta);
        }
    } elseif ($accio === 'deixar') {
        $ok = Unfollow_User($id_usuari, $id_atleta);
    }
    if ($ok) {
        header("Location: perfil_usuari.php?id=" . $id_atleta);
        exit;
    }
    if (!$error) {
        $error = missatge_error('no_desat');
    }
}

// Dades de l'atleta (només les públiques: ni correu ni data de naixement)
if ($atleta) {
    $nom_complet = $atleta['nom'] . ' ' . $atleta['cognoms'];
    $km = get_SumaryActivitiesKm($id_atleta);
    $total_activitats = get_SumaryActivities($id_atleta);
    $activitats = get_NewestActivites($id_atleta);
    $pb = get_PBActivitat($id_atleta);
    $pb_text = $pb ? $pb['disciplina'] . ': ' . Format_Temps($pb['durada']) : 'Sense marca';
    $rol = Get_ClubFromAdmin($id_atleta) ? 'Administrador del club' : 'Atleta';
    $properes = Get_UpcomingCompetitionsFromUser($id_atleta, 3);
    $segueixo = Is_Following($id_usuari, $id_atleta);
    $seguidors = Count_Followers($id_atleta);
}

// Abreviatura de cada mes en català (1 = gener)
$mesos = ['', 'Gen', 'Feb', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Des'];
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | <?= $atleta ? 'Perfil de ' . h($nom_complet) : 'Perfil' ?></title>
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
                <li><a href="xarxa.php" class="active">Xarxa</a></li>
                <li><a href="calendari.php">Calendari</a></li>
                <li><a href="resultats.php">Resultats</a></li>
                <li><a href="classificacio.php">Classificació</a></li>
                <?php if (Is_Admin()): ?><li><a href="admin.php">Admin</a></li><?php endif; ?>
                <?php if (Is_ClubAdmin()): ?><li><a href="admin_club.php">Club</a></li><?php endif; ?>
            </ul>
        </nav>
        <nav class="main" aria-label="Compte">
            <ul>
                <li><a href="profile.php"><?= h($user['username']) ?></a></li>
            </ul>
        </nav>
    </header>

    <div id="wrapper">

        <!-- CONTINGUT PRINCIPAL -->
        <main id="main">

            <?php mostrar_errors($error); ?>

            <?php if (!$atleta): ?>
            <article class="post">
                <div class="actions">
                    <a href="xarxa.php" class="button primary">Tornar a la xarxa</a>
                </div>
            </article>
            <?php else: ?>

            <article class="post">
                <header>
                    <div class="title">
                        <h2>El seu resum</h2>
                        <p>Les seves xifres a AthNet</p>
                    </div>
                    <div class="meta">
                        <span class="published">Usuari des del</span>
                        <span class="author"><span class="name"><b><?= date('d/m/Y', strtotime($atleta['data_registre'])) ?></b></span></span>
                    </div>
                </header>

                <ul class="lanes" aria-label="Estadístiques">
                    <li><b><?= Format_Km($km) ?></b> Quilòmetres</li>
                    <li><b><?= (int) $total_activitats ?></b> Activitats</li>
                    <li><b><?= h($pb_text) ?></b> Marca personal</li>
                </ul>
            </article>

            <article class="post">
                <header>
                    <div class="title">
                        <h2>Activitats recents</h2>
                        <p>Les seves últimes competicions</p>
                    </div>
                </header>

                <div class="activity-list">
                    <?php if (count($activitats) === 0): ?>
                    <p>Encara no ha registrat cap activitat.</p>
                    <?php endif; ?>
                    <?php foreach ($activitats as $a):
                        $distancia = Format_Distancia($a['distancia']);
                        $resultat = Format_Resultat($a);
                    ?>
                    <div class="activity">
                        <div class="body">
                            <strong><?= h($a['titol']) ?></strong>
                            <span><?= h($a['disciplina']) ?> · <?= date('d/m/Y H:i', strtotime($a['data'])) ?> · <?= h($resultat) ?></span>
                        </div>
                        <span class="distance"><?= $distancia !== '' ? $distancia : h($resultat) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <footer>
                    <div class="actions">
                        <a href="xarxa.php" class="button">Tornar a la xarxa</a>
                    </div>
                </footer>
            </article>
            <?php endif; ?>

        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <?php if ($atleta): ?>
            <section id="intro">
                <div class="avatar large" aria-hidden="true"><?= h(inicials($atleta['nom'], $atleta['cognoms'])) ?></div>
                <header>
                    <h2><?= h($nom_complet) ?></h2>
                    <p>@<?= h($atleta['username']) ?></p>
                    <span class="tag"><?= $rol ?></span>
                </header>
                <form method="post" action="perfil_usuari.php?id=<?= $id_atleta ?>">
                    <div class="actions">
                        <?php if ($segueixo): ?>
                        <button type="submit" name="accio" value="deixar" class="button small">Deixar de seguir</button>
                        <?php else: ?>
                        <button type="submit" name="accio" value="seguir" class="button small primary">Seguir</button>
                        <?php endif; ?>
                        <a href="xarxa.php" class="button small">Tornar</a>
                    </div>
                </form>
            </section>

            <!-- Dades públiques: sense correu ni data de naixement -->
            <section class="blurb">
                <h2>Dades de l'atleta</h2>
                <dl class="datalist">
                    <div>
                        <dt>Nom complet</dt>
                        <dd><?= h($nom_complet) ?></dd>
                    </div>
                    <div>
                        <dt>Nom d'usuari</dt>
                        <dd><?= h($atleta['username']) ?></dd>
                    </div>
                    <div>
                        <dt>Club</dt>
                        <dd><?= h($atleta['nom_club'] ?? 'Sense club') ?></dd>
                    </div>
                    <div>
                        <dt>Rol</dt>
                        <dd><?= $rol ?></dd>
                    </div>
                    <div>
                        <dt>Seguidors</dt>
                        <dd><?= $seguidors ?></dd>
                    </div>
                </dl>
            </section>

            <section>
                <h2>Les seves properes proves</h2>
                <div class="mini-posts">
                    <?php if (count($properes) === 0): ?>
                    <p>No està inscrit/a a cap prova propera.</p>
                    <?php endif; ?>
                    <?php foreach ($properes as $c): ?>
                    <div class="event-item">
                        <div class="event-date-mini">
                            <span class="day"><?= date('d', strtotime($c['data'])) ?></span>
                            <span class="month"><?= $mesos[(int) date('n', strtotime($c['data']))] ?></span>
                        </div>
                        <div>
                            <div class="event-name"><?= h($c['nom']) ?></div>
                            <div class="event-loc"><?= h($c['ubicacio'] ?? '') ?> · <?= h($c['tipus']) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <section id="footer">
                <ul class="links">
                    <li><a href="index.php">Inici</a></li>
                    <li><a href="xarxa.php">Xarxa</a></li>
                </ul>
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
