import json, sys, math
idx = json.load(open(sys.argv[1]))
ALL = json.load(open('road/pairs.json'))
CAP = 200  # trips longer than this (straight line) are left out of the map area and show straight-line miles
def mb(a, q):
    R = 3958.8; t = math.pi / 180; dLa = (q[0] - a[0]) * t; dLo = (q[1] - a[1]) * t
    h = math.sin(dLa / 2) ** 2 + math.cos(a[0] * t) * math.cos(q[0] * t) * math.sin(dLo / 2) ** 2
    return 2 * R * math.asin(math.sqrt(h))
regs = []
for f in idx['features']:
    p = f['properties']
    if p.get('parent') not in ('us', 'canada') or 'pbf' not in p.get('urls', {}) or p['id'].startswith('us-'): continue
    xs = []; ys = []
    def walk(c):
        if isinstance(c[0], (int, float)): xs.append(c[0]); ys.append(c[1])
        else:
            for x in c: walk(x)
    walk(f['geometry']['coordinates'])
    regs.append({'id': p['id'].replace('/', '_'), 'url': p['urls']['pbf'], 'bb': [min(xs), min(ys), max(xs), max(ys)]})
need = set(); states = sorted({a['k'].split('|')[0] for a in ALL})
for st in states:
    areas = [a for a in ALL if a['k'].split('|')[0] == st]
    pts = [p for a in areas for p in [a['c']] + [q for q in a['d'] if mb(a['c'], q) <= CAP]]
    B = 0.3
    bb = [min(p[1] for p in pts) - B, min(p[0] for p in pts) - B, max(p[1] for p in pts) + B, max(p[0] for p in pts) + B]
    ids = [r['id'] for r in regs if r['bb'][0] <= bb[2] and r['bb'][2] >= bb[0] and r['bb'][1] <= bb[3] and r['bb'][3] >= bb[1]]
    need.update(ids)
    json.dump({'bbox': bb, 'regions': ids, 'areas': areas}, open('jobs/' + st + '.json', 'w'))
    print(st, len(areas), 'areas', len(ids), 'regions', ids)
json.dump(sorted(need), open('jobs/_regions.json', 'w'))
json.dump({r['id']: r['url'] for r in regs if r['id'] in need}, open('jobs/_urls.json', 'w'))
print('regions needed', len(need))
