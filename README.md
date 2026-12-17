# Live Football World Cup Score Board

A small, framework-free PHP library that keeps a live score board of football
games in memory, plus a console simulation that shows it working.
The task text is in [`docs/description.md`](docs/description.md) and the approved
design in [`docs/superpowers/specs/`](docs/superpowers/specs/2026-12-16-live-scoreboard-design.md).

The board supports four operations from the task: **start a game** (0 – 0),
**update score**, **finish game** and **summary by total score**. It also has a
fifth read, **live games in start order**.

## Requirements and running

Either **PHP ≥ 8.4 + Composer**:

```bash
composer install
composer check                                   # code style + PHPStan (level max) + PHPUnit
php bin/scoreboard 4 12                          # simulation: 4 games, 12 goals in total
php bin/scoreboard 4 12 --seed=7 --delay=0       # reproducible and fast
```

or **Docker** only:

```bash
docker build -t live-scoreboard .
docker run --rm live-scoreboard                                  # runs `composer check`
docker run --rm -it live-scoreboard php bin/scoreboard 4 12      # simulation
```

Individual checks: `composer test`, `composer stan`, `composer cs`, `composer cs:fix`.

### Simulation

```
bin/scoreboard <games 1-9> <updates 1-29> [--seed=<int>] [--delay=<ms 0-10000>]
```

The simulation draws `2 × games` teams from the catalog, pairs them and starts
the games. It then scores `updates` goals in total. Each goal goes to a random
game and a random side, uses the public `updateScore` API, and is logged
(`[ 7/12] MEX 1 - 0 CAN`). After each goal the simulation waits `--delay` ms
(0–10000, default 1000). At the end it prints the live games in start order and then
the summary. The seed is always printed: if you pass the same `--seed`, you
get the same run. Invalid input prints the usage to STDERR and exits with
code `2`.

## Library usage

```php
use LiveScoreboard\Infrastructure\InMemoryGameRepository;
use LiveScoreboard\Infrastructure\WorldCupTeams;
use LiveScoreboard\Scoreboard;

$board = new Scoreboard(WorldCupTeams::catalog(), new InMemoryGameRepository());

$board->startGame('MEX', 'CAN');
$board->updateScore('MEX', 'CAN', 0, 5);
$board->summary();      // list<GameView>, e.g. homeName "Mexico", homeScore 0, ...
$board->finishGame('MEX', 'CAN');
```

Every rejected operation throws an exception that implements
`LiveScoreboard\Domain\Exception\ScoreboardException`. A rejected operation
**leaves the board unchanged**.

## Domain rules (including decisions on ambiguities)

1. A game starts at 0 – 0 with a home and an away team.
2. Teams come from a **team catalog**. Games reference teams by a **3-letter
   code** (FIFA style, e.g. `MEX`). Display names exist only in the catalog. The
   board accepts codes in any letter case and with surrounding spaces
   (`" mex "` → `MEX`). Malformed codes throw `InvalidTeamCode`, and unknown
   codes throw `UnknownTeam`.
3. Home and away must be different teams (`SameTeam`).
4. A team can play in at most one live game at a time, on either side
   (`TeamAlreadyPlaying`).
5. A game is addressed by the **ordered pair (home, away)**. If the live game is
   `MEX – CAN`, then `updateScore('CAN', 'MEX', …)` throws `GameNotFound`. The
   board never swaps sides silently. This protects against updating the wrong
   game in a system that has no authentication.
6. `updateScore` sets the **absolute** score, not a delta. Each side must be
   between 0 and 300 (`InvalidScore`). Lowering a score is allowed (VAR correction). Setting the
   same score again is allowed.
7. `finishGame` removes the game from the board, so it no longer appears in
   `liveGames()` or `summary()`. This follows the task text literally:
   *"It will remove a match from the scoreboard"*, and the example summary is
   *"the current data in the system"*.
8. Updating or finishing a game that is not live throws `GameNotFound`. After a
   game is finished, the same pairing may start again. It then counts as a new
   game.
9. **Summary order:** total score descending. On a tie, the game started more
   recently comes first. "More recently" is decided by a monotonic **sequence
   number** assigned at start, never by timestamps. Timestamps can collide
   within a millisecond and make tests flaky.

## Design

```
            ┌────────────── Cli (demo) ──────────────┐
            │ SimulateCommand → Simulation           │
            │ SimulationArguments, GameFormatter,    │
            │ Sleeper                                │
            └───────────────────┬────────────────────┘
                                │ public API only
                     ┌──────────▼──────────┐
                     │     Scoreboard      │  rules across games,
                     │  (facade) → GameView│  read DTOs out
                     └──┬────────┬───────┬─┘
        ┌───────────────┘        │       └──────────────┐
┌───────▼───────┐       ┌────────▼───────┐      ┌───────▼──────┐
│  TeamCatalog  │       │ GameRepository │      │  GameOrder   │
│  (interface)  │       │  (interface)   │      │ (interface)  │
└───────┬───────┘       └────────┬───────┘      └───────┬──────┘
  InMemoryTeamCatalog    InMemoryGameRepository   ByTotalScore-
  + WorldCupTeams        stores copies of Game    ThenMostRecent
                         ── Score, TeamCode
```

The components and their responsibilities:

- **`Domain\TeamCode`, `Team`, `Score`**: immutable value objects. Each one
  validates itself, so invalid values cannot exist.
  - `TeamCode` is the team's identity. `Team` is a catalog entry (code plus
    name).
  - Games store only codes. Renaming a country is therefore a one-line change
    in the catalog.
  - Format checks (is the code well-formed?) need no dependencies. Existence
    checks (is the code in the catalog?) need the catalog.
- **`Domain\Game`**: the entity. It holds the pair, the score and the start
  sequence. It owns the rules that concern a single game.
- **`Domain\GameOrder`**: the summary ordering policy. Its implementation
  `ByTotalScoreThenMostRecent` holds the task's rule and is tested on its own.
  `Scoreboard` uses it by default, and another policy can be injected.
- **`Domain\TeamCatalog` / `GameRepository`**: interfaces for the team
  dictionary and the storage. This repository ships in-memory implementations
  of both, as the task requires.
  - `InMemoryGameRepository` stores and returns **copies**, like a database
    would. A change to a `Game` becomes visible only after `save()`, so a
    missing `save()` call fails the tests instead of hiding until a real
    database is plugged in.
  - Adding a pair that is already stored raises `GameAlreadyLive`. This is the
    storage-level guard behind the facade's own checks.
- **`Scoreboard`**: the public facade.
  - It owns the rules that involve several games: one live game per team, and
    addressing a game by its pair.
  - It returns readonly `GameView` DTOs, so callers can never change stored
    state.
  - `updateScore` builds and validates the new `Score` before it changes the
    game. That is why a rejected update leaves no trace.
- **`Cli`**: depends on the facade and the catalog, never the other way round.
  - Randomness (`Random\Randomizer` with a seedable `Mt19937`) and waiting
    (`Sleeper`) are injected, so tests are deterministic and never sleep.
  - The text format (`Uruguay 6 - Italy 6`) lives here, not in the domain.

### Approaches considered

| Approach | Verdict |
|---|---|
| **A.** One `Scoreboard` class holding an array | Least code, but storage, invariants and ordering get mixed, and changing the storage means rewriting the class. Rejected, because the boundaries between components are what is being evaluated. |
| **B.** Small domain + repository and catalog behind interfaces | **Chosen.** Each rule has exactly one owner, and the code reads in minutes. |
| **C.** CQRS: command/query handlers, domain events | Ready for buses and feeds, but heavy ceremony for four operations. Kept as an evolution path (see below). |

Other decisions:

- **Teams as a dictionary instead of free-text names.** This prevents typo
  duplicates such as *Algeria / Algieria*. The cost: a renamed team shows its
  new name in every game, including old ones. An archive would need a name
  snapshot (see below).
- **Games addressed by the (home, away) pair instead of a returned id.** The
  pair is the natural key while each team plays one game at a time. It is also
  safer for a caller without authentication: a wrong pair fails loudly
  instead of updating some other game.
- **No framework, no database, no API**, as the task's guidelines say. Composer
  is used only for autoloading and dev tools.

## Assumptions

- **Score limit of 300 per side:** this is deliberately far above any real
  football score (even basketball would fit). It catches typos such as `100`
  typed instead of `10`, and it keeps totals far from integer overflow. Without
  the limit, one absurd score could break `summary()` for the whole board.
- **Load:** each game receives a few to a dozen-plus score updates over 15–120
  minutes. Sorting on every `summary()` call is therefore simpler and fast
  enough, and a sorted index is not needed.
- **"Safety" means consistency of state:** invariants are enforced in one
  place, values are immutable, and rejected operations do not change state.
  There is no concurrency inside one PHP process, so the in-memory store needs
  no locking.
- **The catalog** is a hard-coded, World Cup style list of 48 national teams
  (FIFA codes) that includes every team from the task example. It is not the
  official field of a particular tournament.
- **Ambiguity resolved in favour of the task text:** "finish" removes the game
  everywhere. An archive of finished games is an evolution path, not part of
  this version.

## How it could evolve

- **Archive / day summary:** `finishGame` would move the game to a
  `FinishedGameRepository` and keep a snapshot of the team names from that day.
  A new read, for example `daySummary()`, would sit next to `summary()`, and
  the live board itself would not change.
- **Persistent storage:** add a new `GameRepository` implementation (SQL,
  Redis). `Scoreboard` already calls `save()` after an update, so it would need
  no change. Concurrent writers would then need two things:
  - optimistic locking (a version column) or row locks for score updates;
  - unique constraints on the live pair and on each team's live game (or one
    transaction around the check and the insert) for "one live game per team".
    The check in `Scoreboard` is check-then-act. Under concurrency, the
    database is what enforces the rule, and a violation maps to
    `GameAlreadyLive` / `TeamAlreadyPlaying`.
- **Data feed integration / more operations:** move to approach C, with
  commands and handlers per operation and domain events (`GameStarted`,
  `ScoreUpdated`, `GameFinished`) that other consumers can subscribe to.
- **Catalog:** load teams from a file or database, add aliases for incoming
  feeds, and keep a history of names.
- **Scale:** if load grows far beyond the stated assumption, keep a sorted
  index updated on writes instead of sorting on read.
- **Framework integration** (e.g. a Symfony bundle): a thin adapter that wires
  `Scoreboard` into the container. The domain stays framework-free.
