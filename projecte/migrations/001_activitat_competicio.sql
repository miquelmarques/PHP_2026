-- =====================================================================
-- Migració 001: tota activitat pertany a una competició
-- ---------------------------------------------------------------------
-- Regles que imposa la BD (el domini també les comprova):
--   * activitat.id_competicio és obligatori
--   * només una activitat per usuari i competició
--   * l'usuari ha d'estar inscrit a la competició (FK a inscripcio)
--
-- Executar sobre una BD athnet existent:  mysql -u root athnet < 001_activitat_competicio.sql
-- =====================================================================

USE athnet;

-- 1) Nova columna, de moment opcional
ALTER TABLE activitat
    ADD COLUMN id_competicio INT UNSIGNED NULL AFTER id_usuari;

-- 2) Activitats antigues sense competició.
--    No es pot deduir a quina competició pertanyen, així que s'esborren.
--    Si les vols conservar, assigna'ls una competició (i inscriu-hi l'usuari)
--    ABANS d'executar aquest pas, per exemple:
--      INSERT IGNORE INTO inscripcio (id_usuari, id_competicio) VALUES (?, ?);
--      UPDATE activitat SET id_competicio = ? WHERE id_activitat = ?;
DELETE FROM activitat WHERE id_competicio IS NULL;

-- 3) Ara ja és obligatòria, única per usuari i lligada a la inscripció
ALTER TABLE activitat
    MODIFY id_competicio INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY uq_activitat_usuari_competicio (id_usuari, id_competicio),
    ADD KEY idx_activitat_competicio (id_competicio),
    ADD CONSTRAINT fk_activitat_inscripcio
        FOREIGN KEY (id_usuari, id_competicio) REFERENCES inscripcio (id_usuari, id_competicio)
        ON DELETE CASCADE ON UPDATE CASCADE;
