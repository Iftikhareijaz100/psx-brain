import io,contextlib
with contextlib.redirect_stdout(io.StringIO()):
    from alloc import *
import pickle
HX=pd.Series(trade.IX,index=A.index);lh=np.log(HX);lg=np.log(G)
def votes(ws,x=lh):return sum(((x-x.shift(q))>(lg-lg.shift(q))).astype(float) for q in ws)/len(ws)
M={st:curve(st,k) for st in('2005-06-01','2010-01-01','2017-03-13')};pickle.dump(M,open('curves.pkl','wb'))
def test(w,st,cost=.03,shift=0,n='',show=True):
    m=M[st];i=m.index;chk=pd.Series((np.arange(len(A.index))+shift)%21==0,index=A.index);z=w.where(chk).ffill().shift(1).reindex(i).fillna(.5);x=z*m+(1-z)*g.reindex(i)-z.diff().abs().fillna(0)*cost;e=(1+x).cumprod();y=(1+x).groupby(x.index.year).prod()-1
    return e.iloc[-1]**(247/len(e))-1,(e/e.cummax()-1).min(),y.min(),(y<0).sum(),len(y),z.diff().abs().sum()/len(y)
for st in M:
    print(st)
    for n,w in {'fixed half/half':votes([63])*0+.5,'vote 3,6,9':.25+.5*votes([63,126,189]),'vote 3,6,9,12':.25+.5*votes([63,126,189,252]),'vote full 0-100':votes([63,126,189]),'6m only 75/25':.25+.5*votes([126]),'vote 3,6,9 on KSE-100':.25+.5*votes([63,126,189],np.log(KX)),'full 6m':votes([126])}.items():
        r_=[test(w,st,shift=s) for s in range(0,21,3)];a=np.array(r_)
        print(f"  {n:24s} yearly {a[:,0].mean():+.1%} ({a[:,0].min():+.1%}..{a[:,0].max():+.1%}) fall {a[:,1].mean():.0%} worst year {a[:,2].mean():+.0%} losing {a[:,3].mean():.1f} of {int(a[0,4])} moved/yr {a[:,5].mean():.1f} | cost 5% {np.mean([test(w,st,.05,s)[0] for s in range(0,21,7)]):+.1%}")
# does the vote tell which one wins next?
v=votes([63,126,189]);f=(lh.shift(-63)-lh)-(lg.shift(-63)-lg);d=pd.DataFrame({'v':v,'f':f,'s':lh.shift(-63)-lh,'g':lg.shift(-63)-lg}).dropna();d=d[d.index>='2005']
print(d.groupby('v').agg(n=('f','size'),shares_win=('f',lambda x:(x>0).mean()),shares=('s','mean'),gold=('g','mean'),shares_up=('s',lambda x:(x>0).mean()),gold_up=('g',lambda x:(x>0).mean())).round(3))
q=d.iloc[::63];print('separate quarters',len(q),q.groupby(q.v>.5).f.agg(['mean','std','count']).round(3).to_dict())
print('last value in data',v.dropna().iloc[-1],v.dropna().index[-1].date(),'days in each',d.v.value_counts(normalize=True).round(2).to_dict())
