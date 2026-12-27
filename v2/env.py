import subprocess,os,shutil,json,hashlib,time,math,random
H=os.environ.get('T8_HOME','/tmp/ghome2');D=H+'/gold-watch-data/';S0='/home/claude/site/'
def up(port=8141,rich=True):
    shutil.rmtree(H,ignore_errors=True);os.makedirs(D);shutil.copy(S0+'gold-lib.php',H);shutil.copy(S0+'v2/app.1.html',D+'app.html');shutil.copy(S0+'v2/app.2.html',D+'app2.html');shutil.copy(S0+'history.json',D)
    st=json.load(open(S0+'state.json'));now=int(time.time())
    P=json.load(open('/home/claude/watch/plan-live.json'));json.dump(P,open(D+'plan.json','w'))
    S=json.load(open('/home/claude/watch/state-live.json'));S.update(last={'p':3641.2,'t':now-20},ran=now-20,out=[],fx=276.12);json.dump(S,open(D+'state.json','w'))
    j=json.dumps({'kind':'evening','brain':st['brain'],'data':{k:st['data'][k] for k in('read','val','plan','halal','own')if k in st['data']},'closes':st['closes']},ensure_ascii=False)
    open(D+'inbox.txt','w').write('PSXBRAIN '+hashlib.sha256(j.encode()).hexdigest()[:12]+'\n'+j)
    json.dump(sorted(st['alerts'],key=lambda a:a['at']),open(D+'alerts.json','w'))
    subprocess.run(['php','-r',f"define('GOLD',1);require '{H}/gold-lib.php';echo g_ingest('{D[:-1]}',time()),PHP_EOL;"],check=True)
    json.dump({'setup':hashlib.sha256(b'tok123').hexdigest(),'until':now+9999},open(D+'auth.json','w'))
    if rich:
        random.seed(4);x=3625.;m=[];h=[]
        for i in range(700,-1,-1):
            x+=random.gauss(0,6)-(x-3630)*.02;h.append([now-i*1800,round(x,2)])
        for i in range(290,-1,-1):m.append([now-i*300-30,round(3641+9*math.sin(i/21)+random.gauss(0,1.4)-(i/290)*22,2)])
        m[-1][1]=3641.2;json.dump({'m':m,'h':[a for a in h if a[0]<now-86400]},open(D+'ticks.json','w'))
        ds=[time.strftime('%Y-%m-%d',time.gmtime(now-86400*i)) for i in range(40,-1,-1)]
        json.dump({'real':{d:round(2.62+.24*i/40,2) for i,d in enumerate(ds)},'usd':{d:round(105.1+1.2*i/40,2) for i,d in enumerate(ds)},'silver':42.7},open(D+'drivers.json','w'))
        json.dump({'d':.0094,'w':-.012,'lim':{'d':.03,'w':.07},'vol':.0157},open(D+'moves.json','w'));json.dump({'log':{},'week':.001},open(D+'rupee.json','w'));json.dump({'p':3617.7,'at':now-60},open(D+'second.json','w'))
        json.dump({'day':time.strftime('%Y-%m-%d',time.gmtime(now+18000)),'n':{'checks':1184,'news':1140},'ev':[[now-5400,'drivers','Read the US real interest rate and the strength of the dollar'],[now-3500,'news','Read the news: 1 new about gold or your shares'],[now-1800,'gold','Gold is Rs 386,400 a tola. Compared it with your 3 buy prices'],[now-900,'safe','Checked that this page opens and is locked'],[now-60,'gold','Gold is Rs 386,500 a tola. Compared it with your 3 buy prices']]},open(D+'log.json','w'))
        json.dump({'ran':now,'items':{'a':{'t':'Gold price gains Rs4,400 per tola in Pakistan','u':'https://www.brecorder.com/news/1','src':'Business Recorder','at':now-4000,'s':['GOLD'],'big':False},'b':{'t':'Gold heads for weekly dip as Fed rate-hike bets weigh','u':'https://www.brecorder.com/news/2','src':'Business Recorder','at':now-30000,'s':['GOLD'],'big':False}}},open(D+'news.json','w'))
        json.dump({'CNERGY':{'s':'CNERGY','n':'Cnergyico','skip':'It made a loss the year before last, so no fair price can be set honestly.','at':'2026-12-24T17:00:00+05:00'},'LUCK':{'s':'LUCK','n':'Example company','eps':48,'g':[-.1,.05,.1],'pe':[5,7,8],'dps':4,'for':'Example text for the layout test.','against':'Example risk text.','src':['a','b'],'at':'2026-12-24T17:00:00+05:00'}},open(D+'ideas.json','w'))
    return subprocess.Popen(['php','-S',f'127.0.0.1:{port}','-t',S0+'public'],env={**os.environ,'GOLD_HOME':H,'PHP_CLI_SERVER_WORKERS':'4'},stdout=subprocess.DEVNULL,stderr=open('/tmp/php2.log','w')),now
