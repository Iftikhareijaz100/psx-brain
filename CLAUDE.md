# PSX Brain: handoff (written 26 Dec 2026, updated 27 Dec)

The full record of the chat (requests, what was built, test findings, results, scheduled runs, gaps) is in `docs/HISTORY.md`. Read it too.

A private 24/7 research page for gold (main target), halal PSX shares, and silver/crypto (watch only). PHP 8 on Hostinger, run every minute by a timer. Page at https://gold.solarrequests.com (login, PWA, Web Push).

## The owner
Non-expert, Pakistan. Write short, plain, simple English. Be honest, push back on wrong ideas.
Wants: halal only; simple Buy / Wait / Sell; medium and high risk; alerts only for real opportunities or big events; no extra scheduled tasks; new features, not repeats.
Design: keep yellow/black/white, polish the current interface, scrolling and animation are fine, main things visible on load, not complex.
Rejected: mouse-controlled brain, no-scroll layout, gold bar chart, glowing AI core.

## Rules (keep these)
- Never place a trade, sign in, message anyone, promise gains or say how much to invest. Research, not personal advice.
- The page stays private. Never ask for, type, print or commit keys or passwords. Never read `gold-watch-data/feed.json` or `keys.json`. Keys are typed by the owner on the page under Tools.
- SSH is off: do not turn it on without asking. Ask before anything that costs money.
- Do not change the owner's other websites, other hosting timers, or other scheduled tasks ("Morning brief", "Heartbeat").
- Banned data sources: psx.com.pk, dps.psx.com.pk, metalcharts.org, psxlens.com, psxterminal.com, capitalist.pk, any PSX scraper, TradingView widgets, Twelve Data. Share prices come from EODHD end of day (free key, about 19 requests a day).
- This repository is public by the owner's choice (27 Dec). Do not ask about it again. Never commit keys, passwords, account ID numbers, the owner's holdings, or downloaded market data.

## Files
- `gold-watch.php` minute timer entry; `gold-lib.php` core; `gold-feed/shares/markets/news/local` data; `gold-brain/mind/learn/scout/desk` thinking; `gold-trade.php` quick/short/medium/long predictions; `gold-ai.php`, `gold-sbp.php` optional keys.
- `public/index.php` the whole web app server side, `sw.js`, icons, font.
- `v8/` page source. `python3 v8/build.py` writes `v8/app.html` to `app7.html` (each under 64 KB).
- `t_*.php` server tests, `v8/t8.py` page test (250 checks). `v2 v3 watch testdata` are test data only.

- `engine/` decision engine used by the scheduled runs. `research/` scripts behind the findings (their data is not included).

## Test
    bash setup.sh      # once per cloud session
    for t in t_desk t_lib t_mind t_mk t_scout t_learn t_brain t_feed2 t_trade t_local; do php $t.php | tail -1; done
    python3 v8/build.py && (cd v8 && python3 t8.py)    # about 8 minutes; `t8.py tr` is the short run
All server tests passed on 27 Dec. The share prices in `history.json` and the daily highs and lows in `state.json` are made up (the exchange restricts republishing its data). With them 249 of 250 page checks pass; `year range and risk` needs real prices.

## Deploy (Hostinger connector, tool hosting_files_write, create_only=false)
The server is the live truth. Before editing, compare the server file with the repo copy.
- domain punsmixx.com: `../../gold-*.php`, `../../gold-watch-data/app.html` ... `app7.html`, and `../../gold-watch-data/site/index.php`
- domain solarrequests.com: `domains/solarrequests.com/public_html/gold/index.php` (index.php goes to BOTH places)
- Upload new included files before the files that load them. A file the tool refuses as a credential: check it holds no real key, then use hosting_files_edit.
- After upload: hosting_cron-jobs_output (find this timer with the connector's cron job list: it is the one that runs gold-watch.php) says "ok", or "old price" when gold is closed; `gold-watch-data/log.json` has no "fault".

## Running outside this code
Two Claude scheduled tasks feed the server: evening weekdays 17:41 PKT ("PSX Brain evening study"), morning daily 08:43 PKT ("PSX Brain morning risk check"). The artifact named in those tasks' prompts is only their database: never publish or edit it.

## Where it stands
Live: version 12 (official gold/silver/KSE/dollar rates, Check a trade, share guard, news for halal companies, four trade types). Record on 27 Dec: 12 of 12 price ranges right, the one direction call wrong; far too few to judge.
Open: Gemini key (aistudio.google.com/apikey) and State Bank key (easydata.sbp.org.pk) not added; alerts reach one device; share prices once a day; legal (SECP) advice before selling the tool.

## Test findings to respect
Quick gold trades do not pay (about 3% dealer cut). Bitcoin 4-hour direction 53%. Only tested short plan: buy a PSX panic (372 trades, 62% won, +3.6%). Medium plans need 40 of 100 healthy shares. Gold kept 1 year won 73 of 100.

## Server notes
- `public/` here matches the server except `icon-192.png`, `icon-512.png`, `badge.png`: the server's copies differ and are the right ones. Never upload these three.
- The server also has `gold-mailtest.php`, `gold-probe.php` (old test files) and `default.php` in the gold folder, not in this repo. Ask before removing them.

## The story so far (from the chats, 22 to 26 Dec)
1. Asked for an "AI brain" that works 24/7 on PSX, gold and silver and says when and at what price to buy or sell.
2. Built: scheduled studies, then the Hostinger minute watcher, then the private page with phone alerts.
3. Redesigned several times. The owner accepted the current yellow/black/white look: polish it, do not replace it.
4. Added crypto and silver, all halal shares, buy planner, ask box, lessons from misses.
5. 26 Dec: four trade types with their own predictions and lessons (version 11); official Pakistan rates, Check a trade, share guard (version 12).
6. The owner then moved the work to Claude Code and wants to keep adding genuinely new things.

## Ideas for next work (not built, not tested; propose, then build what the owner picks)
- Check the record every week and show it simply per trade type.
- A weekly summary alert (one message, no new scheduled task: the minute timer can send it).
- A guard for owned gold (today the guard covers shares only).
- Urdu language switch.
- Purification amount on share dividends for halal investors (first find a permitted data source).
- Backtest button in Check a trade: how did this exact share do after similar days.
Not worth it now: faster paid price data (about 20 euros a month) before there are about 50 marked results.
