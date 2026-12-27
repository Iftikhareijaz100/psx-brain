import sys,time;sys.path.insert(0,'/home/claude/site/v8');from env8 import *
from playwright.sync_api import sync_playwright
srv,now=up(sys.argv[1]);time.sleep(1);U='http://127.0.0.1:8142/';ck=None
Z={'d':(1366,680,1),'m':(390,844,2),'l':(1024,768,1),'s':(360,640,2)}
try:
  with sync_playwright() as p:
    b=p.chromium.launch()
    for nm in sys.argv[2].split(','):
        w,h,sc=Z[nm];mob=nm in'ms';cx=b.new_context(viewport={'width':w,'height':h},device_scale_factor=sc,is_mobile=mob,has_touch=mob,reduced_motion='reduce');g=cx.new_page();er=[];g.on('pageerror',lambda e:er.append(str(e)[:300]))
        if ck:cx.add_cookies(ck);g.goto(U)
        else:g.goto(U+'?setup=tok123');g.fill('[name=password]','correct horse 9');g.fill('[name=again]','correct horse 9');g.click('button');ck=cx.cookies()
        g.wait_for_selector('nav button',timeout=8000);g.wait_for_timeout(1500)
        for i,x in enumerate(sys.argv[3:]):
            js,_,sel=x.partition('@@');g.evaluate(js);g.wait_for_timeout(900)
            if sel=='page':g.screenshot(path=f'/tmp/e_{nm}_{i}.png')
            else:
                e=g.locator(sel).first;e.scroll_into_view_if_needed();g.wait_for_timeout(700);e.screenshot(path=f'/tmp/e_{nm}_{i}.png')
            print(nm,i,g.evaluate("[document.documentElement.scrollWidth-innerWidth]"),(g.locator(sel).first.inner_text()[:700] if sel!='page' else ''))
        if er:print('ERR',er[:4])
finally:srv.terminate()
