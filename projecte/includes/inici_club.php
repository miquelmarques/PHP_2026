<?php
// INICI DEL GESTOR D'UN CLUB: només el veu qui gestiona un club.
// Necessita $id_usuari (definit a index.php).
$club_dades = Get_ClubFromAdmin($id_usuari);
$club_id = (int) $club_dades['id_club'];
$club_membres = Get_ClubMembers($club_id);
$club_competicions = Get_CompetitionsFromClub($club_id);   // ordenades per data
$club_activitats = Get_ClubRecentActivities($club_id, 5);

// Només les properes proves del club, i el total d'inscrits a totes
$club_properes = [];
$club_inscrits = 0;
foreach ($club_competicions as $p) {
    $club_inscrits += (int) $p['inscrits'];
    if (strtotime($p['data']) >= time() && count($club_properes) < 5) {
        $club_properes[] = $p;
    }
}
?>
<article class="post">
    <header>
        <div class="title">
            <h2><?= h($club_dades['nom']) ?></h2>
            <p>El teu club</p>
        </div>
    </header>

    <ul class="lanes" aria-label="Xifres del club">
        <li><b><?= count($club_membres) ?></b> Membres</li>
        <li><b><?= count($club_competicions) ?></b> Competicions</li>
        <li><b><?= $club_inscrits ?></b> Inscripcions</li>
    </ul>

    <footer>
        <div class="actions">
            <a href="admin_club.php#nova-competicio" class="button primary">Afegir competició</a>
            <a href="admin_club.php#membres" class="button">Gestionar membres</a>
        </div>
    </footer>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Properes proves del club</h2>
            <p>Quanta gent s'hi ha inscrit</p>
        </div>
    </header>

    <div class="activity-list">
        <?php if (count($club_properes) === 0): ?>
        <p>El club no té cap prova programada.</p>
        <?php endif; ?>
        <?php foreach ($club_properes as $p): ?>
        <div class="activity">
            <div class="body">
                <strong><?= h($p['nom']) ?></strong>
                <span><?= h($p['data_fmt']) ?> <?= h($p['hora']) ?> · <?= h($p['ubicacio'] ?? '') ?></span>
            </div>
            <span class="distance"><?= (int) $p['inscrits'] ?> inscrits</span>
        </div>
        <?php endforeach; ?>
    </div>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Activitat dels membres</h2>
            <p>Els últims resultats del club</p>
        </div>
    </header>

    <div class="activity-list">
        <?php if (count($club_activitats) === 0): ?>
        <p>Cap membre ha registrat activitats encara.</p>
        <?php endif; ?>
        <?php foreach ($club_activitats as $r): ?>
        <div class="activity">
            <div class="body">
                <strong><a href="perfil_usuari.php?id=<?= (int) $r['id_usuari'] ?>"><?= h($r['nom'] . ' ' . $r['cognoms']) ?></a></strong>
                <span><?= h($r['titol']) ?> · <?= h($r['disciplina']) ?> · <?= date('d/m/Y', strtotime($r['data'])) ?></span>
            </div>
            <span class="distance"><?= h(Format_Resultat($r)) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</article>
