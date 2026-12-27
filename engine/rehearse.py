import json,glob
from engine import run
g=lambda t:json.loads(json.loads(open(glob.glob(f'/tmp/claude-tool-results/*/*{t}*')[0]).read().strip().splitlines()[-1])['data']['json'])
B,A=g('1798108664053'),g('1798108664050')
qs=[("gold-api.com",3648.0,"2026-12-24T10:35:10Z",True),("bullionvault",3652.17,"2026-12-24T07:29:16Z",False),("tokenpost",3660.53,"2026-12-24T01:25:00-05:00",False),("fxbrokertrust",3657.77,"2026-12-24T14:48:00+08:00",False),("goldbroker",3634.88,"2026-12-24T03:57:00Z",False),("news24online",3607.30,"2026-12-24T09:13:00+05:30",False)]
base=dict(brain=B,data=A,gold={"quotes":[dict(src=a,usd=b,at=c,live=d) for a,b,c,d in qs],"official_tola":382736,"official_date":"2026-12-23","board_tola":401000,"board_date":"2026-12-24","fx":[276.15]},halal_file="kmi.json",note="A pause in the dollar lifted gold over 1% today, while traders still expect a US rate rise in January.")
for t,w in(("full",qs),("no live source",qs[1:])):
    x=dict(base,now="2026-12-24T15:45:00+05:00",mode="evening",gold=dict(base['gold'],quotes=[dict(src=a,usd=b,at=c,live=d) for a,b,c,d in w]));f,r=run(x);print('##',t);print(r);a=json.loads(f['state/data']['json']);print(a['health'],f['alerts/20261224-1741-evening'])
f,r=run(dict(base,now="2026-12-24T15:45:00+05:00",mode="morning"));print('## morning');print(r)
