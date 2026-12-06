<?php include_once("config/config.php"); ?>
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
                <li><a href="profile.php">Perfil</a></li>
            </ul>
        </nav>
    </header>

    <div id="wrapper">

        <!-- CONTINGUT PRINCIPAL -->
        <main id="main">

            <div class="page-title">
                <h2>Resultats</h2>
                <p>Els temps de les últimes proves disputades</p>
            </div>

            <!-- Un article per prova acabada -->
            <article class="post">
                <header>
                    <div class="title">
                        <h2>10K de Sabadell</h2>
                        <p>Sabadell · Ruta · 10 km</p>
                    </div>
                    <div class="meta">
                        <span class="published">08/11/2026</span>
                        <span class="author"><span class="name">Participants <b>412</b></span></span>
                    </div>
                </header>

                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th class="pos">Pos.</th>
                                <th>Atleta</th>
                                <th class="hide-sm">Club</th>
                                <th class="num">Ritme</th>
                                <th class="num">Temps</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="pos">1</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">MG</span>
                                        <a href="perfil_usuari.php">Marc García</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Club Atletisme Tarragona</td>
                                <td class="num">3:12 /km</td>
                                <td class="num">32:04</td>
                            </tr>
                            <tr>
                                <td class="pos">2</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">JR</span>
                                        <a href="perfil_usuari.php">Joan Roca</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Club Atletisme Tarragona</td>
                                <td class="num">3:15 /km</td>
                                <td class="num">32:31</td>
                            </tr>
                            <tr>
                                <td class="pos">3</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">LP</span>
                                        <a href="perfil_usuari.php">Laura Pérez</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Sense club</td>
                                <td class="num">3:21 /km</td>
                                <td class="num">33:27</td>
                            </tr>
                            <tr>
                                <td class="pos">4</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">AS</span>
                                        <a href="perfil_usuari.php">Anna Serra</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Barcelona Runners</td>
                                <td class="num">3:26 /km</td>
                                <td class="num">34:18</td>
                            </tr>
                            <tr>
                                <td class="pos">5</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">PV</span>
                                        <a href="perfil_usuari.php">Pau Vidal</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Barcelona Runners</td>
                                <td class="num">3:30 /km</td>
                                <td class="num">35:02</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer>
                    <div class="actions">
                        <a href="#" class="button">Veure tots els resultats</a>
                    </div>
                </footer>
            </article>

            <article class="post">
                <header>
                    <div class="title">
                        <h2>Cros de Mataró</h2>
                        <p>Mataró · Cros · 8 km</p>
                    </div>
                    <div class="meta">
                        <span class="published">25/10/2026</span>
                        <span class="author"><span class="name">Participants <b>186</b></span></span>
                    </div>
                </header>

                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th class="pos">Pos.</th>
                                <th>Atleta</th>
                                <th class="hide-sm">Club</th>
                                <th class="num">Ritme</th>
                                <th class="num">Temps</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="pos">1</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">JR</span>
                                        <a href="perfil_usuari.php">Joan Roca</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Club Atletisme Tarragona</td>
                                <td class="num">3:24 /km</td>
                                <td class="num">27:12</td>
                            </tr>
                            <tr>
                                <td class="pos">2</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">AS</span>
                                        <a href="perfil_usuari.php">Anna Serra</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Barcelona Runners</td>
                                <td class="num">3:29 /km</td>
                                <td class="num">27:55</td>
                            </tr>
                            <tr>
                                <td class="pos">3</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">MG</span>
                                        <a href="perfil_usuari.php">Marc García</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Club Atletisme Tarragona</td>
                                <td class="num">3:31 /km</td>
                                <td class="num">28:09</td>
                            </tr>
                            <tr>
                                <td class="pos">4</td>
                                <td>
                                    <div class="athlete">
                                        <span class="avatar" aria-hidden="true">CF</span>
                                        <a href="perfil_usuari.php">Clara Font</a>
                                    </div>
                                </td>
                                <td class="hide-sm">Sense club</td>
                                <td class="num">3:38 /km</td>
                                <td class="num">29:06</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer>
                    <div class="actions">
                        <a href="#" class="button">Veure tots els resultats</a>
                    </div>
                </footer>
            </article>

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
                <form action="#" method="get">
                    <div class="field">
                        <label for="prova">Prova</label>
                        <select id="prova" name="prova">
                            <option>Totes les proves</option>
                            <option>10K de Sabadell</option>
                            <option>Cros de Mataró</option>
                        </select>
                    </div>
                    <div class="actions" style="margin-top: 1.25rem;">
                        <button type="submit" class="fit button">Filtrar</button>
                    </div>
                </form>
            </section>

            <section>
                <h2>Els teus últims resultats</h2>
                <ul class="posts">
                    <li>
                        <span class="avatar" aria-hidden="true">12è</span>
                        <p><strong>10K de Sabadell</strong>
                            <span class="detail">38:42 · 3:52 /km</span>
                            <span class="when">08/11/2026</span>
                        </p>
                    </li>
                    <li>
                        <span class="avatar" aria-hidden="true">9è</span>
                        <p><strong>Cros de Mataró</strong>
                            <span class="detail">31:20 · 3:55 /km</span>
                            <span class="when">25/10/2026</span>
                        </p>
                    </li>
                </ul>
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
