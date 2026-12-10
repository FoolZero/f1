# F1 2027 Pool — versie 6

Complete PHP/MySQL-website voor de Formule 1-pool van 2027. Dit is een **volledige nieuwe installatie**, niet alleen een upgradepatch.

## Nieuw in versie 6

- Alle externe gegevens zijn opnieuw opgebouwd op basis van de stand van **10 december 2026**.
- De officiële kalender bevat 24 Grands Prix en 10 Sprintweekenden.
- De 24 officiële lokale race- en kwalificatietijden zijn opgenomen.
- Het volledige 2027-grid bevat 11 teams en 22 coureurs met startnummers.
- Historische coureurs- en constructeursstanden (1950–2026) kunnen volledig opnieuw worden opgehaald.
- Beheer heeft een nieuw tabblad **Externe data** en een veilige CLI-herinitialisatie.
- Herinitialisatie van kalender/grid gebruikt upserts en behoudt bestaande gebruikers, voorspellingen en uitslagen.

## Systeemeisen

- PHP 8.1+ met `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `json` en `openssl`
- MySQL 8.0+
- Uitgaande HTTPS-toegang naar `api.jolpi.ca` voor historische import
- Schrijfrechten op `uploads/avatars/`

## Nieuwe installatie

1. Maak een lege MySQL-database aan (standaardnaam `db_f1`).
2. Importeer `database/install_complete.sql`. Dit maakt het schema aan en initialiseert direct de actuele 2027-kalender, teams en coureurs. Gebruik `database/schema.sql` alleen als je bewust een leeg extern-datamodel wilt.
3. Stel omgevingsvariabelen in of pas `config.php` aan: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `APP_BASE_URL`, `APP_TIMEZONE`.
4. Upload alle bestanden en geef de webserver schrijfrechten op `uploads/avatars/`.
5. Initialiseer daarna alle historische externe gegevens via SSH. Dit vernieuwt ook de reeds geladen 2027-data:

   ```bash
   php scripts/reinitialize_external_data.php --all
   ```

   Voor alleen kalender en grid:

   ```bash
   php scripts/reinitialize_external_data.php --current
   ```

   Voor één historisch seizoen:

   ```bash
   php scripts/reinitialize_external_data.php --season=2026
   ```

6. Log in met **admin / admin** en wijzig onmiddellijk het wachtwoord. Het standaardaccount wordt met een eenmalige wijzigingswaarschuwing aangemaakt.

> De volledige historische import doet 154 HTTPS-verzoeken (coureurs en constructeurs per seizoen) en kan enkele minuten duren. Draai deze via CLI, niet in een browser. Bij een tijdelijk mislukte bron kun je hetzelfde commando veilig opnieuw uitvoeren.

## Externe data opnieuw initialiseren

- **Beheer → Externe data → 2027-kalender en grid**: upsert de meegeleverde, gecontroleerde 2027-brondata; gebruikersdata blijft behouden.
- **Beheer → Externe data → Historisch seizoen**: vervangt één lokaal historisch seizoen door een nieuwe Jolpica-import.
- `php scripts/reinitialize_external_data.php --all`: vernieuwt kalender/grid, wist de volledige historische cache en importeert 1950–2026 opnieuw.
- Elke synchronisatie wordt geregistreerd in `external_syncs`; adminwijzigingen staan in de admin-only changelog.

## Belangrijkste functies

- Registratie, inloggen, rollen (`user` en `admin`) en accountstatus.
- Profiel en wachtwoord wijzigen; avatars centraal uitgesneden naar exact 256×256 px.
- Voorspellingen tot de startdeadline van het raceweekend.
- Top 3 per Sprintkwalificatie, Sprintrace, kwalificatie en race; top 3 teams voor Sprint- en racepunten.
- Dubbele coureurs/teams per onderdeel geblokkeerd in browser, PHP en MySQL.
- Voorspellingen van andere deelnemers bekijken.
- Resultatenbeheer voor alle coureurs met posities 1–22, DNS, DNF en N/A.
- Automatische puntentelling en ranglijsten per weekend en totaal.
- Gebruikersbeheer, roltoekenning, profielbewerking en bescherming van de laatste actieve administrator.
- Admin-only changelog.
- Historische coureurs- en constructeursstanden, standaard geopend op 2026.

## Puntentelling

- 1 punt als een voorspelde coureur in de werkelijke top drie staat.
- 1 extra punt voor exact de juiste positie.
- 1 punt voor een team op exact de juiste positie in de top drie.
- Een onderdeel wordt pas berekend wanneer de volledige werkelijke top drie is ingevoerd.

## Databronnen

- Kalender en Sprintweekenden: Formula 1, `https://www.formula1.com/en/racing/2027` en de FIA/F1-aankondiging van 16 september 2026.
- Starttijden: Formula 1, publicatie van 9 december 2026.
- Grid: Formula 1, bevestigde line-up van 26 november 2026; coureursnummers gecontroleerd op officiële coureurspagina's en gepubliceerde gridinformatie.
- Historische standen: Jolpica F1, Ergast-compatibele API, `https://api.jolpi.ca/ergast/f1/`.

## Veiligheid en productie

- Zet `config.php` buiten versiebeheer of gebruik uitsluitend omgevingsvariabelen.
- Forceer HTTPS, wijzig het adminwachtwoord en verwijder schrijfrechten waar die niet nodig zijn.
- Voor Nginx: blokkeer directe webtoegang tot `config.php`, `data/`, `database/`, `inc/`, `scripts/` en bestanden met extensies `.sql`, `.json`, `.md` en `.txt`. Voor Apache levert het pakket hiervoor een `.htaccess` mee.
- Maak voor iedere upgrade een database- en uploadback-up.
- De code is statisch gecontroleerd. Voer vóór productie een functionele test uit op de daadwerkelijke PHP 8.1+/MySQL 8-hosting.
