<?php
include_once("includes/header.php");
include_once("config/config.php");

$user = get_UserInfo();
if (!$user || !Is_Admin()) {
    header("Location: index.php");
    exit;
}

// validar_competicio() i Get_TipusCompeticio() són a config/competicions/competicio.php
$tipus_valids = Get_TipusCompeticio();
$missatge = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accio = $_POST['accio'] ?? '';
    if ($accio === 'afegir_competicio' || $accio === 'modificar_competicio') {
        $dades = validar_competicio($tipus_valids);
        // Disciplines marcades, validades segons el tipus de prova ($dades[4])
        $ids_disciplines = is_string($dades) ? [] : validar_disciplines_competicio($dades[4]);
        if (is_string($dades)) {
            $error = $dades;
        } elseif (is_string($ids_disciplines)) {
            $error = $ids_disciplines;
        } elseif ($accio === 'afegir_competicio') {
            $id_nova = New_Competition(...$dades);
            if ($id_nova && Set_CompetitionDisciplines($id_nova, $ids_disciplines)) {
                header("Location: admin.php?ok=afegida#competicions");
                exit;
            }
            $error = "No s'ha pogut afegir la competició.";
        } else {
            $id = (int) ($_POST['id_competicio'] ?? 0);
            if ($id > 0 && Update_Competition($id, ...$dades) && Set_CompetitionDisciplines($id, $ids_disciplines)) {
                header("Location: admin.php?ok=modificada#competicions");
                exit;
            }
            $error = "No s'ha pogut modificar la competició.";
        }
    }
}

if (($_GET['ok'] ?? '') === 'afegida') $missatge = "La competició s'ha afegit correctament.";
if (($_GET['ok'] ?? '') === 'modificada') $missatge = "La competició s'ha modificat correctament.";

$competicions = Get_AllCompetitions();
$editar = null;
if (isset($_GET['editar'])) {
    foreach ($competicions as $c) {
        if ((int) $c['id_competicio'] === (int) $_GET['editar']) { $editar = $c; break; }
    }
}

// Disciplines marcades a cada formulari (si hi ha hagut error es mantenen les que s'havien marcat)
$disciplines = Get_Disciplines();
$accio_post = $_POST['accio'] ?? '';
$disciplines_post = array_map('intval', (array) ($_POST['disciplines'] ?? []));
$sel_nova = $accio_post === 'afegir_competicio' ? $disciplines_post : [];
$sel_editar = [];
if ($editar) {
    $sel_editar = $accio_post === 'modificar_competicio' ? $disciplines_post : Get_CompetitionDisciplineIds((int) $editar['id_competicio']);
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
    <header id="header">
        <h1><a href="index.php"><img src="images/logo.jfif" alt="AthNet"></a></h1>
        <nav class="links" aria-label="Navegació principal">
            <ul>
                <li><a href="index.php">Inici</a></li>
                <li><a href="xarxa.php">Xarxa</a></li>
                <li><a href="calendari.php">Calendari</a></li>
                <li><a href="resultats.php">Resultats</a></li>
                <li><a href="classificacio.php">Classificació</a></li>
                <li><a href="admin.php" class="active">Admin</a></li>
                <?php if (Is_ClubAdmin()): ?><li><a href="admin_club.php">Club</a></li><?php endif; ?>
            </ul>
        </nav>
        <nav class="main" aria-label="Compte">
            <ul>
                <li><a href="profile.php">Perfil</a></li>
            </ul>
        </nav>
    </header>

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
            </nav>

            <?php if ($missatge): ?>
            <div class="notice success" role="status"><p><?= h($missatge) ?></p></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="notice error" role="alert"><p><?= h($error) ?></p></div>
            <?php endif; ?>

            <!-- ===== USUARIS: canvi de rol ===== -->
            <article class="post" id="usuaris">
                <header>
                    <div class="title">
                        <h2>Usuaris</h2>
                        <p>Canvia el rol de cada compte</p>
                    </div>
                    <div class="meta">
                        <span class="published">128 usuaris</span>
                        <span class="author"><span class="name">Administradors <b>3</b></span></span>
                    </div>
                </header>

                <form method="get" action="admin.php#usuaris" class="admin-search">
                    <label for="cerca" class="visually-hidden">Cerca usuaris</label>
                    <input type="text" id="cerca" name="cerca" placeholder="Cerca per nom, usuari o correu">
                    <button type="submit" class="button small">Cercar</button>
                </form>

                <div class="table-wrap">
                    <table class="data admin-table">
                        <thead>
                            <tr>
                                <th>Atleta</th>
                                <th class="hide-sm">Correu</th>
                                <th class="hide-md">Club</th>
                                <th class="hide-sm">Rol actual</th>
                                <th>Nou rol</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">MG</span>
                                        <div>
                                            <a href="perfil_usuari.php">Marc García</a>
                                            <span class="sub">@marc.garcia</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-sm">marc@athnet.cat</td>
                                <td class="hide-md">Club Atletisme Tarragona</td>
                                <td class="hide-sm"><span class="tag role-admin">Admin</span></td>
                                <td>
                                    <form method="post" action="admin.php#usuaris" class="role-form">
                                        <input type="hidden" name="accio" value="canviar_rol">
                                        <input type="hidden" name="id_usuari" value="1">
                                        <select name="rol" aria-label="Nou rol de Marc García">
                                            <option value="usuari">Usuari</option>
                                            <option value="admin" selected>Admin</option>
                                        </select>
                                        <button type="submit" class="button small">Desar</button>
                                    </form>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">AS</span>
                                        <div>
                                            <a href="perfil_usuari.php">Anna Serra</a>
                                            <span class="sub">@anna.serra</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-sm">anna@athnet.cat</td>
                                <td class="hide-md">CA Girona</td>
                                <td class="hide-sm"><span class="tag role-admin">Admin</span></td>
                                <td>
                                    <form method="post" action="admin.php#usuaris" class="role-form">
                                        <input type="hidden" name="accio" value="canviar_rol">
                                        <input type="hidden" name="id_usuari" value="2">
                                        <select name="rol" aria-label="Nou rol d'Anna Serra">
                                            <option value="usuari">Usuari</option>
                                            <option value="admin" selected>Admin</option>
                                        </select>
                                        <button type="submit" class="button small">Desar</button>
                                    </form>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">JR</span>
                                        <div>
                                            <a href="perfil_usuari.php">Joan Roca</a>
                                            <span class="sub">@joan.roca</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-sm">joan@athnet.cat</td>
                                <td class="hide-md">Run Club Reus</td>
                                <td class="hide-sm"><span class="tag role-user">Usuari</span></td>
                                <td>
                                    <form method="post" action="admin.php#usuaris" class="role-form">
                                        <input type="hidden" name="accio" value="canviar_rol">
                                        <input type="hidden" name="id_usuari" value="3">
                                        <select name="rol" aria-label="Nou rol de Joan Roca">
                                            <option value="usuari" selected>Usuari</option>
                                            <option value="admin">Admin</option>
                                        </select>
                                        <button type="submit" class="button small">Desar</button>
                                    </form>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">LP</span>
                                        <div>
                                            <a href="perfil_usuari.php">Laia Puig</a>
                                            <span class="sub">@laia.puig</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="hide-sm">laia@athnet.cat</td>
                                <td class="hide-md">—</td>
                                <td class="hide-sm"><span class="tag role-user">Usuari</span></td>
                                <td>
                                    <form method="post" action="admin.php#usuaris" class="role-form">
                                        <input type="hidden" name="accio" value="canviar_rol">
                                        <input type="hidden" name="id_usuari" value="4">
                                        <select name="rol" aria-label="Nou rol de Laia Puig">
                                            <option value="usuari" selected>Usuari</option>
                                            <option value="admin">Admin</option>
                                        </select>
                                        <button type="submit" class="button small">Desar</button>
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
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
                            <?php foreach ($competicions as $c):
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
                                        <a href="admin.php?editar=<?= $id ?>#editar-competicio" class="button small<?= $actiu ? ' primary' : '' ?>"><?= $actiu ? 'Editant' : 'Editar' ?></a>
                                        <form method="post" action="admin.php#competicions">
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
                    <div class="meta">
                        <span class="published">ID #<?= (int) $editar['id_competicio'] ?></span>
                    </div>
                </header>

                <form method="post" action="admin.php?editar=<?= (int) $editar['id_competicio'] ?>#editar-competicio">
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
                        <?php $seleccionades = $sel_editar; $prefix = 'edit'; include("includes/camps_disciplines_competicio.php"); ?>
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

                <form method="post" action="admin.php#nova-competicio">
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
                        <?php $seleccionades = $sel_nova; $prefix = 'nou'; include("includes/camps_disciplines_competicio.php"); ?>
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
                        <dd>128</dd>
                    </div>
                    <div>
                        <dt>Administradors</dt>
                        <dd>3</dd>
                    </div>
                    <div>
                        <dt>Competicions</dt>
                        <dd><?= count($competicions) ?></dd>
                    </div>
                    <div>
                        <dt>Inscripcions</dt>
                        <dd>412</dd>
                    </div>
                </dl>
            </section>

            <section class="blurb">
                <h2>Abans d'eliminar</h2>
                <p>Eliminar una competició també esborra totes les seves inscripcions. Aquesta acció no es pot desfer.</p>
                <div class="actions stacked">
                    <a href="calendari.php" class="button fit">Veure el calendari</a>
                </div>
            </section>

            <section id="footer">
                <ul class="links">
                    <li><a href="index.php">Inici</a></li>
                    <li><a href="xarxa.php">Xarxa</a></li>
                    <li><a href="contacte.php">Contacte</a></li>
                </ul>
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
