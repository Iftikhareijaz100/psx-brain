#!/usr/bin/env python3
"""The lean for the next candle, and all test results in one file for the server (v3/candle-long.json: only sums and averages, no prices).
   python3 research/candles.py FOLDER       FOLDER as for research/candles.php, which finds the patterns (the same code as on the server)
A logistic sum of 16 things: the last moves over 1 to 120 candles, the form of the last candle, and which group of candle patterns it completes.
Every half year from 2020 on is predicted only from the time before it. How much of a lean may be believed (a) comes from the last one or two years only, whichever is lower.
27 Dec 2026: coins, next hour 53 of 100 right (52 in the last two years), up to 59 (56) when it leaned hard; next 4 hours the same; coins for a day, gold for 4 hours or a day: no better than a coin. Gold for an hour worked until 2024. Nothing earned its costs."""
import json,os,sys,subprocess,tempfile,datetime
import numpy as np
np.seterr(all='ignore');HERE=os.path.dirname(os.path.abspath(__file__));SRC=sys.argv[1];TMP=tempfile.mkdtemp();php=lambda *a:subprocess.Popen(['php',HERE+'/candles.php',SRC,*a],stdout=subprocess.PIPE)
CO=['BTC','ETH','SOL','XRP','BNB'];F=['m1','m1a','m2','m3','m6','m12','m24','m48','m120','pos','up','dn','cu','cd','ou','od'];SEC={'1h':3600,'4h':14400,'1d':86400}
G={'cu':'ham iham drag eng pier har twb mor tiu tou','cd':'hang star grav engd dark hard twt eve tid tod','ou':'mar sol r3 ibu g5','od':'mard crow f3 ibd r5'};I={k:g for g,v in G.items() for k in v.split()}
def ema(x,hl):
    a=1-.5**(1/hl);o=np.empty(len(x));e=x[0]
    for i,v in enumerate(x):e+=a*(v-e);o[i]=e
    return o
def feats(B,ev,tf,gold):
    t,o,h,l,c=np.array(B,float).T;lc=np.log(c);N=len(c);r=np.append(0,np.diff(lc));sg=np.maximum(np.sqrt(.7*ema(r**2,20)+.3*ema(r**2,120)),1e-5);X={}
    for k in(1,2,3,6,12,24,48,120):
        x=np.zeros(N);x[k:]=(lc[k:]-lc[:-k])/(sg[k:]*np.sqrt(k));X[f'm{k}']=np.clip(x,-4,4)
    X['m1a']=np.abs(X['m1'])*X['m1']/2;R=np.maximum(h-l,1e-12);X['pos']=(2*c-h-l)/R;X['up']=(h-np.maximum(o,c))/R;X['dn']=(np.minimum(o,c)-l)/R
    for g in G:X[g]=np.zeros(N)
    for i,k in ev:X[I[k]][i]=1 if k in I else 0
    y=np.append(np.log(c[1:]/o[1:]),np.nan);ok=(np.arange(N)>300)&np.isfinite(y)&(y!=0)
    if gold:ok&=np.append(np.diff(t)<=5*SEC[tf],False)
    return 1970+t[ok]/86400/365.25,np.array([X[f] for f in F]).T[ok],y[ok]
def fit(X,y,w,lam=60):
    b=np.zeros(X.shape[1])
    for _ in range(12):
        p=1/(1+np.exp(-X@b));g=X.T@(w*(y-p))-lam*b*np.r_[0,np.ones(len(b)-1)];s=np.linalg.solve((X*(w*p*(1-p))[:,None]).T@X+np.diag(np.r_[1e-9,np.full(len(b)-1,lam)]),g);b+=s
        if np.abs(s).max()<1e-6:break
    return b
def model(m,tf):
    D=[]
    for n in(['PAXG'] if m=='gold' else CO):
        B,ev=json.load(open(f'{TMP}/ev_{n}_{tf}.json'));D.append(feats(B,[e for e in ev if e[1] in I],tf,m=='gold'))
    t,X,y=(np.concatenate([d[i] for d in D]) for i in range(3));P=[]
    for q in np.arange(2022.5 if m=='gold' else 2020,2027,.5):
        tr=t<q-.003;te=(t>=q)&(t<q+.5)
        if te.sum()<30 or tr.sum()<800:continue
        mu,sd=X[tr].mean(0),X[tr].std(0)+1e-9;Z=np.c_[np.ones(len(X)),(X-mu)/sd];b=fit(Z[tr],(y[tr]>0)*1.,.5**((q-t[tr])/1.5));P.append(np.c_[1/(1+np.exp(-Z[te]@b)),y[te],t[te]])
    p,r,T=np.concatenate(P).T;w=(r>0)*1.;end=T.max();sl=lambda k:float(((p-.5)*(w-.5))[T>end-k].sum()/((p-.5)**2)[T>end-k].sum());a=max(0.,min(1.,sl(1),sl(2)));q=.5+(p-.5)*a;hit=(p>.5)==(r>0);new=T>end-2;L=[]
    for lo,hi in((.02,.03),(.03,.05),(.05,.5)):
        k=(np.abs(q-.5)>=lo)&(np.abs(q-.5)<hi);L.append([lo,int(k.sum()),round(float(hit[k].mean()),3) if k.sum()>30 else None,int((k&new).sum()),round(float(hit[k&new].mean()),3) if (k&new).sum()>30 else None,round(float((np.sign(p-.5)*r)[k].mean()),5) if k.sum()>30 else None])
    mu,sd=X.mean(0),X.std(0)+1e-9;b=fit(np.c_[np.ones(len(X)),(X-mu)/sd],(y>0)*1.,.5**((t.max()-t)/1.5));R=lambda v:[round(float(x),5) for x in v]
    o={'f':F,'mu':R(mu),'sd':R(sd),'b':R(b),'a':round(a,3),'v':round(float(((p-.5)**2).mean()),6),'n':len(p),'hit':round(float(hit.mean()),3),'hit2':round(float(hit[new].mean()),3),'T':L,'yr':{str(int(k)):round(float(hit[np.floor(T)==k].mean()),3) for k in np.unique(np.floor(T))}};print(m,tf,'believe',o['a'],'right',o['hit'],'last 2 years',o['hit2'],'by lean',L);return o
J=[php(m,tf,'events',TMP) for m,tf in(('coin','1h'),('coin','4h'),('coin','1d'),('gold','1h'),('gold','4h'))]+[php(m,tf,f'{TMP}/t_{m}_{tf}.json') for m in('gold','coin') for tf in('1h','4h','1d','1w')]
for j in J:j.communicate()
O={'made':datetime.date.today().isoformat(),'mod':{'coin':{tf:model('coin',tf) for tf in('1h','4h','1d')},'gold':{tf:model('gold',tf) for tf in('1h','4h')}},'t':{},'about':{}}
for m in('gold','coin'):
    for tf in('1h','4h','1d','1w'):d=json.load(open(f'{TMP}/t_{m}_{tf}.json'));O['t'].setdefault(m,{})[tf]=d['t'];O['about'].setdefault(m,{})[tf]=[d['a'],d['c'],d['from'],d['to']]
json.dump(O,open(HERE+'/../v3/candle-long.json','w'),separators=(',',':'));print(os.path.getsize(HERE+'/../v3/candle-long.json'),'bytes')
