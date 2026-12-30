# Coloanele fișierului PLDE12AF.BNN

Denumirile originale sunt din [specificația oficială BNN 3](https://n-bnn.de/fileadmin/user_upload/Leistungen_Services/Markt-_und_Produktdaten/BNN-Schnittstelle_3_2025.pdf) (versiunea din 01.12.2024). Fișierul în sine nu conține denumiri de coloane.

Format: CSV cu separator `;`, zecimale cu virgulă, codare Windows-1252, 12803 articole.

## Antet (primul rând)

| Nr. | Denumire originală | Denumire în română | Explicație | Valoare |
|---|---|---|---|---|
| 1 | Kennung | Identificator | Tipul fișierului, mereu `BNN` | BNN |
| 2 | Version | Versiune | Versiunea formatului | 3 |
| 3 | Zeichensatz | Set de caractere | 0 = ASCII, 1 = ANSI | 1 |
| 4 | Versender Adresse | Adresa expeditorului | Numele și localitatea furnizorului | dennree GmbH, D-95183 Töpen |
| 5 | Umfang | Tipul listei | V = completă, T = parțială, S = specială | V |
| 6 | Inhalt | Conținut | Descrierea listei de prețuri | Grundpreisliste Dezember |
| 7 | Preiswährung | Moneda prețurilor |  | EUR |
| 8 | DatumAb | Valabil de la | AAAALLZZ | 20261202 |
| 9 | DatumBis | Valabil până la | AAAALLZZ, 0 = nedeterminat | 20270105 |
| 10 | Abgabedatum | Data generării | AAAALLZZ | 20261123 |
| 11 | Abgabezeit | Ora generării | OOMM | 1403 |
| 12 | Dateizähler | Numărul fișierului | Când lista este împărțită în mai multe fișiere | 1 |

## Articole

Exemplele sunt din articolul `420873`. Cele marcate cu * sunt din alt articol, unde acesta nu are valoare.

| Nr. | Denumire originală | Denumire în română | Explicație | Completate | Exemplu |
|---|---|---|---|---|---|
| 1 | ArtikelNr | Cod articol | Codul intern al furnizorului, folosit la comandă | 12803 | 420873 |
| 2 | Änderungskennung | Indicator de modificare | N = nou, A = modificat, X = delistat, R = stoc rămas, V = delistat temporar, W = relistat | 12803 | A |
| 3 | ÄnderungsDatum | Data modificării | AAAALLZZ | gol |  |
| 4 | ÄnderungsZeit | Ora modificării | OOMM | gol |  |
| 5 | EANladen | EAN unitate de vânzare | Codul de bare al bucății | 11546 | 4002029030415 |
| 6 | EANbestell | EAN unitate de comandă | Codul de bare al baxului | 8289 | 4002029930418 |
| 7 | Bezeichnung | Denumire |  | 12803 | Hoyer Hochland Bio Blütenpollen, 225 gr Glas |
| 8 | Bezeichnung2 | Denumire suplimentară |  | 5062 | Packung * |
| 9 | Bezeichnung3 | Denumire scurtă | Text pentru etichetă sau casă | 12803 | Hochland Bio Blütenpollen |
| 10 | Handelsklasse | Clasa de calitate comercială | Cu cifre romane: I, II, III | 14 | A * |
| 11 | Marke | Marcă | Cod din lista de mărci BNN | 11912 | HOY |
| 12 | Marke (Herstellerkürzel, veraltet) | Cod producător (învechit) |  | gol |  |
| 13 | Herkunft | Țara de origine | Cod de țară | 12500 | E |
| 14 | Qualität | Calitate | Cod din lista BNN-IK | 11769 | EG |
| 15 | Kontrollstelle | Organism de control | Codul organismului de control ecologic | gol |  |
| 16 | MHD-Restlaufzeit | Termen de valabilitate rămas | Uzual, în zile | 8199 | 280 * |
| 17 | WG-BNN | Grupa de marfă BNN |  | gol |  |
| 18 | WG-IfH | Grupa de marfă IfH | Clasificarea Institut für Handelsforschung | gol |  |
| 19 | WG-GH | Grupa de marfă a furnizorului |  | 12803 | 7250 |
| 20 | ErsatzArtikelNr | Cod articol înlocuitor | Livrat dacă articolul nu este disponibil | 158 | 841532 * |
| 21 | MinBestellMenge | Cantitate minimă de comandă | În unități de comandă | gol |  |
| 22 | Bestelleinheit | Unitate de comandă | Baxul | 12803 | 6 x 225 g |
| 23 | Bestelleinheits-Menge | Cantitate pe unitatea de comandă | Câte unități de vânzare sunt într-un bax | 12803 | 6,000 |
| 24 | Ladeneinheit | Unitate de vânzare | Unitatea vândută în magazin | 12803 | 225 g |
| 25 | Mengenfaktor | Factor de cantitate | De regulă 1. Vezi nota de sub tabel | 12802 | 1,000 |
| 26 | Gewichtsartikel | Articol la greutate | J = da, N = nu | 12803 | N |
| 27 | PfandNrLadeneinheit | Cod garanție unitate de vânzare | Codul articolului de garanție | 621 | 998342 * |
| 28 | PfandNrBestelleinheit | Cod garanție unitate de comandă | Codul articolului de garanție | 620 | 998344 * |
| 29 | GewichtLadeneinheit | Greutate unitate de vânzare | Brută, în kg | 11899 | 0,465 |
| 30 | GewichtBestelleinheit | Greutate unitate de comandă | Brută, în kg | 11974 | 2,880 |
| 31 | Breite | Lățime | Unitatea de vânzare, în cm | 11865 | 9 |
| 32 | Höhe | Înălțime | Unitatea de vânzare, în cm | 11863 | 9 |
| 33 | Tiefe | Adâncime | Unitatea de vânzare, în cm | 11864 | 9 |
| 34 | MwStKennung | Cod TVA (Germania) | 1 = redus, 2 = întreg, 3 = agricol | 12803 | 1 |
| 35 | VkFestpreis | Preț fix de vânzare | Cu TVA, stabilit de producător (cărți) | gol |  |
| 36 | EmpfVk | Preț recomandat de producător | Cu TVA, pe unitatea de vânzare | gol |  |
| 37 | EmpfVkGH | Preț de vânzare recomandat de furnizor | Cu TVA, pe unitatea de vânzare | 11940 | 14,99 |
| 38 | Preis | Preț de achiziție | Fără TVA, pe unitatea de vânzare | 12803 | 9,60 |
| 39 | rabattfähig | Permite rabat | J = da, N = nu | 12803 | J |
| 40 | skontierfähig | Permite skonto | Reducere la plata rapidă; J = da, N = nu | 12803 | J |
| 41 | StaffelMenge1 | Prag cantitate 1 | În unități de vânzare | 422 | 12,00 * |
| 42 | Staffelpreis1 | Preț la pragul 1 | Fără TVA, pe unitatea de vânzare | 422 | 1,50 * |
| 43 | rabattfähig1 | Permite rabat la pragul 1 | J = da, N = nu | 422 | J * |
| 44 | skontierfähig1 | Permite skonto la pragul 1 | J = da, N = nu | 422 | J * |
| 45 | StaffelMenge2 | Prag cantitate 2 | În unități de vânzare | 10 | 24,00 * |
| 46 | Staffelpreis2 | Preț la pragul 2 | Fără TVA, pe unitatea de vânzare | 10 | 1,12 * |
| 47 | rabattfähig2 | Permite rabat la pragul 2 | J = da, N = nu | 10 | J * |
| 48 | skontierfähig2 | Permite skonto la pragul 2 | J = da, N = nu | 10 | J * |
| 49 | StaffelMenge3 | Prag cantitate 3 | În unități de vânzare | 7 | 480,00 * |
| 50 | Staffelpreis3 | Preț la pragul 3 | Fără TVA, pe unitatea de vânzare | 7 | 0,74 * |
| 51 | rabattfähig3 | Permite rabat la pragul 3 | J = da, N = nu | 7 | J * |
| 52 | skontierfähig3 | Permite skonto la pragul 3 | J = da, N = nu | 7 | J * |
| 53 | StaffelMenge4 | Prag cantitate 4 | În unități de vânzare | gol |  |
| 54 | Staffelpreis4 | Preț la pragul 4 | Fără TVA, pe unitatea de vânzare | gol |  |
| 55 | rabattfähig4 | Permite rabat la pragul 4 | J = da, N = nu | gol |  |
| 56 | skontierfähig4 | Permite skonto la pragul 4 | J = da, N = nu | gol |  |
| 57 | StaffelMenge5 | Prag cantitate 5 | În unități de vânzare | gol |  |
| 58 | Staffelpreis5 | Preț la pragul 5 | Fără TVA, pe unitatea de vânzare | gol |  |
| 59 | rabattfähig5 | Permite rabat la pragul 5 | J = da, N = nu | gol |  |
| 60 | skontierfähig5 | Permite skonto la pragul 5 | J = da, N = nu | gol |  |
| 61 | Artikelart | Tip articol | F = proaspăt, T = uscat, W = produse naturale (NaturWaren), P = garanție, A = din lista de proaspete | 12253 | W |
| 62 | Aktionspreis | Preț promoțional | A = da | gol |  |
| 63 | AktionspreisGültigAb | Promoție valabilă de la | AAAALLZZ | gol |  |
| 64 | AktionspreisGültigBis | Promoție valabilă până la | AAAALLZZ | gol |  |
| 65 | empfVk-Aktion | Preț de vânzare recomandat în promoție | Cu TVA | gol |  |
| 66 | Grundpreis-Einheit | Unitate pentru prețul de bază | De exemplu kg sau l | 12116 | 1 kg |
| 67 | Grundpreis-Faktor | Factor pentru prețul de bază | Preț pe kg/l = preț × factor | 12116 | 4,444 |
| 68 | LieferbarAb | Livrabil de la | AAAALLZZ | gol |  |
| 69 | LieferbarBis | Livrabil până la | AAAALLZZ | gol |  |
| 70 | Artikel Bio-ID | Bio-ID articol | Identificatorul articolului în Data NatuRe | 11102 | d44aadf7-a25c-454c-9e14-5c7251b4923f |

**Atenție la coloana 25 (Mengenfaktor):** la cele 453 de articole cu factor 0,1, aproape toate vândute la kg, prețul recomandat (37) este pentru 100 g, dar prețul de achiziție (38) este pentru unitatea întreagă, adică 1 kg. Exemplu: `105118` are 2,79 în coloana 37 și 16,06 în coloana 38. Specificația spune că factorul se aplică tuturor prețurilor, însă facturile din ERP confirmă prețul de achiziție pe kg.

Coloana 34 conține și codurile 4 și 5, care nu apar în specificație; sensul lor trebuie confirmat cu dennree.

## Rând final

| Nr. | Denumire originală | Denumire în română | Explicație | Valoare |
|---|---|---|---|---|
| 1 | Kennung | Identificator | Mereu gol | |
| 2 | Kennung | Identificator | Mereu gol | |
| 3 | Dateizähler | Numărul fișierului următor | 99 = ultimul fișier | 99 |
