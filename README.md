<h1 align="center">Laravel Jacquard</h1>

<p align="center"><strong>Finally, a framework with real threads.</strong><br>
Weave confidently. Unpick never.</p>

<p align="center">
<img alt="Since 1804" src="https://img.shields.io/badge/since-1804-6e1f2c">
<img alt="Threads: 96" src="https://img.shields.io/badge/threads-96-blue">
<img alt="Conditionals: none" src="https://img.shields.io/badge/conditionals-none-red">
<img alt="Turing complete: no" src="https://img.shields.io/badge/Turing%20complete-no-lightgrey">
<img alt="License: MIT" src="https://img.shields.io/badge/license-MIT-green">
</p>

Joseph Marie Jacquard's loom reads a chain of punched cards to weave patterns. Charles Babbage borrowed the cards for his Analytical Engine, and software has been downhill from there. We have brought the web back to the source.

Other frameworks call you an artisan while you type into a text box. We hand you a hole punch, a stack of cardboard and 96 threads. At last, a web artisan who can be injured at work.

| | Laravel Jacquard | Laravel |
|---|---:|---:|
| First release | 1804 | 2011 |
| HTML in the page body | **almost none** | plenty |
| Conditionals | **0** | too many |
| Cyclomatic complexity | **1** | ask your linter |
| Database | cards | also tables, sadly |
| Output you can wear | **in principle** | no |

## Source code

One line is one card, and one card is one row of weft. `O` is a hole, which lifts the warp thread to the front. `.` is not a hole. That is the whole language.

```
..........O.....OOO..OOOO...
..........O....O...O.O...O..
..........O....O...O.O...O..
..........O....OOOOO.OOOO...
```

(Real cards have 96 positions. These have been trimmed so you can see the L, A and R.)

## Features

### Routing
The URL is the name of the chain. `/about` weaves `chains/about.cards`, and `/` weaves `welcome`. There is no route file to get wrong.

### Responses
Pages are fabric, drawn thread by thread as SVG. A link bar and the guestbook form are HTML, because nobody can click a tapestry. We tried.

### Eloquilt ORM

Schemas, queries and tables are written in the same language as everything else: cards. There are no classes. Each card carries 12 bytes, `O` is 1 and `.` is 0.

#### A warp beam (the schema)

One card per field: 11 bytes of name, 1 byte of width. This is all of `beams/guests.cards`:

```
# Warp beam: guests
# name, 36 bytes
.OO.OOO..OO....O.OO.OO.O.OO..O.O..........................................................O..O..
# message, 156 bytes
.OO.OO.O.OO..O.O.OOO..OO.OOO..OO.OO....O.OO..OOO.OO..O.O................................O..OOO..
```

#### A query

A verb card, a table card, then a record. There are three verbs:

| Verb | What happens | Eloquent would say |
|---|---|---|
| `LACE` | winds a bobbin | `create` |
| `PICK` | hangs bobbins on your creel | `where`, `find`, `all` |
| `SNIP` | cuts the thread and frees the bobbin | `delete` |

In a `PICK` or `SNIP`, blank fields match anything, so a blank record matches everyone. The last two bytes of the verb card pick a knot number, which is what other people call an id.

This is the start of `queries/everyone.cards`. Sixteen blank cards follow:

```
# PICK
.O.O.....O..O..O.O....OO.O..O.OO................................................................
# from guests
.OO..OOO.OOO.O.O.OO..O.O.OOO..OO.OOO.O...OOO..OO................................................
```

You may punch queries by hand. Or cheat:

```bash
./artisan db:punch pick guests name=Ada | ./artisan db:feed
./artisan db:punch snip guests knot=1 | ./artisan db:feed
```

The answer comes back as cards too, with a `#` comment above each record for the weak.

#### The cloth (the table)

`database/guests.cards` is the warp beam's cards followed by the records, 16 cards each.

- `SNIP` punches every position of a record. A hole cannot be filled again, so there is no `restore()`. The cloth only grows.
- If you change the warp beam, the cards at the top of the cloth no longer match and the loom refuses to read it. Migrating means punching everything again.

### Woodwork

Data has to be held by something. Eloquilt will not run until you have built it.

| Object | Holds | Eloquent would say | You need |
|---|---|---|---|
| Cloth beam | the table | database server | one, before anything works |
| Bobbin | one record | model | one per record. Reusable after `SNIP` |
| Creel | the results of a `PICK` | collection | a peg for every result. Several creels add up |

```bash
./artisan make:beam
./artisan make:bobbin        # repeat per guest
./artisan make:creel 12      # 12 pegs
./artisan woodshed
```

Each `make:` command prints a parts list and building steps, then asks if you have built it. The inventory is kept in `database/woodshed.cards`, one card per object. The loom cannot see your shed, so it takes your word. Lying to a loom is between you and the loom.

A fresh guestbook answers `503 | Woodwork required`. To accept 100 guests you need 100 bobbins and 100 pegs. This is called capacity planning.

### The apprentice (queues)

On the old drawlooms, an assistant called a drawboy pulled cords to lift the warp threads. Jacquard's cards made the job unnecessary. We have hired the drawboy back to run the queue.

Signing the guestbook does not write anything. It leaves a `WIND` chore on `database/chores.cards`, and your entry appears when the apprentice gets to it.

```bash
./artisan make:stool                   # required
./artisan apprentice:work              # one thing per call
./artisan apprentice:status
./artisan apprentice:ask unpick knot=1
```

| Chore | Does | Allowed after |
|---|---|---|
| `SWEEP` | sweeps the floor | hired |
| `FETCH` | `PICK` | 3 pieces of work |
| `WIND` | `LACE` | 3 pieces of work |
| `UNPICK` | `SNIP` | 10 pieces of work (journeyman) |

Given a chore above their rank, the apprentice sweeps instead and the chore waits. Sweeping counts, so a new hire needs three calls of `apprentice:work` before the first guest is woven.

- Lunch is from 12:00 to 13:00 in PHP's timezone (UTC unless you set one). No work is done.
- A chore that fails, say for lack of a bobbin, stays on the chain.
- The basket holds 100 chores. After that, the guestbook answers `503`.
- There is exactly one apprentice. This is our concurrency model.

### Officially Unofficial Benchmarks

**Laravel Jacquard achieves 28 million threads woven per second.**

We follow the [Officially Unofficial Benchmarking Standards](https://github.com/pihedy/laravel-for-laravel-ports) to the letter.

| Metric | Jacquard | Laravel |
|---|---:|---:|
| Threads woven per second | **28,000,000** | not run |
| Welcome pages per second | 6,200 | not run |
| CRUD cycles per second | 1,500 | not run |
| Years of maintenance | not measured | not measured |

Measured on an AMD Ryzen 5 8645HS with PHP 8.6, in one process, without HTTP. The woodwork was imaginary and the apprentice was not involved, or we would still be waiting. Each CRUD cycle starts on a fresh cloth.

In very small cardboard: after 500 snipped records, reading one guest is about 16 to 18 times slower.

Reproduce it, although this may complicate the marketing strategy:

```bash
./artisan benchmark
```

### Artisan

```bash
./artisan serve              # http://127.0.0.1:8000
./artisan punch "Hello"      # text to cards
./artisan weave about        # cloth, in your terminal
./artisan drop about         # drop the cards on the floor
./artisan db:punch ...       # punch a query
./artisan db:feed [file]     # feed it to the loom
./artisan make:bobbin        # also make:beam, make:creel
./artisan woodshed           # your woodwork
./artisan route:list
./artisan test
```

To add a page:

```bash
(echo "# warp: #ffffff"; echo "# weft: #000000"; ./artisan punch "Hello") > chains/hello.cards
```

## Getting started

You need PHP 8.1 or newer, a saw, a drill, wood glue and some dowel. The loom is written in PHP because we could not fit a real one in the repository. Everything else you carve yourself.

## FAQ

**Can I scale horizontally?** Build a wider creel.

**How do I write an if statement?** Weave both and cut off the one you didn't want.

**How do I write a loop?** Lace the last card to the first.

**Does it support umlauts?** It spells them out: `ä` becomes `AE`. Characters without a pattern become `?`.

**Should I use this in production?** Textile production, perhaps. There is no authentication and no CSRF protection, and anyone who can reach the guestbook can weave into it.

**Why not unpick a bad guestbook entry?** Feed the loom a `SNIP` query with its knot number. This is called moderation.

## Roadmap

| Item | Status |
|---|---|
| Plain weave | Done |
| More than two colours | Needs a second shuttle |
| Queues | One apprentice |
| Portrait of Jacquard in silk | The original took about 24,000 cards. PRs welcome |

## Historical honesty

Real Jacquard cards have several rows of holes and drive hooks in a physical loom. Our one-line, 96-position card is a simplification.

## Disclaimer

An unofficial parody, not affiliated with Laravel or Laravel Holdings Inc. Made in the spirit of [laravel-for-laravel-ports](https://github.com/pihedy/laravel-for-laravel-ports).
