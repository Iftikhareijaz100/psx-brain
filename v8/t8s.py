# every page on 14 screen sizes. `python3 t8s.py 1/2` and `2/2` can run side by side with t8.py: each has its own port and data
import sys,os,time;PART,OF=(sys.argv[1] if len(sys.argv)>1 else '1/1').split('/');os.environ['T8_HOME']='/tmp/ghome2s'+PART;sys.path.insert(0,'/home/claude/site/v8');from env8 import *
from playwright.sync_api import sync_playwright
n=bad=0
def ok(w,c):
    global n,bad
    n+=1
    if not c:bad+=1;print('FAIL',w)
port=8150+int(PART);srv,now=up('rich',port);time.sleep(1);U=f'http://127.0.0.1:{port}/'
SIZES=((320,568,1),(360,640,1),(375,667,1),(390,844,1),(412,915,1),(844,390,1),(820,1180,1),(1005,765,0),(1024,768,0),(1280,600,0),(1366,650,0),(1536,730,0),(1920,960,0),(2560,1300,0))
# the drawn brain may not touch a word or a button, also with a long headline: looks at the real pixels
CLEAR="""async()=>{const o=[],A=document.querySelector('.home>.ans'),cv=A.querySelector('canvas'),w=ms=>new Promise(r=>setTimeout(r,ms)),B=A.querySelector('.big'),T=B.textContent;scrollTo(0,0);let seen=0;for(const h of[T,'Get ready','3 chances']){B.textContent=h;bc.fit();await w(1700);const x=cv.getContext('2d'),k=cv.width/cv.offsetWidth,a=A.getBoundingClientRect();if(x.getImageData(0,0,cv.width,cv.height).data.some(v=>v))seen++;for(const e of A.querySelectorAll('.mks,.big,.lead,.hb button,.near,.doing,[data-dn]')){if(!e.offsetParent)continue;let r=e.getBoundingClientRect();if(e.matches('.mks,.big,.lead')){const n=document.createRange();n.selectNodeContents(e);r=n.getBoundingClientRect()}const d=x.getImageData((r.left-a.left)*k,(r.top-a.top)*k,Math.max(1,r.width*k),Math.max(1,r.height*k)).data;let c=0;for(let i=3;i<d.length;i+=4)if(d[i])c++;if(c)o.push(h+' on '+e.className+' '+c)}}B.textContent=T;bc.fit();return[o,seen]}"""
try:
  with sync_playwright() as p:
    b=p.chromium.launch();cx=b.new_context();g=cx.new_page();g.goto(U+'?setup=tok123');g.fill('[name=password]','correct horse 9');g.fill('[name=again]','correct horse 9');g.click('button');g.wait_for_selector('nav button');ck=cx.cookies()
    # every size, no sideways scroll, nothing cut
    for w,h,mob in SIZES[int(PART)-1::int(OF)]:
        c2=b.new_context(viewport={'width':w,'height':h},is_mobile=bool(mob),has_touch=bool(mob));c2.add_cookies(ck);q=c2.new_page();e2=[];q.on('pageerror',lambda e:e2.append(str(e)[:200]));bads=[]
        for r in('home','mk/GOLD','mk/SILVER','mk/PSX','mk/BTC','mk/MORE','tr/quick','tr/short','tr/medium','tr/long','res','mine','more','team'):
            q.goto(U+'#'+r);q.reload();q.wait_for_selector('nav button');q.wait_for_timeout(900)
            q.evaluate("(async()=>{const H=document.documentElement.scrollHeight;for(let y=0;y<H;y+=innerHeight*.6){scrollTo(0,y);await new Promise(r=>setTimeout(r,45))}})()")
            z=q.evaluate("""()=>{const o=[],W=document.documentElement.clientWidth;if(document.documentElement.scrollWidth>W)o.push('page wide '+(document.documentElement.scrollWidth-W));document.querySelectorAll('#view *,nav *').forEach(e=>{const r=e.getBoundingClientRect();if(r.width&&r.right>W+2&&!e.closest('svg,.pills,canvas,.tape,.lt,.doing,.chips'))o.push('wide '+(e.className.baseVal??e.className))});const big=(s,k)=>document.querySelectorAll(s).forEach(e=>{if(e.offsetParent&&(e.scrollHeight>e.clientHeight+6||e.scrollWidth>e.clientWidth+4))o.push(k+' '+e.className)});big('.home>.ans','cut');big('.ag','cut');big('.btn','cut');big('.pc','cut');big('.awt','cut');big('.tls','cut');big('.wk','cut');big('.su','cut');for(const s of['.pc','.row','.st','.vr','.sh','.od','.wk'])for(const pa of new Set([...document.querySelectorAll(s)].map(e=>e.parentNode))){const p=[...pa.querySelectorAll(':scope>'+s)].map(e=>e.getBoundingClientRect());for(let i=1;i<p.length;i++)if(p[i].left===p[i-1].left&&p[i].top<p[i-1].bottom-2)o.push('overlap '+s)}const hit=(a,b)=>{const A=document.querySelector(a);if(!A||!A.offsetParent)return;const x=A.getBoundingClientRect();document.querySelectorAll(b).forEach(e=>{const r=document.createRange();r.selectNodeContents(e);const y=r.getBoundingClientRect();if(y.width&&x.left<y.right&&y.left<x.right&&x.top<y.bottom&&y.top<x.bottom)o.push('touch '+a+' '+b)})};scrollTo(0,0);hit('.more[data-dn]','.near .sub,.near b');hit('.more.aq','.near .sub');document.querySelectorAll('.row').forEach(e=>{const s=e.querySelector('svg.sp path'),t=e.querySelector('.p');const rg=document.createRange();if(t)rg.selectNodeContents(t);if(t&&rg.getBoundingClientRect().width>t.clientWidth+1)o.push('row text cut '+t.textContent);if(s&&t&&s.getBoundingClientRect().width&&t.getBoundingClientRect().right>e.querySelector('svg.sp').getBoundingClientRect().left+1)o.push('row text on chart');const n=e.querySelector('b');if(n.offsetHeight>1.8*parseFloat(getComputedStyle(n).fontSize))o.push('row name wraps')});const pn=document.querySelectorAll('.pin>.in');pn.forEach(e=>{if(getComputedStyle(e.parentNode).position==='sticky'&&e.offsetHeight>innerHeight)o.push('pinned part too tall '+(e.offsetHeight-innerHeight))});return[...new Set(o)].slice(0,5)}""")
            if z:bads.append((r,z))
        for r in('GOLD','BTC'):
            q.goto(U+'#mk/'+r);q.reload();q.wait_for_selector('[data-pn=c]');q.wait_for_timeout(600);q.click('[data-pn=c]');q.wait_for_timeout(500);z=q.evaluate("(()=>{const W=document.documentElement,o=[];if(W.scrollWidth>W.clientWidth)o.push('wide');document.querySelectorAll('#md .tabs button,#md .fc b,#md .fc .tag').forEach(e=>{const b=e.getBoundingClientRect();if(e.scrollWidth>e.clientWidth+1||b.right>W.clientWidth)o.push(e.textContent)});return o})()")
            if z:bads.append(('chart '+r,z))
        q.goto(U+'#home');q.reload();q.wait_for_selector('.row');q.wait_for_timeout(500);z,k=q.evaluate(CLEAR);ok(f'{w}x{h} brain is clear of every word {z}',not z);ok(f'{w}x{h} brain is shown {k}',k>0 or h<450)
        ok(f'{w}x{h} {bads} {e2[:2]}',not bads and not e2);c2.close()
finally:srv.terminate()
print(n,'checks,',bad,'failed')
