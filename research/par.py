from final import *;import json
M=json.load(open('model.json'))['m'];out=[]
G=gold();B=coin('btc')
for nm,p,ann in(('gold',G,252),('btc',B,365)):
    for cut in(-1,-60,-300):
        q=p.iloc[:len(p)+cut+1].iloc[-540:];f,V=feats(q,ann);f=f.rename(columns={'m7':'m5','m30':'m21','m90':'m63','m180':'m126','m365':'m252'})
        x=f.iloc[-1];r={}
        for k,m in M[nm].items():
            s=m['c']+sum(b*(x[n]-mu)/sd for b,n,mu,sd in zip(m['b'],m['f'],m['mu'],m['sd']));r[k]=[float(s),float(np.mean(np.array(m['res'])>-s))]
        out.append(dict(m=nm,ann=ann,c=[float(v) for v in q],f={k:float(v) for k,v in x.items()},V=float(V.iloc[-1]),r=r))
json.dump(out,open('/home/claude/site/v3/par.json','w'))
