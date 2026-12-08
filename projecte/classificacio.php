<?php
session_start();
include_once("config/config.php");

// La pàgina es pot veure sense haver iniciat sessió
$id_usuari = (int) ($_SESSION['user'] ?? 0);
$user = $id_usuari > 0 ? get_UserInfo($id_usuari) : null;

// La temporada és l'any actual
$any = (int) date('Y');

// Filtres: classificacio.php?ordre=km | activitats | 10k | clubs
$filtres = [
    'km'         => 'Quilòmetres',
    'activitats' => 'Activitats',
    '10k'        => 'Millor 10K',
    'clubs'      => 'Clubs',
];
$ordre = $_GET['ordre'] ?? 'km';
if (!isset($filtres[$ordre])) {
    $ordre = 'km';
}

// Dades de la taula principal segons el filtre triat
$titol = 'Rànquing general';
$subtitol = 'Quilòmetres acumulats per atleta';
if ($ordre === 'clubs') {
    $files = Get_RankingClubs($any);
    $titol = 'Rànquing de clubs';
    $subtitol = 'Quilòmetres que sumen els membres de cada club';
} elseif ($ordre === '10k') {
    $files = Get_Ranking10K($any);
    $titol = 'Millor 10K';
    $subtitol = 'El millor temps de cada atleta en 10 km (ruta i pista)';
} else {
    $files = Get_RankingAthletes($any, $ordre);
    if ($ordre === 'activitats') {
        $subtitol = 'Nombre d\'activitats per atleta';
    }
}

// A la taula es mostren com a màxim els 20 primers
$maxim_files = 20;

// "La teva posició" i "Millors clubs" (barra lateral), sempre per quilòmetres
$ranking_km = Get_RankingAthletes($any, 'km');
$la_meva_posicio = 0;       // 0 = encara no surt al rànquing
$les_meves_dades = null;
foreach ($ranking_km as $i => $atleta) {
    if ((int) $atleta['id_usuari'] === $id_usuari) {
        $la_meva_posicio = $i + 1;
        $les_meves_dades = $atleta;
    }
}
// Quilòmetres que falten per atrapar qui va just al davant
$km_fins_al_seguent = 0;
if ($la_meva_posicio > 1) {
    $km_fins_al_seguent = $ranking_km[$la_meva_posicio - 2]['km'] - $les_meves_dades['km'];
}
$millors_clubs = Get_RankingClubs($any);
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Classificació</title>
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
                <li><a href="classificacio.php" class="active">Classificació</a></li>
                <?php if (Is_Admin()): ?><li><a href="admin.php">Admin</a></li><?php endif; ?>
                <?php if (Is_ClubAdmin()): ?><li><a href="admin_club.php">Club</a></li><?php endif; ?>
            </ul>
        </nav>
        <nav class="main" aria-label="Compte">
            <ul>
                <?php if ($user): ?>
                <li><a href="profile.php"><?= h($user['username']) ?></a></li>
                <?php else: ?>
                <li><a href="login.php">Iniciar sessió</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <div id="wrapper">

        <!-- CONTINGUT PRINCIPAL -->
        <main id="main">

            <div class="page-title">
                <h2>Classificació</h2>
                <p>El rànquing de la temporada <?= $any ?></p>
            </div>

            <!-- Filtres per criteri -->
            <div class="actions filters" aria-label="Ordena la classificació">
                <?php foreach ($filtres as $clau => $etiqueta): ?>
                <a href="classificacio.php?ordre=<?= $clau ?>" class="button small<?= $clau === $ordre ? ' primary' : '' ?>"><?= $etiqueta ?></a>
                <?php endforeach; ?>
            </div>

            <article class="post">
                <header>
                    <div class="title">
                        <h2><?= $titol ?></h2>
                        <p><?= h($subtitol) ?></p>
                    </div>
                    <div class="meta">
                        <span class="published">Temporada <?= $any ?></span>
                        <span class="author"><span class="name">Actualitzat <b><?= date('d/m/Y') ?></b></span></span>
                    </div>
                </header>

                <?php if (count($files) === 0): ?>
                <p>Encara no hi ha dades per a aquesta classificació.</p>

                <?php elseif ($ordre === 'clubs'): ?>
                <div class="table-wrap" style="margin-top: 0;">
                    <table class="data">
                        <thead>
                            <tr>
                                <th class="pos">Pos.</th>
                                <th>Club</th>
                                <th class="num hide-sm">Atletes</th>
                                <th class="num hide-sm">Activitats</th>
                                <th class="num">Km</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $i => $f): ?>
                            <?php if ($i < $maxim_files): ?>
                            <tr<?= $user && $user['nom_club'] === $f['nom'] ? ' class="me"' : '' ?>>
                                <td class="pos"><?= $i + 1 ?></td>
                                <td><?= h($f['nom']) ?></td>
                                <td class="num hide-sm"><?= (int) $f['atletes'] ?></td>
                                <td class="num hide-sm"><?= (int) $f['activitats'] ?></td>
                                <td class="num"><?= Format_Km($f['km']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php else: ?>
                <!-- Podi: els tres primers -->
                <ul class="lanes" aria-label="Podi">
                    <?php foreach ($files as $i => $f): ?>
                    <?php if ($i < 3): ?>
                    <li>
                        <b><?php
                            if ($ordre === '10k')            echo Format_Temps($f['millor_temps']);
                            elseif ($ordre === 'activitats') echo (int) $f['activitats'];
                            else                             echo Format_Km($f['km']) . ' km';
                        ?></b>
                        <?= h($f['nom'] . ' ' . $f['cognoms']) ?>
                    </li>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </ul>

                <div class="table-wrap" style="margin-top: 0;">
                    <table class="data">
                        <thead>
                            <tr>
                                <th class="pos">Pos.</th>
                                <th>Atleta</th>
                                <th class="hide-sm">Club</th>
                                <?php if ($ordre === '10k'): ?>
                                <th class="num hide-sm">Ritme</th>
                                <th class="num">Temps</th>
                                <?php else: ?>
                                <th class="num hide-sm">Activitats</th>
                                <th class="num">Km</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $i => $f): ?>
                            <?php if ($i < $maxim_files): ?>
                            <!-- La fila de l'usuari connectat porta la classe "me" -->
                            <tr<?= (int) $f['id_usuari'] === $id_usuari ? ' class="me"' : '' ?>>
                                <td class="pos"><?= $i + 1 ?></td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true"><?= h(inicials($f['nom'], $f['cognoms'])) ?></span>
                                        <a href="perfil_usuari.php?id=<?= (int) $f['id_usuari'] ?>"><?= h($f['nom'] . ' ' . $f['cognoms']) ?></a>
                                    </div>
                                </td>
                                <td class="hide-sm"><?= h($f['nom_club'] ?? 'Sense club') ?></td>
                                <?php if ($ordre === '10k'): ?>
                                <td class="num hide-sm"><?= Format_Ritme($f['millor_temps'], 10) ?></td>
                                <td class="num"><?= Format_Temps($f['millor_temps']) ?></td>
                                <?php else: ?>
                                <td class="num hide-sm"><?= (int) $f['activitats'] ?></td>
                                <td class="num"><?= Format_Km($f['km']) ?></td>
                                <?php endif; ?>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </article>

        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Classificació</h2>
                    <p>Compara't amb la resta d'atletes de la comunitat</p>
                </header>
            </section>

            <section class="blurb">
                <h2>La teva posició</h2>
                <?php if (!$user): ?>
                <p><a href="login.php">Inicia sessió</a> per veure la teva posició.</p>
                <?php elseif ($la_meva_posicio === 0): ?>
                <p>Encara no surts al rànquing d'aquesta temporada.</p>
                <?php else: ?>
                <dl class="datalist">
                    <div>
                        <dt>Posició</dt>
                        <dd><?= Format_Posicio($la_meva_posicio) ?> de <?= count($ranking_km) ?></dd>
                    </div>
                    <div>
                        <dt>Quilòmetres</dt>
                        <dd><?= Format_Km($les_meves_dades['km']) ?> km</dd>
                    </div>
                    <div>
                        <dt>Activitats</dt>
                        <dd><?= (int) $les_meves_dades['activitats'] ?></dd>
                    </div>
                    <?php if ($la_meva_posicio > 1): ?>
                    <div>
                        <dt>Fins al <?= Format_Posicio($la_meva_posicio - 1) ?> lloc</dt>
                        <dd><?= Format_Km($km_fins_al_seguent) ?> km</dd>
                    </div>
                    <?php endif; ?>
                </dl>
                <?php endif; ?>
            </section>

            <section>
                <h2>Millors clubs</h2>
                <?php if (count($millors_clubs) === 0): ?>
                <p>Cap club té activitats aquesta temporada.</p>
                <?php else: ?>
                <ul class="posts">
                    <?php foreach ($millors_clubs as $i => $club): ?>
                    <?php if ($i < 3): ?>
                    <li>
                        <span class="avatar" aria-hidden="true"><?= Format_Posicio($i + 1) ?></span>
                        <p><strong><?= h($club['nom']) ?></strong>
                            <span class="detail"><?= Format_Km($club['km']) ?> km</span>
                            <span class="when"><?= (int) $club['atletes'] ?> atletes</span>
                        </p>
                    </li>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </section>

            <section class="blurb">
                <h2>Vols pujar posicions?</h2>
                <p>Cada competició que registres suma quilòmetres al rànquing.</p>
                <div class="actions">
                    <a href="afegir_activitat.php" class="button primary fit">Afegir activitat</a>
                </div>
            </section>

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
