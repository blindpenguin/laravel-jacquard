<?php

namespace Jacquard;

/** Turns text into cards. O is a hole, . is not. */
class Punch
{
    public const HOOKS = 96;

    private const COLUMNS = 14;

    /** @return list<string> */
    public function text(string $text): array
    {
        $cards = [$this->blank()];
        foreach ($this->wrap($text) as $line) {
            $left = intdiv(self::HOOKS - (strlen($line) * 6 - 1), 2);
            for ($row = 0; $row < 7; $row++) {
                $card = $this->blank();
                foreach (str_split($line) as $n => $character) {
                    for ($bit = 0; $bit < 5; $bit++) {
                        if (Font::GLYPHS[$character][$row] & (16 >> $bit)) {
                            $card[$left + $n * 6 + $bit] = 'O';
                        }
                    }
                }
                $cards[] = $card;
            }
            array_push($cards, $this->blank(), $this->blank());
        }

        return $cards;
    }

    /** A decorative band, to separate things. @return list<string> */
    public function band(): array
    {
        $cards = [];
        foreach ([0, 1, 2, 3, 2, 1, 0] as $shift) {
            $cards[] = substr(str_repeat('.', $shift).str_repeat('O.....O.', 13), 0, self::HOOKS);
        }

        return [$this->blank(), ...$cards, $this->blank()];
    }

    private function blank(): string
    {
        return str_repeat('.', self::HOOKS);
    }

    /** @return list<string> upper-case ASCII lines that fit the loom */
    private function wrap(string $text): array
    {
        $text = strtr($text, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'Ä' => 'AE', 'Ö' => 'OE', 'Ü' => 'UE', 'ß' => 'ss']);
        $text = preg_replace('/./su', '$0', $text) ?? '';
        $text = strtoupper($text);
        // One ? for each character the loom has no pattern for.
        $text = preg_replace_callback('/./su', fn ($m) => isset(Font::GLYPHS[$m[0]]) ? $m[0] : (ctype_space($m[0]) ? ' ' : '?'), $text);
        $text = trim(preg_replace('/ +/', ' ', $text));

        return $text === '' ? [] : explode("\n", wordwrap($text, self::COLUMNS, "\n", true));
    }
}
