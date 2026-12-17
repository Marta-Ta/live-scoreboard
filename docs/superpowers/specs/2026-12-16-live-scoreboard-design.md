# Live Football World Cup Score Board — Design

Date: 2026-12-16
Status: approved 2026-12-16

## 1. Intent

A recruitment exercise (see `docs/description.md`) that will be defended in a
follow-up interview. The goal is a deliberate compromise between **simplicity**
and **architectural quality / state correctness**: a small PHP library with
clear component boundaries and explicit assumptions, plus a console demo that
shows it working. Reviewers will read the code, the README and the git history.

"Safety" in this project means **correctness and consistency of state**:
invariants owned by exactly one component, immutable value objects, domain
exceptions, read results that cannot be used to mutate the board.

## 2. Goals, non-goals, anti-goals

**Goals**
- The four operations from the task: start game, finish game, update score,
  summary ordered by total score (ties: most recently started first).
- An extra read: live games in start order.
- Explicit, tested rules for every ambiguity listed in §4.
- A CLI simulation that demonstrates the board end to end.
- README that documents assumptions, decisions, alternatives and evolution
  paths (it doubles as interview notes).
- Readable English commit history built in small TDD steps.

**Non-goals**
- No framework (Symfony etc.), no HTTP API, no database (SQLite etc.), no UI.
- No concurrency handling, no authentication.
- No archive of finished games (documented as an evolution path only).
- No team aliases, fuzzy matching or name history.

**Anti-goals** (failure even if it "works")
- Over-engineering: command bus, CQRS, events, DI container — reviewers asked
  for judgement, not volume.
- Behaviour that contradicts the task text (e.g. finished games still visible
  in the summary).
- Non-deterministic tests (time-based ordering, real sleeps, unseeded random).

## 3. Constraints

- PHP **8.4** (`require.php: ^8.4`; matches the local machine). 8.4 features
  may be used where they make code clearer, but simplicity wins.
- **Docker**: a `Dockerfile` based on the official `php:8.4-cli` image with
  Composer, so reviewers can run tests, static analysis and the demo without a
  local PHP. README gives the exact `docker build` / `docker run` commands
  (a Makefile or compose file wrapping them is the builder's call).
- Composer with PSR-4 autoload.
- Dev tools: PHPUnit, PHPStan (level max), PHP-CS-Fixer (PER-CS ruleset).
- In-memory storage only.
- Expected load: each game gets a few to a dozen-plus score updates over
  15–120 minutes. Performance is not a concern; sorting on every read is fine.

## 4. Domain rules (agreed)

1. A game starts at 0–0 with a home and an away team.
2. Teams come from a **team catalog** (dictionary). Games reference teams by
   **code** (3 uppercase letters, FIFA-style, e.g. `MEX`). Display names live
   only in the catalog, so renaming a country is a one-place change. Unknown
   code → exception. Codes are case-insensitive on input, normalized to
   uppercase.
   - Accepted consequence: a renamed team shows its new name in every game.
3. Home and away must be different teams.
4. A team can be in at most one live game at a time.
5. A game is identified by the **ordered pair (home code, away code)**
   (option B). `updateScore(CAN, MEX, …)` when the live game is `MEX–CAN`
   fails with "game not found"; sides are never swapped silently. This guards
   against updating the wrong game in a system without authentication.
6. Update score receives the **absolute** pair (home score, away score), not a
   delta. Scores must be ≥ 0. Lowering a score is allowed (VAR correction).
   Setting the same score again is allowed (no-op).
7. Finishing a game removes it from the board — from both `liveGames()` and
   `summary()` (literal reading of the task: "It will remove a match from the
   scoreboard"; the example summary describes "current data in the system").
8. Updating or finishing a game that is not live → exception.
   - Builder's call: after a game is finished, the same pairing may be started
     again; it gets a new sequence number (follows from rules 4, 5, 7).
9. Summary order: total score descending; ties → the game started later comes
   first. "Started later" is determined by a **monotonic sequence number**
   assigned at start, never by timestamps.

## 5. Approaches considered

- **A) One `Scoreboard` class with an array.** Least code, but no boundaries:
  storage, invariants and ordering mixed; swapping storage means rewriting it.
  Rejected — the task explicitly evaluates boundaries.
- **B) Small domain with a repository.** ~10 small classes, each owning one
  responsibility; storage and catalog behind interfaces. **Chosen.**
- **C) Full CQRS (commands/handlers, query handlers, domain events).** Ready
  for buses and feeds, but heavy ceremony for four operations. Documented in
  README as the evolution path when a data feed / archive arrives.

## 6. Design (approach B)

Namespace root: `LiveScoreboard\`. Suggested layout:

```
src/
  Domain/
    TeamCode.php            readonly VO, validates /^[A-Z]{3}$/ after uppercasing
    Team.php                readonly VO: code + display name
    Score.php               readonly VO: home, away (both >= 0), total()
    Game.php                entity: home TeamCode, away TeamCode, Score, sequence int
                            ctor rejects home == away; updateScore(Score)
    TeamCatalog.php         interface: get(TeamCode): Team (throws UnknownTeam), all(): list<Team>
    GameRepository.php      interface (see below)
    SummaryOrder.php        sorts games: total desc, sequence desc
    Exception/
      ScoreboardException.php   base (interface or abstract), all below extend it
      UnknownTeam, InvalidTeamCode, SameTeam, TeamAlreadyPlaying,
      GameNotFound, InvalidScore
  Infrastructure/
    InMemoryTeamCatalog.php     constructed from a list of Teams
    WorldCupTeams.php           static factory with the hard-coded team list
    InMemoryGameRepository.php
  Scoreboard.php            facade (public API)
  GameView.php              readonly read DTO
  Cli/
    ...                     see §7
bin/scoreboard              CLI entry point
tests/                      mirrors src/
```

### Public API (`Scoreboard`)

```php
startGame(string $homeCode, string $awayCode): void
updateScore(string $homeCode, string $awayCode, int $homeScore, int $awayScore): void
finishGame(string $homeCode, string $awayCode): void
/** @return list<GameView> */ liveGames(): array   // start order (sequence asc)
/** @return list<GameView> */ summary(): array     // SummaryOrder
```

- Constructed with `TeamCatalog` and `GameRepository` (constructor injection,
  no container).
- Owns cross-game rules (§4 rules 2, 4, 5, 8). Single-game rules live in
  `Game`/`Score`/`TeamCode`.
- Returns `GameView` (readonly: home code, home name, home score, away code,
  away name, away score) so callers can never mutate stored state.

### `GameRepository` (interface)

```php
nextSequence(): int
add(Game $game): void
save(Game $game): void
find(TeamCode $home, TeamCode $away): ?Game
isTeamPlaying(TeamCode $team): bool
remove(Game $game): void
/** @return list<Game> */ all(): array   // start order
```

In-memory implementation keys games by `"HOME-AWAY"`. Because the repository
returns the stored `Game` objects, the in-memory version is "save by
reference"; add an explicit `save(Game)` call after `updateScore` anyway so a
future persistent implementation needs no change in `Scoreboard`.

### Team catalog data

A hard-coded list of ~48 national teams with FIFA codes, which **must include
every team from the task example** (Mexico, Canada, Spain, Brazil, Germany,
France, Uruguay, Italy, Argentina, Australia). It is a realistic World Cup
style list, not a claim of the official 2026 field.

## 7. CLI simulation

```
bin/scoreboard <games> <updates> [--seed=<int>] [--delay=<ms>]
```

- `games`: integer, 1–9 (i.e. 0 < teams < 20, always 2 × games teams).
- `updates`: integer, 1–29 — **total** goal budget across all games.
- `--seed`: optional; same seed → identical run. Without it, a random seed is
  chosen and printed so a run can be reproduced.
- `--delay`: milliseconds to wait after each goal, default 1000; `0` for a
  fast run.
- Invalid input → message + usage on STDERR, non-zero exit code.

Flow:
1. Shuffle the catalog, take `2 × games` teams, pair them, start the games.
2. Repeat `updates` times: pick a random live game and a random side, call
   `updateScore` with that side +1 (the simulation never lowers scores, though
   the API allows it), print a log line such as `[ 7/12] MEX 1 - 0 CAN`, wait
   `delay`.
3. Print "Live games (start order)" from `liveGames()`.
4. Print "Summary" from `summary()`.
`finishGame` is not used in the demo (it would empty the board); it is covered
by tests.

Structure (no console framework): argument parsing/validation, the simulation
loop, and output formatting are separate small classes in `LiveScoreboard\Cli`.
Randomness via `Random\Randomizer` with a seedable engine (e.g. `Mt19937`),
injected. Waiting via a small `Sleeper` interface (real + no-op for tests).
Formatting lines as `Uruguay 6 - Italy 6` is done by a formatter in the CLI
layer, not in the domain.

## 8. Testing

- TDD, unit tests per class; the task example (5 games, expected summary
  order) as an acceptance-style test of `Scoreboard`.
- Every rule in §4 has at least one test, including the error paths.
- CLI: argument validation tests; simulation test with fixed seed, no-op
  sleeper and captured output (deterministic).
- Composer scripts: `test`, `stan`, `cs` (check), `cs:fix`, and `check`
  running all three.

## 9. Repository and README

- Git repository (branch `main`), small English commits following the TDD
  rhythm (Conventional-Commits-style prefixes are fine). `docs/` (task text
  and this design) is committed too, as part of the decision trail.
- README: how to run (requirements: PHP ≥ 8.4 + Composer, or Docker), the rules from §4,
  design decisions and rejected alternatives, and evolution paths:
  - archive of finished games (repository of finished games + "day summary"
    read);
  - persistent storage (new `GameRepository` implementation; concurrency then
    handled by locking/optimistic versioning);
  - data feed integration / CQRS + domain events (approach C);
  - team aliases / name history in the catalog;
  - sorted index if load grows far beyond the stated assumption;
  - framework integration (e.g. Symfony bundle) as a thin adapter.

## 10. Left to the builder

Exact class/file names within the layout above, exception message wording,
log/output formatting details, PHPUnit/PHPStan/CS config details, order of
TDD steps and commit granularity.

## 11. Revisions after review (2026-12-17)

- Score: each side limited to **0–300** (`InvalidScore`); an unbounded value
  overflowed `total()` and broke `summary()` for the whole board.
- `SummaryOrder` replaced by the **`GameOrder`** interface with the
  `ByTotalScoreThenMostRecent` implementation (default in `Scoreboard`).
- `InMemoryGameRepository` stores and returns **copies**; changes are visible
  only after `save()`. Duplicate `add()` raises **`GameAlreadyLive`**
  (a `ScoreboardException`) instead of `LogicException`.
- Update/finish resolve codes through the catalog (`UnknownTeam`); CLI
  `--delay` limited to 0–10000 ms.
- Not changed, by decision: a rejected `startGame` may skip a sequence number
  (gaps are allowed and invisible through the API); `SimulateCommand` stays
  the demo's composition root.
