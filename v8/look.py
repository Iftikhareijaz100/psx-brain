import sys,time;sys.path.insert(0,'/home/claude/site/v8');from env8 import *
from playwright.sync_api import sync_playwright
mode=sys.argv[1];sizes={'d':(1366,680,1),'x':(1920,960,1),'m':(390,844,2),'s':(360,640,2),'t':(820,1180,1),'l':(1024,768,1)};pick=sys.argv[2].split(',');want=sys.argv[3].split(',');steps=[a for a in sys.argv[4:]]
srv,now=up(mode);time.sleep(1);U='http://127.0.0.1:8142/';ck=None
try:
  with sync_playwright() as p:
    b=p.chromium.launch()
    for nm in pick:
        vw,vh,sc=sizes[nm];mob=nm in'mst';cx=b.new_context(viewport={'width':vw,'height':vh},device_scale_factor=sc,is_mobile=mob,has_touch=mob);g=cx.new_page();er=[];g.on('pageerror',lambda e:er.append(str(e)[:300]));g.on('console',lambda m:er.append(m.text[:200]) if m.type=='error' else None)
        if ck:cx.add_cookies(ck);g.goto(U)
        else:g.goto(U+'?setup=tok123');g.fill('[name=password]','correct horse 9');g.fill('[name=again]','correct horse 9');g.click('button');ck=cx.cookies()
        g.wait_for_selector('nav button',timeout=8000)
        for w in want:
            g.goto(U+'#'+w);g.reload();g.wait_for_selector('nav button');g.wait_for_timeout(3200);H=g.evaluate('document.documentElement.scrollHeight');n=f"/tmp/z_{nm}_{w.replace('/','-')}"
            g.screenshot(path=n+'_0.png');k=1;out=[n+'_0.png']
            if 'scroll' in steps:
                y=0
                while y<H-vh:
                    for _ in range(5):y=min(H-vh,y+vh*.17);g.evaluate(f'scrollTo(0,{y})');g.wait_for_timeout(45)
                    g.wait_for_timeout(900);g.screenshot(path=f'{n}_{k}.png');out.append(f'{n}_{k}.png');k+=1
            print(nm,w,'height',H,'shots',len(out),g.evaluate("""()=>{const W=document.documentElement.clientWidth,o=[];document.querySelectorAll('#view *').forEach(e=>{const r=e.getBoundingClientRect();if(r.width&&r.right>W+2&&!e.closest('svg,.tape,.pills,.lt,canvas'))o.push(e.tagName+'.'+(e.className.baseVal??e.className)+' '+Math.round(r.right-W))});return [document.documentElement.scrollWidth-W,o.slice(0,5)]}"""))
        if er:print('ERR',nm,er[:5])
finally:srv.terminate()
