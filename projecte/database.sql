DROP DATABASE IF EXISTS athnet;
CREATE DATABASE athnet
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE athnet;

-- id_admin: usuari administrador del club (gestiona els membres i les competicions del club).
-- Un usuari pot administrar com a màxim un club.
CREATE TABLE club (
    id_club        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(100) NOT NULL,
    ciutat         VARCHAR(100),
    id_admin       INT UNSIGNED NULL,
    data_creacio   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_club),
    UNIQUE KEY uq_club_nom (nom),
    UNIQUE KEY uq_club_admin (id_admin)
);


CREATE TABLE usuari (
    id_usuari       INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(50)   NOT NULL,
    cognoms         VARCHAR(100)  NOT NULL,
    username        VARCHAR(50)   NOT NULL,
    email           VARCHAR(150)  NOT NULL,
    password        VARCHAR(255)  NOT NULL,
    data_naixement  DATE          NOT NULL,
    rol             VARCHAR(50) NOT NULL DEFAULT 'usuari',
    id_club         INT UNSIGNED  NULL,
    data_registre   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuari),
    UNIQUE KEY uq_usuari_email    (email),
    UNIQUE KEY uq_usuari_username (username),
    KEY idx_usuari_club (id_club),
    KEY idx_usuari_rol  (rol),
    CONSTRAINT fk_usuari_club
        FOREIGN KEY (id_club) REFERENCES club (id_club)
        ON DELETE SET NULL ON UPDATE CASCADE
);

-- club i usuari es referencien mútuament: la clau de l'administrador s'afegeix ara que existeix usuari
ALTER TABLE club
    ADD CONSTRAINT fk_club_admin
        FOREIGN KEY (id_admin) REFERENCES usuari (id_usuari)
        ON DELETE SET NULL ON UPDATE CASCADE;


-- id_club: club que organitza la competició (NULL si l'ha creada l'administrador general)
CREATE TABLE competicio (
    id_competicio  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nom            VARCHAR(150)  NOT NULL,
    data           DATETIME      NOT NULL,
    ubicacio       VARCHAR(150),
    distancia_km   DECIMAL(8,2),
    tipus          VARCHAR(50)   NOT NULL DEFAULT 'Ruta',
    id_club        INT UNSIGNED  NULL,
    PRIMARY KEY (id_competicio),
    KEY idx_competicio_club (id_club),
    CONSTRAINT fk_competicio_club
        FOREIGN KEY (id_club) REFERENCES club (id_club)
        ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE inscripcio (
    id_usuari         INT UNSIGNED NOT NULL,
    id_competicio     INT UNSIGNED NOT NULL,
    data_inscripcio   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuari, id_competicio),
    KEY idx_inscripcio_competicio (id_competicio),
    CONSTRAINT fk_inscripcio_usuari
        FOREIGN KEY (id_usuari) REFERENCES usuari (id_usuari)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inscripcio_competicio
        FOREIGN KEY (id_competicio) REFERENCES competicio (id_competicio)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- Disciplines d'atletisme i ciclisme que es poden registrar com a activitat.
-- tipus_resultat: 'temps' (l'usuari introdueix un temps) o 'marca' (alçada/llargada/distància en metres).
-- Les disciplines de temps tenen la distància fixada (distancia_km): l'usuari no la tria per lliure.
CREATE TABLE disciplina (
    id_disciplina   INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nom             VARCHAR(100)  NOT NULL,
    categoria       VARCHAR(50)   NOT NULL,
    tipus_resultat  VARCHAR(10)   NOT NULL,
    distancia_km    DECIMAL(8,3)      NULL,
    PRIMARY KEY (id_disciplina),
    UNIQUE KEY uq_disciplina_nom (nom),
    CONSTRAINT chk_disciplina_resultat CHECK (tipus_resultat IN ('temps', 'marca')),
    CONSTRAINT chk_disciplina_distancia CHECK (
        (tipus_resultat = 'temps' AND distancia_km > 0) OR
        (tipus_resultat = 'marca' AND distancia_km IS NULL))
);

INSERT INTO disciplina (nom, categoria, tipus_resultat, distancia_km) VALUES
('60 m',                     'Velocitat',   'temps', 0.060),
('100 m',                    'Velocitat',   'temps', 0.100),
('200 m',                    'Velocitat',   'temps', 0.200),
('400 m',                    'Velocitat',   'temps', 0.400),
('60 m tanques',             'Tanques',     'temps', 0.060),
('100 m tanques',            'Tanques',     'temps', 0.100),
('110 m tanques',            'Tanques',     'temps', 0.110),
('400 m tanques',            'Tanques',     'temps', 0.400),
('3000 m obstacles',         'Tanques',     'temps', 3.000),
('800 m',                    'Mig fons',    'temps', 0.800),
('1500 m',                   'Mig fons',    'temps', 1.500),
('Milla',                    'Mig fons',    'temps', 1.609),
('3000 m',                   'Mig fons',    'temps', 3.000),
('5000 m',                   'Fons',        'temps', 5.000),
('10000 m',                  'Fons',        'temps', 10.000),
('5000 m marxa',             'Marxa',       'temps', 5.000),
('10 km marxa',              'Marxa',       'temps', 10.000),
('20 km marxa',              'Marxa',       'temps', 20.000),
('35 km marxa',              'Marxa',       'temps', 35.000),
('5 km en ruta',             'Ruta',        'temps', 5.000),
('10 km en ruta',            'Ruta',        'temps', 10.000),
('15 km en ruta',            'Ruta',        'temps', 15.000),
('Mitja marató',             'Ruta',        'temps', 21.097),
('Marató',                   'Ruta',        'temps', 42.195),
('Cros 4 km',                'Cros',        'temps', 4.000),
('Cros 6 km',                'Cros',        'temps', 6.000),
('Cros 8 km',                'Cros',        'temps', 8.000),
('Cros 10 km',               'Cros',        'temps', 10.000),
('Trail 10 km',              'Trail',       'temps', 10.000),
('Trail 21 km',              'Trail',       'temps', 21.000),
('Trail 42 km',              'Trail',       'temps', 42.000),
('Ultra trail 80 km',        'Trail',       'temps', 80.000),
('Salt d''alçada',           'Salts',       'marca', NULL),
('Salt amb perxa',           'Salts',       'marca', NULL),
('Salt de llargada',         'Salts',       'marca', NULL),
('Triple salt',              'Salts',       'marca', NULL),
('Llançament de pes',        'Llançaments', 'marca', NULL),
('Llançament de disc',       'Llançaments', 'marca', NULL),
('Llançament de martell',    'Llançaments', 'marca', NULL),
('Llançament de javelina',   'Llançaments', 'marca', NULL),
('Ciclisme en ruta 20 km',   'Ciclisme',    'temps', 20.000),
('Ciclisme en ruta 40 km',   'Ciclisme',    'temps', 40.000),
('Ciclisme en ruta 80 km',   'Ciclisme',    'temps', 80.000),
('Ciclisme en ruta 100 km',  'Ciclisme',    'temps', 100.000),
('Contrarellotge 20 km',     'Ciclisme',    'temps', 20.000),
('Contrarellotge 40 km',     'Ciclisme',    'temps', 40.000),
('Quilòmetre en pista',      'Ciclisme',    'temps', 1.000),
('Persecució 4 km',          'Ciclisme',    'temps', 4.000);

-- Disciplines que es disputen en cada competició (una competició en pot tenir diverses)
CREATE TABLE competicio_disciplina (
    id_competicio  INT UNSIGNED NOT NULL,
    id_disciplina  INT UNSIGNED NOT NULL,
    PRIMARY KEY (id_competicio, id_disciplina),
    KEY idx_competicio_disciplina_disciplina (id_disciplina),
    CONSTRAINT fk_competicio_disciplina_competicio
        FOREIGN KEY (id_competicio) REFERENCES competicio (id_competicio)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_competicio_disciplina_disciplina
        FOREIGN KEY (id_disciplina) REFERENCES disciplina (id_disciplina)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

-- Tota activitat va vinculada a una inscripció (usuari + competició),
-- amb una sola activitat per competició i usuari.
-- El nom i la data de l'activitat són els de la competició (competicio.nom, competicio.data).
-- La disciplina fixa la distància; es guarda el temps (segons, amb centèsimes) o la marca (metres).
CREATE TABLE activitat (
    id_activitat  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_usuari     INT UNSIGNED  NOT NULL,
    id_competicio INT UNSIGNED  NOT NULL,
    id_disciplina INT UNSIGNED  NOT NULL,
    durada        DECIMAL(9,2)      NULL,
    marca         DECIMAL(5,2)      NULL,
    ruta          JSON              NULL,
    PRIMARY KEY (id_activitat),
    KEY idx_activitat_usuari (id_usuari),
    KEY idx_activitat_disciplina (id_disciplina),
    UNIQUE KEY uq_activitat_inscripcio (id_usuari, id_competicio),
    CONSTRAINT chk_activitat_resultat CHECK (
        (durada IS NOT NULL AND durada > 0 AND marca IS NULL) OR
        (marca IS NOT NULL AND marca > 0 AND durada IS NULL)),
    CONSTRAINT fk_activitat_usuari
        FOREIGN KEY (id_usuari) REFERENCES usuari (id_usuari)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_activitat_inscripcio
        FOREIGN KEY (id_usuari, id_competicio) REFERENCES inscripcio (id_usuari, id_competicio)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_activitat_disciplina
        FOREIGN KEY (id_disciplina) REFERENCES disciplina (id_disciplina)
        ON DELETE RESTRICT ON UPDATE CASCADE
);


CREATE TABLE record_marca (
    id_record        INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_activitat     INT UNSIGNED  NOT NULL,
    tipus_marca      VARCHAR(50)   NOT NULL,
    valor            DECIMAL(10,2) NOT NULL,
    data_assoliment  DATE          NOT NULL,
    PRIMARY KEY (id_record),
    UNIQUE KEY uq_record_activitat (id_activitat),
    CONSTRAINT fk_record_activitat
        FOREIGN KEY (id_activitat) REFERENCES activitat (id_activitat)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE segueix (
    id_seguidor  INT UNSIGNED NOT NULL,
    id_seguit    INT UNSIGNED NOT NULL,
    data_inici   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_seguidor, id_seguit),
    KEY idx_segueix_seguit (id_seguit),
    CONSTRAINT fk_segueix_seguidor
        FOREIGN KEY (id_seguidor) REFERENCES usuari (id_usuari)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_segueix_seguit
        FOREIGN KEY (id_seguit) REFERENCES usuari (id_usuari)
        ON DELETE CASCADE ON UPDATE CASCADE
);


-- =========================================================
-- REGISTRES D'EXEMPLE
-- Les disciplines (taula disciplina) ja s'insereixen més amunt.
--
-- Usuaris de prova (les contrasenyes es desen xifrades amb password_hash):
--   usuari@test.com / 12345678   → usuari (atleta)
--   admin@test.com  / admin123   → administrador
--   club@test.com   / club1234   → administrador del club
-- =========================================================

-- 1 club
INSERT INTO club (id_club, nom, ciutat) VALUES
(1, 'Club Atlètic Vic', 'Vic');

-- 3 usuaris, un per a cada rol
INSERT INTO usuari (id_usuari, nom, cognoms, username, email, password, data_naixement, rol, id_club) VALUES
(1, 'Marta', 'Puig Ferrer',  'marta.puig', 'usuari@test.com', '$2y$10$tJSrTAbHrfkLohj4ov8GY.hLbGwS91SP8DCC81i1sXlwoAs4ZWOsi', '1998-04-12', 'usuari', 1),
(2, 'Jordi', 'Soler Vila',   'admin',      'admin@test.com',  '$2y$10$Y.Wp1asOqvrreE96iZXLUure/lXyOcw4Yvu.83iSZqmFvsbtt7KG2', '1985-09-30', 'admin',  NULL),
(3, 'Núria', 'Camps Bosch',  'club.vic',   'club@test.com',   '$2y$10$DGDSS2a.AKhXR0Emy0Kja.Slm.bIGool0R/Nov/MZpUBGPeTxSLcG', '1990-01-22', 'usuari', 1);

-- La tercera usuària administra el club (és el que li dona accés al panell del club)
UPDATE club SET id_admin = 3 WHERE id_club = 1;

-- 2 competicions del club: una ja disputada i una de futura.
-- Les dates són relatives al dia que s'importa el fitxer, perquè l'exemple sempre funcioni.
INSERT INTO competicio (id_competicio, nom, data, ubicacio, distancia_km, tipus, id_club) VALUES
(1, 'Cursa Popular de Vic', NOW() - INTERVAL 7 DAY,  'Vic', 10.00, 'Ruta',  1),
(2, 'Míting de Vic',        NOW() + INTERVAL 60 DAY, 'Vic', NULL,  'Pista', 1);

-- 2 disciplines de competició: 10 km en ruta (id 21) i 100 m (id 2)
INSERT INTO competicio_disciplina (id_competicio, id_disciplina) VALUES
(1, 21),
(2, 2);

-- 1 inscripció a la cursa ja disputada
INSERT INTO inscripcio (id_usuari, id_competicio, data_inscripcio) VALUES
(1, 1, NOW() - INTERVAL 20 DAY);

-- 1 activitat: la Marta va fer els 10 km en 45 minuts (2700 segons)
INSERT INTO activitat (id_usuari, id_competicio, id_disciplina, durada) VALUES
(1, 1, 21, 2700.00);

-- =========================================================
-- MÉS USUARIS I RESULTATS D'EXEMPLE
-- 10 usuaris (1 administrador, 2 administradors de club i 7 atletes),
-- cadascun amb 3 proves disputades. Contrasenya de tots 10: athnet123
--   admin2@test.com                      → administrador
--   club2@test.com, club3@test.com       → administradors de club
--   atleta1@test.com ... atleta7@test.com → atletes
-- =========================================================

INSERT INTO club (id_club, nom, ciutat) VALUES
(2, 'Club Atletisme Tarragona', 'Tarragona'),
(3, 'Centre Atlètic Laietània', 'Mataró');

INSERT INTO usuari (id_usuari, nom, cognoms, username, email, password, data_naixement, rol, id_club) VALUES
(4, 'Pere', 'Roca Mas', 'pere.roca', 'admin2@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1982-03-14', 'admin', NULL),
(5, 'Laia', 'Ferrer Pons', 'laia.ferrer', 'club2@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1991-07-02', 'usuari', 2),
(6, 'Marc', 'Vidal Serra', 'marc.vidal', 'club3@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1987-11-19', 'usuari', 3),
(7, 'Anna', 'Coll Riera', 'anna.coll', 'atleta1@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1999-05-08', 'usuari', 1),
(8, 'Pau', 'Grau Font', 'pau.grau', 'atleta2@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '2001-01-27', 'usuari', 2),
(9, 'Júlia', 'Sala Bosch', 'julia.sala', 'atleta3@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1995-09-15', 'usuari', 2),
(10, 'Arnau', 'Mir Casals', 'arnau.mir', 'atleta4@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1993-12-04', 'usuari', 3),
(11, 'Clara', 'Vives Oller', 'clara.vives', 'atleta5@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '2003-06-21', 'usuari', 3),
(12, 'Oriol', 'Pla Duran', 'oriol.pla', 'atleta6@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1989-02-11', 'usuari', NULL),
(13, 'Berta', 'Soler Gil', 'berta.soler', 'atleta7@test.com', '$2y$10$cFMWj4l5x0ZKR2a568.T8OgNRJBNcWyblnc28miPKDd/DFw0xUL3e', '1997-10-30', 'usuari', 1);

-- Administradors dels dos clubs nous
UPDATE club SET id_admin = 5 WHERE id_club = 2;
UPDATE club SET id_admin = 6 WHERE id_club = 3;

-- 4 competicions disputades més (la número 1 ja existeix)
INSERT INTO competicio (id_competicio, nom, data, ubicacio, distancia_km, tipus, id_club) VALUES
(3, 'Míting de Tarragona',  NOW() - INTERVAL 14 DAY, 'Tarragona', NULL,  'Pista', 2),
(4, 'Cros de Mataró',       NOW() - INTERVAL 21 DAY, 'Mataró',    6.00,  'Cros',  3),
(5, 'Mitja Marató de Reus', NOW() - INTERVAL 28 DAY, 'Reus',      21.10, 'Ruta',  2),
(6, 'Trail del Montseny',   NOW() - INTERVAL 35 DAY, 'Viladrau',  21.00, 'Trail', 3);

INSERT INTO competicio_disciplina (id_competicio, id_disciplina) VALUES
(3, 2), (3, 35), (3, 37),
(4, 26),
(5, 23),
(6, 30);

-- Inscripcions: 3 per usuari
INSERT INTO inscripcio (id_usuari, id_competicio, data_inscripcio) VALUES
(4, 1, NOW() - INTERVAL 45 DAY), (4, 3, NOW() - INTERVAL 45 DAY), (4, 4, NOW() - INTERVAL 45 DAY),
(5, 5, NOW() - INTERVAL 45 DAY), (5, 6, NOW() - INTERVAL 45 DAY), (5, 1, NOW() - INTERVAL 45 DAY),
(6, 3, NOW() - INTERVAL 45 DAY), (6, 4, NOW() - INTERVAL 45 DAY), (6, 5, NOW() - INTERVAL 45 DAY),
(7, 6, NOW() - INTERVAL 45 DAY), (7, 1, NOW() - INTERVAL 45 DAY), (7, 3, NOW() - INTERVAL 45 DAY),
(8, 4, NOW() - INTERVAL 45 DAY), (8, 5, NOW() - INTERVAL 45 DAY), (8, 6, NOW() - INTERVAL 45 DAY),
(9, 1, NOW() - INTERVAL 45 DAY), (9, 3, NOW() - INTERVAL 45 DAY), (9, 4, NOW() - INTERVAL 45 DAY),
(10, 5, NOW() - INTERVAL 45 DAY), (10, 6, NOW() - INTERVAL 45 DAY), (10, 1, NOW() - INTERVAL 45 DAY),
(11, 3, NOW() - INTERVAL 45 DAY), (11, 4, NOW() - INTERVAL 45 DAY), (11, 5, NOW() - INTERVAL 45 DAY),
(12, 6, NOW() - INTERVAL 45 DAY), (12, 1, NOW() - INTERVAL 45 DAY), (12, 3, NOW() - INTERVAL 45 DAY),
(13, 4, NOW() - INTERVAL 45 DAY), (13, 5, NOW() - INTERVAL 45 DAY), (13, 6, NOW() - INTERVAL 45 DAY);

-- Activitats: 3 per usuari. durada en segons (curses) o marca en metres (salts i llançaments)
INSERT INTO activitat (id_usuari, id_competicio, id_disciplina, durada, marca) VALUES
-- Pere Roca Mas
(4, 1, 21, 2890.00, NULL), (4, 3, 37, NULL, 10.45), (4, 4, 26, 1580.00, NULL),
-- Laia Ferrer Pons
(5, 5, 23, 5940.00, NULL), (5, 6, 30, 7860.00, NULL), (5, 1, 21, 2615.00, NULL),
-- Marc Vidal Serra
(6, 3, 2, 11.92, NULL), (6, 4, 26, 1395.00, NULL), (6, 5, 23, 5310.00, NULL),
-- Anna Coll Riera
(7, 6, 30, 8125.00, NULL), (7, 1, 21, 2540.00, NULL), (7, 3, 35, NULL, 5.38),
-- Pau Grau Font
(8, 4, 26, 1322.00, NULL), (8, 5, 23, 5080.00, NULL), (8, 6, 30, 7215.00, NULL),
-- Júlia Sala Bosch
(9, 1, 21, 2475.00, NULL), (9, 3, 35, NULL, 5.71), (9, 4, 26, 1448.00, NULL),
-- Arnau Mir Casals
(10, 5, 23, 5525.00, NULL), (10, 6, 30, 7540.00, NULL), (10, 1, 21, 2368.00, NULL),
-- Clara Vives Oller
(11, 3, 2, 12.85, NULL), (11, 4, 26, 1510.00, NULL), (11, 5, 23, 6180.00, NULL),
-- Oriol Pla Duran
(12, 6, 30, 6985.00, NULL), (12, 1, 21, 2298.00, NULL), (12, 3, 37, NULL, 12.80),
-- Berta Soler Gil
(13, 4, 26, 1475.00, NULL), (13, 5, 23, 5765.00, NULL), (13, 6, 30, 8440.00, NULL);
