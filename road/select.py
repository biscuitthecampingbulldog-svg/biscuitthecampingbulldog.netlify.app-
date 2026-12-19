import json, sys
idx = json.load(open(sys.argv[1]))
ALL = json.load(open('road/pairs.json'))
for st in sorted({a['k'].split('|')[0] for a in ALL}):
  areas = [a for a in ALL if a['k'].split('|')[0] == st]
  lats = [p[0] for a in areas for p in [a['c']] + a['d']]; lngs = [p[1] for a in areas for p in [a['c']] + a['d']]
  B = 0.4
  bb = [min(lngs) - B, min(lats) - B, max(lngs) + B, max(lats) + B]
  urls = []
  for f in idx['features']:
      p = f['properties']
      if p.get('parent') not in ('us', 'canada') or 'pbf' not in p.get('urls', {}): continue
      g = f['geometry']; xs = []; ys = []
      def walk(c):
          if isinstance(c[0], (int, float)): xs.append(c[0]); ys.append(c[1])
          else:
              for x in c: walk(x)
      walk(g['coordinates'])
      if min(xs) <= bb[2] and max(xs) >= bb[0] and min(ys) <= bb[3] and max(ys) >= bb[1]: urls.append(p['urls']['pbf'])
  json.dump({'bbox': bb, 'urls': urls, 'areas': areas}, open('jobs/' + st + '.json', 'w'))
  print(st, len(areas), 'areas', bb, urls)