-- Struktura databáze
--
-- Soubor jde spustit na čistém serveru i opakovaně, pokaždé vytvoří celou
-- strukturu znovu (stará data se smažou).
--
-- Tabulky:
--   uzivatel             učitelé i správce, rozlišení sloupcem role
--   zarizeni             evidované tablety
--   rezervace            rezervace patří jednomu uživateli
--   rezervace_zarizeni   vazební tabulka mezi rezervací a zařízením (vztah M:N)
--
-- Zrušená rezervace se nemaže, jen se označí sloupci zruseno_v a zrusil_id.

-- Soubor je v kódování UTF-8. Bez tohoto řádku by se při importu z příkazové
-- řádky mohla rozsypat diakritika.
SET NAMES utf8mb4;

-- Název databáze se musí shodovat s položkou 'name' v config/config.php
-- i v config/config.example.php a s příkazem USE v db/seed.sql.
CREATE DATABASE IF NOT EXISTS rezervace_tablety
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_czech_ci;
USE rezervace_tablety;

-- Pořadí je opačné než u CREATE TABLE: první jde tabulka, která na ostatní
-- odkazuje cizím klíčem.
DROP TABLE IF EXISTS rezervace_zarizeni;
DROP TABLE IF EXISTS rezervace;
DROP TABLE IF EXISTS zarizeni;
DROP TABLE IF EXISTS uzivatel;

-- Uživatelé systému. Správce je uživatel s rolí 'spravce', nemá vlastní tabulku.
-- Účet se nemaže (má historii rezervací), jen se deaktivuje sloupcem aktivni.
CREATE TABLE uzivatel (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    jmeno       VARCHAR(60)  NOT NULL,
    prijmeni    VARCHAR(60)  NOT NULL,
    email       VARCHAR(190) NOT NULL,
    -- Hash z password_hash(). Dnes má 60 znaků, algoritmus se ale může změnit.
    heslo_hash  VARCHAR(255) NOT NULL,
    role        ENUM('ucitel', 'spravce') NOT NULL DEFAULT 'ucitel',
    aktivni     TINYINT(1)   NOT NULL DEFAULT 1,
    vytvoreno   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_uzivatel_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Tablety. Vyřazené zařízení zůstává v tabulce, aby zůstala historie rezervací.
CREATE TABLE zarizeni (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    inventarni_cislo  VARCHAR(30)  NOT NULL,
    nazev             VARCHAR(100) NOT NULL,
    model             VARCHAR(100) NOT NULL DEFAULT '',
    stav              ENUM('v_provozu', 'v_oprave', 'vyrazene') NOT NULL DEFAULT 'v_provozu',
    poznamka          TEXT         NULL,
    vytvoreno         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    upraveno          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_zarizeni_inventarni_cislo (inventarni_cislo),
    KEY ix_zarizeni_stav (stav)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Rezervace. Platná je ta, která má zruseno_v NULL.
CREATE TABLE rezervace (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    uzivatel_id  INT UNSIGNED NOT NULL,
    zacatek      DATETIME     NOT NULL,
    konec        DATETIME     NOT NULL,
    trida        VARCHAR(20)  NOT NULL,
    ucel         VARCHAR(255) NOT NULL,
    vytvoreno    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    zruseno_v    DATETIME     NULL DEFAULT NULL,
    zrusil_id    INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY ix_rezervace_termin (zacatek, konec),
    KEY ix_rezervace_uzivatel (uzivatel_id),
    -- Pojistka navíc k validaci v PHP (MariaDB 10.2+ CHECK vynucuje)
    CONSTRAINT ck_rezervace_termin CHECK (konec > zacatek),
    -- Uživatele s historií nejde smazat, místo mazání se deaktivuje
    CONSTRAINT fk_rezervace_uzivatel FOREIGN KEY (uzivatel_id)
        REFERENCES uzivatel (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_rezervace_zrusil FOREIGN KEY (zrusil_id)
        REFERENCES uzivatel (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;

-- Vazba M:N. Primární klíč z obou sloupců zajistí, že jedno zařízení nejde
-- do jedné rezervace přidat dvakrát.
CREATE TABLE rezervace_zarizeni (
    rezervace_id  INT UNSIGNED NOT NULL,
    zarizeni_id   INT UNSIGNED NOT NULL,
    PRIMARY KEY (rezervace_id, zarizeni_id),
    -- Hledání kolizí jde od zařízení
    KEY ix_rz_zarizeni (zarizeni_id),
    CONSTRAINT fk_rz_rezervace FOREIGN KEY (rezervace_id)
        REFERENCES rezervace (id) ON DELETE CASCADE ON UPDATE CASCADE,
    -- Zařízení se nemaže, jen vyřazuje
    CONSTRAINT fk_rz_zarizeni FOREIGN KEY (zarizeni_id)
        REFERENCES zarizeni (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci;
