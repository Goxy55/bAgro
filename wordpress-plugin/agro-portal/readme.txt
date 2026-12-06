=== Agro portal ===
Contributors: bagro
Tags: agro, farm, embed, portal
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Povezuje WordPress sajt sa Agro portalom (praćenje poljoprivredne proizvodnje, troškova i naplate).

== Description ==

Agro portal je zasebna aplikacija. Ovaj plugin je poveziva: upisujete adresu aplikacije, a portal se prikazuje na stranici sajta pomoću shortcode-a `[agro_portal]` (ili kao dugme koje ga otvara u novom prozoru). Podaci i prijava ostaju u portalu.

* Shortcode: `[agro_portal height="900" path="/" mode="embed|link" label="Otvori portal"]`
* Provera veze i dozvole za ugradnju u Podešavanja → Agro portal
* Bez praćenja korisnika i bez spoljnih skripti

== Installation ==

1. Otpremite ZIP kroz Dodaci → Dodaj novi → Otpremi dodatak.
2. U Podešavanja → Agro portal upišite HTTPS adresu aplikacije.
3. U okruženju aplikacije postavite `EMBED_ORIGINS` na adresu ovog sajta.
4. Napravite stranicu sa `[agro_portal]` (dugme „Napravi stranicu“ u podešavanjima).

== Changelog ==

= 1.0.0 =
* Prvo izdanje: shortcode, podešavanja, provera veze.
