# usage: python3 calc.py in.json  -> prints new tech state + readings. No packages needed.
# in.json: {"state":{SYM:{...}}, "bars":{SYM:[["2026-12-23",open,high,low,close,volume,prevclose],...]}  add "split" as 8th item ONLY after reading the split/bonus notice, "val":{SYM:{"kind":"position|recovery|fund","eps":,"g":[bad,middle,good],"pe":[bad,middle,good],"dps":,"hi":}, "GOLD":{"kind":"gold",...}}}
# "live":{"GOLD":usd} optional: today's unfinished gold price. GOLD bars are finished days only, USD an ounce with volume 0
import json,sys
D=json.load(open(sys.argv[1]));out={"tech":{},"read":{},"refused":{}}
def total(st):return round(sum(sum(map(sum,v)) if k=="hl" else v for s in st.values() for k,v in s.items() if k!="d"),1)
if "sum" in D and abs(total(D["state"])-D["sum"])>0.2:sys.exit("STOP: state was copied wrongly, sum should be %s"%D["sum"])
def ema(p,x,n):return p+(x-p)*2/(n+1)
def step(s,b):
    d,o,h,l,c,v,pc=b[:7]
    if d<=s["d"]:raise ValueError(f"{d} is not newer than {s['d']}")
    if not(l<=c<=h and l<=o<=h and l>0 and v>=0):raise ValueError(f"{d}: close or open outside the day's range")
    k=pc/s["c"]                       # prev close differs from ours: split/bonus, or a missed day
    if abs(k-1)>0.005:
        if k<0.97 and b[7:]==['split']:  # split or bonus: rescale everything
            for f in("c","e12","e20","e26","e50","e200","sig","ag","al","atr"):s[f]*=k
            s["hl"]=[[a*k,b_*k] for a,b_ in s["hl"]]; s["vol"]/=k
        else:raise ValueError(f"{d}: previous close {pc} does not match stored {s['c']}; wrong company, missed day, or unread split")
    if abs(c/pc-1)>0.13 and abs(c-pc)>1.1:raise ValueError(f"{d}: move of {c/pc-1:.0%} is beyond PSX daily limits")
    g=max(c-pc,0);q=max(pc-c,0);tr=max(h-l,abs(h-pc),abs(l-pc))
    s["ag"]+=(g-s["ag"])/14;s["al"]+=(q-s["al"])/14;s["atr"]+=(tr-s["atr"])/14
    for n in(12,20,26,50,200):s[f"e{n}"]=ema(s[f"e{n}"],c,n)
    s["sig"]=ema(s["sig"],s["e12"]-s["e26"],9)
    s["vr"]=v/s["vol"] if s["vol"] else 0;s["vol"]=ema(s["vol"],v,20)
    s["hl"]=(s["hl"]+[[h,l]])[-20:];s["d"]=d;s["c"]=c;return s
def tech(s):
    c=s["c"];rsi=100*s["ag"]/(s["ag"]+s["al"]) if s["ag"]+s["al"] else 50
    r={"close":c,"day":s["d"],"vs200":round(100*(c/s["e200"]-1),1),"avg200":round(s["e200"],2),"rsi":round(rsi),"macd":"up" if s["e12"]-s["e26"]>s["sig"] else "down",
       "support":round(min(l for _,l in s["hl"]),2),"resistance":round(max(h for h,_ in s["hl"]),2),"atr_pct":round(100*s["atr"]/c,1)}
    r["trend"]="up" if c>s["e200"] and s["e50"]>s["e200"] else "down" if c<s["e200"] and s["e50"]<s["e200"] else "mixed"
    return r
def read(s,v):
    r=tech(s);c=s["c"];v=v or {}
    if v.get("kind")=="gold":                                  # prices in USD an ounce, shown as Rs a tola
        k=0.375*v["fx"]*v["prem"];rs=lambda x:round(x*k,-2)
        cost=v["spread"];n=lambda x:round(100*(x*(1-cost)/c-1))
        r.update(usd=c,rs=rs(c),fair_usd=round(v["t"][1]*(1-cost)/1.16),sell_usd=v["t"][1:],stop_usd=v["stop"],ret=[n(x) for x in v["t"]])
        r.update(fair=rs(r["fair_usd"]),sell=[rs(x) for x in v["t"][1:]],stop=rs(v["stop"]),strong=rs(s["e200"]),close=rs(c))
        r["pass"]={"value":c<=r["fair_usd"],"trend":c>s["e200"],"momentum":r["rsi"]<=70}
        r["door"]="cheap" if r["pass"]["value"] else "strength" if r["pass"]["trend"] and s["e50"]>s["e200"] else "none"
        return r
    r["volume_x"]=round(s["vr"],1);r["tradedCr"]=round(c*s["vol"]/1e7,1);r["stop"]=round(min(r["support"],c-3*s["atr"]),2)
    if v:
        net=v["dps"]*0.85;f=[v["eps"]*(1+g)*p for g,p in zip(v["g"],v["pe"])]
        r["ret"]=[round(100*((x+net)/c-1)) for x in f];r["fair"]=round((f[1]+net)/1.16,2 if c<100 else 0);r["sell"]=[round(x,2 if c<100 else 0) for x in f[1:]]
        kind=v["kind"];p={"value":c<=r["fair"]}
        if kind=="position":p.update(trend=r["trend"]!="down",momentum=35<=r["rsi"]<=70,risk=r["stop"]>=c*0.9)
        if kind=="recovery":p.update(fallen=c<=0.7*v["hi"],momentum=r["rsi"]<=70);r["fell"]=round(100*(c/v["hi"]-1));r["stop"]=None
        if kind=="fund":r["stop"]=None
        if kind!="fund":p["liquid"]=r["tradedCr"]>=1
        if kind=="position":r["exit"]=round(min(r["stop"],r["fair"]*0.9),2 if c<100 else 0)   # planned exit for someone buying at the buy price
        r["pass"]=p
    return r
for y,s in D["state"].items():
    try:
        s=json.loads(json.dumps(s))
        for b in D.get("bars",{}).get(y,[]):s=step(s,b)
        z=dict(s,c=D["live"][y]) if y in D.get("live",{}) else s    # live price is read only, never stored
        if abs(z["c"]/s["c"]-1)>0.13:raise ValueError("live price is too far from the last close")
        out["read"][y]=read(z,D.get("val",{}).get(y))
    except Exception as e:
        out["refused"][y]=str(e);s=D["state"][y]
    out["tech"][y]={k:(round(v,4) if isinstance(v,float) else v) for k,v in s.items()}
out["val"]=D.get("val",{});out["sum"]=total(out["tech"])
print(json.dumps(out,separators=(",",":")))
