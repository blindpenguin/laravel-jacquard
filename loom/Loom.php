<?php

namespace Jacquard;

class Loom
{
    /** A hole lifts the warp thread, so it lies on top. Otherwise the weft covers it. */
    public function svg(Chain $chain, string $label): string
    {
        $size = 8;
        $width = Punch::HOOKS * $size;
        $height = count($chain->cards) * $size;
        $warp = '';

        foreach ($chain->cards as $y => $card) {
            preg_match_all('/O/', $card, $holes, PREG_OFFSET_CAPTURE);
            foreach ($holes[0] as [, $x]) {
                $warp .= 'M'.($x * $size + 1).' '.($y * $size - 1).'h6v10h-6z';
            }
        }

        $label = htmlspecialchars($label, ENT_QUOTES);

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $width $height\" role=\"img\" aria-label=\"$label\">"
            .'<defs><pattern id="weft" width="8" height="8" patternUnits="userSpaceOnUse">'
            ."<rect width=\"8\" height=\"8\" fill=\"{$chain->weft}\"/><rect y=\"7\" width=\"8\" height=\"1\" opacity=\".35\"/>"
            .'<rect x="7" width="1" height="8" opacity=".15"/></pattern></defs>'
            ."<rect width=\"$width\" height=\"$height\" fill=\"url(#weft)\"/>"
            ."<path fill=\"{$chain->warp}\" d=\"$warp\"/></svg>";
    }

    /** Two cards per line of text, so that threads stay roughly square. */
    public function terminal(Chain $chain): string
    {
        $out = '';
        foreach (array_chunk($chain->cards, 2) as $pair) {
            for ($x = 0; $x < Punch::HOOKS; $x++) {
                $top = $pair[0][$x] === 'O';
                $bottom = isset($pair[1]) && $pair[1][$x] === 'O';
                $out .= $top ? ($bottom ? '█' : '▀') : ($bottom ? '▄' : ' ');
            }
            $out .= "\n";
        }

        return $out;
    }
}
