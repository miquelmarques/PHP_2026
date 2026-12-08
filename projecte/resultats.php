<?php
session_start();
include_once("config/config.php");

// La pàgina es pot veure sense haver iniciat sessió
$id_usuari = (int) ($_SESSION['user'] ?? 0);
$user = $id_usuari > 0 ? get_UserInfo($id_usuari) : null;

// Totes les proves que tenen resultats (la més recent primer)
$competicions = Get_CompetitionsWithResults();

// Filtre: resultats.php?prova=ID mostra només aquesta prova, amb tots els resultats
$id_prova = (int) ($_GET['prova'] ?? 0);
$error = null;
$proves = [];
if ($id_prova > 0) {
    foreach ($competicions as $c) {
        if ((int) $c['id_competicio'] === $id_prova) {
            $proves[] = $c;
        }
    }
    if (count($proves) === 0) {
        // No hi és: o no existeix, o encara no té resultats
        $error = Get_Competition($id_prova) ? missatge_error('sense_resultats') : missatge_error('competicio_no_existeix');
        $id_prova = 0;
    }
}

// Sense filtre: les 10 proves més recents, i els 5 primers de cada disciplina
$maxim_files = 0;   // 0 = sense límit
if ($id_prova === 0) {
    foreach ($competicions as $c) {
        if (count($proves) < 10) {
            $proves[] = $c;
        }
    }
    $maxim_files = 5;
}

// Resultats de l'usuari connectat (per a la barra lateral)
$meus_resultats = $id_usuari > 0 ? Get_UserResults($id_usuari, 5) : [];
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Resultats</title>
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
                <li><a href="resultats.php" class="active">Resultats</a></li>
                <li><a href="classificacio.php">Classificació</a></li>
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
                <h2>Resultats</h2>
                <p>Els temps i les marques de les proves disputades</p>
            </div>

            <?php mostrar_errors($error); ?>

            <?php if (count($proves) === 0): ?>
            <article class="post">
                <p>Encara no hi ha cap resultat. Quan els atletes registrin les seves activitats, apareixeran aquí.</p>
            </article>
            <?php endif; ?>

            <!-- Un article per prova -->
            <?php foreach ($proves as $prova):
                // Els resultats de la prova, agrupats per disciplina
                $per_disciplina = [];
                foreach (Get_CompetitionResults($prova['id_competicio']) as $r) {
                    $per_disciplina[$r['disciplina']][] = $r;
                }
                $hi_ha_mes = false;
            ?>
            <article class="post">
                <header>
                    <div class="title">
                        <h2><?= h($prova['nom']) ?></h2>
                        <p><?= h($prova['ubicacio'] ?? '') ?> · <?= h($prova['tipus']) ?></p>
                    </div>
                    <div class="meta">
                        <span class="published"><?= date('d/m/Y', strtotime($prova['data'])) ?></span>
                        <span class="author"><span class="name">Participants <b><?= (int) $prova['participants'] ?></b></span></span>
                    </div>
                </header>

                <?php foreach ($per_disciplina as $disciplina => $files):
                    $es_marca = $files[0]['tipus_resultat'] === 'marca';
                ?>
                <h3><?= h($disciplina) ?></h3>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th class="pos">Pos.</th>
                                <th>Atleta</th>
                                <th class="hide-sm">Club</th>
                                <th class="num"><?= $es_marca ? '' : 'Ritme' ?></th>
                                <th class="num"><?= $es_marca ? 'Marca' : 'Temps' ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $posicio = 0;
                            $anterior = null;
                            foreach ($files as $i => $r):
                                // Els empats comparteixen posició
                                $resultat = Format_Resultat($r);
                                if ($resultat !== $anterior) {
                                    $posicio = $i + 1;
                                }
                                $anterior = $resultat;

                                if ($maxim_files > 0 && $i >= $maxim_files) {
                                    $hi_ha_mes = true;
                                    continue;
                                }
                            ?>
                            <tr<?= (int) $r['id_usuari'] === $id_usuari ? ' class="me"' : '' ?>>
                                <td class="pos"><?= $posicio ?></td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true"><?= h(inicials($r['nom'], $r['cognoms'])) ?></span>
                                        <a href="perfil_usuari.php?id=<?= (int) $r['id_usuari'] ?>"><?= h($r['nom'] . ' ' . $r['cognoms']) ?></a>
                                    </div>
                                </td>
                                <td class="hide-sm"><?= h($r['nom_club'] ?? 'Sense club') ?></td>
                                <td class="num"><?= $es_marca ? '' : Format_Ritme($r['durada'], $r['distancia']) ?></td>
                                <td class="num"><?= h($resultat) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>

                <?php if ($hi_ha_mes): ?>
                <footer>
                    <div class="actions">
                        <a href="resultats.php?prova=<?= (int) $prova['id_competicio'] ?>" class="button">Veure tots els resultats</a>
                    </div>
                </footer>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>

        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Resultats</h2>
                    <p>Qui ha guanyat i amb quin temps, prova a prova</p>
                </header>
            </section>

            <section class="blurb">
                <h2>Cerca una prova</h2>
                <form action="resultats.php" method="get">
                    <div class="field">
                        <label for="prova">Prova</label>
                        <select id="prova" name="prova">
                            <option value="0">Totes les proves</option>
                            <?php foreach ($competicions as $c): ?>
                            <option value="<?= (int) $c['id_competicio'] ?>" <?= (int) $c['id_competicio'] === $id_prova ? 'selected' : '' ?>>
                                <?= h($c['nom']) ?> (<?= date('d/m/Y', strtotime($c['data'])) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="actions" style="margin-top: 1.25rem;">
                        <button type="submit" class="fit button">Filtrar</button>
                    </div>
                </form>
            </section>

            <section>
                <h2>Els teus últims resultats</h2>
                <?php if (!$user): ?>
                <p><a href="login.php">Inicia sessió</a> per veure els teus resultats.</p>
                <?php elseif (count($meus_resultats) === 0): ?>
                <p>Encara no tens cap resultat. <a href="afegir_activitat.php">Afegeix una activitat</a></p>
                <?php else: ?>
                <ul class="posts">
                    <?php foreach ($meus_resultats as $r):
                        $detall = $r['disciplina'] . ' · ' . Format_Resultat($r);
                    ?>
                    <li>
                        <span class="avatar" aria-hidden="true"><?= Format_Posicio($r['posicio']) ?></span>
                        <p><strong><a href="resultats.php?prova=<?= (int) $r['id_competicio'] ?>"><?= h($r['titol']) ?></a></strong>
                            <span class="detail"><?= h($detall) ?></span>
                            <span class="when"><?= date('d/m/Y', strtotime($r['data'])) ?></span>
                        </p>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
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
