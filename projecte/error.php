<?php
/*
 * ERROR.PHP — GESTIÓ D'ERRORS DE TOTA L'APLICACIÓ
 *
 * Aquest fitxer fa dues coses:
 *
 *  A) Les altres pàgines l'inclouen (des de config/config.php) per fer servir:
 *       1. La llista de missatges d'error       → missatge_error('camp_buit', 'Nom')
 *       2. Les funcions per comprovar camps     → esta_buit(), es_email_valid(), es_data_valida()...
 *       3. La funció per mostrar els errors     → mostrar_errors($errors)
 *       4. La gestió dels errors inesperats     → si la base de dades falla, es mostra la pàgina d'error
 *
 *  B) Si s'obre directament (error.php?codi=bd) és la PÀGINA D'ERROR que veu l'usuari.
 */


/* =========================================================
   1. MISSATGES D'ERROR
   Cada error té un codi i un text. Dins del text:
     {camp}  es canvia pel nom del camp   (p. ex. "Nom")
     {valor} es canvia per un valor        (p. ex. el nom d'usuari repetit)
   ========================================================= */

$missatges_error = [
    // --- Camps buits i formats incorrectes ---
    'camp_buit'               => "El camp «{camp}» és obligatori.",
    'massa_llarg'             => "El camp «{camp}» no pot tenir més de {valor} caràcters.",
    'email_no_valid'          => "El correu electrònic no té un format vàlid (exemple: nom@domini.cat).",
    'data_no_valida'          => "El camp «{camp}» no és una data vàlida.",
    'data_futura'             => "La data de naixement no pot ser posterior a avui.",
    'numero_no_valid'         => "El camp «{camp}» ha de ser un número.",
    'numero_negatiu'          => "El camp «{camp}» no pot ser negatiu.",
    'numero_fora_de_rang'     => "El camp «{camp}» ha d'estar entre {valor}.",
    'opcio_no_valida'         => "El valor triat al camp «{camp}» no és vàlid.",

    // --- Usuaris, registre i inici de sessió ---
    'username_no_valid'       => "El nom d'usuari només pot tenir lletres, números, punts, guions i guions baixos (sense espais).",
    'username_repetit'        => "El nom d'usuari «{valor}» ja està en ús. Tria'n un altre.",
    'email_repetit'           => "Ja hi ha un compte amb el correu «{valor}».",
    'contrasenya_actual'      => "La contrasenya actual no és correcta.",
    'contrasenya_curta'       => "La contrasenya ha de tenir com a mínim 8 caràcters.",
    'contrasenyes_diferents'  => "Les dues contrasenyes no coincideixen.",
    'termes_no_acceptats'     => "Has d'acceptar els termes i condicions per crear el compte.",
    'club_no_existeix'        => "No existeix cap club amb el nom «{valor}».",
    'usuari_no_existeix'      => "No existeix cap usuari amb el correu «{valor}».",
    'contrasenya_incorrecta'  => "La contrasenya no és correcta.",

    'usuari_no_trobat'        => "L'usuari que busques no existeix.",
    'sense_resultats'         => "Aquesta prova encara no té cap resultat registrat.",
    'ja_el_segueixes'         => "Ja segueixes aquest usuari.",

    'club_repetit'            => "Ja existeix un club amb el nom «{valor}».",
    'rol_propi'               => "No pots canviar el teu propi rol.",

    // --- Membres d'un club ---
    'membre_no_existeix'      => "No existeix cap usuari amb el nom d'usuari «{valor}».",
    'ja_es_membre'            => "@{valor} ja és membre del club.",
    'membre_altre_club'       => "@{valor} ja és membre d'un altre club.",
    'no_es_membre'            => "Aquest usuari no és membre del club.",
    'treure_admin'            => "No et pots treure a tu mateix del club.",

    // --- Competicions ---
    'competicio_repetida'     => "Ja existeix una competició amb aquest nom el mateix dia i hora.",
    'competicio_no_teva'      => "Només pots gestionar les competicions del teu club.",
    'competicio_no_existeix'  => "La competició no existeix.",
    'competicio_amb_inscrits' => "No es pot eliminar la competició perquè té {valor} inscripcions. Primer s'han de cancel·lar.",
    'disciplina_buida'        => "Has de triar almenys una disciplina.",
    'disciplina_no_existeix'  => "Alguna de les disciplines triades no existeix.",
    'disciplina_no_permesa'   => "La disciplina «{valor}» no es pot disputar en aquest tipus de prova.",

    // --- Inscripcions ---
    'competicio_passada'      => "Aquesta prova ja s'ha disputat i no t'hi pots inscriure.",
    'ja_inscrit'              => "Ja estàs inscrit/a a aquesta prova.",
    'inscripcio_amb_activitat'=> "No pots cancel·lar la inscripció perquè tens una activitat registrada en aquesta prova. Elimina primer l'activitat.",

    // --- Activitats ---
    'competicio_no_disponible'=> "Has de triar una competició ja disputada, on estiguis inscrit/a i que encara no tingui activitat.",
    'temps_zero'              => "El temps ha de ser més gran que 0.",
    'marca_no_valida'         => "La marca ha de ser un número de metres més gran que 0.",

    // --- Errors generals (es mostren a la pàgina d'error) ---
    'bd'                      => "Ara mateix no podem connectar amb la base de dades. Torna-ho a provar d'aquí a una estona.",
    'inesperat'               => "Ha passat un error inesperat. Torna-ho a provar i, si continua passant, avisa'ns.",
    'no_desat'                => "No s'han pogut desar els canvis. Torna-ho a provar.",
];

// Retorna el text de l'error $codi, amb {camp} i {valor} substituïts
function missatge_error($codi, $camp = '', $valor = '')
{
    global $missatges_error;

    if (isset($missatges_error[$codi])) {
        $text = $missatges_error[$codi];
    } else {
        $text = $missatges_error['inesperat'];
    }

    $text = str_replace('{camp}', $camp, $text);
    $text = str_replace('{valor}', $valor, $text);
    return $text;
}


/* =========================================================
   2. FUNCIONS PER COMPROVAR CAMPS
   Totes retornen true o false. La pàgina decideix quin missatge mostra.
   ========================================================= */

// El camp està buit? (els espais no compten)
function esta_buit($valor)
{
    return trim($valor) === '';
}

// El text és més llarg que $maxim caràcters?
function es_massa_llarg($valor, $maxim)
{
    return mb_strlen($valor) > $maxim;
}

// El correu té un format vàlid? (nom@domini.cat)
function es_email_valid($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// És una data real en el format indicat?
//   'Y-m-d'      → camp <input type="date">            (2026-12-07)
//   'Y-m-d\TH:i' → camp <input type="datetime-local">  (2026-12-07T09:30)
function es_data_valida($data, $format = 'Y-m-d')
{
    $data_llegida = DateTime::createFromFormat($format, $data);
    // Si es torna a escriure la data i surt igual, vol dir que existeix (no és un 31 de febrer)
    return $data_llegida !== false && $data_llegida->format($format) === $data;
}

// És un número? (accepta decimals amb punt o coma: 10.5 o 10,5)
function es_numero($valor)
{
    return is_numeric(str_replace(',', '.', $valor));
}


/* =========================================================
   3. MOSTRAR ELS ERRORS D'UN FORMULARI
   $errors pot ser un sol missatge (text) o una llista de missatges.
   ========================================================= */

function mostrar_errors($errors)
{
    if (empty($errors)) {
        return;
    }
    if (is_string($errors)) {
        $errors = [$errors];
    }

    echo '<div class="notice error" role="alert">';
    if (count($errors) === 1) {
        echo '<p>' . htmlspecialchars($errors[0]) . '</p>';
    } else {
        echo '<p>Revisa aquests camps:</p><ul>';
        foreach ($errors as $error) {
            echo '<li>' . htmlspecialchars($error) . '</li>';
        }
        echo '</ul>';
    }
    echo '</div>';
}


/* =========================================================
   4. ERRORS INESPERATS
   Si alguna cosa falla i ningú no ho ha previst (per exemple, la base de dades
   està apagada), PHP crida aquesta funció. L'usuari va a la pàgina d'error
   i el detall tècnic es guarda al registre d'errors de PHP.
   ========================================================= */

function gestionar_error_inesperat($excepcio)
{
    // El detall tècnic no es mostra a l'usuari: es guarda al registre d'errors
    error_log("AthNet: " . $excepcio->getMessage() . " a " . $excepcio->getFile() . ":" . $excepcio->getLine());

    // Els errors de MySQL tenen el seu propi missatge
    if ($excepcio instanceof mysqli_sql_exception) {
        $codi = 'bd';
    } else {
        $codi = 'inesperat';
    }

    // Si la pàgina encara no ha començat a escriure HTML, anem a la pàgina d'error
    if (!headers_sent()) {
        header("Location: error.php?codi=" . $codi);
        exit;
    }
    // Si ja havia començat, escrivim el missatge allà on som
    mostrar_errors(missatge_error($codi));
    exit;
}

set_exception_handler('gestionar_error_inesperat');


/* =========================================================
   B) PÀGINA D'ERROR
   Només es mostra quan s'obre aquest fitxer directament (error.php?codi=...).
   Quan un altre fitxer l'inclou, el codi s'atura aquí.
   ========================================================= */

$fitxer_obert = $_SERVER['SCRIPT_FILENAME'] ?? '';
if (basename($fitxer_obert) !== 'error.php') {
    return;
}

// La capçalera necessita la sessió per saber si s'ha iniciat
session_start();

$codi = $_GET['codi'] ?? 'inesperat';
// La pàgina només mostra els errors generals (no els dels formularis)
if ($codi !== 'bd' && $codi !== 'no_desat') {
    $codi = 'inesperat';
}
$missatge = missatge_error($codi);
?>
<!DOCTYPE html>
<html lang="ca">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AthNet | Error</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="auth">

    <!-- CAPÇALERA -->
    <?php include("includes/header.php"); ?>

    <div id="wrapper">

        <main id="main">
            <article class="post">
                <header>
                    <div class="title">
                        <h2>Alguna cosa no ha anat bé</h2>
                        <p>Ho sentim, no hem pogut completar l'acció</p>
                    </div>
                </header>

                <?php mostrar_errors($missatge); ?>

                <div class="actions">
                    <a href="javascript:history.back()" class="button">Tornar enrere</a>
                    <a href="index.php" class="button primary">Anar a l'inici</a>
                </div>
            </article>
        </main>

        <section id="sidebar">
            <section id="intro">
                <a href="index.php" class="brand"><img src="images/logo.jfif" alt="AthNet"></a>
                <header>
                    <h2>AthNet</h2>
                    <p>La xarxa social per a atletes</p>
                </header>
            </section>
        </section>

    </div>

</body>

</html>
