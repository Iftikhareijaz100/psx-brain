#!/usr/bin/env python3
"""The opportunity finder (28 Dec 2026): 24 new ideas for coin trades of 3 days to 3 months, on every coin that ever traded against the dollar on Binance, dead ones too.
python3 research/finder.py get FOLDER      loads the daily candles from Binance's public data store (744 pairs, about 8 minutes)
python3 research/finder.py FOLDER [N]      the test, and N searches with shuffled signals to see what luck alone gives (default 6)
Rules, written down before any result was seen: bought at the next day's opening price, 0.4% costs. Until June 2022 chooses, from July 2022 on must agree. An idea passes with at least 30 / 20 trades,
57 of 100 won, +1.5% on average, better than the same exit from any day of the same coins, and t over 2 (old) and 1 (new) when all trades of two weeks count as one witness.
Result: two of 24 passed on all coins (22 are here). BREAKOUT is used. "WHOLE MARKET FELL" overlaps with the crash week, and showed that a coin that crashes alone won only 50 and 44 of 100: the crash plan now asks for a falling market.
A model with all signs together, learning year by year, was not better than the plain rules. 12 signs for gold of one to three months: none paid the dealer's 3%, neither 1985-89 nor 2020-26."""
import sys, os, re, io, json, glob, time, zipfile, warnings, urllib.request, concurrent.futures as cf, numpy as np
warnings.filterwarnings('ignore'); DAY = 86400; CUT = 1656633600; SRC = sys.argv[-1]
NO = set('USDC FDUSD TUSD USDP DAI USD1 EUR EURI AEUR PAXG XAUT WBTC WBETH BUSD USDE RLUSD XUSD BFUSD U USDS PYUSD GBP TRY BRL AUD BNSOL BTTC USTC RWUSD UST USDSB PAX SUSD BIDR VAI BKRW KGST USDSOLD'.split())
JOKE = set('DOGE SHIB PEPE WIF BONK FLOKI TRUMP PENGU PUMP AAVE ENA ONDO HYPE UNI WLD CRV LUNC MEME BOME PEOPLE TURBO NEIRO PNUT ACT GOAT MOODENG 1000SATS DOGS HMSTR NOT 1MBABYDOGE 1000CAT 1000CHEEMS COMP MKR SUSHI CAKE JST SUN BNT WIN FUN DENT ALPACA'.split())      # jokes, lending with interest, betting


def load_all(out):
    B = 'https://s3-ap-northeast-1.amazonaws.com/data.binance.vision'; P = 'data/spot/monthly/klines/'; os.makedirs(out, exist_ok=True)

    def get(u):
        for i in range(4):
            try: return urllib.request.urlopen(u, timeout=30).read()
            except Exception: time.sleep(.5*(i+1))
        return b''
    S = []; m = ''
    while True:
        x = get(f'{B}?delimiter=/&prefix={P}&marker={m}').decode(); p = re.findall(f'<Prefix>{P}([^<]+)/</Prefix>', x); S += p
        if '<IsTruncated>true' not in x or not p: break
        m = f'{P}{p[-1]}/'
    S = [s for s in S if s.endswith('USDT') and s.isascii() and (not re.search('(UP|DOWN|BULL|BEAR)USDT$', s) or s in ('JUPUSDT', 'SYRUPUSDT'))]

    def one(s):
        f = f'{out}/{s}.json'; R = {}
        if os.path.exists(f): return
        for k in re.findall('<Key>([^<]+\\.zip)</Key>', get(f'{B}?delimiter=/&prefix={P}{s}/1d/').decode()):
            b = get(f'{B}/{k}')
            if not b: continue
            z = zipfile.ZipFile(io.BytesIO(b))
            for l in z.read(z.namelist()[0]).decode().split('\n'):
                a = l.split(',')
                if len(a) > 5 and a[0].isdigit(): q = int(a[0]); q = q//1000000 if q > 1e14 else q//1000; R[q] = [q]+[float(v) for v in a[1:6]]
        json.dump([R[k] for k in sorted(R)], open(f, 'w'))
    with cf.ThreadPoolExecutor(40) as p: list(p.map(one, S))
    print(len(os.listdir(out)), 'pairs')


def sma(x, n): c = np.cumsum(np.insert(np.nan_to_num(x), 0, 0.)); o = np.full(len(x), np.nan); o[n-1:] = (c[n:]-c[:-n])/n; return o
def roll(x, n, f):
    o = np.full(len(x), np.nan)
    if len(x) >= n: o[n-1:] = f(np.lib.stride_tricks.sliding_window_view(x, n), axis=1)
    return o
def back(x, k): return np.r_[np.full(k, np.nan), x[:-k]] if len(x) > k else np.full(len(x), np.nan)
def rsi(c, n):
    d = np.diff(c, prepend=c[0]); a = b = 0.; o = np.full(len(c), 50.)
    for i in range(1, len(c)): a = (a*(n-1)+max(d[i], 0))/n; b = (b*(n-1)+max(-d[i], 0))/n; o[i] = 100*a/(a+b) if a+b > 0 else 50.
    return o


def facts(n, b):
    t, o, h, l, c, v = b.T[:6]; pc = np.r_[c[0], c[:-1]]; F = dict(n=n, t=t, o=o, h=h, l=l, c=c, atr=sma((np.maximum(h, pc)-np.minimum(l, pc))/pc, 14), u20=sma(v*c, 20), u60=sma(v*c, 60)); F['u60'][:59] = np.nan
    for k in (20, 50, 100, 200): F[f'm{k}'] = sma(c, k)
    for k in (1, 3, 7, 14, 30, 60, 90): F[f'd{k}'] = c/back(c, k)-1
    for k in (3, 20, 55, 100): F[f'hh{k}'] = roll(back(h, 1), k, np.max)
    F['ll20'] = roll(back(l, 1), 20, np.min); F['vr'] = v*c/back(F['u20'], 1); F['r14'] = rsi(c, 14); F['q120'] = np.full(len(c), np.nan)
    if len(c) > 134: w = np.lib.stride_tricks.sliding_window_view(F['atr'][13:], 120); F['q120'][132:] = (w < w[:, -1:]).mean(1)
    return F


def market():
    L = {}
    for f in sorted(glob.glob(SRC+'/*USDT.json')):
        n = os.path.basename(f)[:-9]; a = json.load(open(f))
        if n in NO or len(a) < 260: continue
        a = np.array(a, float); a = a[(a[:, 1:5] > 0).all(1)]
        if len(a) < 260 or np.nanmedian(np.abs(np.diff(np.log(a[:, 4])))) < .0015: continue        # money that stands still
        cut = [0]+[i for i in range(1, len(a)) if a[i, 0]-a[i-1, 0] > 4*DAY or abs(np.log(a[i, 4]/a[i-1, 4])) > 1.6]+[len(a)]        # a coin that was swapped is a new line
        for p, q in zip(cut[:-1], cut[1:]):
            if q-p > 260: L[f'{n}#{p}'] = facts(n, a[p:q])
    B = next(F for F in L.values() if F['n'] == 'BTC' and F['t'][-1] > 1.7e9); bi = {int(t): i for i, t in enumerate(B['t'])}; U = {}
    for F in L.values():
        for t, x in zip(F['t'], F['u60']):
            if x == x: U.setdefault(int(t), []).append(x)
    U = {t: np.sort(v) for t, v in U.items()}; M = {}; W = {}; RS = {}
    dn = roll((B['c'] <= B['m100'])*1., 60, np.sum); cr = (B['c'] > B['m100']) & (back(B['c'], 1) <= back(B['m100'], 1)) & (back(dn, 1) >= 40)
    for k, F in L.items():
        F['rank'] = np.array([len(U[int(t)])-np.searchsorted(U[int(t)], x, 'right')+1 if x == x else 999 for t, x in zip(F['t'], F['u60'])]); ix = np.array([bi.get(int(t), -1) for t in F['t']]); g = lambda x: np.where(ix >= 0, x[ix], np.nan)
        F['up'] = g((B['c'] > B['m100'])*1.) > .5; F['up2'] = g((B['c'] > B['m200'])*1.) > .5; F['ok'] = (F['u20'] > 2e7) & np.isfinite(F['m200']); F['b7'], F['b3'] = g(B['d7']), g(B['d3']); F['rb'] = F['c']/g(B['c']); F['rbh'] = roll(back(F['rb'], 1), 50, np.max); F['bcross'] = g(cr*1.) > .5
        for i in np.flatnonzero((F['rank'] <= 30) & np.isfinite(F['m50'])): M.setdefault(int(F['t'][i]), []).append((F['d30'][i], F['c'][i] > F['m50'][i], F['d7'][i], k, F['rank'][i], F['d60'][i], F['d90'][i]))
    T = sorted(M); wide = np.array([np.mean([x[1] for x in M[t]]) for t in T]); low = roll(back(wide, 1), 15, np.min)
    for t, a, b in zip(T, wide, low):
        W[t] = (np.mean([x[2] < -.2 for x in M[t]]), a > .6 and b < .2)                          # which part of the 30 biggest lost more than 20% in a week; did the market just get healthy
        for col, key in ((0, 'r30'), (5, 'r60'), (6, 'r90')):
            for r, x in enumerate(sorted([x for x in M[t] if x[4] <= 20 and x[col] == x[col]], key=lambda x: -x[col])): RS.setdefault((x[3], key), {})[t] = r+1
    for k, F in L.items():
        F['fell'] = np.array([W.get(int(t), (np.nan, 0))[0] for t in F['t']]); F['thr'] = np.array([W.get(int(t), (0, False))[1] for t in F['t']], bool)
        for key in ('r30', 'r60', 'r90'): d = RS.get((k, key), {}); F[key] = np.array([d.get(int(t), 99) for t in F['t']])
    return L


def exits(F, stop, tgt, T, trail):                              # the same exit from every day. If one day touched both ends, the loss counts
    o, h, l, c, a = F['o'], F['h'], F['l'], F['c'], F['atr']; n = len(c); R = np.full(n, np.nan); D = np.zeros(n); i = np.arange(n); e = np.r_[o[1:], np.nan]; live = np.isfinite(a) & (i+T+1 < n)
    s = e*(1-stop*a) if stop else np.full(n, -1.); g = e*(1+tgt*a) if tgt else np.full(n, 1e99); top = e.copy()
    for k in range(1, T+1):
        j = np.minimum(i+k, n-1); x = live & (o[j] <= s); R[x] = o[j][x]/e[x]-1; D[x] = k; live &= ~x; x = live & (l[j] <= s); R[x] = s[x]/e[x]-1; D[x] = k; live &= ~x; x = live & (h[j] >= g); R[x] = np.maximum(o[j], g)[x]/e[x]-1; D[x] = k; live &= ~x
        if trail: top = np.maximum(top, h[j]); s = np.maximum(s, top-e*stop*a)
    j = np.minimum(i+T, n-1); R[live] = c[j][live]/e[live]-1; D[live] = T; return R, D


two = lambda F: np.full(len(F['t']), F['n'] in ('BTC', 'ETH')); E1 = (4, 1.5, 15, 0)
X = [(3, 1.5, 15, 0), E1, (3, 3, 15, 0), (3, 3, 30, 0), (4, 4, 45, 0), (4, 6, 60, 0), (4, 0, 60, 1), (0, 0, 10, 0), (0, 0, 20, 0), (0, 0, 30, 0)]
IDEAS = {
 'leader 30d top3': lambda F: (F['r30'] <= 3) & F['up'], 'leader 60d top3': lambda F: (F['r60'] <= 3) & F['up'], 'leader 90d top3': lambda F: (F['r90'] <= 3) & F['up'], 'leader 90d rests': lambda F: (F['r90'] <= 5) & F['up'] & (F['d7'] < -.1),
 'stronger than BTC, new': lambda F: (F['rank'] <= 20) & (F['rb'] > F['rbh']) & F['up'] & (F['c'] > F['m50']), 'break 20 with volume': lambda F: (F['rank'] <= 20) & (F['c'] > F['hh20']) & (F['vr'] > 2) & F['up'], 'break 55 with volume': lambda F: (F['rank'] <= 20) & (F['c'] > F['hh55']) & (F['vr'] > 2),
 'quiet then break': lambda F: (F['rank'] <= 20) & (back(F['q120'], 1) < .2) & (F['c'] > F['hh20']) & F['up'], 'big day with volume': lambda F: (F['rank'] <= 20) & (F['d1'] > .08) & (F['vr'] > 3) & (F['c'] > F['m50']),
 'rest at the 50-day line': lambda F: (F['rank'] <= 10) & (F['c'] > F['m100']) & (F['l'] < F['m50']) & (F['c'] > F['m50']) & (F['d90'] > .2) & F['up'], 'oversold in a rise': lambda F: (F['rank'] <= 10) & (F['c'] > F['m200']) & (F['r14'] < 40) & F['up2'],
 'Bitcoin week -15, big two': lambda F: two(F) & (F['b7'] < -.15), 'Bitcoin week -15, big ten': lambda F: (F['rank'] <= 10) & (F['b7'] < -.15), 'Bitcoin 3 days -12, big two': lambda F: two(F) & (F['b3'] < -.12), 'whole market fell': lambda F: (F['rank'] <= 10) & (F['fell'] > .6),
 'false break down': lambda F: (F['rank'] <= 10) & (F['l'] < F['ll20']) & (F['c'] > F['ll20']) & (F['c'] > F['o']) & (F['d30'] < -.15), 'turn after a fall': lambda F: (F['rank'] <= 10) & (back(F['d14'], 1) < -.2) & (F['c'] > F['hh3']),
 'market gets healthy': lambda F: (F['rank'] <= 10) & F['thr'], 'Bitcoin back over 100 days': lambda F: (F['rank'] <= 10) & F['bcross'], 'back over 50 after a big fall': lambda F: (F['rank'] <= 20) & (F['c'] > F['m50']) & (back(F['c'], 1) <= back(F['m50'], 1)) & (back(F['c'], 1) < .6*back(F['hh100'], 1)),
 'strong quarter, big two': lambda F: two(F) & (F['d90'] > .3) & (F['d7'] > 0) & F['up'], 'strong quarter, big ten': lambda F: (F['rank'] <= 10) & (F['d90'] > .5) & (F['d7'] > 0) & F['up']}      # two more used the funding fee of futures: with 9 markets one of them passed, with 284 markets neither did
PLANS = {'strong month': (lambda F: two(F) & (F['d30'] > .2) & (F['c'] > F['m50']) & F['up'], (3, 3, 30, 0)), 'crash week': (lambda F: (F['d7'] < -.25) & (F['rank'] <= 10) & (F['fell'] >= .5), E1), 'crash week, coin alone': (lambda F: (F['d7'] < -.25) & (F['rank'] <= 10) & (F['fell'] < .5), E1), 'breakout': (lambda F: (F['rank'] <= 10) & (F['c'] > F['hh20']) & (F['vr'] > 2) & F['up'], E1)}
C = {}


def ex(k, x):
    if (k, x) not in C: C[k, x] = exits(L[k], *x)
    return C[k, x]


def stat(r, t, b):
    if len(r) < 8: return None
    w = (t//(14*DAY)).astype(int); x = r-b; u, ix = np.unique(w, return_inverse=True); g = np.bincount(ix, x); k = np.bincount(ix); m = x.mean(); s = np.sqrt(((g-m*k)**2).sum()*len(u)/max(1, len(u)-1)); return dict(n=len(r), win=(r > 0).mean(), avg=r.mean(), ex=m, t=m*len(r)/s if s > 0 else 0)


def test(fn, x, shift=0, skip=()):
    R1, T1, K = [], [], []
    for k, F in L.items():
        if F['n'] in skip: continue
        m = np.nan_to_num(fn(F)).astype(bool)
        if shift: j = np.searchsorted(F['t'], F['t']-shift*DAY); m = np.where(F['t']-shift*DAY >= F['t'][0], m[np.minimum(j, len(m)-1)], False)
        m &= F['ok']
        if not m.any(): continue
        K.append(k); R, D = ex(k, x); last = -1
        for i in np.flatnonzero(m & np.isfinite(R)):
            if i > last: R1.append(R[i]-.004); T1.append(F['t'][i]); last = i+D[i]
    if len(R1) < 20: return None
    R1, T1 = np.array(R1), np.array(T1); return [stat(R1[(T1 >= CUT) == h], T1[(T1 >= CUT) == h], np.nanmean(np.concatenate([ex(k, x)[0][L[k]['ok'] & ((L[k]['t'] >= CUT) == h)] for k in K]))-.004) for h in (0, 1)]


passed = lambda z: z and z[0] and z[1] and z[0]['n'] >= 30 and z[1]['n'] >= 20 and min(a['win'] for a in z) >= .57 and min(a['avg'] for a in z) >= .015 and min(a['ex'] for a in z) > 0 and z[0]['t'] > 2 and z[1]['t'] > 1
say = lambda z: ' | '.join('%4d trades %3.0f%% won %+5.1f%% t%+4.1f' % (a['n'], 100*a['win'], 100*a['avg'], a['t']) if a else '-' for a in z)
if __name__ == '__main__':
    if sys.argv[1] == 'get': load_all(sys.argv[2]); sys.exit()
    N = 6
    if len(sys.argv) > 2: SRC, N = sys.argv[1], int(sys.argv[2])
    L = market(); print(len(L), 'lines of prices. old years | new years')
    for n, fn in IDEAS.items():
        Z = [(x, test(fn, x)) for x in X]; Z = [z for z in Z if z[1] and z[1][0]]
        if Z: x, z = max(Z, key=lambda z: (bool(passed(z[1])), z[1][0]['t'])); print('  %-30s %-16s %s %s' % (n, x, say(z), 'PASSED' if passed(z) else ''))
    rg = np.random.default_rng(1); print('by luck, ideas that pass:', [sum(any(passed(test(fn, x, int(s))) for x in X) for fn in IDEAS.values()) for s in rg.integers(120, 1200, N)])
    print('the plans in use, without jokes, lending and betting coins'); [print('  %-30s %s' % (n, say(test(fn, x, skip=JOKE)))) for n, (fn, x) in PLANS.items()]
