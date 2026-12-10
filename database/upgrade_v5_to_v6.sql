USE db_f1;
-- Versie 6 is bewust een volledige herbouw. Gebruik dit bestand alleen als markering:
-- 1. maak een volledige back-up;
-- 2. installeer schema.sql in een nieuwe database;
-- 3. migreer uitsluitend gebruikersdata na controle van kolomnamen;
-- 4. voer scripts/reinitialize_external_data.php --all uit.
SELECT 'Installeer v6 in een nieuwe database; automatische migratie is niet veilig zonder de oorspronkelijke v5-bron.' AS instruction;
