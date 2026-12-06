<?php
// Camps compartits pels formularis d'afegir i modificar activitat:
// desplegable de disciplina i, segons la disciplina, el temps o la marca.
// Variables esperades: $disciplines, $v_disciplina, $v_hores, $v_min, $v_seg, $v_marca
$per_categoria = [];
foreach ($disciplines as $d) {
    $per_categoria[$d['categoria']][] = $d;
}
?>
<div class="field">
    <label for="id_disciplina">Disciplina</label>
    <select id="id_disciplina" name="id_disciplina" required>
        <?php foreach ($per_categoria as $categoria => $llista): ?>
            <optgroup label="<?php echo htmlspecialchars($categoria) ?>">
                <?php foreach ($llista as $d): ?>
                    <option value="<?php echo $d['id_disciplina'] ?>" data-resultat="<?php echo $d['tipus_resultat'] ?>"
                        <?php echo (int) $v_disciplina === (int) $d['id_disciplina'] ? 'selected' : '' ?>>
                        <?php echo htmlspecialchars($d['nom']) ?>
                    </option>
                <?php endforeach ?>
            </optgroup>
        <?php endforeach ?>
    </select>
    <p class="hint">La distància la fixa la disciplina.</p>
</div>

<div class="field" id="camp-temps">
    <label for="hores">Temps</label>
    <div class="fields triple">
        <input type="number" id="hores" name="hores" min="0" placeholder="h" aria-label="Hores" value="<?php echo htmlspecialchars((string) $v_hores) ?>">
        <input type="number" name="minuts" min="0" max="59" placeholder="min" aria-label="Minuts" value="<?php echo htmlspecialchars((string) $v_min) ?>">
        <input type="number" name="segons" min="0" max="59.99" step="0.01" placeholder="s" aria-label="Segons" value="<?php echo htmlspecialchars((string) $v_seg) ?>">
    </div>
    <p class="hint">Hores, minuts i segons (pots posar centèsimes, p. ex. 10.52). Posa 0 si no n'hi ha.</p>
</div>

<div class="field" id="camp-marca">
    <label for="marca">Marca (m)</label>
    <input type="text" id="marca" name="marca" inputmode="decimal" placeholder="p. ex. 6.45" value="<?php echo htmlspecialchars((string) $v_marca) ?>">
    <p class="hint">Alçada, llargada o distància del llançament, en metres.</p>
</div>

<script>
// Mostra el temps o la marca segons la disciplina triada
(function () {
    var select = document.getElementById('id_disciplina');
    var temps = document.getElementById('camp-temps');
    var marca = document.getElementById('camp-marca');
    function actualitza() {
        var esMarca = select.options[select.selectedIndex].dataset.resultat === 'marca';
        temps.hidden = esMarca;
        marca.hidden = !esMarca;
        temps.querySelectorAll('input').forEach(function (i) { i.required = !esMarca; });
        marca.querySelector('input').required = esMarca;
    }
    select.addEventListener('change', actualitza);
    actualitza();
})();
</script>
