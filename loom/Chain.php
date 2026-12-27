<?php

namespace Jacquard;

/** A chain of cards, as read from a .cards file. */
class Chain
{
    /** @param list<string> $cards */
    public function __construct(
        public array $cards,
        public string $warp = '#f1e7d0',
        public string $weft = '#6e1f2c',
    ) {}

    public static function parse(string $source, string $file = 'chain'): self
    {
        $chain = new self([]);

        foreach (preg_split('/\R/', $source) as $i => $line) {
            $line = rtrim($line);
            if (preg_match('/^# *(warp|weft): *(#[0-9a-fA-F]{6})$/', $line, $m)) {
                $chain->{$m[1]} = $m[2];
            } elseif ($line !== '' && $line[0] !== '#') {
                if (strlen($line) !== Punch::HOOKS || strspn($line, 'O.') !== Punch::HOOKS) {
                    throw new LoomError("$file:".($i + 1).': a card has exactly '.Punch::HOOKS.' positions, each O or .');
                }
                $chain->cards[] = $line;
            }
        }

        return $chain;
    }
}
