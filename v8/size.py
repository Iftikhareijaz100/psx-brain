import sys,time,gzip;sys.path.insert(0,'/home/claude/site/v8');from env8 import *
from playwright.sync_api import sync_playwright
srv,now=up('rich');time.sleep(1);U='http://127.0.0.1:8142/'
try:
  with sync_playwright() as p:
    b=p.chromium.launch();g=b.new_context(viewport={'width':390,'height':844}).new_page();S=[]
    g.goto(U+'?setup=tok123');g.fill('[name=password]','correct horse 9');g.fill('[name=again]','correct horse 9');g.click('button');g.wait_for_selector('nav button')
    for a in('all','live'):
        t=g.evaluate(f"fetch('/?a={a}').then(r=>r.text())");print(a,len(t.encode()),'gzip',len(gzip.compress(t.encode())))
        if a=='all':
            import json;j=json.loads(t);print({k:len(json.dumps(v)) for k,v in j.items() if len(json.dumps(v))>3000});print({k:len(json.dumps(v)) for k,v in j['mk'].items() if len(json.dumps(v))>2000})
finally:srv.terminate()
