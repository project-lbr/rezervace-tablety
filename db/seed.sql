-- Ukázková data
--
-- Spouští se až po schema.sql. Všechna data jsou smyšlená, e-maily jsou na
-- vyhrazené doméně skola.test, která nikomu nepatří.
--
-- Obsah:
--    1 správce a 8 učitelů (jeden neaktivní, přihlásit se nemůže)
--   16 zařízení: 13 v provozu, 2 v opravě, 1 vyřazené
--   32 rezervací: 14 minulých, 18 budoucích, z toho 2 zrušené
--      více zařízení má 16 z nich (třeba celá třída po 10 tabletech)
--      navazující dvojice na tabletu TAB-001: pozítří 8:50–9:40 a 9:40–10:30
--      vyřazený tablet TAB-016 je ve dvou minulých rezervacích (historie zůstává)
--
-- Hesla ukázkových účtů (hash spočítalo PHP přes password_hash()):
--   spravce@skola.test   Spravce2026
--   všichni učitelé       Ucitel2026
--
-- Termíny jsou zapsané relativně k okamžiku importu, aby budoucí rezervace
-- byly budoucí i v době hodnocení. CURDATE() + INTERVAL 2 DAY
-- + INTERVAL '8:50' HOUR_MINUTE znamená pozítří v 8:50.

SET NAMES utf8mb4;

USE rezervace_tablety;

-- Uživatelé. Id jsou zapsaná pevně, aby na ně šlo odkázat v rezervacích.
INSERT INTO uzivatel (id, jmeno, prijmeni, email, heslo_hash, role, aktivni) VALUES
    (1, 'Martin', 'Horák', 'spravce@skola.test', '$2y$10$9pvHEfu8GsMHlQciqMqbceCiKAB/brsGtnBZiG62kgNCUSmH1cPMS', 'spravce', 1),
    (2, 'Eva', 'Malá', 'eva.mala@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    (3, 'Tomáš', 'Veselý', 'tomas.vesely@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    (4, 'Lucie', 'Krátká', 'lucie.kratka@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    (5, 'Jiří', 'Pokorný', 'jiri.pokorny@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    (6, 'Hana', 'Zelená', 'hana.zelena@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    (7, 'Ondřej', 'Šťastný', 'ondrej.stastny@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    (8, 'Kateřina', 'Bílá', 'katerina.bila@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 1),
    -- Neaktivní účet: odešel ze školy, jeho historie rezervací zůstává
    (9, 'Pavel', 'Tichý', 'pavel.tichy@skola.test', '$2y$10$KKWugQKOXfaWwIe2TjvbneF.sHQJvtRVgskNy37SE4b6uVnEy./JK', 'ucitel', 0);

-- Zařízení. Inventární čísla i modely jsou smyšlené.
INSERT INTO zarizeni (id, inventarni_cislo, nazev, model, stav, poznamka) VALUES
    (1, 'TAB-001', 'Tablet 01', 'EduTab 10', 'v_provozu', NULL),
    (2, 'TAB-002', 'Tablet 02', 'EduTab 10', 'v_provozu', NULL),
    (3, 'TAB-003', 'Tablet 03', 'EduTab 10', 'v_provozu', NULL),
    (4, 'TAB-004', 'Tablet 04', 'EduTab 10', 'v_provozu', NULL),
    (5, 'TAB-005', 'Tablet 05', 'EduTab 10', 'v_provozu', NULL),
    (6, 'TAB-006', 'Tablet 06', 'EduTab 10', 'v_provozu', NULL),
    (7, 'TAB-007', 'Tablet 07', 'EduTab 10', 'v_provozu', NULL),
    (8, 'TAB-008', 'Tablet 08', 'EduTab 10', 'v_provozu', NULL),
    (9, 'TAB-009', 'Tablet 09', 'EduTab 10', 'v_provozu', NULL),
    (10, 'TAB-010', 'Tablet 10', 'EduTab 10', 'v_provozu', NULL),
    (11, 'TAB-011', 'Tablet 11', 'EduTab 11 Pro', 'v_provozu', 'Se stylusem'),
    (12, 'TAB-012', 'Tablet 12', 'EduTab 11 Pro', 'v_provozu', 'Se stylusem'),
    (13, 'TAB-013', 'Tablet 13', 'EduTab 11 Pro', 'v_provozu', 'Se stylusem a klávesnicí'),
    (14, 'TAB-014', 'Tablet 14', 'EduTab 11 Pro', 'v_oprave', 'Prasklý displej, v servisu'),
    (15, 'TAB-015', 'Tablet 15', 'EduTab 10', 'v_oprave', 'Nenabíjí se, čeká na novou baterii'),
    (16, 'TAB-016', 'Tablet 16', 'EduTab 8', 'vyrazene', 'Starý model, nepodporuje aktualizace');

-- Rezervace. Sloupce zruseno_v a zrusil_id vyplněné jen u zrušených.
--  1–14 minulé (13 zrušená učitelkou), 15–32 budoucí (25 zrušená správcem)
INSERT INTO rezervace (id, uzivatel_id, zacatek, konec, trida, ucel, zruseno_v, zrusil_id) VALUES
    (1, 2, CURDATE() - INTERVAL 28 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() - INTERVAL 28 DAY + INTERVAL '9:40' HOUR_MINUTE, '7.A', 'Matematika: zlomky v aplikaci GeoGebra', NULL, NULL),
    (2, 3, CURDATE() - INTERVAL 27 DAY + INTERVAL '10:00' HOUR_MINUTE, CURDATE() - INTERVAL 27 DAY + INTERVAL '11:40' HOUR_MINUTE, '8.B', 'Zeměpis: práce s online mapou', NULL, NULL),
    (3, 4, CURDATE() - INTERVAL 25 DAY + INTERVAL '8:50' HOUR_MINUTE, CURDATE() - INTERVAL 25 DAY + INTERVAL '9:40' HOUR_MINUTE, '6.C', 'Přírodopis: určovací klíč rostlin', NULL, NULL),
    (4, 5, CURDATE() - INTERVAL 21 DAY + INTERVAL '12:00' HOUR_MINUTE, CURDATE() - INTERVAL 21 DAY + INTERVAL '13:30' HOUR_MINUTE, '9.A', 'Informatika: příprava prezentace', NULL, NULL),
    (5, 6, CURDATE() - INTERVAL 20 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() - INTERVAL 20 DAY + INTERVAL '8:45' HOUR_MINUTE, '7.B', 'Angličtina: slovíčkový kvíz', NULL, NULL),
    (6, 7, CURDATE() - INTERVAL 18 DAY + INTERVAL '9:00' HOUR_MINUTE, CURDATE() - INTERVAL 18 DAY + INTERVAL '10:30' HOUR_MINUTE, '8.A', 'Dějepis: virtuální prohlídka muzea', NULL, NULL),
    (7, 8, CURDATE() - INTERVAL 14 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() - INTERVAL 14 DAY + INTERVAL '15:00' HOUR_MINUTE, '9.B', 'Projektový den: natáčení reportáže', NULL, NULL),
    (8, 2, CURDATE() - INTERVAL 12 DAY + INTERVAL '10:00' HOUR_MINUTE, CURDATE() - INTERVAL 12 DAY + INTERVAL '10:45' HOUR_MINUTE, '6.A', 'Matematika: procvičování násobilky', NULL, NULL),
    (9, 9, CURDATE() - INTERVAL 10 DAY + INTERVAL '11:00' HOUR_MINUTE, CURDATE() - INTERVAL 10 DAY + INTERVAL '12:30' HOUR_MINUTE, '7.C', 'Fyzika: měření hluku aplikací', NULL, NULL),
    (10, 4, CURDATE() - INTERVAL 7 DAY + INTERVAL '8:50' HOUR_MINUTE, CURDATE() - INTERVAL 7 DAY + INTERVAL '9:40' HOUR_MINUTE, '8.C', 'Přírodopis: fotografování preparátů', NULL, NULL),
    (11, 1, CURDATE() - INTERVAL 5 DAY + INTERVAL '13:00' HOUR_MINUTE, CURDATE() - INTERVAL 5 DAY + INTERVAL '14:30' HOUR_MINUTE, 'kroužek', 'Kroužek robotiky: programování robota', NULL, NULL),
    (12, 5, CURDATE() - INTERVAL 3 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() - INTERVAL 3 DAY + INTERVAL '9:40' HOUR_MINUTE, '9.A', 'Informatika: test v online formuláři', NULL, NULL),
    (13, 6, CURDATE() - INTERVAL 2 DAY + INTERVAL '10:00' HOUR_MINUTE, CURDATE() - INTERVAL 2 DAY + INTERVAL '11:00' HOUR_MINUTE, '7.B', 'Angličtina: poslech s nahrávkami', CURDATE() - INTERVAL 4 DAY + INTERVAL '15:00' HOUR_MINUTE, 6),
    (14, 7, CURDATE() - INTERVAL 1 DAY + INTERVAL '12:00' HOUR_MINUTE, CURDATE() - INTERVAL 1 DAY + INTERVAL '13:00' HOUR_MINUTE, '6.B', 'Dějepis: časová osa', NULL, NULL),
    (15, 2, CURDATE() + INTERVAL 1 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() + INTERVAL 1 DAY + INTERVAL '8:45' HOUR_MINUTE, '7.A', 'Matematika: grafy funkcí', NULL, NULL),
    (16, 3, CURDATE() + INTERVAL 1 DAY + INTERVAL '10:00' HOUR_MINUTE, CURDATE() + INTERVAL 1 DAY + INTERVAL '11:40' HOUR_MINUTE, '8.B', 'Zeměpis: skupinová práce s atlasem', NULL, NULL),
    (17, 4, CURDATE() + INTERVAL 2 DAY + INTERVAL '8:50' HOUR_MINUTE, CURDATE() + INTERVAL 2 DAY + INTERVAL '9:40' HOUR_MINUTE, '6.C', 'Přírodopis: herbář v aplikaci', NULL, NULL),
    (18, 5, CURDATE() + INTERVAL 2 DAY + INTERVAL '9:40' HOUR_MINUTE, CURDATE() + INTERVAL 2 DAY + INTERVAL '10:30' HOUR_MINUTE, '9.A', 'Informatika: úprava fotografií', NULL, NULL),
    (19, 6, CURDATE() + INTERVAL 2 DAY + INTERVAL '12:00' HOUR_MINUTE, CURDATE() + INTERVAL 2 DAY + INTERVAL '13:30' HOUR_MINUTE, '7.B', 'Angličtina: tvorba komiksu', NULL, NULL),
    (20, 7, CURDATE() + INTERVAL 3 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() + INTERVAL 3 DAY + INTERVAL '9:40' HOUR_MINUTE, '8.A', 'Dějepis: práce s digitálním archivem', NULL, NULL),
    (21, 8, CURDATE() + INTERVAL 4 DAY + INTERVAL '9:00' HOUR_MINUTE, CURDATE() + INTERVAL 4 DAY + INTERVAL '10:00' HOUR_MINUTE, '9.B', 'Čeština: čtení e-knih', NULL, NULL),
    (22, 2, CURDATE() + INTERVAL 5 DAY + INTERVAL '11:00' HOUR_MINUTE, CURDATE() + INTERVAL 5 DAY + INTERVAL '12:00' HOUR_MINUTE, '6.A', 'Matematika: geometrické konstrukce', NULL, NULL),
    (23, 3, CURDATE() + INTERVAL 6 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL '15:30' HOUR_MINUTE, '7.C', 'Projektový den: mapování okolí školy', NULL, NULL),
    (24, 4, CURDATE() + INTERVAL 7 DAY + INTERVAL '10:00' HOUR_MINUTE, CURDATE() + INTERVAL 7 DAY + INTERVAL '10:45' HOUR_MINUTE, '8.C', 'Přírodopis: pozorování mikroskopem s kamerou', NULL, NULL),
    (25, 5, CURDATE() + INTERVAL 8 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() + INTERVAL 8 DAY + INTERVAL '9:00' HOUR_MINUTE, '9.A', 'Informatika: online soutěž', CURDATE() - INTERVAL 1 DAY + INTERVAL '9:00' HOUR_MINUTE, 1),
    (26, 1, CURDATE() + INTERVAL 9 DAY + INTERVAL '13:00' HOUR_MINUTE, CURDATE() + INTERVAL 9 DAY + INTERVAL '14:30' HOUR_MINUTE, 'sborovna', 'Školení učitelů: práce s tablety ve výuce', NULL, NULL),
    (27, 6, CURDATE() + INTERVAL 10 DAY + INTERVAL '8:50' HOUR_MINUTE, CURDATE() + INTERVAL 10 DAY + INTERVAL '9:40' HOUR_MINUTE, '9.A', 'Angličtina: nahrávání rozhovorů', NULL, NULL),
    (28, 7, CURDATE() + INTERVAL 12 DAY + INTERVAL '10:00' HOUR_MINUTE, CURDATE() + INTERVAL 12 DAY + INTERVAL '11:40' HOUR_MINUTE, '6.B', 'Dějepis: tvorba myšlenkové mapy', NULL, NULL),
    (29, 8, CURDATE() + INTERVAL 14 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() + INTERVAL 14 DAY + INTERVAL '9:00' HOUR_MINUTE, '7.A', 'Čeština: diktát v aplikaci', NULL, NULL),
    (30, 2, CURDATE() + INTERVAL 16 DAY + INTERVAL '9:00' HOUR_MINUTE, CURDATE() + INTERVAL 16 DAY + INTERVAL '10:30' HOUR_MINUTE, '8.B', 'Matematika: statistika ze školního průzkumu', NULL, NULL),
    (31, 3, CURDATE() + INTERVAL 20 DAY + INTERVAL '12:00' HOUR_MINUTE, CURDATE() + INTERVAL 20 DAY + INTERVAL '13:00' HOUR_MINUTE, '9.C', 'Zeměpis: tvorba vlastní mapy', NULL, NULL),
    (32, 4, CURDATE() + INTERVAL 30 DAY + INTERVAL '8:00' HOUR_MINUTE, CURDATE() + INTERVAL 30 DAY + INTERVAL '15:00' HOUR_MINUTE, '7.B', 'Projektový den: les kolem nás', NULL, NULL);

-- Rezervace vznikly vždy tři dny před svým začátkem, budoucí tři dny před importem
UPDATE rezervace SET vytvoreno = LEAST(zacatek, CURDATE()) - INTERVAL 3 DAY;

-- Vazby rezervace ↔ zařízení
INSERT INTO rezervace_zarizeni (rezervace_id, zarizeni_id) VALUES
    -- 1
    (1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
    -- 2
    (2, 11), (2, 12), (2, 13),
    -- 3
    (3, 16), (3, 14),
    -- 4
    (4, 1),
    -- 5
    (5, 2), (5, 3),
    -- 6
    (6, 4),
    -- 7
    (7, 5), (7, 6), (7, 7), (7, 8),
    -- 8
    (8, 9),
    -- 9
    (9, 10),
    -- 10
    (10, 16), (10, 13),
    -- 11
    (11, 11),
    -- 12
    (12, 1), (12, 2), (12, 3), (12, 4), (12, 5), (12, 6),
    -- 13
    (13, 7),
    -- 14
    (14, 12),
    -- 15
    (15, 1), (15, 2),
    -- 16
    (16, 3), (16, 4), (16, 5), (16, 6), (16, 7), (16, 8), (16, 9), (16, 10), (16, 11), (16, 12),
    -- 17
    (17, 1),
    -- 18
    (18, 1),
    -- 19
    (19, 2), (19, 3), (19, 4),
    -- 20
    (20, 5),
    -- 21
    (21, 6), (21, 7),
    -- 22
    (22, 8),
    -- 23
    (23, 9), (23, 10), (23, 11),
    -- 24
    (24, 12),
    -- 25
    (25, 13),
    -- 26
    (26, 1), (26, 2), (26, 3), (26, 4), (26, 5), (26, 6), (26, 7), (26, 8),
    -- 27
    (27, 13),
    -- 28
    (28, 1), (28, 2), (28, 3),
    -- 29
    (29, 4),
    -- 30
    (30, 5), (30, 6), (30, 7), (30, 8), (30, 9),
    -- 31
    (31, 10),
    -- 32
    (32, 11), (32, 12), (32, 13);
