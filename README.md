# F1 Pool 2027 – versie 7

Volledig PHP/MySQL-installatiepakket. Versie 7 herstelt de compacte donkerblauwe/rode layout met het beheer in tabbladen en voegt de nieuwe accountflow per e-mail toe.

## Nieuw in versie 7

- Een administrator maakt gebruikers aan in **Beheer → Gebruikers**.
- Een nieuw account is standaard ingeschakeld, maar heeft nog geen wachtwoord.
- De nieuwe gebruiker ontvangt een e-mail van `info@baan8.nl` met een eenmalige bevestigingslink.
- De bevestigingslink is 48 uur geldig; daarna kan een administrator de uitnodiging opnieuw versturen.
- Een bestaande gebruiker kan via **Wachtwoord vergeten?** een eenmalige resetlink aanvragen.
- Resetlinks zijn één uur geldig.
- De publieke resetpagina geeft altijd dezelfde reactie, zodat niet zichtbaar is of een e-mailadres bestaat.
- Uitnodigingen, resetlinks en SMTP-testmails worden gelogd zonder de geheime token te bewaren.
- De beheerder kan vanaf het tabblad **Externe data & e-mail** een SMTP-testmail sturen.
- Afzender en standaard SMTP-gebruikersnaam zijn ingesteld op `info@baan8.nl`.

## Vereisten

- PHP 8.1 of hoger
- MySQL 8.0 of hoger
- PHP-extensies: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`
- HTTPS op de website
- SMTP-inloggegevens uit het Cloud86-klantenpaneel

## Nieuwe installatie

1. Maak de MySQL-database `db_f1` aan.
2. Importeer `database/install_complete.sql`.
3. Kopieer `.env.example` naar `.env`.
4. Vul de database- en SMTP-gegevens in `.env` in.
5. Upload het pakket naar de webserver.
6. Geef `uploads/avatars/` schrijfrechten voor de PHP-gebruiker, bijvoorbeeld `750` of volgens de Cloud86-instructies.
7. Initialiseer de externe gegevens via SSH:

   ```bash
   php scripts/reinitialize_external_data.php --current
   php scripts/reinitialize_external_data.php --all
   ```

   `--current` synchroniseert kalender, circuits, teams en coureurs. `--all` haalt daarnaast de historische standen van 1950 t/m 2026 op. Dit kan enige tijd duren.

8. Log in met:
   - gebruikersnaam: `admin`
   - wachtwoord: `admin`
9. Wijzig het standaardwachtwoord onmiddellijk via **Mijn profiel**.
10. Open **Beheer → Externe data & e-mail** en stuur een SMTP-testmail.

Bij de eerste succesvolle login van het standaardaccount wordt de tijdelijke SHA-256-hash automatisch vervangen door `password_hash()` van PHP. Het scherm blijft vragen het standaardwachtwoord te wijzigen.

## Upgrade vanaf versie 6

1. Maak een volledige back-up van database, websitebestanden en `uploads/`.
2. Test de upgrade eerst op een kopie van de website.
3. Importeer `database/migrate_from_v6.sql`.
4. Vervang de applicatiebestanden door versie 7, maar behoud je eigen `.env` en uploads.
5. Voeg de SMTP-variabelen uit `.env.example` toe aan je bestaande `.env`.
6. Test inloggen, gebruikersbeheer, uitnodiging en wachtwoordreset.

Het migratiescript gebruikt `ADD COLUMN IF NOT EXISTS`, beschikbaar in recente MySQL 8-releases. Als de Cloud86-server een oudere 8.0-build gebruikt, controleer dan eerst welke kolommen al bestaan en voer alleen de ontbrekende `ALTER TABLE`-onderdelen uit.

## SMTP-configuratie voor baan8.nl bij Cloud86

De afzender staat vast op:

```dotenv
SMTP_FROM_EMAIL="info@baan8.nl"
SMTP_FROM_NAME="Baan8 F1 Pool"
SMTP_USERNAME="info@baan8.nl"
```

Neem de **exacte SMTP-host, poort en versleuteling** over uit het Cloud86-klantenpaneel. Het voorbeeld gebruikt:

```dotenv
SMTP_HOST="mail.baan8.nl"
SMTP_PORT=587
SMTP_ENCRYPTION="tls"
```

Als Cloud86 voor dit pakket poort 465 voorschrijft, gebruik dan:

```dotenv
SMTP_PORT=465
SMTP_ENCRYPTION="ssl"
```

Plaats het echte mailboxwachtwoord alleen in `.env`. Commit of deel dat bestand niet. De ingebouwde SMTP-client ondersteunt AUTH LOGIN met STARTTLS of directe TLS.

## Accountflow

### Nieuwe gebruiker

1. Administrator vult gebruikersnaam, e-mailadres en rol in.
2. Account wordt actief opgeslagen zonder wachtwoord.
3. Een willekeurige token van 32 bytes wordt gemaakt; alleen de SHA-256-hash staat in MySQL.
4. De gebruiker ontvangt een link naar `set-password.php`.
5. Na instellen van een sterk wachtwoord wordt het account bevestigd en wordt de token ongeldig.

### Bestaande gebruiker

1. Gebruiker opent `forgot-password.php`.
2. Bij een actief bestaand account wordt maximaal één resetmail per tien minuten gemaakt.
3. De link is één uur geldig en slechts één keer bruikbaar.
4. Na opslaan worden alle andere openstaande accounttokens van die gebruiker ongeldig.

Wachtwoorden moeten minimaal 12 tekens bevatten, met een hoofdletter, kleine letter en cijfer.

## Beheer-tabbladen

- **Resultaten** – eindpositie per coureur via pulldown, inclusief DNS, DNF en N/A; top 3 teams voor race/Sprintrace; automatische herberekening.
- **Gebruikers** – aanmaken, profiel aanpassen, rol wijzigen, in-/uitschakelen, uitnodiging opnieuw sturen en resetlink sturen.
- **Changelog** – alleen zichtbaar voor administrators.
- **Externe data & e-mail** – SMTP-test, e-maillogboek en synchronisatie-instructies.

## Onderhoud

Punten handmatig opnieuw berekenen:

```bash
php scripts/recalculate_scores.php
```

Eén historisch seizoen opnieuw laden:

```bash
php scripts/reinitialize_external_data.php --season=2026
```

Ruim periodiek verlopen tokens op:

```sql
DELETE FROM account_tokens
WHERE expires_at < DATE_SUB(NOW(), INTERVAL 30 DAY);
```

## Veiligheid

- PDO prepared statements
- CSRF-tokens voor alle mutaties
- sessie-ID wordt vernieuwd bij in- en uitloggen
- wachtwoorden via `password_hash()` / `password_verify()`
- tokens via `random_bytes(32)`; alleen gehashte tokens in de database
- generieke reactie bij wachtwoordreset
- server-side rolcontrole op alle beheerfuncties
- bescherming van de laatste actieve administrator
- uploadcontrole en centrale uitsnede naar exact 256×256 WebP

## Testen op hosting

De pakketstructuur, interne verwijzingen, SQL-tabellen en beveiligingsflows zijn statisch gecontroleerd. Een echte SMTP-, PHP-, MySQL- en GD-test moet op de Cloud86-testomgeving worden uitgevoerd, omdat de bouwomgeving geen PHP/MySQL-runtime bevatte.
