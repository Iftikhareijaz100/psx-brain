import json,copy,sys,random
from engine import *
B=json.load(open('brain0.json'));A=json.load(open('data0.json'));P=F=0
def ok(n,c,x=''):
    global P,F
    P+=bool(c);F+=not c
    if not c:print('FAIL',n,x)
def Q(p,t,live=True,src='gold-api.com'):return {"src":src,"usd":p,"at":t,"live":live}
def X(t="2026-12-24T17:45:00+05:00",q=None,**k):return {"now":t,"mode":"evening","brain":copy.deepcopy(k.pop('brain',B)),"data":copy.deepcopy(k.pop('data',A)),"gold":{"quotes":q if q is not None else [Q(3650,t)],"fx":[276.1,276.2]},"halal_file":"kmi.json",**k}
def go(x):
    f,r=run(x);b=json.loads(f["state/brain"]["json"]) if "state/brain" in f else None;a=json.loads(f["state/data"]["json"]) if "state/data" in f else None;return b,a,f,r
def stops(x):
    try:run(x);return False
    except Stop as e:return str(e)
T="2026-12-24T17:45:00+05:00"
b,a,f,r=go(X());print(r);ok('normal',b['goldtext']['v']=='Wait for price' and a['tech']['GOLD']['c']==3650 and b['date']=='2026-12-24')
ok('halal checked',len(a['halal']['ok'])==13,a.get('halal'))
# price sources
pub=lambda *v:[Q(p,T,False,f'site{i}') for i,p in enumerate(v)]
ok('median of 3',go(X(q=pub(3640,3650,3660)))[1]['tech']['GOLD']['c']==3650)
ok('two only',go(X(q=pub(3640,3650)))[1]['tech']['GOLD']['d']=='2026-12-23');b2=go(X(q=pub(3640,3650)));ok('incomplete title','INCOMPLETE' in b2[2]['alerts/20261224-1741-evening']['title'] and b2[0]['date']=='2026-12-23')
ok('outlier dropped',go(X(q=pub(3640,3650,3660,4100)))[1]['tech']['GOLD']['c']==3650)
ok('same site 3x is 1',go(X(q=[Q(3650,T,False,'a')]*3))[1]['tech']['GOLD']['d']=='2026-12-23')
ok('stale live',go(X(q=[Q(3650,"2026-12-23T10:00:00+05:00")]))[1]['tech']['GOLD']['d']=='2026-12-23')
ok('future quote',go(X(q=[Q(3650,"2026-12-25T10:00:00+05:00")]))[1]['tech']['GOLD']['d']=='2026-12-23')
ok('banned site',go(X(q=[Q(3650,T,True,'metalcharts.org')]))[1]['tech']['GOLD']['d']=='2026-12-23')
ok('live disagrees',go(X(q=[Q(3300,T)]+pub(3640,3650,3660)))[1]['tech']['GOLD']['c']==3650)
ok('crash alone refused',go(X(q=[Q(3000,T)]))[1]['tech']['GOLD']['d']=='2026-12-23')
ok('real crash 4 sources',go(X(q=[Q(3200,T)]+pub(3190,3205,3210)))[1]['tech']['GOLD']['c']==3200)
x=X();x['gold'].update(official_tola=300000,official_date='2026-12-24');ok('official mismatch',go(x)[1]['tech']['GOLD']['d']=='2026-12-23')
# buying in parts
b,a,f,r=go(X(q=[Q(3540,T)]));ok('part 1',b['goldtext']['v']=='Buy part 1' and a['plan']['done']==[0] and a['calls'][0]['s']=='GOLD' and f['alerts/20261224-1741-evening']['kind']=='action',b['goldtext']['v']);print(r)
t2="2026-12-28T17:45:00+05:00";b3,a3,f3,_=go(X(t2,[Q(3545,t2)],brain=b,data=a));ok('still open, no 2nd alarm',b3['goldtext']['v']=='Buy part 1 is still open' and f3['alerts/20261228-1741-evening']['kind']=='note' and len(a3['calls'])==1,b3['goldtext']['v'])
t3="2026-12-29T17:45:00+05:00";b4,a4,f4,_=go(X(t3,[Q(3290,t3)]+[Q(p,t3,False,f's{i}') for i,p in enumerate((3285,3292,3295))],brain=b3,data=a3));ok('part 2',b4['goldtext']['v']=='Buy part 2' and a4['plan']['done']==[0,1],b4['goldtext']['v'])
ok('crash to all parts',go(X(q=[Q(3040,T)]+pub(3035,3041,3050)))[0]['goldtext']['v']=='Buy part 1 and 2 and 3')
ok('strength',go(X(q=[Q(4150,T)]+pub(4140,4150,4160)))[0]['goldtext']['v']=='Buy the remaining parts')
t5="2027-06-22T17:45:00+05:00";ok('deadline',go(X(t5,[Q(3700,t5)]))[0]['goldtext']['v']=='Buy the remaining parts')
# AI overreach and veto
v={"GOLD":{"veto":True,"why":"Exchange closed after an attack on banks","sources":["a","b"]}};ok('veto works',go(X(q=[Q(3540,T)],news=v))[0]['goldtext']['v']=='Wait: bad news' )
v["GOLD"]["sources"]=["a"];ok('weak veto ignored',go(X(q=[Q(3540,T)],news=v))[0]['goldtext']['v']=='Buy part 1')
bb=copy.deepcopy(B);bb['companies'][1]['go']=True;bb['companies'][1]['v']='Buy candidate';b,a,_,_=go(X(brain=bb));ok('AI cannot create a buy',not any(c['go'] for c in b['companies']))
ok('writer cannot raise forecasts',go(X(val={"GOLD":{"t":[3500,5500,6000],"why":"banks are now much more optimistic","sources":["a","b","c"]}}))[1]['val']['GOLD']['t'][1]==4250)
ok('fair change needs 3 sources',go(X(val={"GOLD":{"t":[3057,4100,4500],"why":"banks cut their forecasts again","sources":["a"]}}))[1]['val']['GOLD']['t'][1]==4250)
ok('good change taken',go(X(val={"GOLD":{"t":[3057,4100,4500],"why":"banks cut their forecasts again","sources":["a","b","c"]}}))[1]['val']['GOLD']['t'][1]==4100)
ok('bad fx ignored',go({**X(),"gold":{"quotes":[Q(3650,T)],"fx":[310]}})[1]['val']['GOLD']['fx']==A['val']['GOLD']['fx'])
# integrity
d=copy.deepcopy(A);d['tech']['GOLD']['e200']+=50;ok('altered numbers stop',stops(X(data=d)))
ok('future state stops',stops(X("2026-12-20T17:45:00+05:00",[Q(3650,"2026-12-20T17:45:00+05:00")])))
b,a,f,_=go(X());b2,a2,f2,_=go(X("2026-12-24T18:10:00+05:00",[Q(3655,"2026-12-24T18:10:00+05:00")],brain=b,data=a));ok('second run same day adds nothing',a2['tech']['GOLD']['c']==3650)
ok('log kept',b['log']==B['log']);ok('backup',json.loads(f['backup/2026-12-24']['data'])['sum']==A['sum'])
# missed days: gap step close to daily steps
s1=copy.deepcopy(A['tech']['GOLD']);s2=copy.deepcopy(s1);c=3607.21
for i,dd in enumerate(("2026-12-24","2026-12-25","2026-12-28","2026-12-29","2026-12-30")):c*=1.004;step(s1,dd,c,c,c,c)
step(s2,"2026-12-30",c,c,c,c);dif=max(abs(s1[k]/s2[k]-1) for k in("e12","e20","e26","e50","e200"));ok('gap steps',dif<.004 and abs(tech(s1)['rsi']-tech(s2)['rsi'])<=8,(dif,tech(s1)['rsi'],tech(s2)['rsi']))
# shares by typed price
ty=lambda y,p,t=T:{y:{"p":p,"at":t}}
b,a,f,r=go(X(typed=ty('MZNPETF',17.4)));c=b['companies'][0];ok('index fund buy',c['go'] and c['v']=='Buy candidate' and any(q['s']=='MZNPETF' for q in a['calls']),c);print(r)
b,a,_,_=go(X(typed=ty('HUBC',200)));c=b['companies'][1];ok('trend blocks',not c['go'] and 'trend' in c['when'],c['when'])
b,a,_,_=go(X(typed=ty('HUBC',2000)));ok('typing mistake',a['tech']['HUBC']['c']==206.79 and any('typing' in w for w in a['health']['warn']))
b,a,_,_=go(X(typed=ty('SYS',110)));ok('open vote blocks',not next(c for c in b['companies'] if c['s']=='SYS')['go'])
b,a,_,_=go(X(typed=ty('FABL',89)));c=next(c for c in b['companies'] if c['s']=='FABL');ok('FABL waits for vote',c['v']=='Wait: open question',c)
b,a,_,_=go(X(typed=ty('FABL',90.4),news={"FABL":{"settled":True,"why":"shareholders approved the sukuk","sources":["x","y"]}}));c=next(c for c in b['companies'] if c['s']=='FABL');ok('FABL after vote',c['go'],(c,a['read']['FABL']['pass']))
ok('no halal file blocks',not next(c for c in go({**X(typed=ty('FABL',90.4),news={"FABL":{"settled":True,"why":"shareholders approved the sukuk","sources":["x","y"]}}),"halal_file":"none"})[0]['companies'] if c['s']=='FABL')['go'])
b,a,_,_=go(X("2027-01-04T17:45:00+05:00",[Q(3650,"2027-01-04T17:45:00+05:00")]));ok('old share prices',b['companies'][1]['v']=="Needs today's price")
# owned
m={"GOLD":{"p":310000,"d":"2026-12-22"}};b,a,f,r=go(X(mine=m));ok('sell half',r.startswith('ACTION: Sell half of Gold'),r);b,a,f,r=go(X("2026-12-28T17:45:00+05:00",[Q(3650,"2026-12-28T17:45:00+05:00")],mine=m,brain=b,data=a));ok('then the rest, as gold is under its average',r.startswith('ACTION: Sell the rest'),r);b,a,f,r=go(X('2026-12-29T17:45:00+05:00',[Q(3650,'2026-12-29T17:45:00+05:00')],mine=m,brain=b,data=a));ok('told once',r.startswith('Nothing'),r)
ok('exit 30%',go(X(mine={"FCCL":{"p":85,"d":"2026-01-01"}}))[3].startswith('ACTION: Sell Fauji Cement'))
# dealer price
x=X();x['gold'].update(board_tola=401000,board_date='2026-12-24');b,a,f,r=go(x);ok('dealer price',abs(a['read']['GOLD']['street']-401000)<300 and a['read']['GOLD']['street_parts'][0]>385000 and len(f['alerts/20261224-1741-evening']['body'])<=228,a['read']['GOLD'].get('street'));print(f['alerts/20261224-1741-evening']['body'])
x=X();x['gold'].update(board_tola=601000,board_date='2026-12-24');ok('silly dealer price',not go(x)[1]['read']['GOLD'].get('street'))
# morning
x=X("2026-12-25T08:45:00+05:00",[Q(3540,"2026-12-25T08:45:00+05:00")]);x['mode']='morning';_,_,f,r=go(x);ok('morning only alerts',set(f)=={'alerts/20261225-0843-morning','journal/20261225-0843-morning'} and r.startswith('Attention'),(list(f),r));print(r)
x=X("2026-12-27T08:45:00+05:00",[]);x['mode']='morning';_,_,f,r=go(x);ok('sunday quiet',r.startswith('Nothing urgent'),r)
# long random run: 3 years of made-up prices, checks must always hold
random.seed(4);b,a=B,A;p=3607.;dt0=dt.date(2026,12,24);n=0;ranges=0
while n<760:
    if dt0.weekday()<5 and random.random()>.06:
        p*=math.exp(random.gauss(0,.013));t=f"{dt0}T17:45:00+05:00";ty_={y:{"p":a['tech'][y]['c']*math.exp(random.gauss(0,.02)),"at":t} for y in a['tech'] if y!='GOLD' and random.random()<.5}
        b,a,f,r=go(X(t,[Q(p,t)]+[Q(p*random.uniform(.997,1.003),t,False,f's{i}') for i in range(3)],brain=b,data=a,typed=ty_,mine={"GOLD":{"p":377000,"d":"2026-12-24"}}));n+=1
    dt0+=dt.timedelta(1)
g=[q for q in a['ranges'] if 'ok' in q];ok('long run',n==760 and len(a['calls'])>=3 and len(json.dumps(a))<120000);print('long run: calls',len(a['calls']),'ranges right',sum(q['ok'] for q in g),'of',len(g),'data size',len(json.dumps(a)),'| plan done',a['plan']['done'])
print('PASS',P,'FAIL',F)
