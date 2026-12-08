<?php
/*
 * PAGINACIÓ d'una llista (la fa servir admin.php per als usuaris i les competicions)
 */

// Retorna els elements de la pàgina demanada.
// Resultat: [elements d'aquesta pàgina, número de pàgina, total de pàgines]
function paginar($llista, $demanada, $per_pagina)
{
    $total = intdiv(count($llista) + $per_pagina - 1, $per_pagina);
    if ($total < 1) {
        $total = 1;
    }

    // Si demanen una pàgina que no existeix, es dona la primera o l'última
    $pagina = (int) $demanada;
    if ($pagina < 1) {
        $pagina = 1;
    }
    if ($pagina > $total) {
        $pagina = $total;
    }

    $elements = [];
    $primer = ($pagina - 1) * $per_pagina;
    for ($i = $primer; $i < $primer + $per_pagina && $i < count($llista); $i++) {
        $elements[] = $llista[$i];
    }
    return [$elements, $pagina, $total];
}

// Botons "Anterior" i "Següent".
// $adreca: l'adreça fins al número de pàgina, p. ex. "admin.php?pag_u="
// $seccio: part de la pàgina on s'ha de tornar, p. ex. "usuaris"
function mostrar_paginacio($pagina, $total, $adreca, $seccio)
{
    if ($total <= 1) {
        return;
    }
    ?>
    <nav class="actions paginacio" aria-label="Pàgines">
        <?php if ($pagina > 1): ?>
        <a class="button small" href="<?= h($adreca . ($pagina - 1) . '#' . $seccio) ?>">‹ Anterior</a>
        <?php endif; ?>

        <span>Pàgina <?= $pagina ?> de <?= $total ?></span>

        <?php if ($pagina < $total): ?>
        <a class="button small" href="<?= h($adreca . ($pagina + 1) . '#' . $seccio) ?>">Següent ›</a>
        <?php endif; ?>
    </nav>
    <?php
}
