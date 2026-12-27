"""PSX Brain engine 3. Decisions are made here, not by the writer. Usage: python3 engine.py run.json outdir
The AI supplies prices with sources, news text and vetoes. It can stop a buy, never create one."""
import json,sys,os,math,datetime as dt
TZ=dt.timezone(dt.timedelta(hours=5));LN2=math.log(2)
class Stop(Exception):pass
day=lambda s:dt.date.fromisoformat(str(s)[:10])
def when(s):
    t=dt.datetime.fromisoformat(str(s).replace("Z","+00:00"));return (t if t.tzinfo else t.replace(tzinfo=TZ)).astimezone(TZ)
def wdays(a,b):                       # trading weekdays after a, up to and including b
    n=0
    while a<b:a+=dt.timedelta(1);n+=a.weekday()<5
    return n
med=lambda x:(lambda s,n:(s[n//2]+s[(n-1)//2])/2)(sorted(x),len(x))
def total(st):return round(sum(sum(map(sum,v)) if k=="hl" else v for s in st.values() for k,v in s.items() if k!="d"),1)
N=lambda x:f"{x:,.2f}" if x<100 else f"{x:,.0f}"
D=lambda d:f"{d.day} {d:%b %Y}"

# ---------- prices ----------
def gold_price(g,now,last,fx,prem):
    """live service if fresh; otherwise the middle of 3+ publishers. Returns price, how, notes"""
    notes=[];best={}
    for q in g.get("quotes",[]):
        try:p=float(q["usd"]);t=when(q["at"]);src=str(q["src"]).lower().strip()
        except Exception:notes.append("a quote without price, time or source was ignored");continue
        if "metalcharts" in src:continue
        if t>now+dt.timedelta(minutes=10) or now-t>dt.timedelta(hours=18):notes.append(f"{src}: too old or in the future, ignored");continue
        if src not in best or t>best[src][1]:best[src]=(p,t,bool(q.get("live")))
    if not best:return None,"no usable price",notes
    m=med([v[0] for v in best.values()]);ok={k:v for k,v in best.items() if abs(v[0]/m-1)<=0.015}
    for k in best:
        if k not in ok:notes.append(f"{k}: {best[k][0]:,.0f} is far from the others, ignored")
    live=[(k,v) for k,v in ok.items() if v[2] and now-v[1]<=dt.timedelta(minutes=90)]
    if live and (len(best)==1 or len(ok)>=2):p=live[0][1][0];how="live price"
    elif len(ok)>=3:p=round(med([v[0] for v in ok.values()]),2);how=f"middle of {len(ok)} published prices"
    else:return None,"sources did not agree or were fewer than three",notes
    if abs(p/last-1)>0.08 and len(ok)<4:return None,f"a move of {p/last-1:+.0%} needs four sources",notes
    if g.get("official_tola") and g.get("official_date") and (now.date()-day(g["official_date"])).days<=1:
        r=p*0.375*fx*prem/float(g["official_tola"])-1
        if abs(r)>0.05:return None,f"does not fit Pakistan's official rate ({r:+.0%})",notes
        if abs(r)>0.025:notes.append(f"{abs(r):.1%} {'above' if r>0 else 'below'} Pakistan's official rate")
    return p,how,notes

def step(s,d,o,h,l,c,vol=None):
    """one new price. After missed days every average is moved by the right number of days"""
    k=wdays(day(s["d"]),day(d))
    if day(d)<=day(s["d"]):raise Stop(f"{d} is not newer than {s['d']}")
    if k==0:raise Stop(f"{d} is a weekend")
    if not(0<l<=c<=h and l<=o<=h):raise Stop("price outside the day's range")
    pc=s["c"];w=lambda a:1-(1-a)**k
    g=max(c-pc,0)/k;q=max(pc-c,0)/k;tr=max(h-l,abs(h-pc),abs(l-pc))/math.sqrt(k)
    for key,x in(("ag",g),("al",q),("atr",tr)):s[key]+=(x-s[key])*w(1/14)
    for n in(12,20,26,50,200):s[f"e{n}"]+=(c-s[f"e{n}"])*w(2/(n+1))
    s["sig"]+=(s["e12"]-s["e26"]-s["sig"])*w(2/10)
    s["var"]+=(math.log(c/pc)**2/k-s["var"])*w(1-math.exp(-LN2/30))
    if vol is not None:s["vr"]=vol/s["vol"] if s["vol"] else 0;s["vol"]+=(vol-s["vol"])*w(2/21)
    s["hl"]=(s["hl"]+[[h,l]])[-20:];s["d"]=str(d)[:10];s["c"]=c
def tech(s):
    c=s["c"];up=s["ag"]+s["al"];e2,e5=s["e200"],s["e50"];v=math.sqrt(s["var"])
    band=lambda n,a,b:[c*math.exp(a*v*math.sqrt(n)),c*math.exp(b*v*math.sqrt(n))]
    return {"close":c,"day":s["d"],"vs200":round(100*(c/e2-1),1),"avg200":round(e2,2),"rsi":round(100*s["ag"]/up) if up else 50,"macd":"up" if s["e12"]-s["e26"]>s["sig"] else "down",
      "support":round(min(x[1] for x in s["hl"]),2),"resistance":round(max(x[0] for x in s["hl"]),2),"trend":"up" if c>e2 and e5>e2 else "down" if c<e2 and e5<e2 else "mixed","m1":band(21,-1.2,1.35),"m3":band(63,-1.2,1.55)}

# ---------- readings ----------
def read_gold(s,v,plan,today):
    r=tech(s);c=s["c"];k=0.375*v["fx"]*v["prem"];R=lambda x:round(x*k,-2);cost=v["spread"]
    f=round(v["t"][1]*(1-cost)/1.16);r["support"],r["resistance"]=round(r["support"]),round(r["resistance"])
    r.update(usd=c,rs=R(c),close=R(c),fair_usd=f,fair=R(f),parts_usd=[f,round(f*.93),round(f*.86)],strong=R(s["e200"]),sell_usd=[round(f*1.2),v["t"][2]],
      ret=[round(100*(x*(1-cost)/c-1)) for x in v["t"]],m1=[R(x) for x in r["m1"]],m3=[R(x) for x in r["m3"]])
    r["parts"]=[R(x) for x in r["parts_usd"]];r["sell"]=[R(x) for x in r["sell_usd"]];r["trail"]=R(s["e200"]*.95);r["stop"]=None
    if v.get("street"):                                   # what Karachi dealers really charge, from the Sarafa board
        S=lambda x:round(x*.375*v["fx"]*v["street"],-2);r["street"]=S(c);r["street_parts"]=[S(x) for x in r["parts_usd"]]
    r["pass"]={"value":c<=f,"strong":c>s["e200"]}
    left=[i for i in range(3) if i not in plan["done"]]
    r["door"]="late" if left and str(today)>=plan["deadline"] else "strength" if left and c>s["e200"] else "cheap" if any(c<=r["parts_usd"][i] for i in left) else "none"
    r["part"]=[i+1 for i in left if c<=r["parts_usd"][i]] if r["door"]=="cheap" else [i+1 for i in left] if r["door"]!="none" else []
    return r
def read_share(s,v,today,halal,src):
    r=tech(s);c=s["c"];net=v["dps"]*.85;f=[v["eps"]*(1+g)*p for g,p in zip(v["g"],v["pe"])];q=lambda x:round(x,2 if c<100 else 0)
    r.update(volume_x=round(s["vr"],1),tradedCr=round(c*s["vol"]/1e7,1),ret=[round(100*((x+net)/c-1)) for x in f],fair=q((f[1]+net)/1.16),expect=[q(f[1]),q(f[2])],src=src)
    r["m1"]=[q(x) for x in r["m1"]];r["m3"]=[q(x) for x in r["m3"]];fund=v["kind"]=="fund"
    r["sell"]=[] if fund else [q(r["fair"]*1.5)];r["exit"]=None if fund else q(r["fair"]*.7);r["age"]=(today-day(s["d"])).days
    p={"value":c<=r["fair"],"fresh":r["age"]<=4}
    if not fund:p.update(trend=r["trend"]!="down",liquid=r["tradedCr"]>=1,halal=halal)
    r["pass"]=p;return r

HOW={"trend":"the price trend is still falling","liquid":"it is hard to sell","halal":"its halal listing is not confirmed","fresh":"its price is too old"}
def halal_list(path,today):
    try:
        L=json.load(open(path));P=lambda x:dt.datetime.strptime(x["effective_date"],"%d-%m-%Y").date();n=max(map(P,L))
        if (today-n).days>270:return None,n
        return {x["ticker"] for x in L if P(x)==n and x["shariah_status"]=="Compliant"},n
    except Exception:return None,None

def run(X):
    now=when(X["now"]);today=now.date();mode=X.get("mode","evening");B=json.loads(json.dumps(X["brain"]));A=json.loads(json.dumps(X["data"]));warn=[];used=[]
    if mode not in("evening","morning"):raise Stop("mode must be evening or morning")
    if abs(total(A["tech"])-A["sum"])>0.2:raise Stop(f"the stored numbers were changed or copied wrongly (sum {total(A['tech'])}, expected {A['sum']})")
    T,V=A["tech"],A["val"];plan=A["plan"];calls=A["calls"]
    if day(T["GOLD"]["d"])>today:raise Stop("stored prices are dated in the future")
    # rupee rate: middle of what was found, never a jump of more than 4%
    fx=[float(x) for x in X.get("gold",{}).get("fx",[]) if 200<float(x)<600]
    if fx:
        m=med(fx)
        if abs(m/V["GOLD"]["fx"]-1)<=.04 or len(fx)>=3:V["GOLD"]["fx"]=round(m,2)
        else:warn.append("the rupee rate moved over 4% on fewer than three sources, so the old one was kept")
    # valuation changes: need a reason, two sources and a sane size
    for y,ch in X.get("val",{}).items():
        if y not in V or mode!="evening":warn.append(f"valuation change for {y} ignored");continue
        src=ch.get("sources",[]);why=ch.get("why","");new={k:v for k,v in ch.items() if k in("eps","g","pe","dps","t")};bad=""
        if len(set(src))<(3 if y=="GOLD" else 1) or len(why)<20:bad="needs a reason and enough sources"
        for k,v in new.items():
            o=V[y].get(k)
            if o is None or isinstance(o,list)!=isinstance(v,list) or (isinstance(v,list) and (len(v)!=3 or sorted(v)!=v)):bad=f"{k} has the wrong shape"
            elif k=="t" and any(abs(a/b-1)>.10 for a,b in zip(v,o)):bad="gold forecasts may move at most 10% at a time"
            elif k=="eps" and not .4<=v/o<=1.8:bad="profit per share changed too much to accept without a check in chat"
            elif k=="pe" and any(abs(a/b-1)>.15 for a,b in zip(v,o)):bad="price multiples may move at most 15% at a time"
        if bad:warn.append(f"{y} valuation not changed: {bad}")
        else:V[y].update(new);used.append({"what":y+" valuation","why":why,"src":src})
    # gold
    p,how,notes=gold_price(X.get("gold",{}),now,T["GOLD"]["c"],V["GOLD"]["fx"],V["GOLD"]["prem"]);warn+=["Gold: "+n for n in notes];stored=False
    if p and mode=="evening" and not X.get("preview") and today.weekday()<5 and day(T["GOLD"]["d"])<today:step(T["GOLD"],str(today),p,p,p,p);stored=True
    elif not p and mode=="evening" and today.weekday()<5:warn.append("Gold price not stored: "+how)
    bd=X.get("gold",{}).get("board_tola")
    if p and bd and mode=="evening" and (now.date()-day(X["gold"].get("board_date","2000-01-01"))).days<=1:
        z=float(bd)/(p*.375*V["GOLD"]["fx"])
        if .98<=z<=1.15:h=A.setdefault("street",[]);h.append(round(z,4));A["street"]=h[-5:];V["GOLD"]["street"]=round(med(A["street"]),4)
        else:warn.append(f"dealer board price {N(float(bd))} does not fit the world price, ignored")
    ok,ld=halal_list(X.get("halal_file",""),today)
    if ok is not None:A["halal"]={"checked":str(today),"list":str(ld),"ok":[y for y in T if y in ok]}
    H=A.get("halal",{});hal=lambda y:y in H.get("ok",[]) and (today-day(H["checked"])).days<=14
    typed=X.get("typed",{});src={}
    for y,t in typed.items():
        if y not in T or y=="GOLD":continue
        try:
            d=when(t["at"]).date();c=float(t["p"])
            while d.weekday()>4:d-=dt.timedelta(1)
            if d<=day(T[y]["d"]) or d>today or mode!="evening":continue
            k=wdays(day(T[y]["d"]),d)
            if abs(math.log(c/T[y]["c"]))>min(.095*k,.45):raise Stop(f"{y}: your price {N(c)} is too far from {N(T[y]['c'])}; a typing mistake, split or bonus")
            step(T[y],str(d),c,c,c,c)
        except (Stop,ValueError,KeyError) as e:warn.append(str(e))
    cur={**T,"GOLD":dict(T["GOLD"],c=p) if p else T["GOLD"]}
    READ={y:read_gold(cur[y],V[y],plan,today) if y=="GOLD" else read_share(cur[y],V[y],today,hal(y),"typed" if y in typed and day(typed[y]["at"])>=day(T[y]["d"]) else "study") for y in T}
    G=READ["GOLD"];known=bool(p)
    # vetoes: need a reason and two sources, last 7 days
    veto=[z for z in A.get("veto",[]) if day(z["until"])>=today]
    for y,z in X.get("news",{}).items():
        if z.get("veto") and y in T:
            if len(set(z.get("sources",[])))<2 or len(z.get("why",""))<15:warn.append(f"stop on {y} ignored: it needs a reason and two sources")
            else:veto=[a for a in veto if a["s"]!=y]+[{"s":y,"why":z["why"],"until":str(today+dt.timedelta(7)),"src":z["sources"]}]
        if z.get("clear"):veto=[a for a in veto if a["s"]!=y]
        if z.get("settled") and y in A.get("block",{}):          # an open question such as a vote is answered
            if len(set(z.get("sources",[])))>=2 and len(z.get("why",""))>=15:used.append({"what":y+" open question settled","why":z["why"],"src":z["sources"]});del A["block"][y]
            else:warn.append(f"{y} stays on hold: settling it needs a reason and two sources")
    A["veto"]=veto;vt={z["s"]:z["why"] for z in veto};actions=[];facts=[]
    # verdicts
    def gold_v():
        if not known and mode=="evening":return B["goldtext"]["v"] if not B["goldtext"]["v"].startswith("Buy") else "Wait: price not read",False
        if G["door"]=="none":return ("All parts signalled, hold" if len(plan["done"])==3 else "Wait for price"),False
        if "GOLD" in vt:return "Wait: bad news",False
        n=G["part"];return ("Buy part "+" and ".join(map(str,n)) if G["door"]=="cheap" else "Buy the remaining parts"),True
    gv,go=gold_v();old=B["goldtext"]["v"]
    if mode=="evening":
        if go and stored:
            for i in G["part"]:
                plan["done"].append(i-1);calls.insert(0,{"id":f"{today}-GOLD-{i}","s":"GOLD","t":f"Gold part {i}","d":str(today),"p":G["rs"],"u":G["usd"],"st":"open","why":G["door"]})
            actions.append(f"{gv}: gold is Rs {N(G['rs'])} a tola");plan["shown"]=str(today)
        elif plan.get("shown") and (today-day(plan["shown"])).days<=5 and "GOLD" not in vt and plan["done"] and G["door"]=="none" and known and G["usd"]<=G["parts_usd"][max(plan["done"])]*1.01:gv=f"Buy part {max(plan['done'])+1} is still open"
        B["goldtext"]["v"]=gv
    for x in B["companies"]:
        y=x["s"];r=READ[y];n=X.get("news",{}).get(y,{});hold=vt.get(y) or A.get("block",{}).get(y)
        fail=[HOW[k] for k,f in r["pass"].items() if not f and k!="value"];x["go"]=False;was=any(q["s"]==y and q["st"]=="open" for q in calls)
        if mode=="evening":
            for k in("for","against"):
                if n.get(k):x[k]=str(n[k])[:420]
            if not r["pass"]["fresh"]:x["v"]="Needs today's price"
            elif hold:x["v"]="Wait: open question"
            elif not r["pass"]["value"]:x["v"]="Hold" if was else "Wait for price"
            elif fail:x["v"]="Wait: checks fail"
            else:
                x["go"]=True;x["v"]="Buy candidate"
                if not was:calls.insert(0,{"id":f"{today}-{y}","s":y,"t":x["n"].split(",")[0],"d":str(today),"p":r["close"],"u":None,"st":"open","why":"buy price"});actions.append(f"{x['n'].split(',')[0]} is a buy candidate at Rs {N(r['close'])}")
            x["when"]=f"Rs {N(r['fair'])} or less"+(f". Not before: {hold}" if hold else "")+(f". Also now: {'; '.join(fail)}" if fail else "")+"."
    if mode=="evening":
        for k in("for","against"):
            if X.get("news",{}).get("GOLD",{}).get(k):B["goldtext"][k]=str(X["news"]["GOLD"][k])[:600]
        B["goldtext"]["plan"]=f"Split your gold money into three parts. Buy at Rs {N(G['parts'][0])}, Rs {N(G['parts'][1])} and Rs {N(G['parts'][2])}. Buy whatever is left if gold closes above Rs {N(G['strong'])}, its 200-day average, or on {D(day(plan['deadline']))}, whichever comes first. Hold 3 to 5 years. Sell half when it is 20% above what you paid. Then sell the rest only if it closes 5% under its 200-day average."
    # what the owner holds
    own=A.setdefault("own",{})
    for y,m in X.get("mine",{}).items():
        if y not in READ:continue
        r=READ[y];c=r.get("street",r["rs"]) if y=="GOLD" else r["close"];nm="Gold" if y=="GOLD" else next(x["n"].split(",")[0] for x in B["companies"] if x["s"]==y);o=own.setdefault(y,{});g=c/m["p"]-1
        if o.get("p")!=m["p"]:o.clear();o["p"]=m["p"]
        fund=V[y]["kind"]=="fund";msg=""
        if y=="GOLD" and known:
            if g>=.2 and not o.get("half"):msg="sell_half";o["half"]=str(today)
            elif o.get("half") and G["usd"]<.95*T["GOLD"]["e200"] and not o.get("rest"):msg="sell_rest";o["rest"]=str(today)
        elif y!="GOLD" and not fund and r["age"]<=4:
            if g<=-.3 and not o.get("exit"):msg="exit";o["exit"]=str(today)
            elif g>=.5 and not o.get("half"):msg="sell_half";o["half"]=str(today)
        if y in vt and o.get("veto")!=vt[y]:o["veto"]=vt[y];actions.append(f"{nm}, which you own, has serious news: {vt[y]}")
        if m.get("d") and not fund and y!="GOLD" and (today-day(m["d"])).days>=365 and not o.get("year"):o["year"]=str(today);actions.append(f"{nm}: you have held it a year, time to review it")
        if msg:actions.append({"sell_half":f"Sell half of {nm}: it is {g:+.0%} from what you paid","sell_rest":f"Sell the rest of {nm}: it closed 5% under its 200-day average","exit":f"Sell {nm}: it is {g:+.0%} from what you paid, past the 30% exit"}[msg])
    # grade every past call and range by itself
    for q in calls:
        c=G["rs"] if q["s"]=="GOLD" else READ.get(q["s"],{}).get("close");n=(today-day(q["d"])).days
        if c and q["st"]=="open":
            q["now"]=round(100*(c/q["p"]-1),1)
            for lab,z in(("m1",30),("m3",91),("m6",182),("y1",365),("y3",1095)):
                if n>=z and lab not in q:q[lab]=q["now"]
            if q["s"]!="GOLD" and V[q["s"]]["kind"]!="fund" and (q["now"]<=-30 or n>=365):q["st"]="closed";q["end"]=str(today)
            elif n>=1825:q["st"]="closed";q["end"]=str(today)
    rg=A.setdefault("ranges",[])
    if known and mode=="evening":
        for q in rg:
            if "ok" not in q and str(today)>=q["due"]:q["ok"]=q["lo"]<=G["usd"]<=q["hi"];q["got"]=G["usd"]
        if today.weekday()==4 and stored:
            t=tech(T["GOLD"])["m1"];rg.append({"d":str(today),"lo":round(t[0]),"hi":round(t[1]),"due":str(today+dt.timedelta(31))})
        A["ranges"]=rg[-160:]
    done=[q for q in rg if "ok" in q]
    ev=sorted((e for e in (X.get("events") or A.get("events",[])) if today<=day(e["d"])<=today+dt.timedelta(120)),key=lambda e:e["d"])[:8];A["events"]=ev
    soon=[e for e in ev if (day(e["d"])-today).days<=1]
    # words made from the numbers
    gg=G["usd"]/G["fair_usd"]-1;pos=f"{abs(gg)*100:.1f}% {'above' if gg>0 else 'below'} its first buy price"
    old_days=max(READ[x["s"]]["age"] for x in B["companies"]);note=str(X.get("note",""))[:260]
    if mode=="evening":
        B["title"]=(actions[0].split(":")[0] if actions else gv if gv.startswith("Buy") else f"Nothing to do: gold is {pos}") if known else "Gold price not read, no new signal"
        B["lead"]=" ".join(z for z in(f"Gold is Rs {N(G['rs'])} a tola, {pos} of Rs {N(G['fair'])}." if known else "Tonight's gold price could not be confirmed, so nothing was decided.",note,"Coming up: "+"; ".join(e["t"] for e in soon)+"." if soon else "") if z)
        B["asof"]=(f"Gold: {how}, {now:%H:%M} on {D(today)}. " if known else f"Gold: last reading {D(day(T['GOLD']['d']))}. ")+f"Shares: prices {'up to '+str(old_days)+' days old' if old_days>1 else 'up to date'}."
        B["watch"]=[f"{D(day(e['d']))}: {e['t']}" for e in ev[:5]]
        if known or today.weekday()>4:B["date"]=str(today)
        op=[q for q in calls if q["st"]=="open"];B["score"]=(f"{len(op)} open signal{'s' if len(op)!=1 else ''}. " if op else "No open signals yet. ")+(f"The one-month gold range was right {sum(q['ok'] for q in done)} of {len(done)} times; about 8 in 10 is honest." if done else "The first one-month gold range is graded about a month after its Friday.")
        A.update(sum=total(T),read=READ,refused={},ran=now.isoformat(),engine=3,health={"gold":how if known else "failed","halal":H.get("checked"),"warn":warn[:12]})
        A["tech"]={y:{k:(round(v,8 if k=="var" else 4) if isinstance(v,float) else v) for k,v in s.items()} for y,s in T.items()};A["sum"]=total(A["tech"])
    kind="action" if actions else "note";g1=(f"Gold Rs {N(G['rs'])} a tola (dealers about Rs {N(G['street'])}). First buy price Rs {N(G['fair'])} (dealers about Rs {N(G['street_parts'][0])}). " if G.get("street") else f"Gold Rs {N(G['rs'])} a tola, first buy price Rs {N(G['fair'])}. ") if known else "The gold market is closed. " if today.weekday()>4 else "Gold price could not be confirmed. "
    if mode=="morning":
        hit=[f"gold is at the price for part {i}" for i in G["part"]] if known and G["door"]=="cheap" else ["gold is above its 200-day average"] if known and G["door"]=="strength" else []
        if hit and "GOLD" not in vt:kind="action";title=hit[0][0].upper()+hit[0][1:]
        elif actions:title=actions[0][:59]
        else:title="Nothing urgent" if known or today.weekday()>4 else "Gold price not read this morning"
        body=g1+("The evening study will confirm. " if hit else "")
    else:title=(actions[0] if actions else "Nothing to do today" if known else "STUDY INCOMPLETE: gold price not confirmed");title=title if len(title)<60 else title[:57]+"...";body=g1+" ".join(a+"." for a in actions[1:3])
    body=(body+" "+note).strip()[:228];stamp=f"{today:%Y%m%d}-{'1741-evening' if mode=='evening' else '0843-morning'}"
    files={f"alerts/{stamp}":{"at":now.isoformat(),"kind":kind,"title":title,"body":body},
      f"journal/{stamp}":{"at":now.isoformat(),"gold":p,"how":how,"quotes":[{"src":q.get("src"),"usd":q.get("usd"),"at":q.get("at")} for q in X.get("gold",{}).get("quotes",[])][:10],"fx":V["GOLD"]["fx"],"verdict":gv,"actions":actions,"changes":used,"warn":warn,"sources":X.get("sources",[])[:25]}}
    if mode=="evening":
        files["state/brain"]={"json":json.dumps(B,ensure_ascii=False,separators=(",",":"))};files["state/data"]={"json":json.dumps(A,ensure_ascii=False,separators=(",",":"))}
        c={y:T[y]["c"] for y in T if T[y]["d"]==str(today)}
        if c:files[f"closes/{today}"]=c
        files[f"backup/{today}"]={"brain":json.dumps(X["brain"],ensure_ascii=False,separators=(",",":")),"data":json.dumps(X["data"],ensure_ascii=False,separators=(",",":"))}
    check(files,X,mode)
    rep=[("ACTION: "+actions[0]) if actions else ("Nothing to do today." if mode=="evening" else "Nothing urgent") if known else "Nothing urgent, the gold market is closed." if mode=="morning" and today.weekday()>4 else "STUDY INCOMPLETE: gold price not confirmed"]
    if mode=="morning" and kind=="action":rep[0]="Attention: "+title
    buys=[x for x in B["companies"] if mode=="evening" and any(a.startswith(x["n"].split(",")[0]+" is a buy") for a in actions)]
    more=[f"{x['n'].split(',')[0]}: {V[x['s']]['risk']} risk. Buy at Rs {N(READ[x['s']]['fair'])} or less. "+("Hold about 3 years." if V[x['s']]['kind']=="fund" else f"Hold about 1 year. Sell half at 50% above what you paid, sell all at 30% below it.")+f" Main risk: {x['against']}" for x in buys]
    if gv.startswith("Buy") and mode=="evening":more.insert(0,f"Gold: medium risk. Hold 3 to 5 years. Sell half 20% above what you paid. Main risk: {B['goldtext']['against'][:160]}")
    rep+=[f"Gold: Rs {N(G['rs'])} a tola (${N(G['usd'])}), {pos} of Rs {N(G['fair'])}. Verdict: {gv}."+(f" Karachi dealers ask about Rs {N(G['street'])} now, and about Rs {N(G['street_parts'][0])} when the buy price is reached." if G.get("street") else "") if known else how]+actions[1:]+more+([f"Likely range for the next month, about 8 times in 10: Rs {N(G['m1'][0])} to Rs {N(G['m1'][1])}."] if known and mode=="evening" else [])+(["Checks: "+"; ".join(warn[:4])] if warn else [])
    return files,"\n".join(rep)
def check(files,X,mode):
    """last gate: refuse to save anything that contradicts itself"""
    if mode=="morning":
        if any(k.startswith("state") for k in files):raise Stop("morning must not change the study")
        return
    B=json.loads(files["state/brain"]["json"]);A=json.loads(files["state/data"]["json"]);O=X["data"];g=A["read"]["GOLD"]
    if set(A["tech"])!=set(O["tech"]) or [c["s"] for c in B["companies"]]!=[c["s"] for c in X["brain"]["companies"]]:raise Stop("a company went missing")
    if abs(total(A["tech"])-A["sum"])>.2:raise Stop("checksum")
    if not(g["parts_usd"][0]>g["parts_usd"][1]>g["parts_usd"][2]>0 and g["sell_usd"][0]>g["parts_usd"][0]):raise Stop("gold levels are out of order")
    if B["log"][-len(X["brain"]["log"]):]!=X["brain"]["log"]:raise Stop("old log entries changed")
    ids=[q["id"] for q in A["calls"]]
    if len(ids)!=len(set(ids)) or [q["id"] for q in O["calls"] if q["id"] not in ids]:raise Stop("a past signal was lost or doubled")
    for x in B["companies"]:
        r=A["read"][x["s"]]
        if x["go"] and not all(r["pass"].values()):raise Stop(x["s"]+" is a buy with a failed check")
    if any(isinstance(v,float) and not math.isfinite(v) for s in A["tech"].values() for v in s.values()):raise Stop("a number is broken")
if __name__=="__main__":
    try:
        X=json.load(open(sys.argv[1]));out=sys.argv[2];files,rep=run(X)
    except Stop as e:sys.exit("STOPPED: "+str(e))
    os.makedirs(out,exist_ok=True);man=[]
    for k,v in files.items():
        f=os.path.join(os.path.abspath(out),k.replace("/","_")+".json");json.dump(v,open(f,"w"),ensure_ascii=False);man.append({"op":"set","path":k,"file_path":f})
    json.dump(man,open(os.path.join(out,"manifest.json"),"w"),indent=1);open(os.path.join(out,"report.txt"),"w").write(rep);print(rep);print("FILES",json.dumps(man))
