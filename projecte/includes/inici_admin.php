<?php
// INICI DE L'ADMINISTRADOR: només el veu qui té el rol d'administrador.
$admin_resum = Get_AdminSummary();
$admin_nous = Get_LatestUsers(5);
$admin_properes = Get_UpcomingCompetitions(5);
?>
<article class="post">
    <header>
        <div class="title">
            <h2>Administració</h2>
            <p>L'estat d'AthNet</p>
        </div>
    </header>

    <ul class="lanes" aria-label="Xifres de l'aplicació">
        <li><b><?= (int) $admin_resum['usuaris'] ?></b> Usuaris</li>
        <li><b><?= (int) $admin_resum['clubs'] ?></b> Clubs</li>
        <li><b><?= (int) $admin_resum['competicions'] ?></b> Competicions</li>
        <li><b><?= (int) $admin_resum['inscripcions'] ?></b> Inscripcions</li>
    </ul>

    <footer>
        <div class="actions">
            <a href="admin.php" class="button primary">Panell d'admin</a>
            <a href="admin.php#nova-competicio" class="button">Afegir competició</a>
            <a href="admin.php#nou-club" class="button">Afegir club</a>
        </div>
    </footer>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Últims usuaris registrats</h2>
            <p>Comptes nous</p>
        </div>
    </header>

    <div class="activity-list">
        <?php foreach ($admin_nous as $u): ?>
        <div class="activity">
            <div class="body">
                <strong><a href="perfil_usuari.php?id=<?= (int) $u['id_usuari'] ?>"><?= h($u['nom'] . ' ' . $u['cognoms']) ?></a></strong>
                <span>@<?= h($u['username']) ?> · <?= h($u['nom_club'] ?? 'Sense club') ?> · alta el <?= date('d/m/Y', strtotime($u['data_registre'])) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Properes proves del calendari</h2>
            <p>Totes les competicions</p>
        </div>
    </header>

    <div class="activity-list">
        <?php if (count($admin_properes) === 0): ?>
        <p>No hi ha cap prova programada.</p>
        <?php endif; ?>
        <?php foreach ($admin_properes as $p): ?>
        <div class="activity">
            <div class="body">
                <strong><?= h($p['nom']) ?></strong>
                <span><?= date('d/m/Y H:i', strtotime($p['data'])) ?> · <?= h($p['ubicacio'] ?? '') ?></span>
            </div>
            <a href="admin.php?editar=<?= (int) $p['id_competicio'] ?>#editar-competicio" class="button small">Editar</a>
        </div>
        <?php endforeach; ?>
    </div>
</article>
