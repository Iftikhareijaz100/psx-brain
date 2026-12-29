# PSX Brain: handoff (written 26 Dec 2026, updated 27 Dec)

The full record of the chat (requests, what was built, test findings, results, scheduled runs, gaps) is in `docs/HISTORY.md`. Read it too.

A private 24/7 research page for gold (main target), halal PSX shares, coins (two tested spot plans, futures only as practice) and silver (watch only). PHP 8 on Hostinger, run every minute by a timer. Page at https://gold.solarrequests.com (login, PWA, Web Push).

## The owner
Non-expert, Pakistan. Write short, plain, simple English. Be honest, push back on wrong ideas.
Wants: halal only; simple Buy / Wait / Sell; medium and high risk; alerts only for real opportunities or big events; no extra scheduled tasks; new features, not repeats.
Design: keep yellow/black/white, polish the current interface, scrolling and animation are fine, main things visible on load, not complex.
Rejected: mouse-controlled brain, no-scroll layout, gold bar chart, glowing AI core.

## Rules (keep these)
- Coins (27 Dec, the owner's answer "Both"): the tested plans (three since 28 Dec) may give spot buy signals and ring the phone. Futures and margin stay a practice account at 2x that never gives a signal. The page always says that scholars of Darul Uloom Karachi ruled in June 2026 that buying crypto is not permissible, and the signals can be switched off.
- Never place a trade, sign in, message anyone, promise gains or say how much to invest. Research, not personal advice.
- The page stays private. Never ask for, type, print or commit keys or passwords. Never read `gold-watch-data/feed.json` or `keys.json`. Keys are typed by the owner on the page under Tools.
- SSH is off: do not turn it on without asking. Ask before anything that costs money.
- Do not change the owner's other websites, other hosting timers, or other scheduled tasks ("Morning brief", "Heartbeat").
- Banned data sources: psx.com.pk, dps.psx.com.pk, metalcharts.org, psxlens.com, psxterminal.com, capitalist.pk, any PSX scraper, TradingView widgets, Twelve Data. Share prices come from EODHD end of day (free key, about 19 requests a day).
- This repository is public by the owner's choice (27 Dec). Do not ask about it again. Never commit keys, passwords, account ID numbers, the owner's holdings, or downloaded market data.

## Files
- `gold-watch.php` minute timer entry; `gold-lib.php` core; `gold-feed/shares/markets/news/local` data; `gold-brain/mind/learn/scout/desk` thinking; `gold-trade.php` quick/short/medium/long predictions; `gold-chart.php` the chart reader (26 patterns, support, resistance, trend, its own test and record); `gold-candle.php` the candle reader (34 candle patterns and the 26 shapes on 1 hour, 4 hours, day and week, for gold, silver, five coins and shares; small leans with their own record, never a buy or sell); `gold-co.php` the company check (profit, debt, dividends: checks every number the evening study brings, chooses which companies it reads next, facts only); `gold-vol.php` (how big the next move will be, the simple guess every prediction must beat, and the check of the news judge); `gold-risk.php` (dangerous halal shares: it may stop a buy, never makes one); `gold-swing.php` (the trade brain for coins: strong month, crash week and breakout, signals, checker, running trades, futures practice, coin news, monthly test); `gold-team.php` (the AI team: ten specialists, the last one (Trader brain) makes one plan from the views of the others, four voices that argue, a checker, a weekly coach, the score from 1 to 10, the money flow; it may warn, it can never make a buy signal), `gold-idea.php` ("Test my idea" on old prices); `gold-past.php` (gold since 1971), `gold-link.php` (what moves together), `gold-keep.php` (the keeper: is every part working); `gold-board.php` (the trade board: practice ideas for days, weeks and months with pretend money, it never makes a signal); `gold-big.php` (how likely a big rise or fall is, and the price levels that matter; odds, never a direction, never a signal); `gold-ai.php`, `gold-sbp.php` optional keys.
- `public/index.php` the whole web app server side, `sw.js`, icons, font.
- `v8/` page source. `python3 v8/build.py` writes `v8/app.html` to `app7.html` (each under 64 KB) and `app8.html` (`candle.js`, `swing.js` and `ui.js`: the bar, search, alerts, the day, the market map, results by day), `app9.html` (`team.js` with `team.css`: the AI team page) and `app10.html` (`next.js` with `next.css`: the frame of every page, tabs, Home, motion) and `app11.html` (`past.js` with `past.css`: gold since 1971, links, crash test, keeper; and `board.js` with `board.css`: the trade board) and `app12.html` (`big.js` with `big.css`: the answer of each market, prices that matter, big moves); the server reads 1 2 3 4 5 8 9 11 12 10 6 7.
- `t_*.php` server tests, `v8/t8.py` page test (329 checks), `v8/t8s.py N/3` every page on 14 screen sizes (42 checks in all), `v8/t8n.py` the tabs, the phone menu and the motion. `v2 v3 watch testdata` are test data only.

- `engine/` decision engine used by the scheduled runs. `research/` scripts behind the findings (their data is not included). `research/patterns.php FOLDER` makes `v3/chart-long.json`, the long test of the chart patterns (only counts and averages; on the server it is `gold-watch-data/chart-long.json`). `research/ranges.py` and `research/ranges_check.php` are the tests behind `gold-vol.php`, `research/risk.py` the one behind `gold-risk.php`, `research/candles.php` and `research/candles.py` the ones behind `gold-candle.php` (they make `v3/candle-long.json`, on the server `gold-watch-data/candle-long.json`). `research/finder.py` is the test of the bigger trades behind `gold-swing.php` on all coins (`get FOLDER` loads the prices), `research/swing.py` the first one on 52 coins.

## Test
    bash setup.sh      # once per cloud session
    for t in t_desk t_lib t_mind t_mk t_scout t_learn t_brain t_feed2 t_trade t_local t_chart t_co t_vol t_risk t_candle t_swing t_team t_more t_board t_big; do php $t.php | tail -1; done
    python3 v8/build.py
    cd v8 && (python3 t8.py & for i in 1 2 3; do python3 t8s.py $i/3 & done; python3 t8n.py & wait)    # side by side, about 4 minutes; `t8.py tr` is the short run
All server tests passed on 27 Dec. The share prices in `history.json` and the daily highs and lows in `state.json` are made up (the exchange restricts republishing its data). With them all page checks pass but one; `year range and risk` needs real prices. In a cloud session `t_mind` (25 of 26) and `t_scout` (53 of 54) each miss one check that needs research data not in this repo.

## Deploy (Hostinger connector, tool hosting_files_write, create_only=false)
The server is the live truth. Before editing, compare the server file with the repo copy.
- domain punsmixx.com: `../../gold-*.php`, `../../gold-watch-data/app.html` ... `app12.html`, and `../../gold-watch-data/site/index.php`
- domain solarrequests.com: `domains/solarrequests.com/public_html/gold/index.php` (index.php goes to BOTH places)
- Small page changes: `hosting_files_edit` on `gold-watch-data/appN.html` (domain gold.solarrequests.com), one exact replacement at a time. `v8/build.py` keeps the old cut points between the seven files, so a small change touches only a few lines. Then read all eight back and compare them with the repo.
- Upload new included files before the files that load them. A file the tool refuses as a credential: check it holds no real key, then use hosting_files_edit.
- After upload: hosting_cron-jobs_output (find this timer with the connector's cron job list: it is the one that runs gold-watch.php) says "ok", or "old price" when gold is closed; `gold-watch-data/log.json` has no "fault".

## Running outside this code
Two Claude scheduled tasks feed the server (change their prompts only with the owner's yes, and compare the stored text afterwards): evening weekdays 17:41 PKT ("PSX Brain evening study"), morning daily 08:43 PKT ("PSX Brain morning risk check"). The artifact named in those tasks' prompts is only their database: never publish or edit it.

## Where it stands
Live: version 12 (official gold/silver/KSE/dollar rates, Check a trade, share guard, news for halal companies, four trade types). Record on 27 Dec: 12 of 12 price ranges right, the one direction call wrong; far too few to judge.
Open: State Bank key (easydata.sbp.org.pk) not added (the AI key is in: stories arrive); alerts reach one device; share prices once a day; legal (SECP) advice before selling the tool.

Interface pass on 27 Dec (live): the home brain stays in the free space beside, over or under the words on every screen size (`brainFit` in `v8/views.js`), no floating labels, no spin; the status line fades instead of typing; Trades opens on the length that says Yes; the pretend account explains it is not a buy signal.
Second interface pass, 28 Dec (live): a bar with the parts of the page, search (Ctrl K), a bell with new alerts, "Your day" on Home, the market map under Shares, the trade ticket, results by day, plan rules folded away. Details: `docs/HISTORY.md`, section 18. 
Redesign, 28 Dec (live): the answer first, then tabs. A new part of a page needs a `data-n` name and a place in the list `NXG` in `v8/next.js`. Motion must play to its end by itself, never hang on the scroll position. Details: `docs/HISTORY.md`, section 21.
Chart reader, 27 Dec (live): Chart tab on Gold, Silver and Crypto, "What the chart shows" on every share, "New shapes on the charts" under Shares, chart questions in Ask, and the sheet "How good are chart patterns?". Also fixed: the empty share chart on phones; the safety copy, which had missed the prediction record (it now holds every record, keeps the first copy of each month for a year, and puts a lost or broken record back by itself); the dead world news source. `gold-watch-data/shl/` (starts with the first price day after 27 Dec) keeps share prices for up to ten years, because the free plan only gives one.
Company check, 27 Dec (live, the owner said yes to widening the evening study): the server writes up to 3 companies into `inputs.json` under `facts`; the evening study reads their printed results (step 4D of its prompt) and hands over `facts`; `gold-co.php` checks and keeps them in `gold-watch-data/co.json` (every quarter, so they can be tested later). Shown on each share ("The company"), under Shares ("Newest company results"), in Check a trade as a neutral line, and in Ask. The answer to each entry is in `intake.json` under `facts` (`ok`, `no` with the reason). First real run: 29 Dec, HUBC and MEBL accepted, MTL refused (figures not in two allowed sources).
Size of the move, 27 Dec (live): Bitcoin, Ethereum and gold ranges use a better size of the day (`v_fit`), learning steps are three times smaller, gold and the two coins say the day before if a day will be calm, normal or wild (`wild.json`), every prediction keeps the simple guess (`sg`) and Results opens with "Do my predictions beat a simple guess?" (`skill.json`) and "What works, and what does not". Every headline the AI judged good or bad is checked after 5 trading days (`newslog.json`).
Dangerous shares, 27 Dec (live): `risk.json` gives every halal share a mark (calm, normal, careful, danger) after each round of prices. A dangerous share gets no buy signal, no trend pick, no idea alert and is not valued by the evening study; the panic plan is untouched. Shown on each share ("How risky is this share?"), under Shares ("Keep away from these for now"), in Check a trade, in the list, in Ask and in the AI's facts. One alert if a share the owner owns becomes dangerous. `risklog.json` keeps the marks of every week and checks them after 21 trading days: first result about 27 Jan.
Candles, 27 Dec (live): `candle.json` (what every time length shows now), `candle-log.json` (every view and pattern marked with the next candle, in the safety copy), `candle-test.json` (weekly test of the shares), `cd/` (the candles themselves, can be fetched again). Shares need their opening prices: one full year is asked once for each share, inside the usual 19 requests a day, so they fill up step by step from 28 Dec. Silver builds its own hours, so its longer lengths take weeks to fill.
Trade brain for coins, 27 Dec (live): `swing.json` (signals, running and finished trades, practice accounts), `swing-set.json` (the switch), `swing-news.json`, `sw/` (daily candles, can be fetched again), `swing-mark.json` (tells the open page to read again). Looks once a day after 0:00 UTC, signals until 12:00 UTC, practice buys at 3:00 UTC. A plan stops itself when it loses. Weeks without a signal are normal. Opportunity finder, 28 Dec (live): a third coin plan (Breakout), the crash plan needs a falling market, "Closest to a trade" under Trades (`nearL` in `v8/ui.js`), the longest predictions first. Details: `docs/HISTORY.md`, section 19. About 54 trades a year on old prices, but the two rising-market plans wait while Bitcoin is under its 100-day average.
AI team, 28 Dec (live): `team.json` (views, talks, calls and marks), `scores.json`, `scorelog.json`, `flow.json`. First marks 4 Jan, first score check about 27 Jan. Look then if the chief or any brain beats a coin toss before giving it more weight. Details: `docs/HISTORY.md`, section 20.
More brains, 29 Dec (live): `past.json`, `links.json`, `keep.json`, and in `team.json` `coach` and `chk`. The evening study of 28 Dec never arrived, the one of 29 Dec did (17:45, results of HUBC and MEBL). Details: `docs/HISTORY.md`, section 22.
Big moves, 29 Dec (live): `big.json` (levels, odds, `o` locked odds, `r` the record by tens). First weekly marks from 5 Jan, monthly ones about 29 Jan: look then if the odds came true. The forecast cloud, the rings and up or down are off Markets and Trades on purpose: direction was right 2 of 11 times. Do not bring them back. Details: `docs/HISTORY.md`, section 24.
Styles: before you give an element a second class, check that this name has no rule of its own (`x`, `s`, `st`, `pr` ... do). The owner's laptop shows about 1280 by 593: look at new parts in that size. Details: `docs/HISTORY.md`, section 25.
Trade board, 29 Dec (live): `board.json`. Played on old coin prices it won only 39 of 100 in 2025 and 2026, so it stays practice. The 4-hour predictions are off the page and still run on the server. Look at its record after about 50 finished trades. Details: `docs/HISTORY.md`, section 23.
After 50 finished trades: at least 60 of 100 won and more than only holding, or it is changed. Tests: `docs/HISTORY.md`, sections 16 and 17; plan: `docs/TRADE_BRAIN_PLAN.md`.
Next: look at the first evenings of the company check; when there are enough quarters, test if growth, debt or dividends say anything about the price before any rule uses them.

## Test findings to respect
Quick gold trades do not pay (about 3% dealer cut). Bitcoin 4-hour direction 53%. Only tested short plan: buy a PSX panic (372 trades, 62% won, +3.6%). Medium plans need 40 of 100 healthy shares. Chart patterns (27 Dec): 26 tested on gold 1985-89 and 2020-26, on 53 coins 2017-26 and on one year of halal shares, 0 passed. So a pattern is shown with "No proven edge" and may never say Buy or Sell. The server tests the shares again every week by itself; if one passes, look at it before using it in a trade rule. Gold kept 1 year won 73 of 100. Size of the move (27 Dec): the size can be predicted, up or down cannot. Ranges for the next day beat the simple guess by 4 to 8% on unseen years; for a week or a month they are about the same as the guess. Big steps of learning made the ranges worse. Highs and lows help for coins, not for gold. The middle price is no better than "no change" at any length, so never sell it as a target. Share ranges were tested too: the present ones were the best of 12 versions, so they stay. Dangerous shares (27 Dec, 160 halal shares, one year): 31 of 100 were 20% lower at some point within a month, calm ones 0; the 8 strongest shares lost 9.1% in the next month, 1.7% without the dangerous ones. Buying after a limit up looked good but only in shares nobody could buy; selling after a limit down was weak. The safety limits of the share guard fit: in 3 weeks 15% was reached by 1 to 4 of 100 calm and normal shares (8% by 15 to 24), in 3 months 20% by 11 to 14.

Candles (27 Dec, 34 candle patterns and 26 shapes, 1 hour to a week, gold 2020-26 and coins 2017-26): nothing earned its costs. For coins the next hours can be guessed a little (52 to 56 of 100 in the last two years), mostly the other way round than the books say, and less every year. For gold nothing is proven. So a lean is shown with its record, never as a trade.

Bigger trades (27 and 28 Dec, all coins 2017-26, dead ones too): strong month, crash week (only when the whole market fell) and breakout won 68 of 100 in the old years and 73 in the new ones. 22 other ideas for 3 days to 3 months failed, also for gold. Selling short was not reliable since July 2022. Futures of 3x and more lost nearly everything at some point.

Big moves of coins (29 Dec, 1.3 million questions): the size can be told with honest odds (said 25, was 25; said 63, was 67 for falls; rises are said a little too high), the direction cannot. Trend adds nothing, a quiet month makes a big move more likely.

Rules made by a robot (28 Dec): 1.37 million tried on coins, 0 passed the last exam. Do not build a strategy maker. Gold since 1971 in dollars: a year after a weak time won 41 of 100, on any month 55; the way of buying hardly mattered after four years.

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
- A fuller guard for owned gold (today gold only gets "sell half at +20%" and "sell the rest" alerts, `gold-watch.php`).
- Urdu language switch.
- Purification amount on share dividends for halal investors (first find a permitted data source).
- Backtest button in Check a trade: how did this exact share do after similar days.
Not worth it now: faster paid price data (about 20 euros a month) before there are about 50 marked results.
