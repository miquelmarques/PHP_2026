<?php
include_once("includes/control_acces.php");
include_once("config/config.php");
include_once("includes/camps_disciplines_competicio.php");
include_once("includes/paginacio.php");

$user = get_UserInfo($_SESSION['user']);
if (!$user || !Is_Admin()) {
    header("Location: index.php");
    exit;
}

$tipus_valids = Get_TipusCompeticio();

// Accions dels formularis: funcions de config/administracio/administracio.php.
// Sense club (null), l'administrador general pot gestionar qualsevol competició.
$pagina = 'admin.php';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accio = $_POST['accio'] ?? '';
    if ($accio === 'afegir_competicio')    $error = afegir_competicio($pagina, $tipus_valids);
    if ($accio === 'modificar_competicio') $error = modificar_competicio($pagina, $tipus_valids);
    if ($accio === 'eliminar_competicio')  $error = eliminar_competicio($pagina);
    if ($accio === 'desar_permisos')       $error = desar_permisos($pagina, (int) $_SESSION['user']);
    if ($accio === 'afegir_club')          $error = afegir_club($pagina);
}

// Missatge d'èxit després d'una acció (?ok=... a l'adreça)
$missatge = missatge_ok();

// Llista d'usuaris (filtrada pel cercador) i xifres del resum
$cerca = trim($_GET['cerca'] ?? '');
$usuaris = Search_Users($cerca);
$resum = Get_AdminSummary();
$clubs = Get_ClubsWithAdmin();

$competicions = Get_AllCompetitions();
$editar = null;
if (isset($_GET['editar'])) {
    foreach ($competicions as $c) {
        if ((int) $c['id_competicio'] === (int) $_GET['editar']) { $editar = $c; break; }
    }
}

// Paginació: 15 files per pàgina a les dues llistes
[$usuaris_pagina, $pag_u, $total_u] = paginar($usuaris, $_GET['pag_u'] ?? 1, 15);
[$competicions_pagina, $pag_c, $total_c] = paginar($competicions, $_GET['pag_c'] ?? 1, 15);
// Adreça base dels botons de pàgina (conserven la cerca i la pàgina de l'altra llista)
$adreca = "admin.php?cerca=" . urlencode($cerca);

// Caselles de disciplines: totes les disciplines i quines surten marcades a cada formulari
$disciplines = Get_Disciplines();
$marcades_nova = disciplines_marcades('afegir_competicio', []);
$marcades_editar = [];
if ($editar) {
    $marcades_editar = disciplines_marcades('modificar_competicio', Get_CompetitionDisciplineIds((int) $editar['id_competicio']));
}
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Administració</title>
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

            <div class="page-title">
                <h2>Administració</h2>
                <p>Gestiona els usuaris i les competicions d'AthNet</p>
            </div>

            <!-- Accés ràpid a cada bloc -->
            <nav class="actions filters" aria-label="Seccions d'administració">
                <a href="#usuaris" class="button small primary">Usuaris</a>
                <a href="#competicions" class="button small">Competicions</a>
                <a href="#nova-competicio" class="button small">Afegir competició</a>
                <a href="#nou-club" class="button small">Afegir club</a>
            </nav>

            <?php if ($missatge): ?>
            <div class="notice success" role="status"><p><?= h($missatge) ?></p></div>
            <?php endif; ?>
            <?php mostrar_errors($error); ?>

            <!-- ===== USUARIS: cerca i canvi de rol ===== -->
            <article class="post" id="usuaris">
                <header>
                    <div class="title">
                        <h2>Usuaris</h2>
                        <?php if ($cerca === ''): ?>
                        <p>Cerca comptes i canvia'n el rol o el club que gestionen</p>
                        <?php else: ?>
                        <p><?= count($usuaris) ?> resultats per «<?= h($cerca) ?>»</p>
                        <?php endif; ?>
                    </div>
                    <div class="meta">
                        <span class="published"><?= (int) $resum['usuaris'] ?> usuaris</span>
                        <span class="author"><span class="name">Administradors <b><?= (int) $resum['administradors'] ?></b></span></span>
                    </div>
                </header>

                <form method="get" action="admin.php#usuaris" class="admin-search">
                    <label for="cerca" class="visually-hidden">Cerca usuaris</label>
                    <input type="text" id="cerca" name="cerca" placeholder="Cerca per nom, usuari o correu" maxlength="100" value="<?= h($cerca) ?>">
                    <button type="submit" class="button small">Cercar</button>
                    <?php if ($cerca !== ''): ?>
                    <a href="admin.php#usuaris" class="button small">Netejar</a>
                    <?php endif; ?>
                </form>

                <div class="table-wrap">
                    <table class="data admin-table">
                        <thead>
                            <tr>
                                <th>Atleta</th>
                                <th class="hide-md">Club</th>
                                <th class="hide-sm">Rol actual</th>
                                <th>Permisos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$usuaris): ?>
                            <tr><td colspan="4">Cap usuari coincideix amb la cerca.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($usuaris_pagina as $u):
                                $id_fila = (int) $u['id_usuari'];
                                $es_admin = $u['rol'] === 'admin';
                                $nom_complet = $u['nom'] . ' ' . $u['cognoms']; ?>
                            <tr>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true"><?= h(inicials($u['nom'], $u['cognoms'])) ?></span>
                                        <div>
                                            <a href="perfil_usuari.php?id=<?= $id_fila ?>"><?= h($nom_complet) ?></a>
                                            <span class="sub">@<?= h($u['username']) ?></span>
                                            <span class="sub"><?= h($u['email']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-md">
                                    <?= h($u['nom_club'] ?? '—') ?>
                                    <?php if ($u['club_que_gestiona']): ?><span class="sub">Gestor de club</span><?php endif; ?>
                                </td>
                                <td class="hide-sm">
                                    <span class="tag <?= $es_admin ? 'role-admin' : 'role-user' ?>"><?= $es_admin ? 'Admin' : 'Usuari' ?></span>
                                </td>
                                <td>
                                    <form method="post" action="admin.php" class="role-form permisos-form">
                                        <input type="hidden" name="accio" value="desar_permisos">
                                        <input type="hidden" name="id_usuari" value="<?= $id_fila ?>">

                                        <?php if ($id_fila === (int) $_SESSION['user']): ?>
                                        <span class="sub">Ets tu: el teu rol no es pot canviar</span>
                                        <?php else: ?>
                                        <select name="rol" aria-label="Rol de <?= h($nom_complet) ?>">
                                            <option value="usuari"<?= $es_admin ? '' : ' selected' ?>>Usuari</option>
                                            <option value="admin"<?= $es_admin ? ' selected' : '' ?>>Admin</option>
                                        </select>
                                        <?php endif; ?>

                                        <select name="club_gestionat" aria-label="Club que gestiona <?= h($nom_complet) ?>">
                                            <option value="0">No gestiona cap club</option>
                                            <?php foreach ($clubs as $club):
                                                $el_gestiona = (int) $club['id_admin'] === $id_fila; ?>
                                            <option value="<?= (int) $club['id_club'] ?>"<?= $el_gestiona ? ' selected' : '' ?>>
                                                <?= h($club['nom']) ?><?php if ($club['id_admin'] && !$el_gestiona): ?> (ara: <?= h($club['gestor_nom'] . ' ' . $club['gestor_cognoms']) ?>)<?php endif; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit" class="button small">Desar</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php mostrar_paginacio($pag_u, $total_u, $adreca . "&pag_c=" . $pag_c . "&pag_u=", "usuaris"); ?>
            </article>

            <!-- ===== COMPETICIONS: modificar i eliminar ===== -->
            <article class="post" id="competicions">
                <header>
                    <div class="title">
                        <h2>Competicions</h2>
                        <p>Modifica o elimina les proves del calendari</p>
                    </div>
                    <div class="meta">
                        <span class="published">Temporada 2026</span>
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
                                <th class="num">Accions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$competicions): ?>
                            <tr><td colspan="5">Encara no hi ha cap competició.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($competicions_pagina as $c):
                                $id = (int) $c['id_competicio'];
                                $actiu = $editar && (int) $editar['id_competicio'] === $id; ?>
                            <tr<?= $actiu ? ' class="editing"' : '' ?>>
                                <td class="date-cell"><?= h($c['data_fmt']) ?><span class="sub"><?= h($c['hora']) ?></span></td>
                                <td>
                                    <strong><?= h($c['nom']) ?></strong>
                                    <span class="sub"><?= h($c['ubicacio'] ?? '') ?></span>
                                    <span class="sub"><?= h($c['disciplines'] ?? 'Sense disciplines') ?></span>
                                </td>
                                <td class="hide-sm"><span class="tag"><?= h($c['tipus']) ?></span></td>
                                <td class="num hide-sm"><?= $c['distancia_km'] !== null ? number_format((float) $c['distancia_km'], 2, ',', '.') : '—' ?></td>
                                <td class="num">
                                    <div class="row-actions">
                                        <a href="admin.php?editar=<?= $id ?>&amp;pag_c=<?= $pag_c ?>#editar-competicio" class="button small<?= $actiu ? ' primary' : '' ?>"><?= $actiu ? 'Editant' : 'Editar' ?></a>
                                        <form method="post" action="admin.php"
                                            onsubmit="return confirm('Segur que vols eliminar aquesta competició?')">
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
                <?php mostrar_paginacio($pag_c, $total_c, $adreca . "&pag_u=" . $pag_u . "&pag_c=", "competicions"); ?>
            </article>

            <!-- ===== EDITAR COMPETICIÓ (apareix quan es clica "Editar") ===== -->
            <?php if ($editar): ?>
            <article class="post edit-panel" id="editar-competicio">
                <header>
                    <div class="title">
                        <h2>Modificar competició</h2>
                        <p><?= h($editar['nom']) ?></p>
                    </div>
                    <div class="meta">
                        <span class="published">ID #<?= (int) $editar['id_competicio'] ?></span>
                    </div>
                </header>

                <form method="post" action="admin.php?editar=<?= (int) $editar['id_competicio'] ?>">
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
                        <a href="admin.php#competicions" class="button">Cancel·lar</a>
                    </div>
                </form>
            </article>
            <?php endif; ?>

            <!-- ===== AFEGIR COMPETICIÓ ===== -->
            <article class="post" id="nova-competicio">
                <header>
                    <div class="title">
                        <h2>Afegir competició</h2>
                        <p>Publica una prova nova al calendari</p>
                    </div>
                </header>

                <form method="post" action="admin.php">
                    <input type="hidden" name="accio" value="afegir_competicio">
                    <div class="fields">
                        <div class="field full">
                            <label for="nou-nom">Nom de la prova</label>
                            <input type="text" id="nou-nom" name="nom" maxlength="150" placeholder="p. ex. Cursa de la Mercè" required>
                        </div>
                        <div class="field">
                            <label for="nou-data">Data i hora</label>
                            <input type="datetime-local" id="nou-data" name="data" required>
                        </div>
                        <div class="field">
                            <label for="nou-ubicacio">Ubicació</label>
                            <input type="text" id="nou-ubicacio" name="ubicacio" maxlength="150" placeholder="p. ex. Barcelona">
                        </div>
                        <div class="field">
                            <label for="nou-distancia">Distància (km)</label>
                            <input type="number" id="nou-distancia" name="distancia_km" min="0" step="0.01" placeholder="p. ex. 10">
                        </div>
                        <div class="field">
                            <label for="nou-tipus">Tipus</label>
                            <select id="nou-tipus" name="tipus" required>
                                <?php foreach ($tipus_valids as $val => $etiqueta): ?>
                                <option value="<?= h($val) ?>"<?= ($_POST['accio'] ?? '') === 'afegir_competicio' && ($_POST['tipus'] ?? '') === $val ? ' selected' : '' ?>><?= h($etiqueta) ?></option>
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

            <!-- ===== AFEGIR CLUB ===== -->
            <article class="post" id="nou-club">
                <header>
                    <div class="title">
                        <h2>Afegir club</h2>
                        <p>Dona d'alta un club nou</p>
                    </div>
                </header>

                <form method="post" action="admin.php">
                    <input type="hidden" name="accio" value="afegir_club">
                    <div class="fields">
                        <div class="field">
                            <label for="nom-club">Nom del club</label>
                            <input type="text" id="nom-club" name="nom_club" maxlength="100" placeholder="p. ex. Club Atlètic Reus" value="<?= h($_POST['nom_club'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label for="ciutat-club">Ciutat</label>
                            <input type="text" id="ciutat-club" name="ciutat_club" maxlength="100" placeholder="p. ex. Reus" value="<?= h($_POST['ciutat_club'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button primary">Crear club</button>
                    </div>
                </form>
            </article>
        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Panell d'admin</h2>
                    <p>Rols, competicions i calendari en un sol lloc</p>
                </header>
                <span class="tag role-admin">Administrador</span>
            </section>

            <section>
                <h2>Resum</h2>
                <dl class="datalist">
                    <div>
                        <dt>Usuaris</dt>
                        <dd><?= (int) $resum['usuaris'] ?></dd>
                    </div>
                    <div>
                        <dt>Administradors</dt>
                        <dd><?= (int) $resum['administradors'] ?></dd>
                    </div>
                    <div>
                        <dt>Clubs</dt>
                        <dd><?= (int) $resum['clubs'] ?></dd>
                    </div>
                    <div>
                        <dt>Competicions</dt>
                        <dd><?= count($competicions) ?></dd>
                    </div>
                    <div>
                        <dt>Inscripcions</dt>
                        <dd><?= (int) $resum['inscripcions'] ?></dd>
                    </div>
                </dl>
            </section>

            <section class="blurb">
                <h2>Abans d'eliminar</h2>
                <p>Només es pot eliminar una competició si no té cap inscripció. Aquesta acció no es pot desfer.</p>
                <div class="actions stacked">
                    <a href="calendari.php" class="button fit">Veure el calendari</a>
                </div>
            </section>

            <section id="footer">
                <ul class="links">
                    <li><a href="index.php">Inici</a></li>
                    <li><a href="xarxa.php">Xarxa</a></li>
                    <li><a href="mailto:miquelmb11@gmail.com">Contacte</a></li>
                </ul>
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
