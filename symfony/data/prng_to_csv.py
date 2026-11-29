"""
Konwersja pliku PRNG (miejscowości, XLSX z geoportal.gov.pl) do data/towns.csv.

Użycie (z folderu symfony):
    pip install openpyxl
    python data/prng_to_csv.py "data/PRNG_MIEJSCOWOSCI_XLSX/PRNG_MIEJSCOWOSCI_XLSX.xlsx" data/towns.csv

Zostawia tylko miasta i wsie o nazwach urzędowych, zamienia współrzędne
z zapisu stopnie-minuty-sekundy na stopnie dziesiętne (WGS84).
"""
import csv
import re
import sys

import openpyxl

TYPES = {'miasto': 'city', 'wieś': 'village'}
HEADER = ['teryt_simc', 'name', 'type', 'voivodeship', 'county', 'latitude', 'longitude', 'population']


def dms_to_decimal(text):
    deg, minutes, seconds = re.fullmatch(r"(\d+)°(\d+)'([\d.,]+)\"", text).groups()
    return round(int(deg) + int(minutes) / 60 + float(seconds.replace(',', '.')) / 3600, 6)


def main(src, dst):
    ws = openpyxl.load_workbook(src, read_only=True).worksheets[0]
    rows = ws.iter_rows(values_only=True)
    col = {name: idx for idx, name in enumerate(next(rows))}
    out, seen = [], set()

    for r in rows:
        town_type = TYPES.get(r[col['rodzaj obiektu']])
        if town_type is None or r[col['status nazwy']] != 'urzędowa':
            continue

        simc = r[col['identyfikator zewnętrzny']]
        simc = str(simc).strip().zfill(7) if simc not in (None, '') else ''
        if simc and simc in seen:
            continue
        seen.add(simc)

        coords = re.findall(r"\d+°\d+'[\d.,]+\"", r[col['współrzędne geograficzne']] or '')
        if len(coords) != 2:
            continue
        lat, lon = dms_to_decimal(coords[0]), dms_to_decimal(coords[1])
        if not (49.0 <= lat <= 54.9 and 14.1 <= lon <= 24.2):
            continue

        out.append([simc, r[col['nazwa główna']], town_type, r[col['województwo']] or '',
                    r[col['powiat']] or '', f'{lat:.6f}', f'{lon:.6f}', ''])

    out.sort(key=lambda x: (x[2] != 'city', x[1]))
    with open(dst, 'w', newline='', encoding='utf-8') as f:
        writer = csv.writer(f, lineterminator='\n')
        writer.writerow(HEADER)
        writer.writerows(out)
    print(f'Zapisano {len(out)} miejscowości do {dst}')


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
