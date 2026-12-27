<?php

use Jacquard\Application;
use Jacquard\Chain;
use Jacquard\LoomError;
use Jacquard\Punch;

require __DIR__.'/../bootstrap.php';

$database = sys_get_temp_dir().'/jacquard-'.bin2hex(random_bytes(6));
mkdir($database);
$app = new Application(dirname(__DIR__), $database);
$punch = new Punch;
$failed = 0;

$check = function (string $what, bool $passed) use (&$failed) {
    $failed += $passed ? 0 : 1;
    echo '  ', $passed ? '✓' : '✗', " $what\n";
};

$cards = $punch->text('Hello');
$check('cards are 96 wide', array_unique(array_map('strlen', $cards)) === [96]);
$check('seven rows of letters and three of space', count($cards) === 10);
$check('long text wraps', count($punch->text('one two three four five')) > 10);
$check('unknown characters become ?', $punch->text('€') === $punch->text('?'));
$check('the static chains parse', count($app->chain('welcome')->cards) > 0 && count($app->chain('about')->cards) > 0);
$check('welcome is woven', str_contains($app->handle('GET', '/')[2], '<svg'));
$check('unknown route', $app->handle('GET', '/../artisan')[0] === 404);

$shed = $app->eloquilt->woodshed;
$check('no beam, no guestbook', $app->handle('GET', '/guestbook')[0] === 503);
$shed->add('beam');
$app->handle('POST', '/guestbook', ['name' => 'Ada', 'message' => 'Flowers and leaves']);
$check('signing only leaves a chore', $app->apprentice->waiting() === 1);
try {
    $app->apprentice->work(9);
    $check('no stool, no work', false);
} catch (Jacquard\Carpentry) {
    $check('no stool, no work', true);
}
$shed->add('stool');
$check('lunch', $app->apprentice->work(12) === 'The apprentice is at lunch.' && $app->apprentice->waiting() === 1);
foreach ([1, 2, 3] as $n) {
    $app->apprentice->work(9);
}
$check('a novice sweeps', $app->apprentice->waiting() === 1 && $app->apprentice->rank() === 'apprentice');
try {
    $app->apprentice->work(9);
    $check('no bobbin, the chore waits', false);
} catch (Jacquard\Carpentry) {
    $check('no bobbin, the chore waits', $app->apprentice->waiting() === 1);
}
$shed->add('bobbin');
$shed->add('bobbin');
$shed->add('creel', 1);
$shed->add('creel', 1);
$check('pegs add up across creels', $shed->pegs() === 2);

$before = count($app->chain('guestbook')->cards);
$app->handle('POST', '/guestbook', ['name' => ' ', 'message' => '']);
$check('empty entry leaves no chore', $app->apprentice->waiting() === 1);
$app->apprentice->work(9);
$check('the apprentice winds it onto the cloth', count($app->chain('guestbook')->cards) > $before && $app->apprentice->waiting() === 0);

try {
    Chain::parse('O.O');
    $check('short card is rejected', false);
} catch (LoomError) {
    $check('short card is rejected', true);
}

$db = $app->eloquilt;
$pick = fn (array $values = [], int $knot = 0) => $db->feed($db->query('PICK', 'guests', $values, $knot));

$check('the warp beam is read from cards', $db->fields('guests') === ['name' => 36, 'message' => 156]);
$check('a record reads back', $pick(knot: 1)[1]['values']['message'] === 'Flowers and leaves');
$db->feed($db->query('LACE', 'guests', ['name' => 'Jörg', 'message' => 'Grüße']));
$check('umlauts survive the cards', $pick(knot: 2)[2]['values']['name'] === 'Jörg');
$check('pick by pattern', array_keys($pick(['name' => 'Ada'])) === [1]);
$check('long values are cut, not split', strlen(Jacquard\Eloquilt::bytes($db->record('guests', ['name' => str_repeat('ü', 40)]))) === 192);
try {
    $db->feed($db->query('LACE', 'guests', ['name' => 'Charles']));
    $check('a third guest needs a third bobbin', false);
} catch (Jacquard\Carpentry) {
    $check('a third guest needs a third bobbin', true);
}
$db->feed($db->query('SNIP', 'guests', knot: 1));
$check('snipped records are gone', array_keys($pick()) === [2]);
$cards = Chain::parse(file_get_contents("$database/guests.cards"))->cards;
$check('a snipped record is all holes', $cards[2] === str_repeat('O', 96));

$db->feed($db->query('LACE', 'guests', ['name' => 'Charles']));
$check('snipping frees the bobbin', array_keys($pick()) === [2, 3]);
$shed->add('bobbin');
$db->feed($db->query('LACE', 'guests', ['name' => 'Joseph']));
try {
    $pick();
    $check('too few pegs', false);
} catch (Jacquard\Carpentry) {
    $check('too few pegs', true);
}

try {
    $app->apprentice->ask('UNPICK');
    $check('UNPICK needs a target', false);
} catch (LoomError) {
    $check('UNPICK needs a target', true);
}
$app->apprentice->ask('UNPICK', knot: 2);
while ($app->apprentice->waiting()) {
    $app->apprentice->work(9);
}
$check('a journeyman may unpick', $app->apprentice->rank() === 'journeyman' && $db->feed($db->query('PICK', 'guests', knot: 2)) === []);

$results = (new Jacquard\Benchmark(dirname(__DIR__)))->run(2, 3);
$check('the benchmark announces itself', str_starts_with((new Jacquard\Benchmark(dirname(__DIR__)))->announcement($results), 'FOR IMMEDIATE RELEASE'));

unlink("$database/guests.cards");
unlink("$database/chores.cards");
unlink("$database/logbook.cards");
unlink("$database/woodshed.cards");
rmdir($database);
echo $failed ? "\n$failed failed.\n" : "\nNot a single loose thread.\n";
exit($failed ? 1 : 0);
