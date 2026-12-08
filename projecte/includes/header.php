<?php
/*
 * CAPÇALERA DINÀMICA — s'inclou just després de <body> a totes les pàgines.
 *
 *   - Sense sessió iniciada: mostra el nom de l'aplicació i els botons d'entrar i registrar-se.
 *   - Amb sessió iniciada:   mostra el nom, el correu i el rol de l'usuari, i el botó de sortir.
 *
 * La pàgina que l'inclou ja ha d'haver fet session_start().
 * Les variables comencen per $header_ perquè no es barregin amb les de la pàgina.
 */

// 1. Dades de l'usuari: es llegeixen de la BD i es guarden a la sessió.
//    A la pàgina d'error no hi ha connexió ($conn) i es fan servir les que ja hi ha a la sessió.
if (isset($_SESSION['user']) && isset($conn)) {
    $header_dades = get_UserInfo($_SESSION['user']);
    if ($header_dades) {
        $header_es_admin = Is_Admin();
        $header_es_admin_club = Is_ClubAdmin();

        if ($header_es_admin && $header_es_admin_club) {
            $header_rol = 'Administrador i gestor de club';
        } elseif ($header_es_admin) {
            $header_rol = 'Administrador';
        } elseif ($header_es_admin_club) {
            $header_rol = 'Gestor de club';
        } else {
            $header_rol = 'Atleta';
        }

        $_SESSION['nom'] = $header_dades['nom'] . ' ' . $header_dades['cognoms'];
        $_SESSION['email'] = $header_dades['email'];
        $_SESSION['rol'] = $header_rol;
        $_SESSION['es_admin'] = $header_es_admin;
        $_SESSION['es_admin_club'] = $header_es_admin_club;
    }
}
$header_connectat = isset($_SESSION['user']) && isset($_SESSION['nom']);

// 2. Quin enllaç del menú es marca com a actiu (segons el fitxer que s'està veient)
$header_pagina = basename($_SERVER['SCRIPT_NAME']);
if ($header_pagina === 'perfil_usuari.php') $header_pagina = 'xarxa.php';
if ($header_pagina === 'inscripcio.php')    $header_pagina = 'calendari.php';

// 3. Enllaços del menú. Els d'administració només surten a qui hi té accés.
$header_menu = [
    'index.php'         => 'Inici',
    'xarxa.php'         => 'Xarxa',
    'calendari.php'     => 'Calendari',
    'resultats.php'     => 'Resultats',
    'classificacio.php' => 'Classificació',
];
if ($header_connectat && $_SESSION['es_admin']) {
    $header_menu['admin.php'] = 'Admin';
}
if ($header_connectat && $_SESSION['es_admin_club']) {
    $header_menu['admin_club.php'] = 'Club';
}
?>
<header id="header">
    <h1><a href="index.php"><img src="images/logo.jfif" alt="AthNet"></a></h1>

    <nav class="links" aria-label="Navegació principal">
        <ul>
            <?php foreach ($header_menu as $header_fitxer => $header_text): ?>
            <li><a href="<?= $header_fitxer ?>"<?= $header_fitxer === $header_pagina ? ' class="active"' : '' ?>><?= $header_text ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <nav class="main" aria-label="Compte">
        <ul>
            <?php if ($header_connectat): ?>
            <li>
                <a href="profile.php" class="compte">
                    <span class="compte-nom"><?= htmlspecialchars($_SESSION['nom']) ?> · </span><?= $_SESSION['rol'] ?></span>
                </a>
            </li>
            <li><a href="logout.php">Sortir</a></li>
            <?php else: ?>
            <li><a href="login.php">Entrar</a></li>
            <li><a href="registre.php">Registre</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>
