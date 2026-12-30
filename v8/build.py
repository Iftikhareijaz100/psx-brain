import re,hashlib,json,os
R='/home/claude/site/v8/';css=open(R+'page.css').read();js=''.join(open(R+f).read()+'\n' for f in('core.js','fx.js','home.js','extra.js','ask.js','views.js','mind.js','desk.js','trade.js','local.js','chart.js','co.js','vol.js','risk.js','main.js'));L0=json.load(open(R+'long.json'));js=js.replace('__LONG__',json.dumps(L0,separators=(',',':')))
h=f'''<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover,interactive-widget=resizes-content"><meta name="robots" content="noindex"><title>PSX Brain</title><link rel="icon" href="/icon-192.png"><link rel="apple-touch-icon" href="/icon-192.png"><link rel="manifest" href="/app.webmanifest"><meta name="theme-color" content="#ffc72c"><meta name="apple-mobile-web-app-capable" content="yes">
<style>
{css}</style></head><body><div id="load"><div><b>PSX Brain</b><i></i></div></div><div id="app"><nav aria-label="Main"></nav><main id="view"></main></div>
<dialog aria-labelledby="dt"><div class="shh"><h2 id="dt"></h2><button class="x" data-x aria-label="Close"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19"/></svg></button></div><div class="shb"></div></dialog><div id="toast" role="status" aria-live="polite"></div>
<script nonce="__NONCE__">
{js}</script></body></html>
'''
# a page that cannot run is never written
import shutil,subprocess,tempfile
TJ=open(R+'team.js').read().replace('__TEAMCSS__',open(R+'team.css').read().replace('\n',''))
PJ=open(R+'past.js').read().replace('__PASTCSS__',open(R+'past.css').read().replace('\n',''))+open(R+'board.js').read().replace('__BOARDCSS__',open(R+'board.css').read().replace('\n',''))      # the past, the links, the crash test, the keeper
GJ=open(R+'big.js').read().replace('__BIGCSS__',open(R+'big.css').read().replace('\n',''))      # the plan of each market and the odds of big moves
ZJ=open(R+'stocks.js').read().replace('__STOCKSCSS__',open(R+'stocks.css').read().replace('\n',''))      # the page only for the Pakistan Stock Exchange
NJ=open(R+'next.js').read().replace('__NEXTCSS__',open(R+'next.css').read().replace('\n',''))
if shutil.which('node'):
    with tempfile.NamedTemporaryFile('w',suffix='.js',delete=False) as t:t.write(js+open(R+'candle.js').read()+open(R+'swing.js').read()+open(R+'ui.js').read()+TJ+PJ+GJ+ZJ+NJ)
    c=subprocess.run(['node','--check',t.name],capture_output=True,text=True)
    if c.returncode:raise SystemExit('The page script has a fault, nothing was written:\n'+c.stderr[-300:])
L=h.split('\n');P=[];c='';lim=47000
# keep the old cuts while they still fit, so a small change touches only a few lines of a few files on the server
try:cut=[open(R+f'app{i}.html').readline().rstrip('\n') for i in range(2,8)]
except OSError:cut=[]
# the line at a cut may have changed itself: then the line that begins the same way takes its place
cut=[x if L.count(x)==1 else next(iter([l for l in L if len(x)>60 and l[:60]==x[:60]]),x) for x in cut]
if cut and all(L.count(x)==1 for x in cut) and [L.index(x) for x in cut]==sorted(L.index(x) for x in cut):
    k=[0]+[L.index(x) for x in cut]+[len(L)];P=['\n'.join(L[a:b])+'\n' for a,b in zip(k,k[1:])]
if not P or max(len(p.encode()) for p in P)>60000:
    P=[]
    for l in L:
        if len((c+l).encode())>lim and c:P.append(c);c=''
        c+=l+'\n'
    P.append(c)
for i,p in enumerate(P):open(R+f'app{i+1 if i else ""}.html','w').write(p)
open(R+'app8.html','w').write(open(R+'candle.js').read()+open(R+'swing.js').read()+open(R+'ui.js').read())      # index.php reads 1 2 3 4 5 8 6 7, so the other files keep their cuts
open(R+'app10.html','w').write(NJ)      # the frame of every page, read after app9
open(R+'app9.html','w').write(TJ)      # the AI team, read after app8
open(R+'app12.html','w').write(GJ)      # read after app11
open(R+'app13.html','w').write(ZJ)      # read after app12
open(R+'app11.html','w').write(PJ)      # read after app9, before app10
print(len(h.encode()),[len(p.encode()) for p in P],'candles',os.path.getsize(R+'app8.html'),'team',len(TJ.encode()),'past',len(PJ.encode()),'big',len(GJ.encode()),'stocks',len(ZJ.encode()),'frame',len(NJ.encode()))
assert len(P)==7 and P[5].startswith('let TD=')
