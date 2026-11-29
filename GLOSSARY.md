# Pointkeeper

A gamified household chore system: kids complete chores, earn points, and cash those points out for dollars. It replaces Chore Ops, a separate Home Assistant integration; "Chore Ops" always means that old system, never this one.

## Chores

**Chore**:
The standing definition of a recurring job: what it is, when it happens, who it belongs to, and what it pays. In kid- and parent-facing language, "chore" is used loosely for both this and a Task.
_Avoid_: Job, duty

**Task**:
One kid's instance of a Chore, belonging to the day it appears and open until its Due Window ends. Tasks are what get completed or missed; a Chore itself is never done or overdue. Mostly an internal distinction — the interface says "chore".
_Avoid_: Assignment, occurrence, instance

**Rotation**:
An ordered list of kids who take turns owning a shared Chore, with who's up calculated from an anchor date rather than stored.
_Avoid_: Schedule, round-robin

**Assignment Mode**:
How a Chore's Tasks are handed out: **Each** (every listed kid gets their own Task, same Points) or **Rotation** (one kid at a time).
_Avoid_: Ownership, sharing

**Day Off**:
A date range, for one kid or the whole household, on which no Tasks are created for them. Adding one that covers today takes away today's open Tasks (a Task already on the Ledger is kept as Cancelled, never shown or judged). A Rotation passes over a kid on a Day Off to the next kid in line. Days the system itself was down count as a household Day Off, and Tasks left open across that downtime close without a Missed Penalty.
_Avoid_: Vacation, skip day, holiday

**Rollover**:
The moment a household day ends (a single household-wide time, typically early morning); every Task whose Due Window has ended is closed as Missed.
_Avoid_: Reset, midnight

**Due Window**:
How long a Task stays open: either the same day it appears, or until the Chore's next occurrence.
_Avoid_: Deadline, grace period

## Task outcomes

**Completed**:
A Task the kid has marked done. Under the honor system no approval is needed; a parent can reverse it.
_Avoid_: Approved, claimed

**Missed**:
A Task that was still open at Rollover. It leaves the day's list but stays in history and may carry a Missed Penalty.
_Avoid_: Overdue, expired

**Missed Penalty**:
Points deducted when a Task is Missed, set per Chore (zero by default).
_Avoid_: Fine, demerit

**Correction**:
A parent changing a Task's outcome after the fact (Completed ↔ Missed, or un-completing). Recorded as new Ledger Entries, never by rewriting history.
_Avoid_: Edit, override

## Rewards

**Points**:
The single currency kids earn from Tasks and bonuses, and lose to penalties. A kid's balance may go negative.
_Avoid_: Stars, credits

**Ledger**:
The append-only record of every Points change for a kid; a kid's balance is the sum of their Ledger Entries.
_Avoid_: History, transactions

**Ledger Entry**:
One signed Points change on the Ledger, with a reason (Task earned, Bonus, Missed Penalty, Correction, Cash-out, manual adjustment).
_Avoid_: Transaction, record

**Bonus**:
Points awarded beyond a Task's own value — either manually by a parent or automatically (e.g. Perfect Day).
_Avoid_: Extra credit

**Perfect Day**:
A day on which every one of a kid's Tasks was Completed, earning the household's fixed Perfect Day Bonus. A day with no Tasks, or a Day Off, is not a Perfect Day.
_Avoid_: Clean sweep

**Bounty**:
A one-off extra job, not tied to any kid, that the first kid to complete it gets the Points for. It may expire untaken, with no penalty.
_Avoid_: Side quest, extra chore

## Surfaces

**Board**:
The shared kid-facing display (the fridge iPad's HA dashboard) showing each kid's Tasks for today, their balance, open Bounties, and this week's Rotations. No leaderboard.
_Avoid_: Kiosk, dashboard, fridge screen

**Parent Admin**:
Where parents set up Chores and Rotations, post Bounties, record Days Off, apply Corrections, and record Cash-outs.
_Avoid_: Backend, settings

**Cash-out**:
A parent handing a kid real money and recording it as a negative Ledger Entry at the household's fixed conversion rate. The system tracks Points only, never cash.
_Avoid_: Redemption, payout, withdrawal

**Conversion Rate**:
The household's fixed exchange rate between Points and dollars, used only at Cash-out.
_Avoid_: Exchange rate, value
