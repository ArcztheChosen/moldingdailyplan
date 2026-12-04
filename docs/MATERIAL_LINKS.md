# Material to resin links (to confirm)

> MOSTLY SUPERSEDED 2026-11-27: the app now takes a part's resin from `molding_resin.part_resins` (part code -> resin id, 574 part codes) and reads the resin master `molding_resin.masterlist`; name matching is only for parts NOT in part_resins. The parts still without a material ID: `C:\xampp\php\php.exe tests\material_check.php --list` (155 on 2026-11-27). The list below is the old 2026-11-16 picture.

Written 2026-11-16 from the source tables (SELECT only). Read `docs/DOMAIN.md`, section "Source data", first.

## Why this list exists

The scan compares the resin id on the sack QR with the resin of the planned part. The part's material is free text in
`production_monitoring.molding_masterlist.material`; the resin is a row of `trcsystem.molding_resin_masterlist`. Only
an exact name match links them. These 171 material texts (391 parts) match no resin name, so every scan for those
parts says **Wrong material**, even with the right sack. Each must get the SAME name in the part master or the resin master (the user, 2026-11-24: no link table; `material_resin_map` was dropped in migration 020).

The **Candidate** column is only the most similar resin name, worked out by comparing words (never another color).
It is NOT confirmed and is never used by the app. "close" = most words agree; "partial" = some agree, often a
different grade (for example `5510R-1` vs `5510R`), so check it carefully; "no close resin" = the resin may be missing
from the resin master.

## How to fill it

1. A person who knows the resins writes the right resin id in **Confirmed id** (the id from the sack QR, the first
   number of `112|25.00|V|3394`), or `none` when the resin is not in the resin master, and their name in **By**.
2. The owner of that master list changes the name so both are the same, letter by letter (case and extra spaces do
   not matter). The app reads both lists live, so the match works at once; this app never writes to them.

Listed with the most parts first. The 119 parts with no material at all are not listed.

| # | Material in the part master | Parts | Candidate (NOT confirmed) | Match | Confirmed id | By |
|---|---|---|---|---|---|---|
| 1 | PBT NOVADURAN 5510R-1 GREEN | 26 | 174 · PBT NOVADURAN 5510R-1 GR1321K GREEN | close | | |
| 2 | POM M90S BLACK | 26 | 207 · POM DURACON M90S BLACK | close | | |
| 3 | POM IUPITAL F20-03 NATURAL | 21 | 215 · POM F20-03 NATURAL | close | | |
| 4 | PC + ABS BAYBLEND FR3010 1F BLACK | 14 | — | no close resin | | |
| 5 | ABS TAIRILAC BLACK | 13 | 106 · ABS TAIRILAC AG15A1-H 1H2E BLACK | partial | | |
| 6 | PBT NOVADURAN 5510R-1 WHITE | 12 | 172 · PBT NOVADURAN 5510R WHITE | close | | |
| 7 | PBT NOVADURAN 5510R-1 BLACK | 9 | 169 · PBT NOVADURAN 5510R BLACK | close | | |
| 8 | POM ES-5 BLACK | 9 | 203 · POM DURACON ES-5 BLACK | close | | |
| 9 | PP SUPOL NATURAL | 9 | 248 · PP SUPOL HT940H 1001 NATURAL | close | | |
| 10 | ABS TAIRILAC AG15A1-H NAT. | 8 | — | no close resin | | |
| 11 | PBT DURANEX 3102M BLACK | 8 | 157 · PBT DURANEX 3102M ED3003 BLACK | close | | |
| 12 | POM NW-02 NATURAL | 7 | 209 · POM DURACON NW-02 NATURAL | close | | |
| 13 | PPE XYRON Z552H BLACK | 6 | 378 · PPE XYRON Z552H A1A3301 BLACK | close | | |
| 14 | NOVADURAN 5510R-1 BU1359K BLUE | 5 | 170 · PBT NOVADURAN 5510R BLUE | partial | | |
| 15 | PBT NOVADURAN 5510R GREEN | 5 | 174 · PBT NOVADURAN 5510R-1 GR1321K GREEN | close | | |
| 16 | POM KEP NX-20 NATURAL | 5 | 224 · POM KEPITAL NX-20 NATURAL | close | | |
| 17 | POM M90'S BLACK | 5 | 207 · POM DURACON M90S BLACK | close | | |
| 18 | POM M90S NATURAL | 5 | 234 · POM M90'S NATURAL | close | | |
| 19 | PP SUPOL HT940H 1001 NUT PH152399-2 | 4 | 248 · PP SUPOL HT940H 1001 NATURAL | partial | | |
| 20 | ABS TLAC 500 322 U NATURAL | 3 | 115 · ABS TLAC 500 322 NATURAL | close | | |
| 21 | ABS TLAC 500-322 BK-P0474 STD BK | 3 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | close | | |
| 22 | ABS TOYOLAC 500 NATURAL | 3 | 115 · ABS TLAC 500 322 NATURAL | partial | | |
| 23 | PC + ABS BAYBLEND FR3010 HF BLACK | 3 | — | no close resin | | |
| 24 | POM DURACON M90-44 CF2001 NAT. | 3 | 230 · POM M90-44 NATURAL | partial | | |
| 25 | PPE XYRON 540Z OK X4714 A1A3301 BLK | 3 | 401 · PPE XYRON 540Z 0K-X04714 A1A3301 BLACK | partial | | |
| 26 | ABS 700 BLACK | 2 | — | no close resin | | |
| 27 | ABS TAIRILAC AG15A1-H2E BLACK | 2 | 106 · ABS TAIRILAC AG15A1-H 1H2E BLACK | partial | | |
| 28 | ABS TECHNO MUH BLACK | 2 | — | no close resin | | |
| 29 | ABS TOYOLAC 500 322 U BK-P0474 BLACK | 2 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | partial | | |
| 30 | ABS TOYOLAC 500-322 U BK-P0474 BLACK | 2 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | partial | | |
| 31 | ABS TOYOLAC 500-322 U NATURAL | 2 | 115 · ABS TLAC 500 322 NATURAL | partial | | |
| 32 | HI PS STYROLUTION 495-GR21 EBCK | 2 | — | no close resin | | |
| 33 | PBT DURANEX 3102M GRAY | 2 | 156 · PBT DURANEX 3102M DARK GRAY | partial | | |
| 34 | PBT DURANEX 3102M GREEN | 2 | 163 · PBT DURANEX 3102M SC-T5716NX GREEN | close | | |
| 35 | PBT DURANEX 3102M ORANGE | 2 | 162 · PBT DURANEX 3102M SC-T4A701X ORANGE | close | | |
| 36 | PBT NOVADURAN 5510 R1 GR1321K GREEN | 2 | 174 · PBT NOVADURAN 5510R-1 GR1321K GREEN | partial | | |
| 37 | PBT NOVADURAN GREEN | 2 | 174 · PBT NOVADURAN 5510R-1 GR1321K GREEN | partial | | |
| 38 | PC + ABS NOVALLOY S76K1 95033 BLACK | 2 | 196 · PC+ABS NOVALLOY S76 K1 950 33 BLACK | partial | | |
| 39 | POM DURACON | 2 | 207 · POM DURACON M90S BLACK | partial | | |
| 40 | POM DURACON GH-25 NATURAL | 2 | 369 · DURACON GH-25 NAT. | partial | | |
| 41 | POM DURACON TR-20 CF2001 NAT. | 2 | 404 · POM DURACON TR-20 CF2001 NATURAL | close | | |
| 42 | PP SUPOL BLACK | 2 | 250 · PP SUPOL HT940H 8005 BLACK | close | | |
| 43 | PPE + PS NORYL N1050 BK1066 BLACK | 2 | 253 · PPE + PS NORYL N1050 BLACK | close | | |
| 44 | PPE + PS XYLON 300H BLACK | 2 | 405 · PPE XYRON 300H BLACK | partial | | |
| 45 | PPE XYRON Z552H A1A330X BLK | 2 | 378 · PPE XYRON Z552H A1A3301 BLACK | partial | | |
| 46 | PPE+PS XYRON 540Z BLACK | 2 | 401 · PPE XYRON 540Z 0K-X04714 A1A3301 BLACK | partial | | |
| 47 | PS STYROLUTION 438 FSP OCA827 BLACK | 2 | — | no close resin | | |
| 48 | PS STYROLUTION 495F FSP OCA827EBCK-T | 2 | — | no close resin | | |
| 49 | PS STYRON + TSM 2SD600(4%) YELLOW | 2 | 393 · TSM 2SD600 YELLOW | partial | | |
| 50 | PS STYRON + TSM 4SF256(4%) RED | 2 | 392 · TSM 4SF256 RED | partial | | |
| 51 | PS STYRON + TSM 7SF412(4%) BLUE | 2 | 391 · TSM 7SF412 BLUE | partial | | |
| 52 | PS STYRON + TSM OSD 402(4%) BLACK | 2 | — | no close resin | | |
| 53 | PS STYRON 438 NATURAL | 2 | 262 · PS HI STYRON 438 NATURAL | close | | |
| 54 | TENAC 7050 NATURAL | 2 | 364 · POM TENAC 7050 NATURAL | close | | |
| 55 | TPE AROSTOMER AR-750 BT BLACK | 2 | — | no close resin | | |
| 56 | 12612629 | 1 | — | no close resin | | |
| 57 | 64MNC40 | 1 | — | no close resin | | |
| 58 | ABS 500-322 BK P0431C BK | 1 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | partial | | |
| 59 | ABS BK-PO253 BLACK | 1 | — | no close resin | | |
| 60 | ABS S8W-G0379 ENB 8.5 | 1 | — | no close resin | | |
| 61 | ABS TAIRILAC AG15A BLACK | 1 | 106 · ABS TAIRILAC AG15A1-H 1H2E BLACK | partial | | |
| 62 | ABS TAIRILAC AG15A1-H NATURAL | 1 | 112 · ABS TAIRILAC NATURAL | close | | |
| 63 | ABS TAIRILAC AG15A1-H2E BLK-T | 1 | — | no close resin | | |
| 64 | ABS TAIRILAC AGI5AI-H BLACK | 1 | 106 · ABS TAIRILAC AG15A1-H 1H2E BLACK | partial | | |
| 65 | ABS TECHNO 130 DIF 1CA421 NAT. | 1 | — | no close resin | | |
| 66 | ABS TLAC 500- 322 BK-P0474 STD BLK | 1 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | close | | |
| 67 | ABS TLAC 500-322 BK-P0474 | 1 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | close | | |
| 68 | ABS TLAC 500-322 NATURAL | 1 | 115 · ABS TLAC 500 322 NATURAL | close | | |
| 69 | ABS TLAC 500-322 NC | 1 | 115 · ABS TLAC 500 322 NATURAL | close | | |
| 70 | ABS TLAC 500-322 P0474 BLACK | 1 | 100 · ABS 500-322 PO431C BLACK | partial | | |
| 71 | ABS TORAY 500 BLACK | 1 | 100 · ABS 500-322 PO431C BLACK | partial | | |
| 72 | ABS TOYOLAC | 1 | — | no close resin | | |
| 73 | ABS TOYOLAC 500 FBP OCA300 BLACK | 1 | 100 · ABS 500-322 PO431C BLACK | partial | | |
| 74 | ABS TOYOLAC 500 OCA300 BLACK | 1 | 100 · ABS 500-322 PO431C BLACK | partial | | |
| 75 | ABS TOYOLAC 500-32 BLACK | 1 | 100 · ABS 500-322 PO431C BLACK | partial | | |
| 76 | ABS TOYOLAC 500-322 U BK | 1 | 117 · ABS TLAC 500-322 BK-P0474 STD BLK | partial | | |
| 77 | ABS TOYOLAC 700-X01 BLACK | 1 | 374 · ABS TOYOLAC 700-X01U BK-P0252 BK | partial | | |
| 78 | ADM KOCETAL NOT | 1 | — | no close resin | | |
| 79 | DELRIN NATURAL | 1 | — | no close resin | | |
| 80 | DURANEX 3100H BLACK | 1 | 366 · DURANEX 3100H ED3002 BLACK | close | | |
| 81 | DURANEX 3102M GRAY | 1 | 156 · PBT DURANEX 3102M DARK GRAY | partial | | |
| 82 | DURANEX 3120M BLACK | 1 | 366 · DURANEX 3100H ED3002 BLACK | partial | | |
| 83 | HI-PS 495F-GR21 ENGR2 (RED) | 1 | — | no close resin | | |
| 84 | HI-PS STYRON 438 NATURAL | 1 | 262 · PS HI STYRON 438 NATURAL | close | | |
| 85 | HI-PS STYROPOLUTION 495F-GR21 ENB9(WHITE) | 1 | — | no close resin | | |
| 86 | HI-PS TPS-11184 BAK 2551 EBCK | 1 | 423 · HIPS TPS-11184 BAK TPS 2551 EBCK | close | | |
| 87 | HI-PS TPSC 3351 FSP 7CA486 ENB8.5 | 1 | — | no close resin | | |
| 88 | HI-PS TPSC 3351-FSP 7CA486 ENB8.5 | 1 | — | no close resin | | |
| 89 | KEP NX-20 NATURAL | 1 | 224 · POM KEPITAL NX-20 NATURAL | partial | | |
| 90 | NOVADURAN 5510 R1 GN1321K GREEN | 1 | — | no close resin | | |
| 91 | NOVADURAN 5510 R1 GREEN | 1 | — | no close resin | | |
| 92 | NOVADURAN 5510R-1 GREEN | 1 | 174 · PBT NOVADURAN 5510R-1 GR1321K GREEN | close | | |
| 93 | NOVADURAN 5510R-BU1359K BLUE | 1 | 170 · PBT NOVADURAN 5510R BLUE | close | | |
| 94 | OSCB600951 | 1 | — | no close resin | | |
| 95 | PA66 1300S BLACK | 1 | 151 · PA LEONA 1300S BLACK | partial | | |
| 96 | PBT DURANEX 2002 NATURAL | 1 | — | no close resin | | |
| 97 | PBT DURANEX 3102M LIGHT GRAY | 1 | 156 · PBT DURANEX 3102M DARK GRAY | partial | | |
| 98 | PBT DURANEX 3102M SC-T7A832X DARK BLUE | 1 | 155 · PBT DURANEX 3102M DARK BLUE | close | | |
| 99 | PBT DURANEX ORANGE | 1 | 162 · PBT DURANEX 3102M SC-T4A701X ORANGE | partial | | |
| 100 | PBT DURANEX SC-T9H387X GRAY | 1 | 164 · PBT DURANEX 3102M SC-T9H387X GRAY | close | | |
| 101 | PBT NOVADURAN 5010G30 BK888 E | 1 | 372 · NOVADURAN 5010G30 BK888 BLACK | partial | | |
| 102 | PBT NOVADURAN 5010K30 BK888 BLACK | 1 | 169 · PBT NOVADURAN 5510R BLACK | partial | | |
| 103 | PBT NOVADURAN 5510R-1 GY1294K WHITE | 1 | 172 · PBT NOVADURAN 5510R WHITE | close | | |
| 104 | PBT-GF11.5 DURANEX 3102M RED | 1 | 161 · PBT DURANEX 3102M RED | close | | |
| 105 | PC + ABS BAYBLEND FR 3010 BLACK | 1 | — | no close resin | | |
| 106 | PC + ABS FR3010 IF BLACK | 1 | — | no close resin | | |
| 107 | PC IUPILON 9001 BLACK | 1 | — | no close resin | | |
| 108 | PC PANLITE LV-2225Y BLAK | 1 | 408 · PC PANLITE LV-2225Y BLACK | close | | |
| 109 | PC+ABS BAYBLEND | 1 | 400 · PC + ABS BAYBLEND FR3010IF 901510 BLK | partial | | |
| 110 | PC-GF30 PANLITE GN-3630HX BLACK | 1 | 407 · PC PANLITE GN-3630H BLACK | partial | | |
| 111 | POM AW-01 NAT + M90-07 GRAY | 1 | — | no close resin | | |
| 112 | POM DELRIN 100PA | 1 | — | no close resin | | |
| 113 | POM DURACON GH-25 CF3005 NATURAL | 1 | 369 · DURACON GH-25 NAT. | partial | | |
| 114 | POM DURACON M90-44 CF2001 NAT | 1 | 230 · POM M90-44 NATURAL | partial | | |
| 115 | POM DURACON M90S CD3069 BLACK | 1 | 207 · POM DURACON M90S BLACK | close | | |
| 116 | POM DURACON M90S CF2001 NAT. | 1 | 404 · POM DURACON TR-20 CF2001 NATURAL | partial | | |
| 117 | POM DURACON NATURAL | 1 | 209 · POM DURACON NW-02 NATURAL | partial | | |
| 118 | POM DURACON NW-02 CF2001 NATURAL | 1 | 209 · POM DURACON NW-02 NATURAL | close | | |
| 119 | POM DURACON NW-02 NAT + M90-07 BLACK | 1 | 235 · POM NW-02 BLACK | partial | | |
| 120 | POM DURACON NW-02 NAT CD3501 | 1 | 209 · POM DURACON NW-02 NATURAL | partial | | |
| 121 | POM DURACON SX-35NAT+M90-7BLK | 1 | — | no close resin | | |
| 122 | POM F20-03 T7287 EPG2 | 1 | 409 · POM IUPITAL F20-03 T7287 GRAY | partial | | |
| 123 | POM IUPITAL FX-11J NATURAL | 1 | 216 · POM FX-11J NATURAL | close | | |
| 124 | POM IUPITALF 20-03 BLACK | 1 | 214 · POM F20-03 E9000 BLACK | partial | | |
| 125 | POM M90 44 NAT + M90 -07 BLK | 1 | 398 · POM DURACON M90-07 K30680 BLK | partial | | |
| 126 | POM M90 S BLACK | 1 | 229 · POM M90-44 BLACK | close | | |
| 127 | POM POTICON AT303B BLACK | 1 | 240 · POM POTICON ATA342B BLACK | partial | | |
| 128 | POM SX-35 CF 2002 + M90-07 BLK (5%) | 1 | 398 · POM DURACON M90-07 K30680 BLK | partial | | |
| 129 | POM SX-35 NAT + POM M90-07 BLACK (3%) | 1 | — | no close resin | | |
| 130 | POMDURACON AW-01 NATURAL | 1 | 202 · POM AW-01 NATURAL | close | | |
| 131 | POTICON AT342 NATURAL | 1 | 239 · POM POTICON AT342 NATURAL | close | | |
| 132 | PP J2021 GR NATURAL | 1 | — | no close resin | | |
| 133 | PP OLEFORM TA N + PPM 98022 GRAY | 1 | 395 · PPM 98022 GRAY | partial | | |
| 134 | PP SUPOL HT940H 1001 NUT PH1523990 | 1 | 248 · PP SUPOL HT940H 1001 NATURAL | partial | | |
| 135 | PP SUPOL NP156 BLACK | 1 | 250 · PP SUPOL HT940H 8005 BLACK | partial | | |
| 136 | PPE + PS NORYL BLACK | 1 | 253 · PPE + PS NORYL N1050 BLACK | close | | |
| 137 | PPE IUPIACE TH620 9001B | 1 | 421 · PPE IUPIACE TH620 BLACK | close | | |
| 138 | PPE NORYL N1050 BLACK | 1 | 253 · PPE + PS NORYL N1050 BLACK | close | | |
| 139 | PPE XYRON | 1 | 405 · PPE XYRON 300H BLACK | partial | | |
| 140 | PPE XYRON Z552H A1A3301 BLK | 1 | 378 · PPE XYRON Z552H A1A3301 BLACK | close | | |
| 141 | PPE XYRON Z552H A1A330X BLACK | 1 | 378 · PPE XYRON Z552H A1A3301 BLACK | close | | |
| 142 | PPE+PS NORYL N1050 BK1066 | 1 | 253 · PPE + PS NORYL N1050 BLACK | close | | |
| 143 | PPE+PS NORYL N1050 BLK | 1 | 253 · PPE + PS NORYL N1050 BLACK | close | | |
| 144 | PS 438 4K-X0227 BLK | 1 | 275 · PS STYRON 438 4K-X0227 BLACK | partial | | |
| 145 | PS 438 4W-X6997 ENB8.5 | 1 | 278 · PS STYRON 438 4W-X6997 ENB8.5 | close | | |
| 146 | PS 495F SK-P0434 BLACK | 1 | 266 · PS STYROLUTION 495F SK-P0434C EBCK | partial | | |
| 147 | PS 495F SK-P0434 BK | 1 | 266 · PS STYROLUTION 495F SK-P0434C EBCK | partial | | |
| 148 | PS 685D 4S-X8420 EFS4 | 1 | 411 · PS STYRON 685D 4S-X8420 EFS4 CLEAR | close | | |
| 149 | PS HI STYRON 438 X0227 BLACK | 1 | 275 · PS STYRON 438 4K-X0227 BLACK | close | | |
| 150 | PS STYROLUTION 920-555 BS-P0492 EFS2 | 1 | 126 · ABS TOYOLAC 920-555 BS-P0492 EFS2 | partial | | |
| 151 | PS STYRON | 1 | 135 · HIPS PS STYRON 438 EBCK | partial | | |
| 152 | PS STYRON 438 4K-X0227 | 1 | 275 · PS STYRON 438 4K-X0227 BLACK | close | | |
| 153 | PS STYRON 438 4W-X6997 ENB8:5 WHITE | 1 | 278 · PS STYRON 438 4W-X6997 ENB8.5 | partial | | |
| 154 | PS STYRON 438 FSP 4K- X3277 EBCK | 1 | 276 · PS STYRON 438 4K-X3277 EBCK | close | | |
| 155 | PS STYRON 4K-XO227 EB | 1 | 275 · PS STYRON 438 4K-X0227 BLACK | partial | | |
| 156 | PS STYRON 685D CLEAR | 1 | 411 · PS STYRON 685D 4S-X8420 EFS4 CLEAR | partial | | |
| 157 | PS STYRON BLACK | 1 | 275 · PS STYRON 438 4K-X0227 BLACK | partial | | |
| 158 | PS STYROPOLUTION 495F SK-P0434C EBCK | 1 | 266 · PS STYROLUTION 495F SK-P0434C EBCK | close | | |
| 159 | PS-HI 495F SK-PO434C EBCK | 1 | 266 · PS STYROLUTION 495F SK-P0434C EBCK | partial | | |
| 160 | PS-HI 495F SK-PO461A ENB8.5 | 1 | — | no close resin | | |
| 161 | PS-HI STYRON 438 NATURAL | 1 | 262 · PS HI STYRON 438 NATURAL | close | | |
| 162 | Q622801 | 1 | — | no close resin | | |
| 163 | STYROLUTION PS OCA 827 EBCK BLACK | 1 | — | no close resin | | |
| 164 | STYROLUTION/FSP OCA27 EBCK-T BLACK | 1 | — | no close resin | | |
| 165 | TAIRILAC AGI5AI-H NATURAL | 1 | 112 · ABS TAIRILAC NATURAL | partial | | |
| 166 | TENAC 7050 NATURAL+TENAC TC020 BLACK | 1 | — | no close resin | | |
| 167 | TPC-ET NOVADURAN 5510R-1 GREEN | 1 | 174 · PBT NOVADURAN 5510R-1 GR1321K GREEN | partial | | |
| 168 | TPE AROSTOMER AR-750B BLACK | 1 | — | no close resin | | |
| 169 | TPE ELASTOMER BLACK | 1 | 302 · TPE ELASTOMER AR750BT BLACK | close | | |
| 170 | TPE SANTOPRENE 87-11 65 NATURAL | 1 | 394 · TPE SANTOPRENE 8211-65 NATURAL | partial | | |
| 171 | TPE-MY-60B TRC ELASTOMER (BLACK) | 1 | 302 · TPE ELASTOMER AR750BT BLACK | partial | | |
