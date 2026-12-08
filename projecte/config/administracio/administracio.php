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

// Torna a carregar el panell $pagina amb el missatge $ok.
// La pàgina queda a dalt de tot, que és on es veu el missatge.
function tornar_al_panell($pagina, $ok)
{
    header("Location: $pagina?ok=$ok");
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
        'club_creat'    => "El club s'ha creat. Ja pots assignar-li un gestor des de la llista d'usuaris.",
        'permisos_desats' => "Els permisos de l'usuari s'han desat.",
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

    tornar_al_panell($pagina, 'membre_afegit');
}

// Treu un membre del club (l'administrador del club no es pot treure a si mateix)
function treure_membre($pagina, $id_club, $id_admin)
{
    $id_membre = (int) ($_POST['id_usuari'] ?? 0);

    if ($id_membre === $id_admin) return missatge_error('treure_admin');
    if (!Is_ClubMember($id_membre, $id_club)) return missatge_error('no_es_membre');
    if (!Remove_UserFromClub($id_membre, $id_club)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'membre_tret');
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

    tornar_al_panell($pagina, 'afegida');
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

    tornar_al_panell($pagina, 'modificada');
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

    tornar_al_panell($pagina, 'eliminada');
}


/* ---------- Usuaris (només l'administrador general) ---------- */

// Desa els permisos de l'usuari triat al formulari: el rol i el club que gestiona.
// $id_admin és qui fa el canvi: no es pot canviar el rol a si mateix (es quedaria sense accés).
function desar_permisos($pagina, $id_admin)
{
    $id = (int) ($_POST['id_usuari'] ?? 0);
    $usuari = get_UserInfo($id);
    if (!$usuari) return missatge_error('usuari_no_trobat');

    // A la fila d'un mateix no hi ha desplegable de rol: es manté el que té
    $rol = $_POST['rol'] ?? $usuari['rol'];
    $id_club = (int) ($_POST['club_gestionat'] ?? 0);

    // Primer es comprova tot, i només després es desa
    if ($rol !== $usuari['rol']) {
        if ($id === $id_admin) return missatge_error('rol_propi');
        if ($rol !== 'usuari' && $rol !== 'admin') return missatge_error('opcio_no_valida', 'Rol');
    }
    $clubs = array_column(Get_ClubsWithAdmin(), 'id_club');
    if ($id_club !== 0 && !in_array($id_club, $clubs)) return missatge_error('opcio_no_valida', 'Club que gestiona');

    if ($rol !== $usuari['rol'] && !Update_UserRole($id, $rol)) return missatge_error('no_desat');

    // El club només es toca si s'ha triat un de diferent del que ja gestiona
    $actual = Get_ClubFromAdmin($id);
    $id_actual = $actual ? (int) $actual['id_club'] : 0;
    if ($id_club !== $id_actual && !Set_ClubManager($id, $id_club)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'permisos_desats');
}


/* ---------- Clubs (només l'administrador general) ---------- */

// Crea un club amb les dades del formulari. El nom no es pot repetir.
function afegir_club($pagina)
{
    $nom = trim($_POST['nom_club'] ?? '');
    $ciutat = trim($_POST['ciutat_club'] ?? '');

    if (esta_buit($nom)) return missatge_error('camp_buit', 'Nom del club');
    if (es_massa_llarg($nom, 100)) return missatge_error('massa_llarg', 'Nom del club', 100);
    if (es_massa_llarg($ciutat, 100)) return missatge_error('massa_llarg', 'Ciutat', 100);
    if (Get_ClubIdByName($nom) !== null) return missatge_error('club_repetit', '', $nom);

    // La ciutat és opcional
    if ($ciutat === '') {
        $ciutat = null;
    }
    if (!New_Club($nom, $ciutat)) return missatge_error('no_desat');

    tornar_al_panell($pagina, 'club_creat');
}
