#!/usr/bin/env python3
"""The history brain (28 Dec 2026): gold by month since August 1971, when its price became free, and the light for coins.
python3 research/past.py MONTHLY_GOLD.csv CPI.csv [BTC.json]     both tables are public (github.com/datasets: gold-prices, s-and-p-500)
A month's price is the average of its days, so every buy here is made in the NEXT month: otherwise a trend looks better than it is.
One idea only, the oldest and simplest one: is gold over or under its average of the last 10 months? Costs 3% (the dealer). Months stand close together, so they are also counted as spells: one stay over or under the average is one witness."""
import csv, sys, json, numpy as np
g = {r['Date'][:7]: float(r['Price']) for r in csv.DictReader(open(sys.argv[1]))}; c = {r['Date'][:7]: float(r['Consumer Price Index'] or 0) for r in csv.DictReader(open(sys.argv[2]))}
K = [k for k in sorted(g) if k >= '1970-11']; p = np.array([g[k] for k in K]); n = len(p); Y = np.array([int(k[:4]) for k in K]); cp = np.array([c.get(k, 0) for k in K])
for i in range(1, n): cp[i] = cp[i] or cp[i-1]
real = p*cp[-1]/cp; rng = np.random.default_rng(5)
avg = lambda w: np.array([np.nan if j < w-1 else p[j]/p[j-w+1:j+1].mean()-1 for j in range(n)])
E = (('1971 to 1987', 1971, 1987), ('1988 to 2004', 1988, 2004), ('2005 to 2026', 2005, 2026), ('all', 1971, 2026))


def after(m, h, a, b, x=p):
    i = np.array([j for j in range(9, n-h-1) if m[j] and a <= Y[j] <= b]); r = x[i+1+h]/x[i+1]-1 if len(i) else np.array([])
    return (len(i), 100*(r > .03).mean(), 100*r.mean(), 100*np.median(r), 100*r.min()) if len(i) > 11 else None


if __name__ == '__main__':
    f = lambda q: 'few' if q is None else f'{q[0]:3d} months, won {q[1]:.0f}, average {q[2]:+.0f}%, usual {q[3]:+.0f}%, worst {q[4]:.0f}%'
    any_ = np.ones(n, bool)
    for h in (12, 36):
        print(f'\nkept {h} months (won = more than the 3% the dealer takes)')
        for w in (6, 8, 10, 12, 15):
            m = avg(w)
            for nm, s in (('over ', m > 0), ('under', m <= 0)): print(f'  {w:2d} month average {nm}', ' | '.join(f'{e[0]}: {f(after(s, h, e[1], e[2]))}' for e in E))
        print('  any month                ', ' | '.join(f'{e[0]}: {f(after(any_, h, e[1], e[2]))}' for e in E))
    m = avg(10); s = m > 0
    # each spell is one witness
    S = []; j = 9
    while j < n:
        z = j
        while z+1 < n and s[z+1] == s[j]: z += 1
        S.append((bool(s[j]), j, z)); j = z+1
    print('\nspells', len(S)); 
    for h in (6, 12):
        for a, b in ((1971, 2004), (2005, 2026)):
            u = [np.mean([p[i+1+h]/p[i+1]-1 for i in range(x[1], x[2]+1) if i+1+h < n]) for x in S if x[0] and x[1]+1+h < n and a <= Y[x[1]] <= b]; d = [np.mean([p[i+1+h]/p[i+1]-1 for i in range(x[1], x[2]+1) if i+1+h < n]) for x in S if not x[0] and x[1]+1+h < n and a <= Y[x[1]] <= b]
            print(f'  {h} months, {a}-{b}: over {len(u)} spells {100*np.mean(u):+.1f}%, under {len(d)} spells {100*np.mean(d):+.1f}%')
    # luck: the same question with the average moved by a random number of months
    i = np.arange(9, n-13); r = p[i+13]/p[i+1]-1; real_gap = r[s[i]].mean()-r[~s[i]].mean(); L = [r[q].mean()-r[~q].mean() for q in (np.roll(s[i], k) for k in rng.integers(24, len(i)-24, 4000))]; print(f'  gap over/under after 12 months {100*real_gap:.1f} points, luck makes this or more {100*np.mean(np.array(L) >= real_gap):.1f} of 100 times')
    # ways to buy: someone who wants gold for years starts in any month that is under the average
    def way(i, k, H=48):
        """the money of the owner after H months; what is not in gold earns nothing"""
        q = p[i+1:i+1+H+1]; ov = s[i:i+H+1]
        if k == 'all at once': b = [(0, 1.)]
        if k == 'a twelfth each month': b = [(t, 1/12) for t in range(12)]
        if k == 'three parts, each 6% lower, the rest over the average':
            b = []; l = [q[0], q[0]*.94, q[0]*.88]; left = [0, 1, 2]
            for t in range(H):
                if t and ov[t]: b += [(t, 1/3)]*len(left); left = []; break
                for z in list(left):
                    if q[t] <= l[z]*1.0001: b.append((t, 1/3)); left.remove(z)
        if k == 'wait until it is over the average': t = next((t for t in range(1, H) if ov[t]), None); b = [] if t is None else [(t, 1.)]
        if k == 'one third now, two thirds when it is over the average': t = next((t for t in range(1, H) if ov[t]), None); b = [(0, 1/3)]+([] if t is None else [(t, 2/3)])
        w = sum(a for _, a in b); v = np.array([1-sum(a for t, a in b if t <= T)+sum(a*.97*q[T]/q[t] for t, a in b if t <= T) for T in range(H+1)]); return v[-1]-1, v.min()-1, w
    print('\nstart in a month under the average, look 4 years later')
    for k in ('all at once', 'a twelfth each month', 'three parts, each 6% lower, the rest over the average', 'wait until it is over the average', 'one third now, two thirds when it is over the average'):
        o = []
        for a, b in ((1971, 2004), (2005, 2026)): z = [way(i, k) for i in range(9, n-50) if not s[i] and a <= Y[i] <= b]; o.append(f'{a}: result {100*np.mean([x[0] for x in z]):+.0f}% usual {100*np.median([x[0] for x in z]):+.0f}%, deepest on the way {100*np.mean([x[1] for x in z]):.0f}% / worst {100*min(x[1] for x in z):.0f}%, lost {100*np.mean([x[0] < 0 for x in z]):.0f} of 100')
        print(f'  {k}:', ' | '.join(o))
    # only in gold while it is over
    for a, b in ((1971, 2004), (2005, 2026), (1980, 2000)):
        i = [j for j in range(9, n-2) if a <= Y[j] <= b]; r = p[np.array(i)+2]/p[np.array(i)+1]-1; q = s[np.array(i)]; sw = np.abs(np.diff(q.astype(int), prepend=0)).sum(); e = np.cumprod(1+r*q); h = np.cumprod(1+r); dd = lambda v: 100*(v/np.maximum.accumulate(v)-1).min()
        print(f'  {a}-{b}: only while over the average x{e[-1]*(.985**sw):.1f} after {sw} switches at 1.5%, worst fall {dd(e):.0f}% | always x{h[-1]:.1f}, worst fall {dd(h):.0f}%')
    print('now', K[-1], p[-1], f'{100*m[-1]:+.1f}% against the 10-month average, {100*(p[-1]/p[-13:].max()-1):.0f}% from the 12-month high, spell since', K[S[-1][1]], 'over' if S[-1][0] else 'under')
    if len(sys.argv) > 3:
        a = np.array(json.load(open(sys.argv[3])), float); q = a[:, 4]; o = a[:, 1]; yr = 1970+a[:, 0]/86400/365.25; N = len(q)
        for w in (50, 100, 150, 200):
            m = np.array([np.nan if j < w-1 else q[j]/q[j-w+1:j+1].mean()-1 for j in range(N)])
            for h in (30, 90): print(f'  Bitcoin {w} days, kept {h}:', ' | '.join(f'{x}-{y} over {100*np.mean([q[j+h]/o[j+1] > 1.004 for j in I if m[j] > 0]):.0f} won {100*np.mean([q[j+h]/o[j+1]-1 for j in I if m[j] > 0]):+.1f}%, under {100*np.mean([q[j+h]/o[j+1] > 1.004 for j in I if m[j] <= 0]):.0f} won {100*np.mean([q[j+h]/o[j+1]-1 for j in I if m[j] <= 0]):+.1f}%' for x, y in ((2017, 2022.5), (2022.5, 2027)) for I in [[j for j in range(w, N-h-1) if x <= yr[j] < y]]))
