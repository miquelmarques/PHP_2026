<?php
// INICI DE L'ATLETA: el veu qualsevol usuari que ha iniciat sessió.
// Necessita $id_usuari (definit a index.php).
// Les variables comencen per $atleta_ perquè no es barregin amb les de la pàgina.
$atleta_km = get_SumaryActivitiesKm($id_usuari);
$atleta_total = get_SumaryActivities($id_usuari);
$atleta_pb = get_PBActivitat($id_usuari);
$atleta_marca = $atleta_pb ? $atleta_pb['disciplina'] . ': ' . Format_Temps($atleta_pb['durada']) : 'Sense marca';
$atleta_pendents = Get_CompetitionsForActivity($id_usuari);          // disputades sense resultat
$atleta_properes = Get_UpcomingCompetitionsFromUser($id_usuari, 3);  // inscripcions futures
$atleta_resultats = Get_UserResults($id_usuari, 3);
?>
<article class="post">
    <header>
        <div class="title">
            <h2>El teu resum</h2>
            <p>Les teves xifres com a atleta</p>
        </div>
    </header>

    <ul class="lanes" aria-label="Les teves xifres">
        <li><b><?= Format_Km($atleta_km) ?></b> Quilòmetres</li>
        <li><b><?= (int) $atleta_total ?></b> Activitats</li>
        <li><b><?= h($atleta_marca) ?></b> Marca personal</li>
    </ul>

    <footer>
        <div class="actions">
            <a href="afegir_activitat.php" class="button primary">Afegir activitat</a>
            <a href="calendari.php" class="button">Veure calendari</a>
        </div>
    </footer>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Pendents de registrar</h2>
            <p>Proves que ja has corregut i encara no tenen resultat</p>
        </div>
    </header>

    <div class="activity-list">
        <?php if (count($atleta_pendents) === 0): ?>
        <p>Ho tens tot al dia.</p>
        <?php endif; ?>
        <?php foreach ($atleta_pendents as $p): ?>
        <div class="activity">
            <div class="body">
                <strong><?= h($p['nom']) ?></strong>
                <span><?= h($p['data_fmt']) ?> · <?= h($p['tipus']) ?></span>
            </div>
            <a href="afegir_activitat.php" class="button small">Registrar</a>
        </div>
        <?php endforeach; ?>
    </div>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Les teves properes proves</h2>
            <p>On ja tens la inscripció feta</p>
        </div>
    </header>

    <div class="activity-list">
        <?php if (count($atleta_properes) === 0): ?>
        <p>No estàs inscrit/a a cap prova propera.</p>
        <?php endif; ?>
        <?php foreach ($atleta_properes as $p): ?>
        <div class="activity">
            <div class="body">
                <strong><?= h($p['nom']) ?></strong>
                <span><?= date('d/m/Y H:i', strtotime($p['data'])) ?> · <?= h($p['ubicacio'] ?? '') ?></span>
            </div>
            <a href="inscripcio.php?id=<?= (int) $p['id_competicio'] ?>" class="button small">Veure</a>
        </div>
        <?php endforeach; ?>
    </div>
</article>

<article class="post">
    <header>
        <div class="title">
            <h2>Els teus últims resultats</h2>
            <p>Amb la posició a la teva disciplina</p>
        </div>
    </header>

    <div class="activity-list">
        <?php if (count($atleta_resultats) === 0): ?>
        <p>Encara no tens cap resultat.</p>
        <?php endif; ?>
        <?php foreach ($atleta_resultats as $r): ?>
        <div class="activity">
            <div class="body">
                <strong><?= h($r['titol']) ?></strong>
                <span><?= h($r['disciplina']) ?> · <?= h(Format_Resultat($r)) ?> · <?= date('d/m/Y', strtotime($r['data'])) ?></span>
            </div>
            <span class="distance"><?= Format_Posicio($r['posicio']) ?></span>
        </div>
        <?php endforeach; ?>
    </div>
</article>
