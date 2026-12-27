<?php

namespace Jacquard;

/**
 * The queue worker. There is one, and they take one chore at a time.
 *
 * A chore is shaped like a query: verb card, table card, record.
 * Every finished piece of work punches one card into their logbook.
 */
class Apprentice
{
    public const BASKET = 100;

    private const LUNCH = 12;

    /** Verb => what the loom is asked to do, and chores needed before they may. */
    private const CHORES = [
        'SWEEP' => [null, 0],
        'FETCH' => ['PICK', 3],
        'WIND' => ['LACE', 3],
        'UNPICK' => ['SNIP', 10],
    ];

    public function __construct(private Eloquilt $eloquilt, private string $database) {}

    /** Puts a chore at the end of the chore chain. */
    public function ask(string $verb, array $values = [], int $knot = 0, string $table = 'guests'): void
    {
        if (! isset(self::CHORES[$verb])) {
            throw new LoomError('chores are SWEEP, FETCH, WIND and UNPICK');
        }
        // Without a knot or a name, UNPICK would match every guest.
        if ($verb === 'UNPICK' && ! $knot && ! array_filter($values, 'strlen')) {
            throw new LoomError('say what to unpick: a knot or a field');
        }
        $chore = implode("\n", $this->eloquilt->query($verb, $table, $values, $knot))."\n";

        $this->withChain(function (array $chores, callable $keep) use ($chore) {
            if (count($chores) >= self::BASKET) {
                throw new Carpentry("the apprentice's basket is full. Someone has to run ./artisan apprentice:work");
            }
            $keep([...$chores, Chain::parse($chore)->cards]);
        });
    }

    public function done(): int
    {
        $log = "{$this->database}/logbook.cards";

        return is_file($log) ? count(Chain::parse(file_get_contents($log), 'logbook.cards')->cards) : 0;
    }

    public function rank(): string
    {
        return match (true) {
            $this->done() >= self::CHORES['UNPICK'][1] => 'journeyman',
            $this->done() >= self::CHORES['WIND'][1] => 'apprentice',
            default => 'novice',
        };
    }

    public function waiting(): int
    {
        return $this->withChain(fn (array $chores) => count($chores));
    }

    public function atLunch(int $hour): bool
    {
        return $hour === self::LUNCH;
    }

    /** Does one thing and says what it was. A chore that fails stays on the chain. */
    public function work(int $hour): string
    {
        if (! $this->eloquilt->woodshed->count('stool')) {
            throw new Carpentry('the apprentice has nowhere to sit. Run: ./artisan make:stool');
        }
        if ($this->atLunch($hour)) {
            return 'The apprentice is at lunch.';
        }

        return $this->withChain(function (array $chores, callable $keep) {
            if (! $chores) {
                return 'Nothing to do. The apprentice is looking busy.';
            }
            [$head, $table] = $chores[0];
            $head = Eloquilt::bytes([$head]);
            $verb = rtrim(substr($head, 0, 10), "\0");
            [$action, $needed] = self::CHORES[$verb] ?? throw new LoomError('the apprentice cannot read the next chore');

            if ($this->done() < $needed) {
                $this->log();

                return "Not allowed to $verb yet. Swept the floor instead.";
            }

            $report = 'Swept the floor.';
            if ($action !== null) {
                $query = $this->eloquilt->query($action, rtrim(Eloquilt::bytes([$table]), "\0"), [], unpack('n', $head, 10)[1]);
                $records = $this->eloquilt->feed([...array_slice($query, 0, 2), ...array_slice($chores[0], 2)]);
                $report = "$verb: ".count($records).' record(s).';
                if ($verb === 'FETCH') {
                    foreach ($records as $knot => $record) {
                        $report .= "\n  knot $knot: ".json_encode($record['values'], JSON_UNESCAPED_UNICODE);
                    }
                }
            }
            $keep(array_slice($chores, 1));
            $this->log();

            return $report;
        });
    }

    private function log(): void
    {
        file_put_contents("{$this->database}/logbook.cards", str_repeat('O', Punch::HOOKS)."\n", FILE_APPEND | LOCK_EX);
    }

    /** Locks the chore chain and splits it into chores. */
    private function withChain(callable $work): mixed
    {
        $file = fopen("{$this->database}/chores.cards", 'c+');
        flock($file, LOCK_EX);

        try {
            $cards = Chain::parse(stream_get_contents($file), 'chores.cards')->cards;
            $chores = [];
            while ($cards) {
                $table = rtrim(Eloquilt::bytes([$cards[1] ?? '']), "\0");
                $size = 2 + (int) ceil(array_sum($this->eloquilt->fields($table)) / (Punch::HOOKS / 8));
                if (count($cards) < $size) {
                    throw new LoomError('chores.cards has lost a card. Check the floor.');
                }
                $chores[] = array_splice($cards, 0, $size);
            }

            return $work($chores, function (array $remaining) use ($file) {
                ftruncate($file, 0);
                rewind($file);
                fwrite($file, $remaining ? implode("\n", array_merge(...$remaining))."\n" : '');
            });
        } finally {
            fclose($file);
        }
    }
}
