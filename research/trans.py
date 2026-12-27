import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from export3 import *
print('held at the end of research',h.tail(8).to_dict());print('raw',st3.tail(30).tolist());print('breadth',br.tail(30).round(2).tolist())
D=pd.DataFrame({'h':h,'r':st3,'s63':lh.shift(-63)-lh,'g63':lg.shift(-63)-lg,'s21':lh.shift(-21)-lh,'g21':lg.shift(-21)-lg}).dropna()['2005':]
D['ep']=((D.h!=D.h.shift())|(D.r!=D.r.shift())).cumsum()
t=D.groupby(['h','r']).agg(n=('s63','size'),ep=('ep','nunique'),su=('s63',lambda x:(x>0).mean()),sm=('s63','mean'),gu=('g63',lambda x:(x>0).mean()),gm=('g63','mean'));t['win']=D.assign(w=D.s63>D.g63).groupby(['h','r']).w.mean();print(t.round(3).to_string())
def stat(q):return np.array([(q[c]>0).mean() if i==0 else q[c].mean() if i==1 else q[c].quantile(.1) if i==2 else q[c].quantile(.9) for c in('s21','s63','g21','g63') for i in range(4)]+[(q.s63>q.g63).mean()])
P={}
for a in(0,1,2):
    base_=stat(D[D.h==a])
    for b in(0,1,2):
        q=D[(D.h==a)&(D.r==b)];e=q.ep.nunique();x=(e*stat(q)+12*base_)/(e+12);x=[round(float(z),3) for z in x];P[(a,b)]=x;print(a,b,e,x[4:8],x[12:16],x[16])
print('const D_ODD = ['+', '.join('['+', '.join('['+','.join('['+','.join(str(z).replace('0.','.') for z in P[(a,b)][k:k+4])+']' for k in(0,4,8,12))+f",{str(P[(a,b)][16]).replace('0.','.')}]" for b in(0,1,2))+']' for a in(0,1,2))+'];')
