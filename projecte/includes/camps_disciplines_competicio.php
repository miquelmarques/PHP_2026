<?php
/*
 * CASELLES DE DISCIPLINES del formulari de competició
 * (admin.php i admin_club.php, formularis d'afegir i de modificar).
 *
 * Ús:  camps_disciplines_competicio($disciplines, $marcades, 'nou');
 *
 *   $disciplines  totes les disciplines (Get_Disciplines())
 *   $marcades     ids de les disciplines que han de sortir marcades
 *   $prefix_id    text que es posa davant dels id de les caselles ('nou' o 'edit').
 *                 Cal perquè a la mateixa pàgina hi pot haver els dos formularis
 *                 i a HTML cada id ha de ser únic.
 *
 * Les disciplines surten agrupades per categoria (Velocitat, Salts, Cros...).
 * Un petit JavaScript amaga les categories que no es poden disputar
 * en el tipus de prova triat (vegeu Get_TipusCategories()).
 */
function camps_disciplines_competicio($disciplines, $marcades, $prefix_id)
{
    // 1. Agrupar les disciplines per categoria:
    //    ['Velocitat' => [60 m, 100 m, ...], 'Salts' => [Salt d'alçada, ...], ...]
    $per_categoria = [];
    foreach ($disciplines as $d) {
        $per_categoria[$d['categoria']][] = $d;
    }

    // 2. Per a cada categoria, en quins tipus de prova es pot disputar, separats per espais:
    //    ['Velocitat' => 'Pista', 'Marxa' => 'Pista Ruta', 'Cros' => 'Cros', ...]
    //    Es desa a l'atribut data-tipus perquè el JavaScript ho pugui llegir.
    $tipus_permesos = [];
    foreach (Get_TipusCategories() as $tipus => $categories) {
        foreach ($categories as $categoria) {
            $tipus_permesos[$categoria] = trim(($tipus_permesos[$categoria] ?? '') . ' ' . $tipus);
        }
    }
    ?>
    <fieldset class="field full disciplines-competicio">
        <legend>Disciplines</legend>
        <p class="hint">Marca totes les disciplines que es disputen. Només surten les que encaixen amb el tipus de prova.</p>

        <div class="disciplines-grid">
            <?php foreach ($per_categoria as $categoria => $llista): ?>
            <!-- Un requadre per categoria -->
            <fieldset class="disciplina-grup" data-tipus="<?= h($tipus_permesos[$categoria] ?? '') ?>">
                <legend><?= h($categoria) ?></legend>

                <?php foreach ($llista as $d):
                    $id_disciplina = (int) $d['id_disciplina'];
                    $id_casella = $prefix_id . '-disciplina-' . $id_disciplina;   // p. ex. "nou-disciplina-2"
                    $marcada = in_array($id_disciplina, $marcades, true); ?>
                <label class="check" for="<?= h($id_casella) ?>">
                    <input type="checkbox" id="<?= h($id_casella) ?>" name="disciplines[]"
                        value="<?= $id_disciplina ?>" <?= $marcada ? 'checked' : '' ?>>
                    <?= h($d['nom']) ?>
                </label>
                <?php endforeach; ?>
            </fieldset>
            <?php endforeach; ?>
        </div>
    </fieldset>

    <script>
    // Mostra només les categories que es poden disputar en el tipus de prova triat.
    // Les caselles de les categories amagades es desmarquen perquè no s'enviïn.
    (function () {
        var bloc = document.currentScript.previousElementSibling;   // el <fieldset> de just a dalt
        var selectTipus = bloc.closest('form').querySelector('select[name="tipus"]');

        function mostraCategoriesPermeses() {
            bloc.querySelectorAll('.disciplina-grup').forEach(function (grup) {
                var tipusPermesos = grup.dataset.tipus.split(' ');   // p. ex. ["Pista", "Ruta"]
                var visible = tipusPermesos.includes(selectTipus.value);
                grup.hidden = !visible;
                if (!visible) {
                    grup.querySelectorAll('input').forEach(function (casella) { casella.checked = false; });
                }
            });
        }

        selectTipus.addEventListener('change', mostraCategoriesPermeses);
        // El botó "Netejar" torna el tipus al primer valor: es torna a filtrar un cop restablert
        selectTipus.form.addEventListener('reset', function () { setTimeout(mostraCategoriesPermeses, 0); });
        mostraCategoriesPermeses();
    })();
    </script>
    <?php
}
