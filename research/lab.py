#!/usr/bin/env python3
"""The night lab (28 Dec 2026): does a robot that invents its own trading rules find anything real, or only luck?
python3 research/lab.py FOLDER [shuffles]      FOLDER holds the daily candles of every coin (research/finder.py get FOLDER)
A rule is two or three plain conditions (rose more than x in 30 days, under its 100-day average, Bitcoin rising ...) and one way to get out. Bought at the next opening price, 0.4% costs.
Every day only the 40 coins with the most trading of the last 30 days may be bought, as they were on that day, so dead coins count too.
Three times, written down before any result was seen: until June 2022 chooses, July 2022 to December 2024 must agree, from January 2025 on is the exam and is opened once for the winners.
All trades of two weeks count as one witness. The same search on shuffled time (results moved by a random number of days) shows what luck alone finds."""
import sys, os, json, glob, time, warnings, numpy as np, concurrent.futures as cf
warnings.filterwarnings('ignore')
DAY = 86400; T1 = 1656633600 // DAY; T2 = 1735689600 // DAY; TOP = 40; COST = .004
NO = set('USDC FDUSD TUSD USDP DAI USD1 EUR EURI AEUR PAXG XAUT WBTC WBETH BUSD USDE RLUSD XUSD BFUSD U USDS PYUSD GBP TRY BRL AUD BNSOL BTTC USTC RWUSD UST USDSB PAX SUSD BIDR VAI BKRW KGST USDSOLD'.split())
JOKE = set('DOGE SHIB PEPE WIF BONK FLOKI TRUMP PENGU PUMP AAVE ENA ONDO HYPE UNI WLD CRV LUNC MEME BOME PEOPLE TURBO NEIRO PNUT ACT GOAT MOODENG 1000SATS DOGS HMSTR NOT 1MBABYDOGE 1000CAT 1000CHEEMS COMP MKR SUSHI CAKE JST SUN BNT WIN FUN DENT ALPACA'.split())
# name, longest days, stop, target, trailing stop
EX = [('3 days', 3, 0, 0, 0), ('7 days', 7, 0, 0, 0), ('14 days', 14, 0, 0, 0), ('30 days', 30, 0, 0, 0), ('14 days, -10 / +15', 14, .10, .15, 0), ('30 days, -15 / +25', 30, .15, .25, 0), ('60 days, -20 / +40', 60, .20, .40, 0), ('45 days, trailing 18', 45, .18, 0, .18)]
Q = [5, 10, 20, 35, 50, 65, 80, 90, 95]


def roll(x, n, f):
    o = np.full(len(x), np.nan)
    if len(x) >= n:
        w = np.lib.stride_tricks.sliding_window_view(x, n); o[n-1:] = f(w, axis=1)
    return o


def parts(f):
    """a coin that was relaunched or renamed after a pause at quite another price is a new coin (LUNA of May 2022 looked like a gain of 177,400 times)"""
    d = json.load(open(f))
    if len(d) < 120: return []
    a = np.array(d, float); q = a[1:, 1]/a[:-1, 4]; cut = np.nonzero((np.diff(a[:, 0]) > 1.5*DAY) & ((q > 2) | (q < .5)))[0]+1
    return [x for x in np.split(a, cut) if len(x) >= 120]


def one(z):
    f, a, dead = z; s = os.path.basename(f)[:-9]
    t = (a[:, 0]//DAY).astype(int); o, h, l, c, v = a[:, 1], a[:, 2], a[:, 3], a[:, 4], a[:, 5]*a[:, 4]
    ok = np.ones(len(t), bool); ok[1:] = np.diff(t) == 1; n = len(c)
    r = lambda k: np.concatenate([np.full(k, np.nan), c[k:]/c[:-k]-1]) if n > k else np.full(n, np.nan)
    lr = np.concatenate([[np.nan], np.diff(np.log(c))]); sd = lambda k: roll(lr, k, np.std)
    ma = lambda k: c/roll(c, k, np.mean)-1; vm = roll(v, 20, np.mean)
    up = np.where(lr > 0, lr, 0.); dn = np.where(lr < 0, -lr, 0.); g = roll(up, 14, np.mean); b = roll(dn, 14, np.mean)
    F = {'r1': r(1), 'r3': r(3), 'r7': r(7), 'r14': r(14), 'r30': r(30), 'r60': r(60), 'r90': r(90), 'r180': r(180),
         'h20': c/roll(h, 20, np.max)-1, 'h50': c/roll(h, 50, np.max)-1, 'h200': c/roll(h, 200, np.max)-1, 'l20': c/roll(l, 20, np.min)-1,
         'm20': ma(20), 'm50': ma(50), 'm100': ma(100), 'm200': ma(200), 'rsi': 100*g/(g+b), 'v20': sd(20), 'vq': sd(7)/sd(60), 'vr': v/np.concatenate([[np.nan], vm[:-1]]), 'vt': vm/roll(v, 90, np.mean), 'up10': roll((lr > 0).astype(float), 10, np.sum)}
    R = np.full((n, len(EX)), np.nan)
    for e, (_, H, st, tg, tr) in enumerate(EX):
        for i in range(n-1):
            p = o[i+1]; pk = p; x = None; end = min(i+H, n-1)
            if not st and not tg:
                if i+H < n: x = c[i+H]/p-1
                elif n and dead: x = c[-1]/p-1      # the coin died while we held it
            else:
                for j in range(i+1, end+1):
                    s0 = pk*(1-tr) if tr else p*(1-st)
                    if l[j] <= s0: x = min(s0, o[j] if j > i+1 else s0)/p-1; break
                    if tg and h[j] >= p*(1+tg): x = tg; break
                    pk = max(pk, h[j])
                if x is None and (i+H < n or dead): x = c[end]/p-1
            if x is not None: R[i, e] = max(-1, x-COST)
    return s, t, c, roll(v, 30, np.sum), F, R, ok


def table(src):
    files = [f for f in sorted(glob.glob(src+'/*USDT.json')) if os.path.basename(f)[:-9] not in NO | JOKE]
    with cf.ProcessPoolExecutor() as ex: P = [(f, a) for f in files for a in parts(f)]; last = max(a[-1, 0] for f, a in P); C = list(ex.map(one, [(f, a, a[-1, 0] < last-5*DAY) for f, a in P], chunksize=8))
    btc = next(x for x in C if x[0] == 'BTC'); T0 = int(btc[1][0]); N = int(btc[1][-1])-T0+1; K = len(C)
    V = np.zeros((N, K)); ix = -np.ones((N, K), int)
    for k, x in enumerate(C):
        m = (x[1] >= T0) & (x[1] < T0+N); V[x[1][m]-T0, k] = np.nan_to_num(x[3][m]); ix[x[1][m]-T0, k] = np.nonzero(m)[0]
    rows = []
    for d in range(200, N-1):
        top = np.argsort(-V[d])[:TOP]; rows += [(d, k, ix[d, k]) for k in top if V[d, k] > 2e7 and ix[d, k] >= 60]
    rows = np.array(rows); D = rows[:, 0]; names = list(C[0][4]); X = {f: np.array([C[k][4][f][i] for _, k, i in rows]) for f in names}; R = np.array([C[k][5][i] for _, k, i in rows])
    # the whole market on that day, the same for every coin
    b = {f: dict(zip(btc[1]-T0, btc[4][f])) for f in ('r7', 'r30', 'm100', 'm200', 'v20')}
    for f in b: X['B_'+f] = np.array([b[f].get(d, np.nan) for d in D])
    st = np.searchsorted(D, np.arange(N+1)); br = np.full(N, np.nan); fl = np.full(N, np.nan); rk30 = np.full(len(D), np.nan); rk7 = rk30.copy()
    for d in range(N):
        a, z = st[d], st[d+1]
        if z-a < 10: continue
        br[d] = np.nanmean(X['m50'][a:z] > 0); fl[d] = np.nanmean(X['r7'][a:z] < -.15)
        for f, k in (('r30', rk30), ('r7', rk7)):
            y = X[f][a:z]; k[a:z] = np.argsort(np.argsort(np.nan_to_num(y, nan=-9)))/(z-a-1)
    X['breadth'] = br[D]; X['fell'] = fl[D]; X['rank30'] = rk30; X['rank7'] = rk7; X['vsB'] = X['r30']-X['B_r30']
    return D+T0, rows[:, 1], [x[0] for x in C], X, R


def atoms(day, X):
    tr = day < T1; A = []
    for f, x in X.items():
        q = np.unique(np.nanpercentile(x[tr], Q))
        for v in q: A.append(((f, '>', float(v)), x >= v)); A.append(((f, '<', float(v)), x <= v))
    return A


class Judge:
    """how good is a set of buys? All trades of two weeks are one witness"""
    def __init__(s, day, R):
        s.day = day; s.R = R; s.ok = ~np.isnan(R); s.blk = ((day-day.min())//14).astype(int); s.nb = s.blk.max()+1; s.era = np.where(day < T1, 0, np.where(day < T2, 1, 2))
        s.base = np.array([[np.nanmean(R[(s.era == e), k]) for k in range(R.shape[1])] for e in range(3)])

    def __call__(s, m, k, e):
        i = np.nonzero(m & s.ok[:, k] & (s.era == e))[0]
        if len(i) < 20: return None
        r = s.R[i, k]; b = s.blk[i]; n = np.bincount(b, minlength=s.nb); w = np.bincount(b, r, minlength=s.nb); u = n > 0; y = w[u]/n[u]
        if len(y) < 6: return None
        return len(i), (r > 0).mean(), r.mean(), len(y), y.mean(), (y.mean()-max(0, s.base[e, k]))/(y.std(ddof=1)/np.sqrt(len(y))+1e-9), (y > 0).mean()


def search(day, coin, X, R, beam=220, seed=None, talk=True):
    """pairs of conditions, then the best pairs with a third one. Gives the rules that pass the first two times"""
    if seed is not None:                       # luck only: the results of all coins move together by the same number of days, the signs stay
        rg = np.random.default_rng(seed); u = np.unique(day); sh = int(rg.integers(200, len(u)-200)); pos = {(d, c): i for i, (d, c) in enumerate(zip(day, coin))}; to = dict(zip(u, np.roll(u, sh)))
        by = {}
        for i, d in enumerate(day): by.setdefault(d, []).append(i)
        R2 = np.full_like(R, np.nan)
        for d, I in by.items():
            J = by[to[d]]; J = rg.permutation(J); R2[I] = R[[J[z % len(J)] for z in range(len(I))]]
        R = R2
    A = atoms(day, X); J = Judge(day, R); M = [a[1] for a in A]; pre = J.era == 0; cnt = 0; best = []
    P = np.array(M)[:, pre]; ne = R.shape[1]; Rt = np.nan_to_num(R[pre]); okt = (~np.isnan(R[pre])).astype(np.float32); Rw = (Rt > 0).astype(np.float32); Pf = P.astype(np.float32)
    S = []                                      # fast first look at all pairs at once: number, average, share won
    for k in range(ne):
        n = (Pf*okt[:, k]) @ Pf.T; s = (Pf*(Rt[:, k]*okt[:, k]).astype(np.float32)) @ Pf.T; w = (Pf*Rw[:, k]) @ Pf.T; cnt += len(A)*(len(A)-1)//2
        with np.errstate(all='ignore'): a = s/n; wr = w/n
        i, j = np.nonzero(np.triu((n >= 60) & (n < .12*pre.sum()) & (a > .012+J.base[0, k].clip(0)) & (wr > .55), 1)); S += [(float(a[x, y]*np.sqrt(n[x, y])), x, y, k) for x, y in zip(i, j) if A[x][0][0] != A[y][0][0]]
    S.sort(reverse=True); seen = set(); L = []
    for z, x, y, k in S[:6000]:
        q = J(M[x] & M[y], k, 0)
        if q and q[3] >= 12 and q[5] > 2.2: L.append((q[5], (x, y), k))
    L.sort(reverse=True); L3 = []
    for z, (x, y), k in L[:beam]:
        m = M[x] & M[y]; f = {A[x][0][0], A[y][0][0]}
        for w in range(len(A)):
            if A[w][0][0] in f: continue
            key = (tuple(sorted((x, y, w))), k)
            if key in seen: continue
            seen.add(key); cnt += 1; q = J(m & M[w], k, 0)
            if q and q[0] >= 60 and q[3] >= 12 and q[5] > z+.25 and q[1] > .58: L3.append((q[5], key[0], k))
    P1 = [x for x in L+L3 if x[0] > 2.8]; out = []
    for z, key, k in sorted(P1, reverse=True):
        m = np.logical_and.reduce([M[i] for i in key]); a = J(m, k, 0); b = J(m, k, 1)
        if a and b and a[1] >= .57 and b[1] >= .57 and a[2] > .015 and b[2] > .015 and b[3] >= 8 and b[5] > 1.3: out.append((key, k, a, b, m))
    if talk: print(f'  tried {cnt:,} ideas, {len(P1)} good until 2022, {len(out)} also good until 2024')
    return out, J, A, len(P1), cnt


def different(out, J, cap=.35):
    """rules that buy mostly the same things count once"""
    K = []
    for x in sorted(out, key=lambda x: -(min(x[2][5], 4)+min(x[3][5], 3))):
        if all((x[4] & y[4]).sum()/max(1, min(x[4].sum(), y[4].sum())) < cap for y in K): K.append(x)
    return K


def say(A, key, k): return ' and '.join(f'{A[i][0][0]} {A[i][0][1]} {A[i][0][2]:.3g}' for i in key)+f' | {EX[k][0]}'


def luck(a):
    day, coin, X, R, s = a; out, J, A, n1, cnt = search(day, coin, X, R, seed=s, talk=False); K = different(out, J); e = [J(m, k, 2) for key, k, a, b, m in K]
    return n1, len(out), len(K), sum(bool(q and q[1] >= .55 and q[2] > .01 and q[5] > .5) for q in e)


if __name__ == '__main__':
    src = sys.argv[1]; ns = int(sys.argv[2]) if len(sys.argv) > 2 else 6; t0 = time.time(); f = os.path.join(os.path.dirname(os.path.abspath(src)), 'lab-table.npz')
    if os.path.exists(f): z = np.load(f, allow_pickle=True); day, coin, names, X, R = z['day'], z['coin'], list(z['names']), z['X'].item(), z['R']
    else: day, coin, names, X, R = table(src); np.savez(f, day=day, coin=coin, names=names, X=X, R=R)
    print(f'{len(day):,} coin days, {len(set(coin))} coins, {len(X)} signs, {time.time()-t0:.0f} s'); out, J, A, n1, cnt = search(day, coin, X, R); K = different(out, J)
    print('any day:', [f'{100*x:.1f}' for x in J.base[0]], [f'{100*x:.1f}' for x in J.base[1]], [f'{100*x:.1f}' for x in J.base[2]]); print(f'{len(K)} different rules go to the exam'); ok = 0
    for key, k, a, b, m in K:
        e = J(m, k, 2); g = bool(e and e[1] >= .55 and e[2] > .01 and e[5] > .5); ok += g
        print(('PASS ' if g else 'fail ')+say(A, key, k)); print('      ', ' / '.join(f'{q[0]} trades {100*q[1]:.0f}% won {100*q[2]:+.1f}% ({q[3]} witnesses, t {q[5]:.1f})' if q else 'too few' for q in (a, b, e)))
    print(f'{ok} of {len(K)} passed the exam. {time.time()-t0:.0f} s')
    with cf.ProcessPoolExecutor(3) as ex: Z = list(ex.map(luck, [(day, coin, X, R, s) for s in range(ns)]))
    print('luck alone:', Z)
