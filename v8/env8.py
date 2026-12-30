import sys,shutil,subprocess,os,json;sys.path.insert(0,'/home/claude/site/v2');import env as e0
R='/home/claude/site/'
def up(mode='new',port=8142):
    p,now=e0.up(port);
    for f in('gold-lib','gold-markets','gold-shares','gold-feed','gold-learn','gold-scout','gold-mind','gold-ai','gold-desk','gold-sbp','gold-trade','gold-local','gold-chart','gold-co','gold-vol','gold-risk','gold-candle','gold-swing','gold-past','gold-link','gold-keep','gold-board','gold-big','gold-team','gold-psx','gold-idea'):shutil.copy(R+f+'.php',e0.H)
    for i,f in enumerate(('app.html','app2.html','app3.html','app4.html','app5.html','app6.html','app7.html','app8.html','app9.html','app10.html','app11.html','app12.html','app13.html')):(shutil.copy(R+'v8/'+f,e0.D+f) if os.path.exists(R+'v8/'+f) else None)
    shutil.copy('/home/claude/site/v3/reach.json',e0.D+'reach.json')
    if os.path.exists(R+'v3/chart-long.json'):shutil.copy(R+'v3/chart-long.json',e0.D+'chart-long.json')
    print(subprocess.run(['php',R+'v8/seed.php',e0.D[:-1],mode],capture_output=True,text=True).stdout.strip()[-300:])
    if mode=='live':
        for f in os.listdir('/tmp/live'):
            if f=='sh':shutil.copytree('/tmp/live/sh',e0.D+'sh',dirs_exist_ok=True)
            else:shutil.copy('/tmp/live/'+f,e0.D+f)
        S=json.load(open(e0.D+'state.json'));S['last']={'p':3628.93,'t':now-14};S['ran']=now-14;json.dump(S,open(e0.D+'state.json','w'))
        for x in('record','score','targets','mine'):
            if os.path.exists(e0.D+x+'.json'):os.remove(e0.D+x+'.json')
        subprocess.run(['php','-r','define("GOLD",1);foreach(["gold-lib","gold-feed","gold-shares","gold-news","gold-brain","gold-markets"] as $f)require "/home/claude/site/$f.php";$d=rtrim($argv[1],"/");$M=g_load("$d/model.json")["m"];$B=g_load("$d/bars.json");$Q=g_load("$d/quotes.json");foreach(PRED as $s=>[$m,$a]){$b=$B[$s];$b[]=[gmdate("Y-m-d"),$Q[$s]["p"]];k_lock($d,time(),$s,$m,$M[$m],$b,$Q[$s]["p"],gmdate("Y-m-d"),$a===365,["b","s"]);}',e0.D])
    if mode=='live':subprocess.run(['php','-r','define("GOLD",1);foreach(["gold-lib","gold-feed","gold-shares","gold-news","gold-brain","gold-markets","gold-learn","gold-scout"] as $f)require "/home/claude/site/$f.php";$d=rtrim($argv[1],"/");@unlink("$d/scout.json");@unlink("$d/week.json");@unlink("$d/worth.json");c_run($d,time(),["last"=>["p"=>3628.93,"t"=>time()],"fx"=>276.1]);',e0.D])
    if mode=='live' and os.path.exists('/tmp/live/scout.json'):shutil.copy('/tmp/live/scout.json',e0.D+'scout.json')
    subprocess.run(['php',R+'v8/seed2.php',e0.D[:-1],mode])
    return p,now

from playwright.sync_api import Page,Locator
for _c in (Page,Locator):
    for _f in ('inner_text','text_content','all_inner_texts','all_text_contents'):
        if hasattr(_c,_f):
            def _w(o):
                def g(*a,**k):
                    r=o(*a,**k);return [x.replace('\xa0',' ') for x in r] if isinstance(r,list) else r.replace('\xa0',' ') if isinstance(r,str) else r
                return g
            setattr(_c,_f,_w(getattr(_c,_f)))
