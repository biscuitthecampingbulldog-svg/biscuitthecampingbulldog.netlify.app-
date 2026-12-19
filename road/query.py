import json, sys, urllib.request, math, time
job = json.load(open('job.json'))
def mb(a, q):
    R = 3958.8; t = math.pi / 180; dLa = (q[0] - a[0]) * t; dLo = (q[1] - a[1]) * t
    h = math.sin(dLa / 2) ** 2 + math.cos(a[0] * t) * math.cos(q[0] * t) * math.sin(dLo / 2) ** 2
    return 2 * R * math.asin(math.sqrt(h))
out = {}; bad = 0; tot = 0
for a in job['areas']:
    pts = [a['c']] + a['d']
    url = 'http://127.0.0.1:5000/table/v1/driving/' + ';'.join('%.6f,%.6f' % (p[1], p[0]) for p in pts) + '?sources=0&annotations=distance'
    r = json.load(urllib.request.urlopen(url))
    snap0 = r['sources'][0].get('distance', 0)
    row = {}
    for j, q in enumerate(a['d']):
        tot += 1
        d = r['distances'][0][j + 1]; snap = r['destinations'][j + 1].get('distance', 0)
        sl = mb(a['c'], q)
        if d is None or snap > 5000 or snap0 > 5000 or (d / 1609.34) < sl * 0.97 - 0.5:
            bad += 1; print('REJ', a['k'], '%.4f,%.4f' % (q[0], q[1]), 'snap', round(snap), 'snap0', round(snap0), 'road', None if d is None else round(d / 1609.34, 1), 'line', round(sl, 1)); continue
        if snap > 1500: print('FAR', a['k'], '%.4f,%.4f' % (q[0], q[1]), 'snap', round(snap))
        row['%.4f,%.4f' % (q[0], q[1])] = round((d + snap + snap0) / 1609.34, 1)
    out[a['k']] = row
json.dump(out, open(sys.argv[1], 'w'))
print('pairs', tot, 'no road answer', bad)
