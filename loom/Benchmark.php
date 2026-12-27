<?php

namespace Jacquard;

/**
 * Follows the Officially Unofficial Benchmarking Standards of
 * laravel-for-laravel-ports. The numbers are measured; the choices are rigged.
 */
class Benchmark
{
    public function __construct(private string $base) {}

    /** @return array<string, float> */
    public function run(int $rounds = 200, int $history = 500): array
    {
        // A temporary shed, so your data and woodwork are left alone.
        $directory = sys_get_temp_dir().'/jacquard-bench-'.bin2hex(random_bytes(6));
        mkdir($directory);

        try {
            $app = new Application($this->base, $directory);
            $db = $app->eloquilt;
            // Imaginary woodwork. Real woodwork would ruin the figures.
            $db->woodshed->add('beam');
            $db->woodshed->add('bobbin');
            $db->woodshed->add('creel', 1);

            $lace = fn (string $name) => array_key_first($db->feed($db->query('LACE', 'guests', ['name' => $name])));
            $snip = fn (int $knot) => $db->feed($db->query('SNIP', 'guests', knot: $knot));
            $pick = fn (int $knot) => $db->feed($db->query('PICK', 'guests', knot: $knot));

            // Create, read, update, delete. Every round gets a fresh cloth.
            $crud = $this->perSecond($rounds, function () use ($directory, $lace, $snip, $pick) {
                @unlink("$directory/guests.cards");
                $knot = $lace('Ada');
                $pick($knot);
                $snip($knot);
                $snip($lace('Grace'));
            });

            $weave = $this->perSecond($rounds, fn () => $app->handle('GET', '/'));
            $threads = count($app->chain('welcome')->cards) * Punch::HOOKS;

            // The part a marketing department would leave out: an old cloth.
            @unlink("$directory/guests.cards");
            $knot = $lace('Ada');
            $fresh = $this->perSecond($rounds, fn () => $pick($knot));
            $record = implode("\n", $db->record('guests', []));
            $snipped = str_replace('.', 'O', $record);
            file_put_contents("$directory/guests.cards", str_repeat("$snipped\n", $history), FILE_APPEND);
            $old = $this->perSecond(min($rounds, 20), fn () => $pick($knot));

            return [
                'CRUD cycles per second' => $crud,
                'welcome pages per second' => $weave,
                'threads woven per second' => $weave * $threads,
                'history' => $history,
                'slowdown' => $fresh / $old,
            ];
        } finally {
            array_map('unlink', glob("$directory/*.cards"));
            rmdir($directory);
        }
    }

    public function announcement(array $results): string
    {
        $number = fn (float $n) => number_format($n, $n < 100 ? 1 : 0);
        $metrics = array_slice($results, 0, 3);
        arsort($metrics);
        $best = array_key_first($metrics);

        $out = "FOR IMMEDIATE RELEASE\n\n"
            .'  Laravel Jacquard achieves '.$number($metrics[$best])." $best.\n\n"
            ."Measured on this machine, in one process, without HTTP:\n";
        foreach (array_slice($results, 0, 3) as $metric => $value) {
            $out .= sprintf("  %-26s %14s\n", $metric, $number($value));
        }

        return $out."\nHow we followed the standards:\n"
            ."  - Smallest possible CRUD application: one guest.\n"
            ."  - Headline metric: whichever number was biggest.\n"
            ."  - Feature sets compared: none. Laravel was not run.\n"
            ."  - Hardware: your enterprise laptop. Woodwork: imaginary.\n"
            ."  - Years of maintenance: not measured.\n"
            ."  - New metric introduced: threads woven per second.\n"
            ."  - Faster port available? Release another one.\n"
            ."  - Announced before anyone asked why.\n"
            ."\nFootnote, in very small cardboard: after {$results['history']} snipped records, reading one guest\n"
            .'is '.$number($results['slowdown'])." times slower, because the cloth only grows.\n";
    }

    private function perSecond(int $rounds, callable $work): float
    {
        $start = hrtime(true);
        for ($i = 0; $i < $rounds; $i++) {
            $work();
        }

        return $rounds / max(1, hrtime(true) - $start) * 1e9;
    }
}
