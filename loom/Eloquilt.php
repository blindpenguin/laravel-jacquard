<?php

namespace Jacquard;

/**
 * The reader for Eloquilt chains. Models, queries and tables are all cards.
 *
 * A card holds 12 bytes, most significant bit first, O is 1.
 *
 *   beam    one card per field: 11 bytes of name, 1 byte of width
 *   query   verb card (10 bytes of verb, 2 bytes of knot number),
 *           table card, then one record
 *   cloth   the beam's cards, then the records, one bobbin each
 */
class Eloquilt
{
    private const BYTES = Punch::HOOKS / 8;

    private const VERBS = ['LACE', 'PICK', 'SNIP'];

    public readonly Woodshed $woodshed;

    public function __construct(private string $beams, private string $database)
    {
        $this->woodshed = new Woodshed("$database/woodshed.cards");
    }

    /** @return array<string, int> field name => width in bytes */
    public function fields(string $table): array
    {
        $fields = [];
        foreach ($this->beam($table) as $card) {
            $bytes = self::bytes([$card]);
            $fields[rtrim(substr($bytes, 0, 11), "\0")] = ord($bytes[11]);
        }

        return $fields;
    }

    /**
     * Punches a query. A blank field in a PICK or SNIP matches anything.
     *
     * @return list<string>
     */
    public function query(string $verb, string $table, array $values = [], int $knot = 0): array
    {
        return [
            ...self::cards(str_pad($verb, 10, "\0").pack('n', $knot)),
            ...self::cards($table),
            ...$this->record($table, $values),
        ];
    }

    /** @return list<string> one record */
    public function record(string $table, array $values): array
    {
        $fields = $this->fields($table);
        if ($unknown = array_diff_key($values, $fields)) {
            throw new LoomError("$table has no field ".array_key_first($unknown));
        }
        $bytes = '';
        foreach ($fields as $field => $width) {
            $value = str_replace("\0", '', mb_scrub((string) ($values[$field] ?? ''), 'UTF-8'));
            $bytes .= str_pad(mb_strcut($value, 0, $width, 'UTF-8'), $width, "\0");
        }

        return self::cards($bytes);
    }

    /**
     * Runs a query chain.
     *
     * @param  list<string>  $query
     * @return array<int, array{cards: list<string>, values: array<string, string>}> by knot number
     */
    public function feed(array $query): array
    {
        if (count($query) < 3) {
            throw new LoomError('a query is a verb card, a table card and a record');
        }
        $head = self::bytes([$query[0]]);
        $verb = rtrim(substr($head, 0, 10), "\0");
        $knot = unpack('n', $head, 10)[1];
        $table = rtrim(self::bytes([$query[1]]), "\0");

        if (! in_array($verb, self::VERBS, true)) {
            throw new LoomError('the loom knows LACE, PICK and SNIP');
        }
        $beam = $this->beam($table);
        $fields = $this->fields($table);
        $size = (int) ceil(array_sum($fields) / self::BYTES);
        $pattern = array_slice($query, 2);
        if (count($pattern) !== $size) {
            throw new LoomError("a $table record is $size cards, the query holds ".count($pattern));
        }

        if (! $this->woodshed->count('beam')) {
            throw new Carpentry('there is no cloth beam to roll the table onto. Run: ./artisan make:beam');
        }

        $file = fopen("{$this->database}/$table.cards", 'c+');
        flock($file, $verb === 'PICK' ? LOCK_SH : LOCK_EX);

        try {
            $cards = Chain::parse(stream_get_contents($file), "$table.cards")->cards;
            if ($cards && array_slice($cards, 0, count($beam)) !== $beam) {
                throw new LoomError("$table.cards was punched for a different warp beam. Migrating means punching it all again.");
            }
            $records = array_slice($cards, count($beam));
            if (count($records) % $size !== 0) {
                throw new LoomError("$table.cards has lost a card. Check the floor.");
            }
            $records = array_chunk($records, $size);
            $picked = [];

            if ($verb === 'LACE') {
                if ($this->woundBobbins() >= $this->woodshed->count('bobbin')) {
                    throw new Carpentry('every bobbin is full. Run: ./artisan make:bobbin');
                }
                $records[] = $pattern;
                $picked[count($records)] = $pattern;
            } else {
                $wanted = array_filter($this->values($fields, $pattern), 'strlen');
                foreach ($records as $n => $record) {
                    if ($record[0] === str_repeat('O', Punch::HOOKS) || ($knot && $knot !== $n + 1)) {
                        continue;
                    }
                    if (array_diff_assoc($wanted, $this->values($fields, $record))) {
                        continue;
                    }
                    $picked[$n + 1] = $record;
                    if ($verb === 'SNIP') {
                        $records[$n] = array_fill(0, $size, str_repeat('O', Punch::HOOKS));
                    }
                }
            }

            if ($verb === 'PICK' && count($picked) > $this->woodshed->pegs()) {
                throw new Carpentry(count($picked).' bobbins need pegs, you have '.$this->woodshed->pegs().'. Run: ./artisan make:creel');
            }

            if ($verb !== 'PICK') {
                ftruncate($file, 0);
                rewind($file);
                fwrite($file, implode("\n", [...$beam, ...array_merge(...$records)])."\n");
            }

            return array_map(fn ($record) => ['cards' => $record, 'values' => $this->values($fields, $record)], $picked);
        } finally {
            fclose($file);
        }
    }

    /** A bobbin stays full until its record is snipped. */
    private function woundBobbins(): int
    {
        $wound = 0;
        foreach (glob("{$this->beams}/*.cards") as $path) {
            $table = basename($path, '.cards');
            if (! is_file($cloth = "{$this->database}/$table.cards")) {
                continue;
            }
            $records = array_slice(Chain::parse(file_get_contents($cloth), "$table.cards")->cards, count($this->beam($table)));
            $size = (int) ceil(array_sum($this->fields($table)) / self::BYTES);
            foreach (array_chunk($records, $size) as $record) {
                $wound += $record[0] === str_repeat('O', Punch::HOOKS) ? 0 : 1;
            }
        }

        return $wound;
    }

    /** @return list<string> */
    private function beam(string $table): array
    {
        if (! preg_match('/^[a-z]+$/', $table) || ! is_file($path = "{$this->beams}/$table.cards")) {
            throw new LoomError('there is no such warp beam');
        }

        return Chain::parse(file_get_contents($path), "beams/$table.cards")->cards;
    }

    private function values(array $fields, array $record): array
    {
        $bytes = self::bytes($record);
        $values = [];
        $offset = 0;
        foreach ($fields as $field => $width) {
            $values[$field] = rtrim(substr($bytes, $offset, $width), "\0");
            $offset += $width;
        }

        return $values;
    }

    /** @return list<string> */
    public static function cards(string $bytes): array
    {
        return array_map(function (string $chunk) {
            $bits = '';
            foreach (str_split(str_pad($chunk, self::BYTES, "\0")) as $byte) {
                $bits .= sprintf('%08b', ord($byte));
            }

            return strtr($bits, '01', '.O');
        }, str_split($bytes, self::BYTES));
    }

    public static function bytes(array $cards): string
    {
        return implode('', array_map(
            fn (string $bits) => chr(bindec($bits)),
            str_split(strtr(implode('', $cards), '.O', '01'), 8),
        ));
    }
}
