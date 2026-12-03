<?php
require_once __DIR__ . '/bootstrap.php';

use AthNet\Shared\Domain\DomainError;

$id_usuari = $auth->requireLogin();
$username = $app->usuariQuery()->perfil($id_usuari)['username'];

// Només es poden triar competicions on l'usuari està inscrit, ja disputades i sense activitat
$competicions = $app->competicioQuery()->pendentsDeResultat($id_usuari);
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $app->registrarActivitat()(
            $id_usuari,
            (int) ($_POST['id_competicio'] ?? 0),
            $_POST['titol'] ?? null,
            (int) ($_POST['hores'] ?? 0),
            (int) ($_POST['minuts'] ?? 0),
            (int) ($_POST['segons'] ?? 0),
            $_POST['distancia'] ?? '',
        );
        redirect('profile.php');
    } catch (DomainError $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Afegir activitat</title>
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

        <!-- FORMULARI -->
        <main id="main" class="narrow">
            <article class="post">
                <header>
                    <div class="title">
                        <h2>Afegir activitat</h2>
                        <p>Registra el teu resultat en una competició</p>
                    </div>
                </header>

                <?php if ($error): ?>
                    <p class="hint" style="color:#c0392b"><?= h($error) ?></p>
                <?php endif ?>

                <?php if (empty($competicions)): ?>
                    <p class="no-activities">No tens cap competició pendent de registrar.
                        Inscriu-te a una prova des del <a href="calendari.php">calendari</a> i, quan s'hagi disputat,
                        podràs afegir-hi la teva activitat.</p>
                    <div class="actions">
                        <a href="calendari.php" class="button primary">Anar al calendari</a>
                        <a href="profile.php" class="button">Tornar</a>
                    </div>
                <?php else: ?>
                <form method="post" action="afegir_activitat.php">
                    <div class="field">
                        <label for="id_competicio">Competició</label>
                        <select id="id_competicio" name="id_competicio" required>
                            <?php foreach ($competicions as $c): ?>
                                <option value="<?= (int) $c['id_competicio'] ?>"<?= (int) ($_POST['id_competicio'] ?? 0) === (int) $c['id_competicio'] ? ' selected' : '' ?>>
                                    <?= h($c['data_fmt'] . ' · ' . $c['nom'] . ' (' . $c['tipus'] . ($c['distancia_km'] !== null ? ', ' . format_km($c['distancia_km']) . ' km' : '') . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="hint">El tipus i la data de l'activitat són els de la competició.</p>
                    </div>
                    <div class="field">
                        <label for="titol">Nom de l'activitat</label>
                        <input type="text" id="titol" name="titol" maxlength="25" placeholder="Ex: Morning Ruta" value="<?= h($_POST['titol'] ?? '') ?>">
                    </div>
                    <div class="fields">
                        <div class="field full">
                            <label for="distancia">Distància (km)</label>
                            <input type="text" id="distancia" name="distancia" inputmode="decimal" placeholder="p. ex. 10.5" value="<?= h($_POST['distancia'] ?? '') ?>" required>
                        </div>
                        <div class="field full">
                            <label for="hores">Temps</label>
                            <div class="fields triple">
                                <input type="number" id="hores" name="hores" min="0" placeholder="h" aria-label="Hores" value="<?= h($_POST['hores'] ?? '') ?>" required>
                                <input type="number" name="minuts" min="0" max="59" placeholder="min" aria-label="Minuts" value="<?= h($_POST['minuts'] ?? '') ?>" required>
                                <input type="number" name="segons" min="0" max="59" placeholder="s" aria-label="Segons" value="<?= h($_POST['segons'] ?? '') ?>" required>
                            </div>
                            <p class="hint">Hores, minuts i segons. Posa 0 si no n'hi ha.</p>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button primary">Desar</button>
                        <a href="profile.php" class="button">Cancel·lar</a>
                    </div>
                </form>
                <?php endif ?>
            </article>
        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>Nova marca</h2>
                    <p>Cada quilòmetre compta per al teu resum i per a la xarxa</p>
                </header>
            </section>

            <section id="footer">
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
