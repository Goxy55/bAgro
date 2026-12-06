# WordPress plugin

Portal ostaje jedna aplikacija (Node.js, PostgreSQL). **Plugin je poveziva**: prikazuje portal na stranici WordPress sajta i proverava vezu. Podaci, nalozi i obračuni ostaju u portalu, sa sopstvenom prijavom (odvojeno od WordPress naloga).

Hosting: obični deljeni PHP hosting (cPanel/Plesk) ne pokreće Node.js, pa aplikacija radi kao zaseban servis (npr. postojeći Render ili VPS), a WordPress samo prikazuje. [Hosting aplikacije](CPANEL-PLESK.md), [Render](RENDER.md).

## Postavljanje

1. **Aplikacija:** objavite je na HTTPS adresi, **po mogućstvu na poddomenu vašeg sajta** (npr. `portal.vas-sajt.rs` uz sajt `www.vas-sajt.rs`).
2. U okruženju aplikacije postavite `EMBED_ORIGINS=https://www.vas-sajt.rs` (adresa WordPress sajta, bez putanje; više njih odvojeno zarezom) i ponovo pokrenite aplikaciju. Bez toga pregledač odbija ugradnju (zaglavlje `frame-ancestors`).
3. **Plugin:** ZIP je artefakt CI-ja (`agro-portal-wordpress-plugin`) ili se pravi komandom `npm run build:wp-plugin` (izlaz u `dist-plugin/`). U WordPress-u: Dodaci → Dodaj novi → Otpremi dodatak.
4. **Podešavanja → Agro portal:** upišite adresu aplikacije, izaberite prikaz (ugrađen ili dugme) i kliknite **Proveri vezu**. Provera javlja da li aplikacija radi i da li dozvoljava ugradnju sa ovog sajta.
5. Napravite stranicu dugmetom „Napravi stranicu“ ili dodajte `[agro_portal]` na bilo koju stranicu.

Shortcode: `[agro_portal height="900" path="/" mode="embed" label="Otvori portal"]`. `mode="link"` prikazuje samo dugme koje otvara portal u novom prozoru. Visina se posle učitavanja sama prilagođava sadržaju (portal javlja visinu roditeljskoj stranici, a plugin prihvata poruku samo od svog iframe-a).

## Prijava u ugrađenom prikazu (kolačići)

Prijava radi pouzdano kada su portal i sajt **isti „site“** (isti registrovani domen, npr. `portal.vas-sajt.rs` i `www.vas-sajt.rs`): ne treba nikakvo dodatno podešavanje.

Ako je portal na potpuno drugom domenu (npr. `*.onrender.com`), pregledači tretiraju kolačić kao treći-strani:
- postavite `EMBED_CROSS_SITE=true` (kolačić `SameSite=None; Secure; Partitioned`; zahteva HTTPS i `EMBED_ORIGINS`);
- **Safari** (i pregledači koji blokiraju kolačiće trećih strana) ipak neće moći da se prijave u ugrađenom prikazu. Za njih je dostupan rezervni link „Otvori portal u novom prozoru“, a `mode="link"` izbegava problem.

## Bezbednost

- Plugin ne prikuplja podatke korisnika i ne učitava spoljne skripte. Sve vrednosti se escape-uju; adresa aplikacije mora biti HTTPS bez putanje (http samo za `localhost`), putanja u shortcode-u ne sme voditi na drugi domen.
- Iframe ima `sandbox` (skripte, forme, preuzimanja i skočni prozori; bez navigacije roditelja).
- Podešavanja i provera veze zahtevaju `manage_options` i nonce.
- Aplikacija dozvoljava ugradnju samo sa `EMBED_ORIGINS`; bez te promenljive ostaje zabrana (`X-Frame-Options: DENY`, `frame-ancestors 'none'`).

## Razvoj i izdanja

Plugin je u istom repozitorijumu (`wordpress-plugin/agro-portal/`); aplikacija i plugin se razvijaju i objavljuju zajedno. Verzija plugina se uzima iz `package.json`, pa ZIP uvek nosi verziju aplikacije.

| Šta | Komanda |
|---|---|
| PHP sintaksa i provere pomoćnih funkcija | `npm run test:wp-plugin` (i `npm test`) |
| ZIP za otpremanje | `npm run build:wp-plugin` |

CI na svakom PR-u proverava PHP sintaksu, pomoćne funkcije i pravi ZIP kao artefakt. Nove mogućnosti portala ne traže izmenu plugina, jer se prikazuju u ugrađenom portalu. Plugin se menja samo kada WordPress strana treba nešto novo (npr. blok za uređivač, jedinstvena prijava).

## Ograničenja i sledeći koraci

- Plugin je ručno proveren samo kroz PHP provere i sintaksu; **nije probán na živom WordPress sajtu** (u okruženju razvoja nije bilo WordPress-a). Pre prvog javnog korišćenja instalirajte ga na test sajt i proverite ugradnju i „Proveri vezu“.
- Jedinstvena prijava sa WordPress nalozima nije u prvoj verziji (odluka: odvojeni nalozi portala).
- Gutenberg blok i prevodi (`.po`) nisu uključeni; shortcode radi i u blokovskom uređivaču preko bloka „Shortcode“.
- PHP/MySQL verzija same aplikacije nije planirana.
