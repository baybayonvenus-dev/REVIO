"""Builds assets/ph-places.json: every Philippine city and municipality with its map point, grouped by province.

Used by the location form (src/pages/location.php) and the admin map. Data: GeoNames (CC BY 4.0), https://www.geonames.org
Download PH.zip and admin2Codes.txt from https://download.geonames.org/export/dump/, unzip PH.txt, then run:
    python scripts/build-places.py path/to/PH.txt path/to/admin2Codes.txt
"""
import csv
import json
import re
import sys
from pathlib import Path

csv.field_size_limit(10**9)


def read(path):
    with open(path, encoding="utf-8", newline="") as f:
        yield from csv.reader(f, delimiter="\t", quoting=csv.QUOTE_NONE)


province = {}
for code, name, *_ in read(sys.argv[2]):
    if code.startswith("PH."):
        province[code] = "Metro Manila" if code.startswith("PH.NCR") else re.sub(r"^Province of ", "", name)

places = {}
for r in read(sys.argv[1]):
    if r[7] != "ADM3":
        continue
    name = re.sub(r"^(Municipality|Municipal District) of ", "", r[1])
    name = re.sub(r"^City of (.+)$", r"\1 City", name).replace("City City", "City")
    name = re.sub(r" \(.*?\)", "", name)
    group = province.get(f"PH.{r[10]}.{r[11]}")
    if group is None:
        print("no province:", r[1], r[10], r[11], file=sys.stderr)
        continue
    if r[11] == "133900000":  # GeoNames lists Manila only as its districts (Binondo, Ermita, ...)
        places.setdefault(group, {})["Manila"] = [14.595, 120.984]
        continue
    places.setdefault(group, {})[name] = [round(float(r[4]), 3), round(float(r[5]), 3)]

places["Maguindanao del Norte"]["Cotabato City"] = [7.224, 124.246]  # missing from the GeoNames list

out = {p: dict(sorted(places[p].items())) for p in sorted(places)}
target = Path(__file__).resolve().parent.parent / "assets" / "ph-places.json"
target.write_text(json.dumps(out, ensure_ascii=False, separators=(",", ":")), encoding="utf-8", newline="\n")
print(len(out), "provinces,", sum(map(len, out.values())), "cities and municipalities,", target.stat().st_size, "bytes")
