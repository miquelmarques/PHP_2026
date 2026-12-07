<?php
/*
 * ACCIONS DELS PANELLS D'ADMINISTRACIÓ (admin.php i admin_club.php)
 *
 * Cada funció fa l'acció d'un formulari d'un panell:
 *   - si tot va bé, torna a carregar el panell amb un missatge d'èxit (tornar_al_panell);
 *   - si alguna cosa falla, retorna el text de l'error perquè el panell el mostri.
 *
 * $pagina  és el panell on s'ha de tornar ('admin.php' o 'admin_club.php').
 * $id_club és el club que fa l'acció. Si és null, l'acció la fa l'administrador general,
 *          que pot gestionar qualsevol competició.
 *
 * Les consultes a la BD són a config/usuari/usuari.php i config/competicions/competicio.php.
 */


/* ---------- Navegació i missatges ---------- */

// Torna a carregar el panell $pagina amb el missatge $ok, a la secció $seccio de la pàgina
function tornar_al_panell($pagina, $ok, $seccio)
{
    header("Location: $pagina?ok=$ok#$seccio");
    exit;
}

// Text del missatge d'èxit que porta l'adreça (?ok=...), o null si no n'hi ha
function missatge_ok()
{
    $missatges = [
        'membre_afegit' => "El membre s'ha afegit al club.",
        'membre_tret'   => "El membre ja no forma part del club.",
        'afegida'       => "La competició s'ha afegit correctament.",
        'modificada'    => "La competició s'ha modificat correctament.",
        'eliminada'     => "La competició s'ha eliminat.",
    ];
    return $missatges[$_GET['ok'] ?? ''] ?? null;
}


/* ---------- Membres d'un club ---------- */

// Afegeix al club l'usuari escrit al formulari (només si encara no és de cap club)
function afegir_membre($pagina, $id_club)
{
    $username = trim($_POST['username'] ?? '');
    if (esta_buit($username)) return missatge_error('camp_buit', "Nom d'usuari");

    $nou = Get_UserByUsername($username);
    if (!$nou) return missatge_error('membre_no_existeix', '', $username);
    if ((int) $nou['id_club'] === $id_club) return missatge_error('ja_es_membre', '', $nou['username']);
    if ($nou['id_club'] !== null) return missatge_error('membre_altre_club', '', $nou['username']);
    if (!Add_UserToClub((int) $nou['id_usuari'], $id_club)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'membre_afegit', 'membres');
}

// Treu un membre del club (l'administrador del club no es pot treure a si mateix)
function treure_membre($pagina, $id_club, $id_admin)
{
    $id_membre = (int) ($_POST['id_usuari'] ?? 0);

    if ($id_membre === $id_admin) return missatge_error('treure_admin');
    if (!Is_ClubMember($id_membre, $id_club)) return missatge_error('no_es_membre');
    if (!Remove_UserFromClub($id_membre, $id_club)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'membre_tret', 'membres');
}


/* ---------- Competicions ---------- */

// Comprova que qui fa l'acció pot gestionar la competició $id:
// un club, només les seves; l'administrador general ($id_club null), qualsevol.
function pot_gestionar_competicio($id, $id_club)
{
    if ($id_club === null) return true;
    return Is_ClubCompetition($id, $id_club);
}

// Crea una competició amb les disciplines marcades.
// Si $id_club no és null, la competició queda com a organitzada per aquest club.
function afegir_competicio($pagina, $tipus_valids, $id_club = null)
{
    $dades = validar_competicio($tipus_valids);   // [nom, data, ubicació, distància, tipus] o un error
    if (is_string($dades)) return $dades;

    // No hi pot haver dues competicions amb el mateix nom el mateix dia i hora
    $nom = $dades[0];
    $data = $dades[1];
    if (Exists_Competition($nom, $data)) return missatge_error('competicio_repetida');

    $tipus = $dades[4];
    $disciplines = validar_disciplines_competicio($tipus);   // ids de disciplina o un error
    if (is_string($disciplines)) return $disciplines;

    $dades[] = $id_club;                           // últim paràmetre de New_Competition: el club organitzador
    $id_nova = New_Competition(...$dades);
    if (!$id_nova || !Set_CompetitionDisciplines($id_nova, $disciplines)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'afegida', 'competicions');
}

// Modifica una competició i les seves disciplines
function modificar_competicio($pagina, $tipus_valids, $id_club = null)
{
    $id = (int) ($_POST['id_competicio'] ?? 0);
    if (!Get_Competition($id)) return missatge_error('competicio_no_existeix');
    if (!pot_gestionar_competicio($id, $id_club)) return missatge_error('competicio_no_teva');

    $dades = validar_competicio($tipus_valids);   // [nom, data, ubicació, distància, tipus] o un error
    if (is_string($dades)) return $dades;

    // Una altra competició (no aquesta) amb el mateix nom el mateix dia i hora?
    $nom = $dades[0];
    $data = $dades[1];
    if (Exists_Competition($nom, $data, $id)) return missatge_error('competicio_repetida');

    $tipus = $dades[4];
    $disciplines = validar_disciplines_competicio($tipus);   // ids de disciplina o un error
    if (is_string($disciplines)) return $disciplines;

    if (!Update_Competition($id, ...$dades) || !Set_CompetitionDisciplines($id, $disciplines)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'modificada', 'competicions');
}

// Elimina una competició. No es pot eliminar si té inscripcions (elements relacionats).
function eliminar_competicio($pagina, $id_club = null)
{
    $id = (int) ($_POST['id_competicio'] ?? 0);
    if (!Get_Competition($id)) return missatge_error('competicio_no_existeix');
    if (!pot_gestionar_competicio($id, $id_club)) return missatge_error('competicio_no_teva');

    $inscripcions = Count_CompetitionInscriptions($id);
    if ($inscripcions > 0) return missatge_error('competicio_amb_inscrits', '', $inscripcions);

    if (!Delete_Competition($id)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'eliminada', 'competicions');
}
