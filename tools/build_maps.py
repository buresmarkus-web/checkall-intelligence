#!/usr/bin/env python3
"""Erzeugt resources/maps/europe.json (Länderumrisse als SVG-Pfade) aus Natural Earth (gemeinfrei, via world-atlas).
Aufruf: python3 tools/build_maps.py <countries.json> <name> <lon0> <lon1> <lat0> <lat1>
  Europa: countries-50m.json europe -13 40 28 62      Welt: countries-110m.json world -125 65 -42 62
Projektion: Mercator. Die gleiche Formel steht in app/Modules/FreshRadar/Services/MapProjection.php."""
import json, math, sys

NAME = sys.argv[2]
LON0, LON1, LAT0, LAT1 = (float(x) for x in sys.argv[3:7])
W = 1000.0

def merc(lat): return math.log(math.tan(math.pi / 4 + math.radians(lat) / 2))
Y0, Y1 = merc(LAT0), merc(LAT1)
H = round(W * (Y1 - Y0) / math.radians(LON1 - LON0), 1)

def proj(lon, lat):
    x = (lon - LON0) / (LON1 - LON0) * W
    y = (Y1 - merc(lat)) / (Y1 - Y0) * H
    return x, y

topo = json.load(open(sys.argv[1]))
sc, tr = topo['transform']['scale'], topo['transform']['translate']
arcs = []
for a in topo['arcs']:
    x = y = 0; pts = []
    for dx, dy in a:
        x += dx; y += dy
        pts.append((x * sc[0] + tr[0], y * sc[1] + tr[1]))
    arcs.append(pts)

def ring(idx):
    out = []
    for i in idx:
        pts = arcs[i] if i >= 0 else arcs[~i][::-1]
        out.extend(pts if not out else pts[1:])
    return out

def path(rings):
    d = []
    for r in rings:
        if not any(LON0 - 5 <= p[0] <= LON1 + 5 and LAT0 - 5 <= p[1] <= LAT1 + 5 for p in r):
            continue
        last = None; seg = []
        for lon, lat in r:
            lat = max(min(lat, 84), -84)
            x, y = proj(lon, lat)
            q = (round(x, 1), round(y, 1))
            if q != last: seg.append(q); last = q
        if len(seg) >= 3:
            d.append('M' + 'L'.join(f'{x:g},{y:g}' for x, y in seg) + 'Z')
    return ''.join(d)

countries = []
for g in topo['objects']['countries']['geometries']:
    polys = g['arcs'] if g['type'] == 'MultiPolygon' else [g['arcs']] if g['type'] == 'Polygon' else []
    rings = [ring(r) for poly in polys for r in poly]   # Außenring und Löcher (even-odd)
    d = path(rings)
    if d:
        countries.append({'name': g['properties'].get('name', ''), 'd': d})
json.dump({'width': W, 'height': H, 'lon0': LON0, 'lon1': LON1, 'lat0': LAT0, 'lat1': LAT1, 'countries': countries}, open(f'resources/maps/{NAME}.json', 'w'), ensure_ascii=False, separators=(',', ':'))
print(len(countries), 'Länder', H)
