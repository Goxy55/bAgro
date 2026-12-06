# bAgro — Agro portal

Portal za poljoprivrednu proizvodnju. Funkcionalna lokalna aplikacija na srpskoj latinici za odvojena gazdinstva, ostvarenu proizvodnju, obračunsku maržu, poslovne događaje i ostvareni novčani tok. Aplikacija je samostalna i nalazi se u korenu repozitorijuma `Goxy55/bAgro`.

## Testiranje preko jednog linka

Pripremljena je **[objava sa GitHub-a na Render](https://render.com/deploy?repo=https://github.com/Goxy55/bAgro)**, sa aplikacijom i zasebnim PostgreSQL-om. Vlasnik prvo pregleda i potvrđuje plaćene resurse: osnovne instance su oko **13 USD mesečno** prema cenovniku od 29.10.2026, uz eventualni porez i dodatnu potrošnju. Korisnik je objavio testnu aplikaciju na https://agro-portal-test.onrender.com/; verzija na toj adresi zavisi od uspešnog Render deploy-a. [Koraci za vlasnika](docs/RENDER.md) i [kratko uputstvo za testere](docs/USER-TESTING.md).

Posle objave svaki tester otvara isti HTTPS link i pravi svoj nalog/gazdinstvo. Nisu potrebni terminal, instalacija ili GitHub nalog testera. Za prvi krug mogu se testirati forme i nacrti; potpuni obračuni zahtevaju prethodno administratorsko odobrenje aktuelnih normativa i proverene kurseve.

## Pokretanje

Potrebni su Node.js **22.12+** (provereno na 24.19.0) i npm. Verzije paketa su tačno zaključane u `package.json` i `package-lock.json`. Za ponovnu ekstrakciju izvornog Excela potreban je Python 3.10+ i `openpyxl==3.1.5`; generisani inventar je već uključen.

```sh
cd /workspace/bAgro
npm ci
cp .env.example .env
npm run dev
```

Otvorite aplikaciju na portu **3000** u svom lokalnom okruženju. Razvojni server i API rade u istom procesu. Registrujte nalog (lozinka najmanje 12 znakova), zatim otvorite gazdinstvo. Nema ugrađenog zajedničkog naloga, test gazdinstva ili savremenih cena. Razvojni auth secret automatski se generiše lokalno u ignorisanom `data/auth-secret`; ne ulazi u repozitorijum.

Prvi start automatski primenjuje migraciju i idempotentno uvozi 88 arhivskih predložaka. Izvorne cene 2017 **nisu aktivne**. Nedostatak aktivnog normativa ili kursa prikazuje se kao nepotpun obračun; ne pretpostavljaju se nule.

### Administrator

Zaustavite razvojni server pre CLI rada sa ugrađenom bazom. Postavite `ADMIN_EMAIL`, `ADMIN_PASSWORD` i opciono `ADMIN_NAME` preko bezbednog okruženja, pa pokrenite `npm run admin`. Lozinka mora imati najmanje 12 znakova. Za postojeći nalog dodeljuje se uloga, bez promene njegove lozinke. Ne upisujte lozinke u Git ili javne logove.

Ako ste nalog već registrovali u aplikaciji, operater može dodeliti ulogu bez unosa lozinke: `npm run admin -- --existing vas-email@example.com`. Ova komanda ne pravi nalog i ne menja lozinku; radnja ulazi u audit evidenciju. Uz zaseban PostgreSQL može se izvršiti dok aplikacija radi.

Administrator zatim u aplikaciji:

1. Otvara zajednički dinarski cenovnik sa nazivom i periodom za ceo katalog.
2. Priprema predloge iz STIPS/RZS i javnih cenovnika jednim dugmetom, uz jednu cenu goriva. Dopunjava nedostajuće inpute zajednički; cene 2017. ostaju arhiva.
3. Potvrđuje jedinice, vremensku osnovu, nezavisne hranidbene blokove i alternative. Neprimenljive stavke isključuje sa razlogom; nulte cene potvrđuje razlogom.
4. Posebno potvrđuje jedinicu vreća za šampinjone. Za rasad zadržava odgovarajuću referentnu seriju.
5. Grupno aktivira spremne modele; nepotpuni ostaju za dopunu. Aktivna verzija se ne uređuje direktno; za izmenu pravi novu verziju i arhivira prethodnu.
6. Po potrebi unosi proverene NBS liste za EUR konverziju. RSD poslovanje i RSD normativi rade bez kursa; EUR ostaje opcioni zahtev, uz istorijske liste.

Nalog sa globalnom admin ulogom **ne dobija automatski pristup privatnim farmama**. Autorizacija se proverava preko stvarnog članstva u svakoj API putanji i izvozu. Klijentov `farm_id` ne određuje pristup.

### Kumulativna ulaganja po mesecima

**Zalihe na parceli** automatski obračunavaju odobrenu cenu × normiranu potrošnju × evidentiranu površinu do izabranog meseca. Potvrđena pravila uključuju pripremu prethodne godine, nasleđivanje meseca iz bloka i prednost usaglašene izvorne raspodele; ravnomerna podela je rezervno pravilo. Isti iznos se ne ponavlja pri prenosu mesečnog stanja. Prinos nije uslov; normativno ulaganje, zaliha u zemlji i stvarni novčani tok ostaju zasebni. Dostupni su PDF/XLSX i nepromenljivi mesečni snimci. [Postupak, formule i izvorna neslaganja](docs/MESECNA-ULAGANJA.md).

### Zajednički unos cena po kulturama

U **Administracija → Zajednički cenovnik** napravite jedan imenovani cenovnik za ceo katalog. Svih 88 predložaka uključeno je bez biranja kultura. Unesite nedostajuće cene jednom u zajedničkoj tabeli; raspoređuju se na sve odgovarajuće karte. Jedna grupna potvrda aktivira spremne proizvodnje, dok ostale ostaju u nacrtu. Nerešene jedinice, alternative i hranidbene osnove ostaju konkretni nalazi pre aktiviranja. [Postupak za administratora](docs/ZAJEDNICKI-CENOVNIK.md).

**Mašinske operacije** imaju jedno zasebno polje za cenu goriva po litru u celom cenovniku. Operacije zadržavaju različite normirane potrošnje; nejasne usluge i potvrđene druge jedinice ostaju odvojene. [Postupak i izvorni obuhvat](docs/MASINSKE-OPERACIJE.md).

**Pripremi cene iz izvora** proverava STIPS/RZS i javne cenovnike Ratar, Poljokomerc i Hemoslavija, sa poreklom, pakovanjem i datumom provere. [Javni izvori i ograničenja](docs/JAVNE-CENE.md). STIPS i RZS nude referentne cene uz zapamćene veze materijala. STIPS ima prednost; odgovarajuće RZS godišnje otkupne cene mogu se izričito odobriti za seme/hranu gde nema STIPS kandidata. Potrebna je potvrda izvorne jedinice i vrste reference. RZS indeksi nisu jedinične cene. [STIPS postupak](docs/STIPS-INPUTI.md), [RZS obuhvat i ograničenja](docs/RZS-CENE.md).

Naknadni unos NBS kursa automatski dopunjava nerešene RSD cene u nacrtima, bez ponovnog unosa. Trag obračuna prikazuje kurs i traženi datum nezavisno od kompletnosti normativa. Aktivne verzije i istorijski snapshot-i ostaju sačuvani.

### Standardni rad

- Unesite ostvarenu površinu/broj grla i količinu proizvoda. Nacrt može biti nepotpun; završena evidencija pravi količinski ulaz na zalihu.
- Prodaja smanjuje zalihu. Početno stanje/korekcija zahteva obrazloženje. Interni prenos uparuje izlaz i ulaz atomski, uz sledljivi trošak.
- Stvarne troškove unesite opciono. „Nabavka zalihe“ prenosi vrednost u zalihu i ne duplira rashod pri kasnijoj potrošnji. Normativna veza ne menja odobreni katalog.
- Uplate/isplate unesite zasebno, uključujući delimična plaćanja. Novčani tok nikada ne nastaje iz normativa.
- Potvrdite kompletnost stvarne evidencije tek kada je završena. Neprodati deo znači privremen ciklus.
- Izveštaj može obuhvatiti farmu ili jednu proizvodnju. PDF i XLSX računaju se serverom; sačuvani snapshot čuva model i kurs i može se ponovo izvesti bez menjanja istorije.

## STIPS bilteni

Integrisan je modul **Administracija → STIPS bilteni**: ručni PDF/HTML uvoz, izdvajanje tabela, mapiranje kolona mesta, pregled i eksplicitna objava lokalnih cena, istorija i povlačenje. Odobreni podaci su u **Tržište Srbije → STIPS · lokalne cene**. Automatski preuzimač i raspored su implementirani i početno isključeni; živo preuzimanje PDF biltena kroz ovaj automatski tok još nije potvrđeno (XLS/XLSX inputi su provereni zasebnim adapterom). Nema plaćenog servisa ili API ključa. Detaljno [STIPS uputstvo i ograničenja](docs/STIPS.md).

Migracija `002_stips.sql` dodaje tabele bez resetovanja postojeće baze. Originalni bilteni se čuvaju u bazi i ulaze u postojeći backup. Samo administrator može uvoziti, menjati i objavljivati referentne cene; to ne menja normative ili privatno poslovanje gazdinstava.

**Administracija → STIPS · cene inputa** preuzima originalne XLS/XLSX cenovnike pesticida, mineralnih đubriva i semena. Izvorne cene se mogu izričito izabrati u zajedničkom cenovniku uz proveru proizvoda/pakovanja; RSD cenovnik ne zahteva NBS kurs, a EUR konverzija koristi listu za izvorni period. Živo preuzimanje je provereno za svih 21 pronađenih cenovnika 2024–2026; 13.342 brojčane cene, bez automatskog aktiviranja normativa. Migracija `003_stips_inputs.sql` čuva original i svaki izvorni zapis. [Uputstvo za prikupljanje i primenu](docs/STIPS-INPUTI.md).

## RZS nacionalna statistika

Potvrđeno je preuzimanje šest zvaničnih RZS JSON skupova (39.087 zapisa). Godišnji nacionalni podaci o biljnoj proizvodnji i bilansu stoke podržani su kroz proverljiv uvoz: 202 serije i 4.313 opažanja, sa odvojenim datumom ažuriranja skupa i nepoznatim datumom pojedinačne objave. Preuzimanje: `npm run collect:rzs`; uvoz, posle backupa i zaustavljanja PGlite servera: `npm run import:rzs -- --archive data/rzs`. [Postupak i metodologija](docs/RZS.md).

## Baza i migracije

Podrazumevano se koristi **PGlite 0.5.11**, pravi ugrađeni PostgreSQL, trajno u `data/postgres`. To je lokalni režim sa **jednim procesom**. Zaključavanje sprečava paralelno otvaranje baze iz CLI-ja i servera; posle naglog prekida sačekajte 10 sekundi za zastareli lock. Ne pokrećite dve instance nad istim direktorijumom.

Za odvojeni PostgreSQL servis podesite `DATABASE_URL`, a za TLS `DATABASE_SSL=true` i odgovarajući sistemski CA. `pg` Pool i Drizzle koriste isti relacioni model/migraciju. Lokalno je proverena produkciona aplikacija sa zasebnim PostgreSQL 18: migracije, javni uvoz, autentikacija, dve farme, obračuni, izvoz i očuvanje podataka posle restarta. Konkretna Render mreža/TLS/proxy i javna objava čekaju operativnu proveru. Render konfiguracija koristi privatnu internu vezu u istom regionu; ne isključujte proveru sertifikata na javnim vezama. Za višestruke server instance koristite pouzdan pool, distribuiran rate limit i kontrolisan migracioni korak.

SQL migracije su u `migrations/`; `schema_migrations` prati izvršenje. Tabele obuhvataju autentikaciju, farme/članstva, izvorne sheetove, predloške i verzije, proizvodne periode, poslovne događaje, plaćanja, tri vrste evidencije zaliha, uparene prenose, potrošnju, kurseve, snapshot-e, statističke izvore/opažanja/revizije, kupce/ponude/zahteve i audit log. Privatne tabele imaju `farm_id`; složeni strani ključevi sprečavaju povezivanje tuđeg perioda/događaja. Autoritativna autorizacija je aplikaciona, ne PostgreSQL RLS; direktan pristup bazi poveravati samo operateru servera.

### WordPress plugin

Za sajtove na WordPress-u postoji plugin-poveziva (`wordpress-plugin/`): prikazuje portal na stranici (`[agro_portal]`), proverava vezu i dozvolu ugradnje. Aplikacija ostaje zaseban servis; razvija se u istom repozitorijumu, a ZIP plugina pravi `npm run build:wp-plugin` (i CI). [Postavljanje, kolačići i ograničenja](docs/WORDPRESS.md).

### Unos i praćenje proizvodnje

Nova proizvodnja se unosi u tri koraka (vrsta, kultura, količina) uz odmah prikazan ukupan trošak i trošak do danas, a pregled proizvodnji prikazuje trošak po kartici i zbirno. Prodaja se unosi kao količina × cena po jedinici, a naplata (uključujući rokove i avans) vodi se po proizvodnji. [Postupak i način obračuna](docs/UNOS-PROIZVODNJE.md).

### Fiksni kurs i procena uticaja

Administrator može uneti fiksni (interni) kurs za period, koji je u obračunu jasno označen i ima manji prioritet od zvaničnog NBS kursa. Pregled gazdinstva prikazuje karticu sa procenom koliko vrede nedostajući i nepotvrđeni podaci (kurs, nacrti, neprodata količina). [Postupak i formule](docs/KURS-I-PROCENA.md).

### Procena cene po sličnom artiklu

Za stavke bez STIPS/RZS cene administrator može dobiti procenu po sličnom artiklu (isti sastav ili naziv), sa ocenom sličnosti i orijentirom grupe. Procena se primenjuje samo uz izričitu potvrdu, upisuje se u nacrt sa oznakom i prikazuje na Pregledu. [Postupak i ograničenja](docs/PROCENA-CENA.md).

### Članovi, izvoz i brisanje naloga

Gazdinstvo može imati više korisnika (vlasnik, član koji unosi podatke, pregled bez izmena) preko pozivnica; svaki nalog može sam da izveze svoje podatke i da obriše nalog uz anonimizaciju. [Uloge, pozivnice i ograničenja](docs/CLANOVI-I-PRIVATNOST.md).

### Audit evidencija i greške

`audit_log` beleži izmene, odbijen pristup gazdinstvu, izvoze i administratorske radnje; obična čitanja se ne beleže. Zapisi stariji od `AUDIT_RETENTION_DAYS` (podrazumevano 365, `0` isključuje brisanje) brišu se jednom dnevno. Neočekivane greške vraćaju HTTP 500 sa generičkom porukom i `requestId`; pun zapis je u logu servera pod istim ID-jem (zaglavlje `X-Request-Id`). Poslovne greške ostaju 422 sa porukom za korisnika. Za spoljni PostgreSQL pool se podešava sa `DB_POOL_MAX`, `DB_IDLE_TIMEOUT_MS`, `DB_CONNECT_TIMEOUT_MS` i `DB_STATEMENT_TIMEOUT_MS`.

Dodatno: rute `/api/report`, `/api/export/*` i `/api/snapshots` ograničene su na 20 zahteva u minuti po korisniku (HTTP 429, u memoriji jedne instance); u produkciji se šalju `Content-Security-Policy` i, uz HTTPS `APP_URL`, `Strict-Transport-Security`; odgovori se kompresuju. SQL fajlovi iz `migrations/` izvršavaju se po imenu, a kod spoljnog PostgreSQL-a uz advisory lock, pa dve instance ne migriraju istovremeno. `vite` se učitava samo u razvoju.

### Backup / restore

Za ugrađeni PostgreSQL **zaustavite server**:

```sh
npm run backup
# Postavite RESTORE_FILE na dobijeni .tar.gz, a RESTORE_DATA_DIR na NOV prazan direktorijum.
npm run restore
```

Backup je u `data/backups` (ili `BACKUP_DIR`) sa SHA-256 kontrolom. Restore proverava kontrolnu sumu, odbija neprazan direktorijum, učitava bazu i proverava čitanje tabela. Zatim postavite `DATA_DIR` na vraćeni direktorijum i pokrenite server. Originalna baza se ne briše/prepisuje. Backup sadrži privatne poslovne podatke i hash-eve lozinki; čuvajte ga privatno. Uz bazu čuvajte i isti `BETTER_AUTH_SECRET` i konfiguraciju van Gita.

Za spoljni PostgreSQL `npm run backup` koristi instalirani `pg_dump` i custom format; konekcioni parametri idu kroz okruženje. Restore radite pomoću `pg_restore --no-owner --dbname NOVA_BAZA backup.dump`, pa preusmerite `DATABASE_URL` na novu proverenu bazu. Ta operacija sa spoljnim servisom ovde nije izvršena.

## Provere

```sh
npm run build
npm test
# Ponovna ekstrakcija i kontrolni proračun svih pet istorijskih fixture-a:
python3 scripts/extract.py
# CLI uvoz (server mora biti zaustavljen za ugrađenu bazu):
npm run import
```

`npm test` koristi zaseban privremeni direktorijum/bazu i eksplicitno označene sintetičke podatke. Proverava izolaciju najmanje dve farme, direktne API/izvozne zahteve, formule/skaliranje, jedinice, maržu, nepotpune cene, hranidbene blokove, kurs, delimične naplate, subvencije, zamene normativa, nepromenljive snapshot-e, uparene prenose, troškove potrošnje zaliha, statističke revizije i PDF/XLSX podudarnost.

Browser provera: pokrenite **zaseban** razvojni server sa `APP_URL`/`PORT` i `DATA_DIR` koji nije vaša poslovna baza; postavite `E2E_URL`, pa `npx tsx scripts/browser-check.ts`. Podrazumevano očekuje port 3100 i `/usr/bin/chromium` (`CHROMIUM_PATH` može da promeni putanju). Proverava registraciju, profil, evidenciju proizvodnje, nacrt/dopunu prodaje, prazno tržište, sesiju i telefon bez horizontalnog skrola. Test slike u `docs/screens` sadrže samo označene TEST podatke.

## Prijava, reset i produkciono pokretanje

Autentikacija je Better Auth sa sigurnim sesijama i server-side proverom. Svi mutacioni poslovni endpoint-i zahtevaju odgovarajući Origin; auth koristi ugrađene zaštite i rate limit. IP za auth limit podrazumevano se uzima iz socket-a; klijentsko `x-agro-client-ip` zaglavlje se prepisuje. `TRUST_PROXY_HOPS=1` dozvoljen je iza jednog kontrolisanog proxy-ja, kada ne postoji direktan javni pristup aplikacionom portu (uključeno u Docker paket). Za više instanci potreban je distribuirani limit. Privatni odgovori imaju `Cache-Control: no-store`.

U razvoju reset poruke završavaju u privatnom `data/mail` (opciono `MAIL_DIR`), koje operater čita lokalno. U produkciji podesite `SMTP_URL` i `MAIL_FROM`; bez njih slanje reset poruka nije spremno. Nema prikazivanja reset tokena u javnom interfejsu ili logovima.

```sh
npm ci
npm run build
# Postavite NODE_ENV=production, APP_URL, BETTER_AUTH_SECRET (najmanje 32 nasumična znaka), SMTP i bazu u okruženju.
npm start
```

Produkcija zahteva eksplicitan `APP_URL` i `BETTER_AUTH_SECRET` sa najmanje 32 znaka; javni `APP_URL` mora koristiti HTTPS. `GET /healthz` anonimno proverava vezu sa bazom bez izlaganja poslovnih podataka. Javni hosting, domen, email isporuka, stalni disk, PostgreSQL i backup mogu imati operativne troškove. Besplatni izvori podataka ne znače besplatan hosting. U ovom okruženju nisu napravljeni plaćeni resursi; vlasnik zasebno upravlja postojećom Render testnom objavom.

Za zajedničko testiranje na sopstvenom VPS-u pripremljeni su `Dockerfile`, trajni volumen i Caddy HTTPS proxy: [uputstvo za testnu objavu](docs/TESTNA-OBJAVA.md). Koristiti novu praznu bazu. Docker image ne uključuje privatni `data/` ili `.env`; arhivski izvor i katalog su uključeni. Jedna instanca podržava više odvojenih korisničkih naloga.

Za hosting sa kontrolnim panelom pogledajte [cPanel / Plesk preduslove i startup fajl](docs/CPANEL-PLESK.md). Podrška za Node.js, privatni application root i bezbedan procesni model moraju biti potvrđeni pre instalacije; PHP hosting sam nije dovoljan.

## Izvor i ograničenja

- [Izvorni audit i regresije](docs/IZVORNI-AUDIT.md)
- [Metodologija obračuna i vrednovanja](docs/METODOLOGIJA.md)
- [Status javnih izvora i uvoza](docs/IZVORI-I-OGRANICENJA.md)
- [Originalni Excel](source/izvor-2017.xlsx) i potpun [inventar ćelija](source/inventory.json)

Živo preuzimanje STIPS arhive INPUTI i svih 21 XLS/XLSX priloga za 2024–2026. je provereno; vrednosti su odvojene od sintetičkih test podataka. RZS katalog i šest JSON izvoda su naknadno uspešno preuzeti; NBS živo ažuriranje i automatski STIPS PDF tok ostaju nepotvrđeni. Dostupni su proverljiv admin uvoz, izvori, revizije i prazna stanja. Nijedna referentna cena ne aktivira normative automatski. Nema garancije potpunog besplatnog imenika ili dokumentovanih potreba za svaki proizvod.

Potrebno je poslovno odobrenje aktuelnih normativa i kurseva pre računanja stvarnih rezultata nove godine. Porezi, puna dobit, planiranje, individualna grla/parcele, bankarsko povezivanje i offline režim nisu deo prve faze. Za fizički različite nusproizvode administrator odobrava raspodelu zajedničkog troška; svaka količina ostaje u svojoj jedinici. Bez odobrene raspodele ili količine rezultat ostaje nepotpun, umesto pretpostavljene podele.
