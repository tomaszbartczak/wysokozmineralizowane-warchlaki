# Dane startowe Pogodynki

| Plik | Zawartość | Wczytanie |
|---|---|---|
| `stations.json` | 8 stacji pomiarowych (fikcyjni meteorolodzy) | `php bin/console app:stations:seed` |
| `towns.csv` | 44 664 miejscowości (1026 miast + 43 638 wsi) | `php bin/console app:towns:import` |
| (losowane) | dane stacji od wczoraj do 5 dni naprzód | `php bin/console app:weather:generate` |

## Skąd jest `towns.csv`

Źródło: Państwowy Rejestr Nazw Geograficznych (PRNG), GUGiK — plik „Miejscowości XLS”
z geoportal.gov.pl (warstwa *Dane do pobrania → Państwowy Rejestr Nazw Geograficznych*),
eksport z dnia 2026-11-27. Dane PRNG są bezpłatne i do dowolnego wykorzystania.

Zawiera tylko miasta i wsie o nazwach urzędowych (bez części miejscowości, przysiółków, kolonii itp.).
Współrzędne przeliczone na stopnie dziesiętne WGS84. Kolumna `population` jest pusta (PRNG jej nie zawiera).

## Odświeżenie danych

1. Pobierz nowy plik z geoportalu do `data/PRNG_MIEJSCOWOSCI_XLSX/` (folder jest w `.gitignore`).
2. `python data/prng_to_csv.py "data/PRNG_MIEJSCOWOSCI_XLSX/PRNG_MIEJSCOWOSCI_XLSX.xlsx" data/towns.csv`
3. `php bin/console app:towns:import` — istniejące rekordy zostaną zaktualizowane po kodzie SIMC.
