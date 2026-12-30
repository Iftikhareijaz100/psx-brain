# the page only for the Pakistan Stock Exchange: every tab, one share, a typed price, the list, the first trade, laptop and phone
import os,time,json;os.environ.setdefault('T8_HOME','/tmp/t8p'+str(int(time.time())))
import sys;sys.path.insert(0,'/home/claude/site/v8');from env8 import *
from playwright.sync_api import sync_playwright
n=bad=0
def ok(w,c):
    global n,bad
    n+=1
    if not c:bad+=1;print('FAIL',w)
srv,now=up('rich',8157);time.sleep(1);U='http://127.0.0.1:8157/';rd=lambda f:json.load(open(e0.D+f))
try:
  with sync_playwright() as p:
    b=p.chromium.launch();cx=b.new_context(viewport={'width':1280,'height':593});g=cx.new_page();g.set_default_timeout(9000);er=[];g.on('pageerror',lambda e:er.append(str(e)[:200]));g.on('console',lambda m:er.append(m.text[:200]) if m.type in('error','warning') else None);t=lambda s:g.inner_text(s)
    g.goto(U+'?setup=tok123');g.fill('[name=password]','correct horse 9');g.fill('[name=again]','correct horse 9');g.click('button');g.wait_for_selector('nav button');g.wait_for_timeout(900);ck=cx.cookies()
    g.click('nav [data-tab=stk]');g.wait_for_timeout(900);x=t('.ans');ok('the answer','Shares:' in x and 'Healthy shares' in x and 'KSE-100' in x and 'NaN' not in x and 'undefined' not in x);ok('address',g.url.endswith('#stk'))
    for k in('days','months','years','weeks'):
        g.click(f'[data-pz={k}]');g.wait_for_timeout(250);x=t('#pzd');ok('list '+k,'First in line' in x and 'NaN' not in x and 'undefined' not in x)
        if k=='years':ok('the fund is named','Meezan' in x and '17.3%' in x)
    T=g.locator('#dots button').all_inner_texts();ok('seven tabs '+str(T),len(T)==7)
    for i,w in enumerate(('Share chief','Keep away','Strongest share','Results from','Evening message','limit order','is luck')):
        g.locator('#dots button').nth(i).click();g.wait_for_timeout(650);x=t('#ms');ok('tab '+T[i],w in x and 'NaN' not in x and 'undefined' not in x and 'null' not in x)
    g.locator('#dots button').nth(5).click();g.wait_for_timeout(500);g.click('[data-pzk="4"]');g.wait_for_timeout(300);ok('a tick stays','1 of 9' in t('#ms') and g.get_attribute('[data-pzk="4"]','aria-checked')=='true')
    g.locator('#dots button').nth(1).click();g.wait_for_timeout(500);g.locator('button.pzv:visible').first.click();g.wait_for_timeout(400);x=t('dialog');ok('one share','Where it stands' in x and 'Signs' in x and 'NaN' not in x and 'undefined' not in x)
    s=g.locator('dialog [data-pzs]').first.get_attribute('data-pzs').split(':')[0];n0=len(rd('psx-my.json')['star']);was=s in rd('psx-my.json')['star'];g.locator('dialog [data-pzs]').first.click();g.wait_for_timeout(1300);m=rd('psx-my.json')['star'];ok('on or off the list',(s in m)!=was and abs(len(m)-n0)==1 and not g.evaluate("dl.open"))
    g.evaluate("scrollTo(0,0)");g.click('.ans [data-sh=lp]');g.wait_for_timeout(300);z=g.evaluate("Object.entries(PZ().r).find(([s,x])=>x.fair&&!x.skip&&x.lv<3).map((x,i)=>i?[x.p,x.fair]:x)");g.select_option('dialog [name=s]',z[0]);g.fill('dialog [name=p]',str(round(z[1][1]*1.1,2)));g.wait_for_timeout(200);ok('too dear: wait','Wait' in t('dialog .res'));g.fill('dialog [name=p]',str(z[1][0]*9));g.wait_for_timeout(200);ok('wrong number','Check the number' in t('dialog .res'));g.fill('dialog [name=p]',str(round(z[1][0]*1.01,2)));g.click('dialog form button');g.wait_for_timeout(1200);ok('typed price kept',abs(rd('psx-my.json')['lp'][z[0]][0]/z[1][0]-1.01)<.001)
    g.locator('#dots button').nth(4).click();g.wait_for_timeout(500);g.click('[data-pzp]');g.wait_for_timeout(1300);ok('evening message off',rd('psx-my.json')['rep']==0)
    v=g.evaluate("Object.keys(PZ().r).find(s=>!pzStar(s))");g.select_option('.pzad select',v);g.wait_for_timeout(1300);ok('added from the list',v in rd('psx-my.json')['star']);r=g.evaluate("fetch('?a=psx',{method:'POST',headers:{'X-Gold':'1','Content-Type':'application/json'},body:JSON.stringify({s:'NOPE',k:'star',on:1})}).then(r=>r.status)");ok('an unknown share is refused',r==400);er=[e for e in er if '400' not in e]
    g.goto(U+'#mk/PSX');g.reload();g.wait_for_selector('.sh');g.locator('.sh').nth(1).click();g.wait_for_timeout(600);ok('the list of shares shows it','What the PSX brain sees' in t('#md'))
    ok('each row says when',g.evaluate("[...document.querySelectorAll('.sh')].slice(0,20).every(e=>/\\d+ (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)/.test(e.querySelector('.r').textContent)||!e.querySelector('.r b').textContent)"));ok('one share says when and how often','Price updated:' in t('#md'))
    g.evaluate("SH.key()");g.wait_for_timeout(300);x=t('dialog');ok('list of updates','Every trading day' in x and 'Lucky Cement' in x and 'does not fit its older prices' in x and 'Updated in the last 7 days' in x and 'NaN' not in x and 'undefined' not in x);g.evaluate("dl.close()")
    ok('no errors '+str(er[:3]),not er)
    for w,h in((390,844),(360,740),(320,640),(768,1024),(1024,768),(1440,900),(1920,1080)):
        c=b.new_context(viewport={'width':w,'height':h},is_mobile=w<800,has_touch=w<800,reduced_motion='reduce');c.add_cookies(ck);c.add_init_script("try{localStorage.setItem('c-nxall','1')}catch{}");q=c.new_page();q.goto(U+'#stk');q.wait_for_selector('.pzr');q.wait_for_timeout(500);ok(f'{w}: nothing wider than the screen',q.evaluate("document.documentElement.scrollWidth<=innerWidth"));z=q.evaluate("[...document.querySelectorAll('#view button,#view b,#view p,#view h2,#view h3,#view small')].filter(e=>e.offsetParent&&(e.scrollWidth>e.clientWidth+2&&getComputedStyle(e).display!=='inline')).map(e=>e.className+e.textContent.slice(0,30))");ok(f'{w}: nothing cut {z}',z==[]);c.close()
    c=b.new_context(viewport={'width':1280,'height':593});c.add_cookies(ck);q=c.new_page();os.replace(e0.D+'psx.json',e0.D+'psx.off');q.goto(U+'#stk');q.wait_for_timeout(1200);ok('before the first round','sorting the shares' in q.inner_text('#view'))
finally:srv.terminate()
print(n,'checks,',bad,'failed')
