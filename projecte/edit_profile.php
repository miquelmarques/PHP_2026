<?php
// EDITAR EL PROPI PERFIL: dades personals i contrasenya
include_once("includes/control_acces.php");
include_once("config/config.php");

$id_usuari = (int) $_SESSION['user'];

// Dos formularis: cadascun envia el seu camp "accio"
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accio = $_POST['accio'] ?? '';
    if ($accio === 'dades') {
        $errors = update_profile_athnet($id_usuari);
        if (count($errors) === 0) {
            header("Location: edit_profile.php?ok=dades");
            exit;
        }
    }
    if ($accio === 'contrasenya') {
        $errors = change_password_athnet($id_usuari);
        if (count($errors) === 0) {
            header("Location: edit_profile.php?ok=contrasenya");
            exit;
        }
    }
}

$missatge = null;
if (($_GET['ok'] ?? '') === 'dades')       $missatge = "Les teves dades s'han desat.";
if (($_GET['ok'] ?? '') === 'contrasenya') $missatge = "La contrasenya s'ha canviat.";

$user = get_UserInfo($id_usuari);
$gestiona = Get_ClubFromAdmin($id_usuari);
$clubs = Get_ClubsWithAdmin();

// Valors del formulari: si hi ha hagut error es mantenen els que s'havien escrit
$enviat = ($_POST['accio'] ?? '') === 'dades';
$v_nom = $enviat ? ($_POST['nom'] ?? '') : $user['nom'];
$v_cognoms = $enviat ? ($_POST['cognoms'] ?? '') : $user['cognoms'];
$v_username = $enviat ? ($_POST['username'] ?? '') : $user['username'];
$v_email = $enviat ? ($_POST['email'] ?? '') : $user['email'];
$v_data = $enviat ? ($_POST['data_naixement'] ?? '') : $user['data_naixement'];
$v_club = $enviat ? (int) ($_POST['id_club'] ?? 0) : (int) $user['id_club'];
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Editar perfil</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;600;700;800;900&family=Source+Sans+3:wght@400;600&display=swap">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <!-- CAPÇALERA -->
    <?php include("includes/header.php"); ?>

    <div id="wrapper">

        <main id="main" class="narrow">

            <?php if ($missatge): ?>
            <div class="notice success" role="status"><p><?= h($missatge) ?></p></div>
            <?php endif; ?>
            <?php mostrar_errors($errors); ?>

            <!-- ===== DADES PERSONALS ===== -->
            <article class="post">
                <header>
                    <div class="title">
                        <h2>Editar perfil</h2>
                        <p>Les teves dades personals</p>
                    </div>
                </header>

                <form method="post" action="edit_profile.php">
                    <input type="hidden" name="accio" value="dades">
                    <div class="fields">
                        <div class="field">
                            <label for="nom">Nom</label>
                            <input type="text" id="nom" name="nom" maxlength="50" value="<?= h($v_nom) ?>" required>
                        </div>
                        <div class="field">
                            <label for="cognoms">Cognoms</label>
                            <input type="text" id="cognoms" name="cognoms" maxlength="100" value="<?= h($v_cognoms) ?>" required>
                        </div>
                        <div class="field full">
                            <label for="username">Nom d'usuari</label>
                            <input type="text" id="username" name="username" maxlength="50" value="<?= h($v_username) ?>" required>
                        </div>
                        <div class="field full">
                            <label for="email">Correu electrònic</label>
                            <input type="email" id="email" name="email" maxlength="150" value="<?= h($v_email) ?>" required>
                        </div>
                        <div class="field">
                            <label for="data_naixement">Data de naixement</label>
                            <input type="date" id="data_naixement" name="data_naixement" max="<?= date('Y-m-d') ?>" value="<?= h($v_data) ?>" required>
                        </div>
                        <div class="field">
                            <label for="id_club">Club</label>
                            <?php if ($gestiona): ?>
                            <select id="id_club" disabled>
                                <option><?= h($gestiona['nom']) ?></option>
                            </select>
                            <p class="hint">Gestiones aquest club i no el pots canviar.</p>
                            <?php else: ?>
                            <select id="id_club" name="id_club">
                                <option value="0">Sense club</option>
                                <?php foreach ($clubs as $club): ?>
                                <option value="<?= (int) $club['id_club'] ?>"<?= (int) $club['id_club'] === $v_club ? ' selected' : '' ?>><?= h($club['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button primary">Desar canvis</button>
                        <a href="profile.php" class="button">Tornar al perfil</a>
                    </div>
                </form>
            </article>

            <!-- ===== CONTRASENYA ===== -->
            <article class="post">
                <header>
                    <div class="title">
                        <h2>Canviar la contrasenya</h2>
                        <p>Només si la vols canviar</p>
                    </div>
                </header>

                <form method="post" action="edit_profile.php">
                    <input type="hidden" name="accio" value="contrasenya">
                    <div class="fields">
                        <div class="field full">
                            <label for="password_actual">Contrasenya actual</label>
                            <input type="password" id="password_actual" name="password_actual" required>
                        </div>
                        <div class="field">
                            <label for="password">Contrasenya nova</label>
                            <input type="password" id="password" name="password" minlength="8" placeholder="Mínim 8 caràcters" required>
                        </div>
                        <div class="field">
                            <label for="password_confirm">Repetir contrasenya nova</label>
                            <input type="password" id="password_confirm" name="password_confirm" required>
                        </div>
                    </div>

                    <div class="actions">
                        <button type="submit" class="button primary">Canviar contrasenya</button>
                    </div>
                </form>
            </article>

        </main>

        <!-- BARRA LATERAL -->
        <section id="sidebar">

            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>El teu compte</h2>
                    <p>Mantén les teves dades al dia</p>
                </header>
            </section>

            <section id="footer">
                <ul class="links">
                    <li><a href="index.php">Inici</a></li>
                    <li><a href="mailto:miquelmb11@gmail.com">Contacte</a></li>
                    <li><a href="termes.html">Termes i privacitat</a></li>
                </ul>
                <p class="copyright">&copy; 2026 AthNet. Tots els drets reservats.<br>
                    Disseny: <a href="https://html5up.net">HTML5 UP</a></p>
            </section>

        </section>

    </div>

</body>

</html>
