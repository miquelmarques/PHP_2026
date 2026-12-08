================================================================
ATHNET - La xarxa social per a atletes
================================================================


DESCRIPCIÓ
----------
AthNet és una aplicació web per a atletes i clubs d'atletisme.
Permet consultar el calendari de competicions, inscriure-s'hi i registrar
el temps o la marca de cada prova disputada. A partir d'aquests resultats
es generen les classificacions. Els clubs gestionen els seus membres i
les competicions que organitzen.


INSTAL·LACIÓ
------------
Requisits: PHP 8 i MySQL (provat amb PHP 8.3 i MySQL 8.4, amb Laragon).

1. Copiar la carpeta "projecte" dins de la carpeta web del servidor
   (www a Laragon, htdocs a XAMPP).
2. Importar el fitxer database.sql a phpMyAdmin.
   Compte: esborra la base de dades "athnet" si ja existeix i la torna a crear.
3. Si l'usuari de MySQL no és "root" sense contrasenya, canviar les dades
   de connexió a config/config.php.
4. Obrir al navegador: http://localhost/projecte/


USUARIS DE PROVA
----------------
Es pot entrar amb el correu i la contrasenya.

Rol                       Correu              Contrasenya
------------------------  ------------------  -----------
Atleta                    usuari@test.com     12345678
Administrador             admin@test.com      admin123
Gestor de club (Vic)      club@test.com       club1234

Més usuaris, tots amb la contrasenya athnet123:

Administrador               admin2@test.com
Gestor de club (Tarragona)  club2@test.com
Gestor de club (Mataró)     club3@test.com
Atletes                     atleta1@test.com  fins a  atleta7@test.com


ROLS
----
Atleta
  - Inscriure's a competicions i cancel·lar la inscripció.
  - Registrar, modificar i eliminar els seus resultats.
  - Veure el seu perfil i els d'altres atletes, i seguir-los.
  - Editar les seves dades i canviar la contrasenya.

Gestor de club (a més del que fa un atleta)
  - Afegir i treure membres del seu club.
  - Crear, modificar i eliminar les competicions del seu club.

Administrador (a més del que fa un atleta)
  - Cercar usuaris i canviar-ne el rol.
  - Assignar qui gestiona cada club i crear clubs nous.
  - Crear, modificar i eliminar qualsevol competició.

La pàgina d'inici i el menú són diferents segons el rol.


FUNCIONALITATS PRINCIPALS
-------------------------
- Registre, inici i tancament de sessió, amb contrasenyes xifrades
  (password_hash i password_verify).
- Control d'accés: les pàgines internes redirigeixen al login.
- Capçalera dinàmica amb el nom i el rol de l'usuari.
- CRUD complet de competicions i d'activitats (resultats).
- Inscripcions a competicions.
- Cerca i filtres: cercador d'usuaris, calendari per any i tipus de prova,
  resultats per competició i classificació per criteri.
- Ordenació: properes proves per data, resultats del millor al pitjor i
  rànquings per quilòmetres, activitats i millor temps en 10 km.
- Validacions a tots els formularis i missatges d'error específics
  (error.php): camps buits, formats incorrectes, duplicats i relacions
  (no es pot eliminar una competició amb inscripcions, ni cancel·lar una
  inscripció que ja té un resultat).
- Consultes preparades amb mysqli contra les injeccions SQL.


FUNCIONALITATS EXTRA
--------------------
- Classificacions i estadístiques de la temporada (atletes i clubs).
- 48 disciplines d'atletisme i ciclisme: segons la disciplina es registra
  un temps o una marca (salts i llançaments).
- Competicions amb diverses disciplines.
- Panell propi per als gestors de club.
- Seguiment entre usuaris i activitat recent de la comunitat.
- Paginació de les llistes d'usuaris i competicions de l'administrador.


ESTRUCTURA DEL PROJECTE
-----------------------
index.html          Redirigeix a index.php
index.php           Pàgina d'inici (contingut segons el rol)
edit_profile.php    Editar el propi perfil
termes.html         Termes i política de privacitat
error.php           Missatges d'error, validacions i pàgina d'error
database.sql        Base de dades amb dades d'exemple
*.php               Una pàgina per cada funcionalitat
config/             Connexió i consultes a la base de dades, per temes
includes/           Parts compartides: capçalera, control d'accés i formularis
css/, images/       Estils i imatges

Disseny basat en una plantilla d'HTML5 UP (https://html5up.net).
