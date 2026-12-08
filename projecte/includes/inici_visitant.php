<?php // INICI DEL VISITANT (sense sessió iniciada): la portada que presenta AthNet ?>
<article class="post">
    <header>
        <div class="title">
            <h2>La xarxa social per a atletes</h2>
            <p>Entrena, competeix i comparteix cada marca</p>
        </div>
        <div class="meta">
            <span class="published">Temporada <?= date('Y') ?></span>
            <span class="author"><span class="name">Comunitat <b>AthNet</b></span></span>
        </div>
    </header>

    <ul class="lanes" aria-label="La comunitat en xifres">
        <li><b>2.5K+</b> Atletes</li>
        <li><b>150+</b> Proves</li>
        <li><b>50+</b> Clubs</li>
    </ul>

    <p>Connecta amb corredors, comparteix els teus entrenaments, competeix en proves i segueix el teu
        progrés. AthNet és la comunitat d'atletisme que estaves buscant.</p>

    <footer>
        <div class="actions">
            <a href="registre.php" class="button primary">Registrar-se</a>
            <a href="login.php" class="button">Entrar</a>
            <a href="#features" class="button">Descobreix més</a>
        </div>
    </footer>
</article>

<article class="post" id="features">
    <header>
        <div class="title">
            <h2>Què pots fer a AthNet?</h2>
            <p>Tot el que necessita un atleta, en un sol lloc</p>
        </div>
    </header>

    <ul class="features">
        <li>
            <span class="icon" aria-hidden="true">🏃</span>
            <h3>Registra les teves marques</h3>
            <p>Puja els teus temps i marques personals de cada competició. Porta un seguiment complet del teu
                progrés com a atleta.</p>
        </li>
        <li>
            <span class="icon" aria-hidden="true">📅</span>
            <h3>Calendari de competicions</h3>
            <p>Consulta les properes proves d'atletisme, inscriu-te i no et perdis cap cursa ni
                campionat.</p>
        </li>
        <li>
            <span class="icon" aria-hidden="true">🏆</span>
            <h3>Classificacions</h3>
            <p>Consulta els resultats de cada prova i el rànquing de la temporada, i compara't amb
                altres atletes.</p>
        </li>
        <li>
            <span class="icon" aria-hidden="true">👥</span>
            <h3>Connecta amb la comunitat</h3>
            <p>Segueix altres corredors, forma part d'un club i comparteix les teves marques amb una
                gran comunitat.</p>
        </li>
    </ul>
</article>
