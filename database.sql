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
