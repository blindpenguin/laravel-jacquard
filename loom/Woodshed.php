<?php

namespace Jacquard;

/**
 * The wooden things you own, one card each: 11 bytes of type, 1 byte of pegs.
 * The loom cannot see your shed. It takes your word for it.
 */
class Woodshed
{
    public const PLANS = [
        'beam' => [
            'name' => 'cloth beam',
            'need' => ['1 hardwood dowel, 40 mm thick, 600 mm long', '2 end boards, 100 × 150 × 20 mm, with a 41 mm hole', 'sandpaper'],
            'steps' => ['Sand the dowel until no thread could catch on it.', 'Stand the end boards upright.', 'Rest the dowel in the holes. It must turn freely.'],
        ],
        'bobbin' => [
            'name' => 'bobbin',
            'need' => ['1 dowel, 12 mm thick, 120 mm long', '2 wooden discs, 30 mm across, with a 12 mm hole', 'wood glue'],
            'steps' => ['Glue one disc to each end of the dowel.', 'Let it dry overnight. Yes, the whole night.', 'Write nothing on it. The data will be the yarn.'],
        ],
        'creel' => [
            'name' => 'creel',
            'need' => ['2 uprights, 40 × 40 × 500 mm', '2 crossbars, 40 × 20 × 400 mm', 'one 10 mm dowel, 80 mm long, for each of {pegs} pegs', 'wood glue'],
            'steps' => ['Join the uprights with the crossbars.', 'Drill {pegs} holes of 10 mm, with the work clamped.', 'Glue a peg into each hole, tilted slightly upwards.'],
        ],
        'stool' => [
            'name' => 'stool',
            'need' => ['1 round seat, 300 mm across, 30 mm thick', '3 legs, 35 mm dowel, 450 mm long', 'wood glue'],
            'steps' => ['Drill three angled sockets under the seat, with the work clamped.', 'Glue in the legs.', 'Sit on it yourself first. The apprentice is not a test rig.'],
        ],
    ];

    public function __construct(private string $path) {}

    public function add(string $type, int $pegs = 0): void
    {
        if (! isset(self::PLANS[$type]) || $pegs < 0 || $pegs > 255) {
            throw new LoomError('the woodshed holds a beam, a bobbin, a stool or a creel of up to 255 pegs');
        }
        $card = Eloquilt::cards(str_pad($type, 11, "\0").chr($pegs))[0];
        file_put_contents($this->path, "$card\n", FILE_APPEND | LOCK_EX);
    }

    public function count(string $type): int
    {
        return count($this->items($type));
    }

    public function pegs(): int
    {
        return array_sum($this->items('creel'));
    }

    /** @return list<int> the peg byte of every item of this type */
    private function items(string $type): array
    {
        $items = [];
        foreach (is_file($this->path) ? Chain::parse(file_get_contents($this->path), 'woodshed.cards')->cards : [] as $card) {
            $bytes = Eloquilt::bytes([$card]);
            if (rtrim(substr($bytes, 0, 11), "\0") === $type) {
                $items[] = ord($bytes[11]);
            }
        }

        return $items;
    }
}
