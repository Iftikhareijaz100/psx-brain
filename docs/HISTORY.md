# PSX Brain: full record of the chat (22 to 27 December 2026)

For Claude Code. Read CLAUDE.md first (rules, files, test, deploy), then this.
Times are Pakistan time. The owner's requests are summarised, not word for word: the early part of the chat had been compressed. Where this file and the code disagree, the code and the server are right.

## 1. The goal
An "AI brain" that works all day on its own, watches gold (main target), halal PSX shares, and silver and crypto, and says in simple words when and at what price to buy or sell. Halal only, plain buying and selling. Medium and high risk. The owner has little trading knowledge. Maybe sell the tool later.

## 2. What the owner asked, in order
**22 Dec**
1. 12:39 An agent that checks the market 24/7: gold, silver, Pakistani companies by news, chart, fundamentals and technicals; best buy and sell price; halal; not so many checks that chances are missed.
2. 12:52 Not what I meant: build a brain that really does these things; add any skill or plugin that helps.
3. 13:01 to 13:19 What is scheduled? Make it stronger and unbreakable. How do I see it and get alerts? Only medium and high risk, calculated prices, gold first, not many schedules.
4. 14:02 A simple, professional, animated, high-contrast screen, notifications on the laptop.

**24 Dec**

5. 15:25 to 17:19 Improve the backend a lot; work 24/7; find the best price. Approved a watcher on Hostinger.
6. 17:23 to 17:44 Start again; does it really run on Hostinger? A real address that works on the phone with the laptop closed. Find hidden opportunities.
7. 18:35 Does using my domain hurt its Google ranking or reputation?
8. 18:56 Alerts only for opportunities and big things; stronger backend; redesign. "The color bonding is perfect", improve contrast.
9. 19:31 Better interface with heavy animation; predict prices and record right or wrong; best entry and ceiling price; add silver, crypto, other markets.
10. 22:33 to 23:03 Interface confusing; mouse-controlled brain is not good. "The current interface is good. Just polish it." Correct, current information; learn from mistakes every day; feel like a personal assistant.
11. 23:35 Much more detail and polish, more in the backend.

**25 Dec**

12. Continue; add new things, not repeats. Tell me what is going on, up or down, target price to enter, do the daily monitoring a person would do.

**26 Dec**

13. 14:19 Polish every part, more new things, say what is missing and which keys are needed.
14. 16:29 Separate trade types (hours, days and weeks, months, a year), each with predictions; after every miss find why and fix it.
15. 18:51 What should be added, how many keys, and are all the time ranges done?
16. 19:57 to 21:10 Move the work to Claude Code; repo created.

**27 Dec**

17. Write down everything from the chat for Claude Code.

## 3. What was built, in order
0. First version (22 Dec, sent as a zip): a Python agent meant for GitHub Actions and Telegram that read PSX's closing file. It is replaced and not in this repository. Do not revive it as it was: it reads psx.com.pk, which is banned.
1. Gold study on long price history (from 1975), holding times for halal shares, first page built around gold with buy and sell prices.
2. Two Claude scheduled runs and a small database (in a Claude artifact).
3. An engine in code that makes the buy and sell decisions, so the AI can stop a buy but never invent one. Source: `engine/engine.py`.
4. A watcher on the owner's Hostinger account, then a private page on gold.solarrequests.com with login, phone install and push alerts.
5. Stronger backend: every-minute checks, second gold price source, gold drivers (US real rate, dollar, rupee), news, activity log, backup, self-check.
6. Tools: holdings with profit, own price alerts, dealer price check, zakat.
7. Daily prices of halal shares from EODHD (owner's free key).
8. Markets and predictions: locked before the result, marked after, ranges corrected from misses.
9. Expected buy price: how often and how soon each lower price came in the past.
10. Learning page, practice account with pretend money, scout for unusual shares, market health, weekly report.
11. Thinking part: market story, news judge, free questions (needs a free language model key).
12. Desk: how long to wait for a lower price, world news, US data days, State Bank figures, fingerprint sign-in, one-minute brief, report card per share, buy planner.
13. Version 11 (26 Dec): Trades page with quick, short, medium and long trades.
14. Version 12 (26 Dec): official jewellers' gold and silver rate, KSE-100 close, interbank dollar from newspaper feeds; news for halal companies; guard for owned shares; Check a trade (gold, shares, silver, Bitcoin, Ethereum); polish.

Page tabs: Home, Markets, Trades, Ask, Results, Mine, Tools.

## 4. Design choices
- Kept: yellow, black and white; the current layout; scrolling and scroll animation; main things visible on load.
- Rejected: mouse-controlled brain, no-scroll screen, gold bar chart, glowing AI core, anything crowded or confusing.

## 5. What the tests on old prices said
These are backtests on past prices. They are not money earned and not a promise.
- **Most important:** in the first version's test, January 2018 to October 2026, its share picks made 10.9% a year and the KSE-100 index made 17.3% (worst fall 36% against 42%). Without its one best share they made 6.5%. Picking shares did not beat simply holding the index. That test was also flattering: it held only companies still in the KSE-100.
- The first version's rule for real money: keep it on paper for at least 6 months. If it is not ahead of the Meezan index fund (MZNPETF), the fund is the better choice.
- Quick trades: tested on 8,200 pieces of gold prices and 13,000 of Bitcoin. After costs nothing paid for gold or shares.
- Coins: up or down was right 53 times in 100. Costs are bigger than that edge.
- Gold: the dealer's cut is about 3%. A buy kept one year won 73 times in 100.
- Short trades: only "buy the panic" (market falls 5% in a week, a share falls 14% or more) held up: 372 trades, 62% won, +3.6% on average.
- Medium and long share trades need 40 of 100 busy shares above their long average.
- Big US news days: gold ranges were right only 46 times in 100; after widening on each miss, about 80.
- Pausing a good rule after a few losses made results worse.
- Gold and shares mix since 2005: about 23% a year after costs, with a fall of 32% on the way. Backtest only; treat with doubt.
- Unusual share signs are weak (44 to 56 times in 100). Heavy buying told nothing.

## 6. Results so far (server, 27 Dec about 10:00)
- 12 predictions marked, all Bitcoin and Ethereum: 4 next-day and 8 four-hour. All 12 prices ended inside their range.
- Only 1 of them said a direction (Bitcoin, leaned up): it was wrong.
- This proves nothing yet. Ranges are meant to hold about 8 times in 10, the market was quiet, and 12 is very few.

## 7. The two scheduled runs (they stay on the owner's Claude account; do not create copies)
**Evening study**, weekdays 17:41.
Loads state from the artifact database and `engine.txt`, checks its sha256 (d851b0b53891000d986f405d0ae9e241203874dac4e437e5855f74fa4a4171b8, same as `engine/engine.py`), reads `gold-watch-data/inputs.json`, collects gold quotes, the halal list and news, may value up to 3 new shares, explains up to 3 missed predictions, runs the engine, saves to the database and sends one package to `gold-watch-data/inbox.txt`.

**Morning check**, daily 08:43. A shorter version for overnight gold and big news.

If you change the engine, the engine stored in the artifact and the sha256 written inside both run prompts must change too, or the runs will refuse it. Ask the owner first.
An older "midday price alert" task is switched off; it opened a banned site, so do not turn it on. Other tasks on the account are not part of this project.

## 8. What is missing or weak
- Share prices arrive once a day, not live.
- Company announcements come only from newspapers, not from the exchange.
- Prediction record is very young; wait for about 50 results before judging.
- Alerts reach one device only.
- Two free keys not added: Gemini (aistudio.google.com/apikey) and State Bank EasyData (easydata.sbp.org.pk). The owner types them on the page under Tools.
- The official 10-gram gold rate had not appeared on the live page at the last check.
- Selling the tool needs legal advice about SECP rules first.

## 9. What is in this repository
- `gold-*.php`, `public/`, `v8/`: the live server and page. `t_*.php`, `v8/t8.py`: tests (server tests passed on 27 Dec; 278 of 279 page checks pass with the made-up prices).
- `engine/`: the decision engine used by the scheduled runs, with its tests. Not run again on 27 Dec.
- `research/`: the scripts behind the findings in part 5, kept for reference. The downloaded price data they used is not included, so they will not run as they are.
- `watch/`, `v2/`, `v3/`, `testdata/`: test data. Share price series in `history.json` and `state.json` are made up.
- Secrets are not here. Keys live only on the server.

## 10. Interface pass, 27 Dec (Claude Code)
The owner said the moving brain on the home page sits on the words and asked for a more professional look, then deeper analysis in the backend.
- The brain now measures the words and buttons and takes the largest free space. Its labels, spin and scroll turn are gone. Tested on 14 screen sizes, 320 to 2560 wide: it touches no word.
- The status line fades between messages. The bar numbers on Trades are readable over the dashed line.
- Trades opens on the length that says Yes. The pretend account now says that it is not a buy signal.
- Found and fixed on the way: the first version of the fade shared a name with the Tools switch and flashed as a grey pill. A test now covers it.
- Weak points seen in the check: 12 finished predictions, all bitcoin and ether, 12 inside the range, 0 of 1 direction right. Price ranges missed by 0.70% on average against 0.63% for simply saying "no change". The backup skips several record files. World news from GDELT has never loaded.

## 11. Chart reader and repairs, 27 Dec (Claude Code)
The owner said yes to: chart patterns tested on old prices, a better safety copy, trade types only from what passes, company analysis last, and "fix all the problems".
- Built `gold-chart.php`: trend, support, resistance, speed (RSI) and 26 classic patterns. It never looks at later prices. Every new pattern is written down and checked 20 trading days later (`chart-log.json`).
- To pass, a pattern needs at least 30 cases on 10 separate dates, a result that is very unlikely to be luck (t of 3.5, because 78 things are tried), the same sign in both halves of the history, and more than the costs.
- Result: 0 of 26 passed on gold (2,705 days), on 53 coins (129,618 days, dead coins included) and on one year of halal shares. The nearest was the triangle broken downward on coins (t 3.1). Gold data between 1989 and 2020 was not reachable, so the gold test has a gap.
- So no trade rule was changed. The four trade types keep the rules that had passed before.
- The safety copy had missed the prediction record and other records. It is complete now and was made again the same day.
- World news: the GDELT index never answers this web host (connection timed out, also with 12 seconds). The Nasdaq feed stopped too. CNBC, Mining.com and FXStreet refuse the reader too (403), and we do not disguise it. World gold news now comes from the open feeds of Investing.com, MarketWatch and the Wall Street Journal (all three answered on 27 Dec, a Sunday; no story about the gold price yet), and from Business Recorder, which prints the Reuters gold stories. The state of each feed is in `world-news.json`.
- The share chart in the pop-up was empty on phones. Fixed.
- The first weekly test on the server agreed: 108 busy halal shares, 248 days, 0 of 26 passed.

## 12. Company check, 27 Dec (Claude Code)
The owner chose "Widen evening study": profit, debt and dividends of each company, without paying for data.
- The evening study got a new step (4D) and one more line in its hand-over program. Its time, engine and other steps did not change. At most 14 more web calls an evening.
- New `gold-co.php`: the server picks up to three companies (owned first, then the followed ones, then the valued ones, then the strongest), asks again when the next quarter should be printed, and leaves a company alone for 20 days when no good figures were found.
- Every number is checked: quarter dates, profit against profit a share (this finds wrong units), group and single figures never mixed, owners' money against profit, two open sources, no banned site, no price advice in the sentence.
- Facts only. They are not tested on old prices, because old results are not free. So they never change a value, a verdict or a signal.
- Found while trying it by hand: profit, profit a share and dividends are easy to find; debt often is not. PACRA and VIS rating reports print it. Many sites copy the exchange's notices and must not be used.
- A rehearsal with the stored instructions and test data went through the whole path. The first real run is on 28 Dec.

## 13. How big the next move will be, 27 Dec (Claude Code)
The owner asked to keep improving what helps to watch and predict the market.
- Question asked first: do the predictions beat a simple guess ("the price stays the same, give or take its usual move of the last year")? Tested on coins 2017-26 and gold 2020-26: older years chose, newer years judged.
- Found: the old ranges treated a Sunday like a Wednesday (right 97 of 100 on Saturdays, 73 on Mondays); one miss changed the next range too much; for a week or a month a slow average is better than a fast one. The middle price never beat "no change".
- Built: `gold-vol.php`. Next-day ranges, against the simple guess on unseen years: Bitcoin 7.9% better (before 3.4%), Ethereum 6.0% (2.8%), gold 3.6% (2.2%). A week or a month: about the same as the guess, and the page says so.
- Calm, normal or wild day, said the day before. On unseen days a big move came on 8, 19 and 37 of 100 for Bitcoin, 10, 21 and 29 for Ethereum, 15, 19 and 37 for gold. It never says up or down, makes no signal and rings no phone.
- Results opens with the live score against the simple guess (a verdict only after 30 results from 10 days) and one list of every method: works, so-so, no proof.
- The news judge is now tested: every headline marked good or bad is compared with the price 5 trading days later.
- Repaired: the market story was sometimes thrown away because it said "200-day" or "of 100"; a finished gold day waited until Monday before it counted.

## 14. Dangerous shares, 27 Dec (Claude Code)
- Question: can anything about halal shares be seen before it happens? Tested on one year of closes and volume of 160 halal shares (80 busy ones first, then 80 it had not seen). A month was counted from the next close, the first price one could really buy at.
- Thrown away: better share ranges (the present ones were the best of 12), "buy after a limit up" (+3% in 3 days, but only in shares nobody could buy; gone when only shares traded for Rs 50 lakh a day count), "sell after a limit down" (half of it came from four shares).
- Kept: danger. A share is dangerous when its own moves are very big (without the move of the whole market, so a panic does not count) or when it hit its daily limit 4 times in 20 days. Of 100 such shares 31 were 20% lower at some point within a month, of the careful ones 8, normal 2, calm 0. The order was the same in both halves of the year and on the unseen shares.
- It showed a weakness of our own page: the trend picks held BPL and FPRM, and FPRM had hit its limit on 15 of the last 20 days. The 8 strongest shares lost 9.1% in the next month on average, all busy shares 2.5%, the strongest without the dangerous ones 1.7%.
- One year of prices is little (about 5 real months for the last test), so the mark may only stop a buy. It checks itself every week from now on.
- Also: Nasdaq and Dawn refuse this server, so four Pakistani and three world news feeds are left; the page build now refuses to write a page whose script cannot run.

## 15. Candles on four time lengths, 27 Dec (Claude Code)
The owner asked for candle and chart patterns on every digital asset, views for different time lengths, and proper categories.
- Tested first: 34 candle patterns and the 26 chart shapes, on candles of 1 hour, 4 hours, a day and a week. Gold through the gold token 2020-26 (39,141 hours), coins 2017-26 (372,311 hours of 5 coins, 131,664 four-hour candles of 7, 129,618 days of 53). The older 60% chose, the newest 40% had to agree.
- **Nothing earned more than the costs.** Not one pattern on one time length.
- The direction can be seen a little, in coins, for hours: 16 results on 1 hour and 4 on 4 hours passed. Almost all work the **other way round** than the books say: after three strong red candles the next hour went up 60 of 100 times (58 in the last 18 months), after "quiet, then up" it went down 56. Only "dip in a rising trend" works as said. For days one passed, for weeks none, for gold none.
- All signs together (a small model, always tested on years it had not seen): coins 1 hour right 53.3 of 100, 52.3 in the last two years; 4 hours 53.4 and 51.7; a day 50.1 lately, so no view; gold 1 hour 52.5 and 51.5, so almost never a view. The effect gets weaker every year.
- Built: `gold-candle.php`. Gold and coins from Kraken (at most 3 requests a minute), silver from our own minute prices (it needs time to fill), halal shares by day and week as soon as their opening prices are here. Every view is sealed before the candle and marked after it, with what it would have earned. The more the live record agrees or disagrees, the more or less the reader believes itself.
- On the page: the Chart tab with candles and four time lengths, in groups (candles, shapes, trend and speed, floor and ceiling); "Every time length at a glance" for all markets; the same time length under each trade type; "Candles explained" with a drawing and the honest result of each; candle questions in Ask; a line in "What works, and what does not".
- It never says buy or sell and never rings the phone. Coins stay "watch only".
- Rising candles are hollow and falling ones filled, because red and green look the same to some eyes.

## 16. Bigger trades, 27 Dec (Claude Code): the tests
The owner said what the project is for: a brain that does the work of an experienced trader, tells every big move, and brings trades with big moves and a high success rate, on the spot market and with margin or futures. The predictions so far (a day, a few hundred dollars of Bitcoin) are too small to trade.
- Test: 52 coins, daily prices 2017 to Nov 2026, coins that died included. Bought at the next day's opening price, 0.4% costs. Until June 2022 chooses, from July 2022 on must agree. 22 ideas with 14 kinds of exits on two groups of coins. `research/swing.py` repeats the two that were kept.
- **Strong month** (Bitcoin or Ether up more than 20% in 30 days, above its 50-day average, Bitcoin above its 100-day average): 101 trades, 68 of 100 won in the old years, 71 in the new ones, +5.5% and +5.0% on average, kept about 15 days. All 21 other choices of the numbers I tried made money in both halves too, but little when the rise is counted over 45 or 60 days.
- **Crash week** (one of the 10 biggest coins of that day fell more than 25% in a week): 141 trades, 69 and 75 of 100 won, +4.6% and +7.4%, kept about 8 days. With the 20 biggest it is weaker.
- Together, a quarter of the money in each trade: 237 trades, about 27 a year, 68 and 73 of 100 won, a usual win 12 to 14%, a usual loss 8 to 15%. Money x15, worst fall 40% on the way. Only holding Bitcoin: x7, worst fall 77%. Bad years: 2018 (4 of 12 won), 2022 (54 of 100).
- Mistake avoided: with nine coins that are big **today** crash weeks looked better (74 of 100). In a first count over all 52 coins the account fell 65%. The list must be the one of that day.
- **Selling short is not reliable**: 9 forms. The ones that looked good until June 2022 lost or made about nothing after it. A few made a little later, on too few trades to believe.
- **Futures add danger, not skill.** A long position paid 1.3% of funding fees a trade on average. The same trades: 1x 14 times the money, worst fall 40%; 2x 77 times, worst fall 78%, 2 trades wiped out; 3x worst fall 87%, 12 wiped out; 5x four fifths of the money lost; 10x all lost.
- Trades of hours to a few days on 4-hour candles: good until 2022, nothing reliable after it (best: 55 of 100 won, +1.5%, 102 trades).
- The crowd numbers of the futures market (funding, open interest, long or short): when the crowd was not long the next 20 days were often better, but not in both coins and both halves. Not enough for a rule. To be written down live.
- Gold token 2020-26: strong months won 72 of 100, any day 60, in years when gold only rose. In 1985-89 it did not help. Not proven, and the dealer's 3% is bigger than the gain.
- On 27 Dec neither plan says buy: Bitcoin is down 18.5% in 30 days.
The plan built on this is in `docs/TRADE_BRAIN_PLAN.md`. The owner chose both on 27 Dec: spot signals, and futures as practice.

## 17. The trade brain for coins, 27 Dec (Claude Code)
The owner answered "Both": real spot buy signals for coins, and a futures practice account at 2x that never gives a signal. Before this, coins were watch only.
- **Trade finder** (`gold-swing.php`): daily candles of the 31 coins that may be bought, 16 that only count in the ranking, and new big coins found once a week. First source Binance's open market data, second Kraken, never mixed. Every day after midnight UTC (5 in the morning in Pakistan) it looks for a strong month and a crash week. A signal lives until 5 in the afternoon.
- **Left out on purpose:** joke coins, coins that live from lending with interest or from betting, and coins nobody has checked. They still count when the 10 biggest are chosen, as in the test. Leaving them out changed nothing (68 and 71 of 100).
- **Bought later than the test:** the test buys at 5 in the morning, a person cannot. Bought 4, 8 or 12 hours later the plans won as often (strong month 74, 77, 80 of 100 in the new years, crash week 78, 74, 70). A rule "do not buy above this price" made it worse, so there is none. The practice buys at 8 in the morning and checks everything once more first.
- **Checker:** may stop a trade, never make one. Stops: very bad news about the coin itself (trading stopped, delisted, bankrupt), two price sources that do not agree. Warns: a big US number within a day, Bitcoin falling hard, a crowd with borrowed money, a hack in the news. News never stops Bitcoin or Ether: in the first evening the headlines about them would have stopped every trade.
- **Alerts:** buy signal, signal taken back, sell signal (target, limit, last day), and big moves of Bitcoin (8% in a day, about 11 a year) and Ether (10%, about 14 a year).
- **Practice:** three accounts from 100: paid in full, futures at 2x with the real funding fee, and only holding Bitcoin.
- **Learner:** every loss gets its reason; once a month both plans are tested again on the kept prices; a plan stops itself when the monthly test or the live trades lose money. First test on the server, with the 28 coins loaded by then: strong month 13 of 16 won, crash week 23 of 33, since the end of 2024. From January it uses all coins.
- **Second opinion:** funding fee, long or short, open interest of Bitcoin and Ether, every 4 hours, written down with each trade, no vote until it has proved itself.
- **Page:** Trades, Short: today's signal, running trades, how far each plan is from a yes, what was left out and why, the practice accounts, what borrowed money did on old prices, finished trades. One tap switches the coin signals off. Also in Ask, Check a trade, Results and Home, and coin news under Crypto.
- The PHP brain was compared with the research script on the same prices: strong month the same trades exactly, crash week 188 of 192.
- Found while testing: the first look on the server was made with 12 coins, so "the 10 biggest" were the wrong ones. Now it waits until every coin has been asked. TON was no longer traded at the source, so its old price is put aside. A coin that hardly moves is money, not a coin. The prices of very cheap coins (Pepe, Bonk) were cut to five digits after the point, Pepe became zero, and the whole look stopped with "Division by zero". Now seven digits that count are kept, a coin with broken prices is left out alone, and Tools shows "Daily look at the coins" as late if a look is missing.
- The three weaker coin plans of `gold-trade.php` open nothing new.
- Read through once more the same evening and made stronger: a short silence of the price source at midnight no longer puts good coins aside or changes the source (30 minutes of silence do, and once a day it tries to go back); the look waits for missing coins until 8 in the morning; "halts a slide" is not bad news, "halts withdrawals" is; with the switch off nothing new is bought and big moves are not told, but a running trade still tells when to sell.

## 18. The front end, second pass, 28 Dec (Claude Code)
The owner: the interface is almost good, but many things need to be improved, polished or redesigned; add new things that make it better to use, more professional and more attractive. The yellow, black and white look stays.
What was wrong, seen on pictures of every page on laptop and phone: pages of 6 to 14 screens with no way to jump on a phone, alerts hidden under Tools, no search for 298 shares, the gold table "How likely is each price?" broken on laptop (two styles with the same name), Home saying "Buy signal" without a button and "Nothing is cheap enough" further down, long lists that repeat one word on every row.
- **The bar** (`#bar`): on a phone always on top with the name, search and the bell; after scrolling it shows the parts of the page to jump to. On a laptop it comes down after the first screen and takes the place of the small dots at the side.
- **Search** (`SH.find`, Ctrl K, the glass in the menu, a field under Tools): shares by name or short name, metals, coins, pages, parts of pages, tools; anything else goes to Ask. It remembers the last four.
- **Alerts** have a bell with the number of new ones, and are sorted by day.
- **Your day** on Home: what was really done today (a tick only where the result is here), what runs now and what comes.
- **Market map** under Shares: the busiest 150 halal shares (70 on a phone) as boxes, size by money traded, colour by the change of a day, a month or a year, sorted by group. A tap opens the share, a tap on a group filters the list. It took the place of "Which groups are rising?".
- **Trade ticket** for a coin signal: a price line with safety limit, price now and target, the time left, the odds beside it. The rules of every plan fold away behind "How this plan works". "See the trade" on Home goes straight to it.
- **Results by day**: every dot is one prediction, full means right.
- Smaller: less empty space, headings one step smaller, lists in two columns on a laptop and five rows on a phone, share rows on a phone with the bar below, only lessons that changed something, sections never two of one colour in a row.
- Found by the tests: with three buttons on Home the brain had no room on a small laptop, and Escape only emptied the search field. Both fixed.

## 19. The opportunity finder, 28 Dec (Claude Code)
The owner: no trade today in any length, the predictions are small, are we too weak to find opportunities? The answer: partly. Too few tested plans, yes. A good trade every day, no. Then "Build opportunity finder".
- **Test** (`research/finder.py`): 24 new ideas for coin trades of 3 days to 3 months, the pass mark written down first, on every coin that ever traded against the dollar on Binance (744 pairs, 576 usable lines, dead ones too). The 52 coins of the first test were mostly coins that lived, which flatters every rule. The same search with shuffled signals passed 0.2 ideas on average, the real one two.
- **Breakout** (new plan): one of the 10 biggest coins closes above its highest price of 20 days with twice its usual trading, while Bitcoin is above its 100-day average. 72 of 100 won until June 2022, 73 after it, at the next opening price. 119 of 120 nearby forms made money in both halves. Bought four hours later, as a person can: 67 and 74 of 100, +2.4% and +2.7%. Wins are small (7 to 10%), a loss is 10 to 17%.
- **Crash week repaired**: it paid only when the whole market fell too (74 and 81 of 100). When a coin crashed alone, it won about half. Now at least half of the 30 biggest coins must have lost more than 20% in that week.
- Together about 54 trades a year instead of 27, 68 and 73 of 100 won, worst fall 44% instead of 52%. The longest wait without a trade was 117 days. All plans were bad in 2018 and 2022.
- The numbers on the page are now those of buying four hours late, not the nicer ones of buying at once.
- **Thrown away:** the strongest coins of the last 1, 2 or 3 months, rests in a rise, turns after a fall, the first healthy days of a market, strong quarters (good before 2022, nothing after it), the funding fee of futures (passed with 9 markets, failed with 284), "the whole market fell" as its own plan (more than half of its trades are crash weeks; the account did not get better), and a model that learned all signs together year by year (not better than the plain rules). Nothing kept 1 to 3 months passed.
- **Gold for 1 to 3 months:** 12 signs, 1985-89 and 2020-26: none paid the dealer's 3%. Below its 200-day average gold did worse in both times (13 and 35 of 100 won after 3 months).
- **Same trades with borrowed money:** 2x fell 84% at its worst, 3x 99%, 5x lost everything.
- PHP and Python picked the same trades: 483 of 489 on all coins, with the same results; the others are coins with a swapped name.
- **Page:** "Closest to a trade" under Trades (every tested plan of every market, what is still missing, never a buy), also as the first line when there is no trade, in the search and in Ask. The longest predictions come first, the 4-hour ones last. The three coin plans side by side.
- On 28 Dec Bitcoin is about 28% below its 100-day average, so Strong month and Breakout wait in any case. In a falling market they lost (50 and 54 of 100 won), so waiting is the plan, not a fault.
- Live since 28 Dec, about 1 PM in Pakistan. The server tested the plans on its own 57 coins since late 2024: Strong month 13 of 16 won, Crash week 15 of 18 (33 trades and 70 of 100 before the repair), Breakout 54 of 73. No signal that day.

## 20. The AI team, the scores, the money flow and "Test my idea", 28 Dec (Claude Code)
The owner asked what others sell and said "Build all four": one brain that does everything gets confused, so a proper team, each good at its own work, day and night. Less time on tests, more on new things.
- **AI team** (`gold-team.php`): six specialists, each sees only the facts of its own subject and thinks at fixed hours in Pakistan: gold 9 and 17, shares 21, coins 6 and 18, money flow 7, news 8, 14 and 20, charts 10 and 22. Four voices argue about one thing at a time: for, against, risk keeper, chief. Daily about gold, Bitcoin and (Monday to Friday evening) the best scored halal share that was not talked about lately; at once about every live coin signal; and on the owner's tap (six a day). At most one question a minute and 70 a day.
- **It can never make a buy signal.** "Yes" is changed to "wait" when no tested plan says yes. When a plan says yes and the chief says avoid, the phone rings once with a warning; the signal stays, because the plan has a record and the team has none.
- **It learns:** every up or down is kept with its price and marked after 7 days (moves under half a percent do not count). Each brain reads its own record and last three misses before it speaks. An answer with a number that is not in the facts is thrown away.
- **Score from 1 to 10**, new every 15 minutes, for gold, the big coins and the halal shares with enough data. Weights are in `U_W`. Dangerous shares at most 3, coins at most 5 while the market falls. Put aside once a week and checked after 30 days (`scorelog.json`). A quick look at one year of share prices: low scores lost 2.0% in the next month, middle ones 1.5%, high ones 0.8%. Weak, so the page says it is no buy signal.
- **Money flow** (`flow.json`): digital dollars (DefiLlama), Bitcoin against what its holders paid (MVRV, Coin Metrics community data), fear and greed (alternative.me). Tested on Bitcoin, until mid 2022 and after it, 30 days later: under 1.0 it was higher 72 and 58 of 100 times, on any day 53 and 56. While digital dollars left, it made about nothing. Guides, not signals. Fear and greed was not tested here and does not count in the scores.
- **Test my idea** (`gold-idea.php`): a sentence or a form (falls, rises, new high, new low, above or below an average; days to keep; profit and loss limit). Bought at the close of the next day, costs off (gold 3%, shares 1%, coins 0.4%), beside the result of any day, both halves shown, under 10 trades is "too rare to judge". Gold since 2020 (the gold token), coins about three years, shares one year.
- **Page:** a new page "AI team" (`v8/team.js`, `v8/team.css`, `app9.html`), a new team part on Home, scores under Shares and on every share, money flow under Crypto, all of it in search and Ask.
- Found on the first live talk: the number guard read a list of prices as one long number, so every answer of the AI that named a buy price was thrown away, also in the market stories since 26 Dec. Fixed in `gold-mind.php`.
- Live since 28 Dec, 2:18 PM in Pakistan. First team marks: 4 January. First score check: about 27 January.

## 21. The redesign, 28 Dec (Claude Code)
The owner: too many glitches, redesign the front end completely, easy to understand, less text, professional motion while scrolling and on the mouse, and show the new brains well. The colours stay yellow, black and white; the brain is not controlled by the mouse (rejected before).
- **What was wrong,** seen in pictures taken while scrolling with motion on: the bar slid over the page and covered the gold price; headings, bars and the gold drawing stopped half finished because they hung on the scroll position; the first screen shrank under the price strip; on laptops lower than about 700 pixels the yellow marker of the menu stood between two buttons; the ring under "It learns" always showed a quarter, whatever the real number; seven small buttons in the phone menu; pages of 6 to 12 screens.
- **New frame** (`v8/next.js`, `v8/next.css`, `app10.html`): the answer first, below it a few tabs. Which part stands under which tab is one list, `NXG`. A part is found by its `data-n` name; a part without a name goes with the one before it. `nxTo(name)` opens the tab of a part, `nxGo(tab)` a tab. The parts themselves are the old ones, so their checks still hold.
- **Home:** answer, brain, prices and the day on one screen, with four tiles (AI team, closest to its buy price, gold in a week, brain score). 8.8 screens became about 3 on a laptop, 12 became about 5 on a phone.
- **AI team:** a drawing of who feeds whom, with a dot running only where something was really said, and a pulse on the voice that is about to speak.
- **Less text:** a long text shows its first sentence, "More" opens the rest and it stays open. The ruling of the scholars on coins is never folded.
- **Motion:** parts rise while you scroll, headings come in word by word, drawings play once to their end. With the mouse: a soft light on the cards, tiles tilt up to 3.5 degrees, buttons lean a few pixels. 60 frames a second in the test. Who asked his device for less motion gets none.
- **Phone:** five buttons; Ask is on top, Results and Mine are under More.
- Under More: "Show every part on one page" switches the tabs off (`c-nxall`). `t8.py` and `t8s.py` run with it, so they see every part; `v8/t8n.py` tests the tabs, the phone menu and the motion.

## 22. More brains, a checker, a coach and a keeper, 28 and 29 Dec (Claude Code)
The owner gave full freedom: more team, more solid things in the backend, and show them well. So the work began with what was really weak on the live server.
- **A robot that invents rules** (`research/lab.py`): 1.37 million rules on 394 coins. 26 looked good until 2022 and until 2024, 5 of them were different ones, 0 passed the exam from 2025 on. So no "AI that makes its own strategies" is built. The first run said 0 for a wrong reason: relaunched coins (LUNA) looked like a gain of 177,000 times, and living coins counted as dead. Both were fixed before the result was used. `finder.py` always split such coins, so the three live plans are not touched.
- **The quick ranges** (`V_HR` in `gold-vol.php`, `research/quick_week.php`): on 28 Dec only 6 of 11 held. Six years of hourly prices showed the same fault every week: Monday 1 AM and 5 AM in Pakistan and working days at 5 PM (the US market opens) held only 56 to 73 of 100 times instead of 80. They are wider there now. With half of the years as the teacher the other half went from 77 to 80.
- **History brain** (`gold-past.php`, `research/past.py`): gold by month since 1971, in dollars. Deepest fall 62%, from 1980 to 1999, back after 26 years. A buy kept a year won 41 of 100 times under the 10-month average and 64 over it. Counted by separate spells instead of months the difference is small, and after four years five ways to buy ended close together, so the gold plan was not changed. The page's "73 of 100" is in rupees since 1990 and is right.
- **Link brain** (`gold-link.php`): which markets move together, once a day. On 105 days when Bitcoin fell over 5%, 96 of 100 other coins fell too. Five coins are like about 1.3 different bets.
- **Keeper** (`gold-keep.php`, `keep.json`): 23 parts, looked at every five minutes, late ones get a fresh start. Reason: the evening study of 28 Dec never arrived and the page still called it fine for four days. Now it is said the same evening, without a ring, and shown on Home.
- **AI team:** Pakistan brain and History brain (eight now), a checker that reads each talk against the facts and must quote the wrong words (one correction, then it is shown), and a coach who writes one lesson a week (Sunday 10 AM). 80 questions a day at most. A live coin signal is now talked about before anything else.
- **Page:** tab "Since 1971" on Gold; on AI team "What moves together" (under Money flow), "If the worst happens again" (under Test my idea) and "Keeper". New file `app11.html` (`v8/past.js`, `v8/past.css`). Found on the way: a late evening study made a white block in "Your day" (two styles with one name).
- **First night:** the coach counted 36 results: next-day ranges 6 of 6, up or down 2 of 8.
- The hosting firewall refuses some edits with a 403. Nothing is half done then: read the file, and send the edits in small groups.

## 23. The trade board, 29 Dec (Claude Code)
The owner said: the points are too small (40 dollars on Bitcoin), there is no trade, the brain is not strong enough. He was right about the points: they were the middle of a 4-hour forecast. He said yes to a daily trade board and to taking the 4-hour price points off the page.
- **`gold-board.php`, `board.json`:** after each new closing price it looks for ideas for days, weeks and months in 31 halal coins, the halal shares and gold. Each idea has a price, a target (coins at least 5%), a stop, a time, medium or high risk, and its reasons for and against (chart, company profit, fair price, danger, news, money flow). It trades them with pretend money and never rings. Ideas that bet on a fall are futures practice.
- **It learns:** every loss gets a reason (market, wrong at once, alone, news, time over). Signs that helped count more for the next choice. 4 losses of 5: the recipe rests ten days. A loss after 20 trades: it stops. After 50 trades with 60 of 100 won and more than only holding, one quiet note says so. A signal still needs a new test and the owner's yes.
- **Tests on old coin prices** (`research/board.php`, `research/board_play.php`): eleven recipes, six thrown out. The five that stayed won 38 to 58 of 100 since July 2022. The whole board played day by day, without knowing its own results, won 49 of 100 since 2018 (+4.7% on average), but **39 of 100 in 2025 and 2026 (−0.6%)**. New coin ideas came on 15 of 100 days. So these are not signals, and the page says "Do not copy these with real money yet". Share recipes have no long test.
- **First evening on the real server:** 273 shares judged, none fitted, because they had fallen for a month. So two more practice recipes for shares: "Good company, fair price" (company value) and "Highest score", which tests if the score of the brain is worth anything.
- **Page:** Trades opens with the tab "Ideas" (tested plans first, then practice), "Idea record" under Lessons, three ideas on Home, search and Ask. `v8/board.js`, `v8/board.css`, inside `app11.html`. The 4-hour predictions still run on the server, because they teach how big a move can be.
- **Mistakes found:** the first version only judged shares with the newest day. The free price plan reads about 19 shares a day, so 18 of 275 were left and there was no share idea. Now each share is judged when its own new price comes (at most three trading days old), and shares with a running idea are read more often. A function had the same name as the candle board and replaced it, found by the page test.
- Tests: `t_board.php` 38, `v8/t8n.py` now 116 checks.

## 24. Big moves, one answer per market, two more brains, 29 Dec (Claude Code)
The owner said: the prediction beside each market confuses him, the page is not easy to understand, predict big moves, add more AI brains.
- **He was right about the prediction.** On 29 Dec 44 of 54 quick ranges had held, but up or down was right only 2 of 11 times. The page showed a forecast cloud, rings and "leans up" as if they were worth something. They are gone from Markets and Trades. The predictions still run on the server and are marked under Results.
- **Big move brain** (`gold-big.php`, `big.json`): how likely a price is to be touched within a week, a month or three months, up and down, and which price levels matter (20 days, a year, 50 and 100-day average). Coins: a new table. Gold, silver and shares: the older `reach.json`.
- **The test for coins** (`research/big.php`, 1.3 million questions, all coins since 2018, dead ones too, learned until June 2022 and checked on the years after): falls said and came 6 and 4, 14 and 12, 25 and 25, 40 and 43, 63 and 67, 82 and 85 of 100; rises 8 and 7, 15 and 13, 23 and 19, 32 and 27, 42 and 38, 58 and 53, 74 and 64. So the odds of a fall are good, the odds of a rise are a little too high. A quiet month makes a big move more likely than its size of today tells. The trend added nothing. **It says how likely, never which way.** Once a week the odds are locked and marked later (`o`, `r` in `big.json`).
- **Markets:** each market opens with one answer (Wait, Buy, Watch only, Keep away) and one sentence with the price. Beside it the tabs Plan ("Prices that matter", a ladder with the odds of each price), Big moves, Chart, Why. The same answer and ladder open each share. New tabs "All coins" (every followed coin) and "Big moves" (shares).
- **Trades:** "What I wait for" beside the answer, the odds of a big move instead of ranges. **Home:** "Plan of today", and a tile with the odds of gold.
- **AI team, ten brains:** the Big move brain and the Trader brain. The Trader brain reads what the others wrote and says one plan for gold, shares and coins. It may only name prices from the facts and it never makes a signal. Its first view on the server spoke only of gold, so both were told more exactly what to name.
- **Page files:** `v8/big.js` with `v8/big.css` make the new `app12.html`, read after `app11.html`. Functions there replace older ones of the same name (`det`).
- **Mistakes found:** two styles with a name that existed already; the answer was put in after the chart was drawn, so the chart shrank; a share that is hardly traded had no odds and no prices (now it has).
- **Live:** the evening study of 29 Dec arrived at 17:45 with 3 ideas and the results of two companies (HUBC, MEBL). MTL was refused, its figures were not in two allowed sources.
- Tests: `t_big.php` 15, `t_team.php` 32, `t8.py` 329, `t8n.py` 126.

## 25. Faults on the page, 29 Dec, evening (Claude Code)
The owner sent two pictures: "Safety limit" stood on top of the next heading, and a bar covered the words in a tile on Home. He asked to find the others too.
- **Why it happened:** the row had the class `x`, and `x` is also the round close button of every pop-up. Now the kind of a row is `data-k`. A class of one or two letters must never be used as a second class.
- **How the others were found:** a script opened every page, tab, share and pop-up in three sizes (his laptop is about 1280 by 593 inside the browser) and looked for text on text, a bar on text, cut words and doubled class names. Then the pictures were looked at one by one.
- **Repaired:** the tile on Home; the decision of the AI team in its tile (the word was cut, now it comes first); "Rs" and its number no longer stand on two lines (`nbR` in `v8/next.js`, the tests read this space as a normal one, see `env8.py`); on low screens the end of the yellow side could not be reached while the black side was scrolled (`anT`); the dark list "Where a big move is likely" had unreadable grey headings; cut names and crowded numbers on the market map; the button under the ruling on coins; "two tested plans" is three; phone: the market buttons fit, the Ethereum button stays inside, the table heading has two lines.

## 26. A brain and a page only for shares, 30 Dec (Claude Code)
The owner opens an account in a share app and wants the share part as strong as gold and coins: watch all shares, detailed alerts, the best shares by length of time, buy and sell signals, hidden chances, and "what I do not know to ask for".
- **PSX brain** (`gold-psx.php`, functions `ps_`): after each round of prices it sorts every busy halal share. `psx.json` is made new, `psx-my.json` (his list, typed prices, evening message, sold shares), `psx-log.json` (record), `psx-news.json` (decisions of the government) and `psx-team.json` are kept in the safety copy.
- **First in line for days, weeks, months and years.** Each share has a price to buy, a limit, reasons for and against, and what is still missing. Only the rules that existed before may say Buy: the panic plan, the strong trend plan in a healthy market (40 of 100), and the fair price of the evening study with its other checks passed. A dangerous share or one the study turned down never says Buy.
- **Hidden chances:** nine good signs and five bad ones. Only quiet near its high (56 of 100), new high (53), heavy selling (44) and new low (47) were tested before. The others are new and say so. Every sign and the top three of each list are locked and checked after 21 and 63 trading days against the usual halal share (tab Record). First results about 30 Jan.
- **Government news to groups:** a headline about power price, unpaid bills, interest rate, gas, cement, cars, exports and so on is linked to the groups it helps or hurts (`PS_POL`). Words like "may", "likely", "demands", or another country, are left out. The same decision in three papers counts once. A good and a bad decision cancel each other.
- **Team:** Group, Price, Results, Event and Safety brain and the Share chief, who writes the plan for the next trading day. Up to five share cards each evening with the best reason for and against. At most 34 questions a day. They explain, they never make a signal.
- **The 19 free prices are used better:** first his own list, then the first in line. Companies far above their fair price rest longer (over 25%: every fourth day). The evening study values his list and the first in line sooner, with no change of its prompt.
- **Alerts:** the market gets healthy again; a share on his list within 2% of its buy price; news about it; one evening message after each trading day (kind `report`, from 18:45, can be switched off). The older share alerts stay.
- **Page Stocks** (`v8/stocks.js`, `v8/stocks.css`, `app13.html`, read after `app12.html`, tab name `stk`): the answer with two gauges, the lists, and the tabs Plan, Hidden chances, Groups, News, My list, First trade (nine points before the first real order), Record. "Check a price from my app": he types the price he sees and gets the answer at once, for this day. "I sold it" asks for the price, so his trades can be compared with the Meezan index fund.
- **What limits it:** on the free plan only about 19 of 275 shares get a new price each day. The yellow side always says how many busy shares have a fresh one. The paid plan of EODHD (about 20 dollars a month) would read the whole exchange every evening, and the code for it is there. He said "Not now" on 29 Dec. The first share picks made 10.9% a year since 2018, the KSE-100 17.3%, so the page names the index fund as the thing to beat.
- Tests: `t_psx.php` 66, `v8/t8p.py` 41 (Stocks page, eight sizes).
- **Seen with the real shares:** in a falling market a group that fell less than the others was marked "Leads". Now it says "Falls less", and "Leads" and "Wakes up" need a rising month. Names that the list cuts at 30 letters no longer end in half a word.

## 27. The free prices used by a fixed plan, 30 Dec (Claude Code). NOT on the server yet: waits for the owner's yes
The owner cannot pay for prices. His plan: 15 fixed shares every trading day, the other 4 requests in turn, all 19 on days without trading, owned shares always.
- **List** `DAILY` in `gold-feed.php`: FFC, EFERT, MEBL, OGDC, PPL, MARI, HUBC, LUCK, FCCL, SYS, ENGROH, PSO, ATRL, SAZEW, MZNPETF. `OWN` stays as it was: the 13 the evening study values and the only ones with known real prices in `history.json`. The two lists are separate now, because other parts use `OWN`.
- **Order** (`f_fix`, `f_turn`): owned, then the 15, then the others by how long they waited. Three corrections to "oldest first", in `F_WAIT`: hardly traded shares wait six times longer, shares near their buy price or on his list or in a running practice trade a third as long, busy ones first in a panic week. Ten weeks played through with nothing owned: a busy share is 6 days old in the middle instead of 18, a hardly traded one 51 instead of 18. All values 1 gives strictly the oldest first.
- **No request is wasted on "is the file out?"**: that look is made with a busy share whose turn it is. What the fixed shares need in the evening is kept back during the day. After seven looks without a new day it takes the day as closed.
- **Trust** (`f_trust`): 7 of the 15 have no known prices and would have been ignored without a word. Now they pass when at least five known shares match, their new year of prices has the same shape as the stored one, and no day jumps too far. A failing price is not stored, gives no signal, and the page names it.
- **Every request asks a whole year.** It costs the same, no missed day is lost, and a dividend leaves no false step.
- **Halal:** AIRLINK and KEL are not in the server's list, names, prices or ranking. News on the index: both left on 30 Nov; Mettis Global on 1 Dec says AIRLINK came back after a new review. Not added here: the evening study brings the list. New: a share that leaves the list is not measured, ranked or named any more, even if its old prices are still stored (`k_halal`).
- **Page:** the day of the price in each row, "Price updated" on each share, and under Share prices the 15 with their dates, how old the others are, and prices that were refused.
- Tests: `t_feed2.php` 11 (new), `t_lib.php` 78, `t_mk.php` 61, `t8p.py` 44.
