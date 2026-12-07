<?php
/*
 * PANELL DE L'ADMINISTRADOR D'UN CLUB
 *
 * 1. Accés: només hi entra l'usuari que administra un club (club.id_admin).
 * 2. Accions: cada formulari crida una funció de config/administracio/administracio.php.
 * 3. Missatge d'èxit després d'una acció.
 * 4. Dades que mostra la pàgina.
 * Després ve l'HTML.
 */
include_once("includes/header.php");
include_once("config/config.php");
include_once("includes/camps_disciplines_competicio.php");


/* ---------- 1. ACCÉS ---------- */

$user = get_UserInfo($_SESSION['user']);
$id_usuari = (int) $_SESSION['user'];
$club = $user ? Get_ClubFromAdmin($id_usuari) : null;
if (!$club) {
    // No administra cap club: fora del panell
    header("Location: index.php");
    exit;
}
$id_club = (int) $club['id_club'];
$username = $user['username'];
$tipus_valids = Get_TipusCompeticio();


/* ---------- 2. ACCIONS ----------
 * Cada formulari envia un camp ocult "accio" que diu quina funció s'ha d'executar.
 * Les funcions són a config/administracio/administracio.php: si tot va bé tornen
 * a carregar aquest panell; si no, retornen el text de l'error.
 */
$pagina = 'admin_club.php';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accio = $_POST['accio'] ?? '';
    if ($accio === 'afegir_membre')        $error = afegir_membre($pagina, $id_club);
    if ($accio === 'treure_membre')        $error = treure_membre($pagina, $id_club, $id_usuari);
    if ($accio === 'afegir_competicio')    $error = afegir_competicio($pagina, $tipus_valids, $id_club);
    if ($accio === 'modificar_competicio') $error = modificar_competicio($pagina, $tipus_valids, $id_club);
    if ($accio === 'eliminar_competicio')  $error = eliminar_competicio($pagina, $id_club);
}


/* ---------- 3. MISSATGE D'ÈXIT ----------
 * Després d'una acció correcta, la pàgina es torna a carregar amb ?ok=... a l'adreça.
 */
$missatge = missatge_ok();


/* ---------- 4. DADES DE LA PÀGINA ---------- */

$membres = Get_ClubMembers($id_club);
$competicions = Get_CompetitionsFromClub($id_club);

// Competició que s'està editant (quan s'ha clicat "Editar", l'adreça porta ?editar=id)
$editar = null;
foreach ($competicions as $c) {
    if ((int) $c['id_competicio'] === (int) ($_GET['editar'] ?? 0)) {
        $editar = $c;
    }
}

// Total d'inscripcions a les competicions del club (per al resum de la barra lateral)
$total_inscrits = 0;
foreach ($competicions as $c) {
    $total_inscrits += (int) $c['inscrits'];
}

// Caselles de disciplines: totes les disciplines i quines surten marcades a cada formulari
$disciplines = Get_Disciplines();
$marcades_nova = disciplines_marcades('afegir_competicio', []);
$marcades_editar = [];
if ($editar) {
    $marcades_editar = disciplines_marcades('modificar_competicio', Get_CompetitionDisciplineIds((int) $editar['id_competicio']));
}

// Tipus triat al formulari d'afegir (es manté si l'alta ha donat error)
$tipus_nova = ($_POST['accio'] ?? '') === 'afegir_competicio' ? ($_POST['tipus'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Administració del club</title>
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
                <li><a href="admin_club.php" class="active">Club</a></li>
            </ul>
        </nav>
        <nav class="main" aria-label="Compte">
            <ul>
                <li><a href="profile.php"><?= h($username) ?></a></li>
            </ul>
        </nav>
    </header>

    <div id="wrapper">

        <!-- CONTINGUT PRINCIPAL -->
        <main id="main">

            <div class="page-title">
                <h2><?= h($club['nom']) ?></h2>
                <p>Gestiona els membres i les competicions del teu club</p>
            </div>

            <!-- Accés ràpid a cada bloc -->
            <nav class="actions filters" aria-label="Seccions d'administració del club">
                <a href="#membres" class="button small primary">Membres</a>
                <a href="#competicions" class="button small">Competicions</a>
                <a href="#nova-competicio" class="button small">Afegir competició</a>
            </nav>

            <?php if ($missatge): ?>
            <div class="notice success" role="status"><p><?= h($missatge) ?></p></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="notice error" role="alert"><p><?= h($error) ?></p></div>
            <?php endif; ?>

            <!-- ===== MEMBRES DEL CLUB ===== -->
            <article class="post" id="membres">
                <header>
                    <div class="title">
                        <h2>Membres</h2>
                        <p>Afegeix o treu atletes del club</p>
                    </div>
                    <div class="meta">
                        <span class="author"><span class="name">Membres <b><?= count($membres) ?></b></span></span>
                    </div>
                </header>

                <form method="post" action="admin_club.php#membres" class="admin-search">
                    <input type="hidden" name="accio" value="afegir_membre">
                    <label for="nou-membre" class="visually-hidden">Nom d'usuari del nou membre</label>
                    <input type="text" id="nou-membre" name="username" placeholder="Nom d'usuari (sense @)" required>
                    <button type="submit" class="button small primary">Afegir membre</button>
                </form>

                <div class="table-wrap">
                    <table class="data admin-table">
                        <thead>
                            <tr>
                                <th>Atleta</th>
                                <th class="hide-sm">Correu</th>
                                <th class="hide-md">Alta</th>
                                <th class="num hide-sm">Activitats</th>
                                <th class="num">Accions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$membres): ?>
                            <tr><td colspan="5">El club encara no té cap membre.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($membres as $m):
                                $inicials = strtoupper(mb_substr($m['nom'], 0, 1) . mb_substr($m['cognoms'], 0, 1));
                                $es_admin = (int) $m['id_usuari'] === $id_usuari; ?>
                            <tr>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true"><?= h($inicials) ?></span>
                                        <div>
                                            <a href="perfil_usuari.php"><?= h($m['nom'] . ' ' . $m['cognoms']) ?></a>
                                            <span class="sub">@<?= h($m['username']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-sm"><?= h($m['email']) ?></td>
                                <td class="hide-md"><?= h($m['data_registre_fmt']) ?></td>
                                <td class="num hide-sm"><?= (int) $m['activitats'] ?></td>
                                <td class="num">
                                    <?php if ($es_admin): ?>
                                    <span class="tag role-admin">Administrador</span>
                                    <?php else: ?>
                                    <form method="post" action="admin_club.php#membres"
                                        onsubmit="return confirm('Segur que vols treure @<?= h($m['username']) ?> del club?')">
                                        <input type="hidden" name="accio" value="treure_membre">
                                        <input type="hidden" name="id_usuari" value="<?= (int) $m['id_usuari'] ?>">
                                        <button type="submit" class="button small danger">Treure</button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <!-- ===== COMPETICIONS DEL CLUB ===== -->
            <article class="post" id="competicions">
                <header>
                    <div class="title">
                        <h2>Competicions del club</h2>
                        <p>Proves que organitza <?= h($club['nom']) ?></p>
                    </div>
                    <div class="meta">
                        <span class="author"><span class="name">Proves <b><?= count($competicions) ?></b></span></span>
                    </div>
                </header>

                <div class="table-wrap">
                    <table class="data admin-table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Prova</th>
                                <th class="hide-sm">Tipus</th>
                                <th class="num hide-sm">Km</th>
                                <th class="num hide-md">Inscrits</th>
                                <th class="num">Accions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$competicions): ?>
                            <tr><td colspan="6">El club encara no organitza cap competició.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($competicions as $c):
                                $id = (int) $c['id_competicio'];
                                $actiu = $editar && (int) $editar['id_competicio'] === $id; ?>
                            <tr<?= $actiu ? ' class="editing"' : '' ?>>
                                <td class="date-cell"><?= h($c['data_fmt']) ?><span class="sub"><?= h($c['hora']) ?></span></td>
                                <td>
                                    <strong><?= h($c['nom']) ?></strong>
                                    <span class="sub"><?= h($c['ubicacio'] ?? '') ?></span>
                                </td>
                                <td class="hide-sm"><span class="tag"><?= h($c['tipus']) ?></span></td>
                                <td class="num hide-sm"><?= $c['distancia_km'] !== null ? number_format((float) $c['distancia_km'], 2, ',', '.') : '—' ?></td>
                                <td class="num hide-md"><?= (int) $c['inscrits'] ?></td>
                                <td class="num">
                                    <div class="row-actions">
                                        <a href="admin_club.php?editar=<?= $id ?>#editar-competicio" class="button small<?= $actiu ? ' primary' : '' ?>"><?= $actiu ? 'Editant' : 'Editar' ?></a>
                                        <form method="post" action="admin_club.php#competicions"
                                            onsubmit="return confirm('Segur que vols eliminar aquesta competició? També s\'eliminaran les inscripcions i les activitats vinculades.')">
                                            <input type="hidden" name="accio" value="eliminar_competicio">
                                            <input type="hidden" name="id_competicio" value="<?= $id ?>">
                                            <button type="submit" class="button small danger">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>

            <!-- ===== EDITAR COMPETICIÓ (apareix quan es clica "Editar") ===== -->
            <?php if ($editar): ?>
            <article class="post edit-panel" id="editar-competicio">
                <header>
                    <div class="title">
                        <h2>Modificar competició</h2>
                        <p><?= h($editar['nom']) ?></p>
                    </div>
                </header>

                <form method="post" action="admin_club.php?editar=<?= (int) $editar['id_competicio'] ?>#editar-competicio">
                    <input type="hidden" name="accio" value="modificar_competicio">
                    <input type="hidden" name="id_competicio" value="<?= (int) $editar['id_competicio'] ?>">
                    <div class="fields">
                        <div class="field full">
                            <label for="edit-nom">Nom de la prova</label>
                            <input type="text" id="edit-nom" name="nom" maxlength="150" value="<?= h($editar['nom']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="edit-data">Data i hora</label>
                            <input type="datetime-local" id="edit-data" name="data" value="<?= h($editar['data_input']) ?>" required>
                        </div>
                        <div class="field">
                            <label for="edit-ubicacio">Ubicació</label>
                            <input type="text" id="edit-ubicacio" name="ubicacio" maxlength="150" value="<?= h($editar['ubicacio'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="edit-distancia">Distància (km)</label>
                            <input type="number" id="edit-distancia" name="distancia_km" min="0" step="0.01" value="<?= h($editar['distancia_km'] ?? '') ?>">
                        </div>
                        <div class="field">
                            <label for="edit-tipus">Tipus</label>
                            <select id="edit-tipus" name="tipus" required>
                                <?php foreach ($tipus_valids as $val => $etiqueta): ?>
                                <option value="<?= h($val) ?>"<?= $editar['tipus'] === $val ? ' selected' : '' ?>><?= h($etiqueta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php camps_disciplines_competicio($disciplines, $marcades_editar, 'edit'); ?>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button primary">Desar canvis</button>
                        <a href="admin_club.php#competicions" class="button">Cancel·lar</a>
                    </div>
                </form>
            </article>
            <?php endif; ?>

            <!-- ===== AFEGIR COMPETICIÓ DEL CLUB ===== -->
            <article class="post" id="nova-competicio">
                <header>
                    <div class="title">
                        <h2>Afegir competició</h2>
                        <p>Publica al calendari una prova organitzada pel club</p>
                    </div>
                </header>

                <form method="post" action="admin_club.php#nova-competicio">
                    <input type="hidden" name="accio" value="afegir_competicio">
                    <div class="fields">
                        <div class="field full">
                            <label for="nou-nom">Nom de la prova</label>
                            <input type="text" id="nou-nom" name="nom" maxlength="150" placeholder="p. ex. Cursa del club" required>
                        </div>
                        <div class="field">
                            <label for="nou-data">Data i hora</label>
                            <input type="datetime-local" id="nou-data" name="data" required>
                        </div>
                        <div class="field">
                            <label for="nou-ubicacio">Ubicació</label>
                            <input type="text" id="nou-ubicacio" name="ubicacio" maxlength="150" placeholder="p. ex. <?= h($club['ciutat'] ?? 'Barcelona') ?>">
                        </div>
                        <div class="field">
                            <label for="nou-distancia">Distància (km)</label>
                            <input type="number" id="nou-distancia" name="distancia_km" min="0" step="0.01" placeholder="p. ex. 10">
                        </div>
                        <div class="field">
                            <label for="nou-tipus">Tipus</label>
                            <select id="nou-tipus" name="tipus" required>
                                <?php foreach ($tipus_valids as $val => $etiqueta): ?>
                                <option value="<?= h($val) ?>"<?= $tipus_nova === $val ? ' selected' : '' ?>><?= h($etiqueta) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php camps_disciplines_competicio($disciplines, $marcades_nova, 'nou'); ?>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button primary">Afegir competició</button>
                        <button type="reset" class="button">Netejar</button>
                    </div>
                </form>
            </article>

        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2><?= h($club['nom']) ?></h2>
                    <p>Panell de l'administrador del club</p>
                </header>
                <span class="tag role-admin">Administrador del club</span>
            </section>

            <section>
                <h2>Resum</h2>
                <dl class="datalist">
                    <div>
                        <dt>Ciutat</dt>
                        <dd><?= h($club['ciutat'] ?? '—') ?></dd>
                    </div>
                    <div>
                        <dt>Membres</dt>
                        <dd><?= count($membres) ?></dd>
                    </div>
                    <div>
                        <dt>Competicions</dt>
                        <dd><?= count($competicions) ?></dd>
                    </div>
                    <div>
                        <dt>Inscripcions</dt>
                        <dd><?= $total_inscrits ?></dd>
                    </div>
                </dl>
            </section>

            <section class="blurb">
                <h2>Abans d'eliminar</h2>
                <p>Eliminar una competició també esborra les seves inscripcions i les activitats vinculades. Aquesta acció no es pot desfer.</p>
                <div class="actions stacked">
                    <a href="calendari.php" class="button fit">Veure el calendari</a>
                </div>
            </section>

            <section id="footer">
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
