<?php
// Camps de disciplines del formulari de competició (afegir i modificar, a admin.php i admin_club.php).
// Es poden marcar diverses disciplines; només es mostren les que encaixen amb el tipus de prova.
// Variables esperades: $disciplines (totes), $seleccionades (ids marcats), $prefix (fa únics els id)
$per_categoria = [];
foreach ($disciplines as $d) {
    $per_categoria[$d['categoria']][] = $d;
}
// Per a cada categoria, els tipus de prova on es pot disputar (p. ex. "Pista Ruta")
$tipus_de_categoria = [];
foreach (Get_TipusCategories() as $tipus => $categories) {
    foreach ($categories as $categoria) {
        $tipus_de_categoria[$categoria] = trim(($tipus_de_categoria[$categoria] ?? '') . ' ' . $tipus);
    }
}
?>
<fieldset class="field full disciplines-competicio">
    <legend>Disciplines</legend>
    <p class="hint">Marca totes les disciplines que es disputen. Només surten les que encaixen amb el tipus de prova.</p>
    <div class="disciplines-grid">
        <?php foreach ($per_categoria as $categoria => $llista): ?>
        <fieldset class="disciplina-grup" data-tipus="<?= h($tipus_de_categoria[$categoria] ?? '') ?>">
            <legend><?= h($categoria) ?></legend>
            <?php foreach ($llista as $d):
                $id_camp = $prefix . '-disciplina-' . (int) $d['id_disciplina']; ?>
            <label class="check" for="<?= h($id_camp) ?>">
                <input type="checkbox" id="<?= h($id_camp) ?>" name="disciplines[]" value="<?= (int) $d['id_disciplina'] ?>"
                    <?= in_array((int) $d['id_disciplina'], $seleccionades, true) ? 'checked' : '' ?>>
                <?= h($d['nom']) ?>
            </label>
            <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
    </div>
</fieldset>
<script>
// Amaga les categories que no es poden disputar amb el tipus de prova triat (i en desmarca les disciplines)
(function () {
    var camps = document.currentScript.previousElementSibling;
    var tipus = camps.closest('form').querySelector('select[name="tipus"]');
    function actualitza() {
        camps.querySelectorAll('.disciplina-grup').forEach(function (grup) {
            var visible = (' ' + grup.dataset.tipus + ' ').indexOf(' ' + tipus.value + ' ') !== -1;
            grup.hidden = !visible;
            if (!visible) {
                grup.querySelectorAll('input').forEach(function (casella) { casella.checked = false; });
            }
        });
    }
    tipus.addEventListener('change', actualitza);
    // "Netejar" torna el tipus al primer valor: cal tornar a filtrar un cop restablert el formulari
    tipus.form.addEventListener('reset', function () { setTimeout(actualitza, 0); });
    actualitza();
})();
</script>
