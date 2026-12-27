<?php

namespace Jacquard;

/** Routing: the URL names the chain. */
class Application
{
    private const SHOWN_GUESTS = 50;

    public readonly Eloquilt $eloquilt;

    public readonly Apprentice $apprentice;

    public function __construct(private string $base, ?string $database = null)
    {
        $database ??= "$base/database";
        $this->eloquilt = new Eloquilt("$base/beams", $database);
        $this->apprentice = new Apprentice($this->eloquilt, $database);
    }

    /** @return list<string> */
    public function chains(): array
    {
        return array_map(fn ($file) => basename($file, '.cards'), glob("{$this->base}/chains/*.cards"));
    }

    public function chain(string $name): Chain
    {
        if (! in_array($name, $this->chains(), true)) {
            throw new LoomError("there is no chain called $name");
        }
        $chain = Chain::parse(file_get_contents("{$this->base}/chains/$name.cards"), "chains/$name.cards");

        if ($name === 'guestbook') {
            $punch = new Punch;
            $guests = $this->eloquilt->feed($this->query('everyone'));
            foreach (array_slice($guests, -self::SHOWN_GUESTS) as ['values' => $guest]) {
                array_push($chain->cards, ...$punch->band(), ...$punch->text($guest['name']), ...$punch->text($guest['message']));
            }
        }

        return $chain;
    }

    /** Signing leaves a chore. Nothing is woven until the apprentice gets to it. */
    public function sign(string $name, string $message): bool
    {
        $name = trim(mb_substr($name, 0, 14));
        $message = trim(mb_substr($message, 0, 70));
        if ($name === '' || $message === '') {
            return false;
        }
        $this->apprentice->ask('WIND', ['name' => $name, 'message' => $message]);

        return true;
    }

    /** @return list<string> */
    private function query(string $name): array
    {
        return Chain::parse(file_get_contents("{$this->base}/queries/$name.cards"), "queries/$name.cards")->cards;
    }

    /** @return array{int, array<string, string>, string} status, headers, body */
    public function handle(string $method, string $path, array $input = []): array
    {
        try {
            return $this->route($method, $path, $input);
        } catch (Carpentry $e) {
            return [503, ['Content-Type' => 'text/plain; charset=utf-8'], "503 | Woodwork required: {$e->getMessage()}\n"];
        }
    }

    private function route(string $method, string $path, array $input): array
    {
        if ($method === 'POST' && $path === '/guestbook') {
            $field = fn (string $key) => is_string($input[$key] ?? null) ? $input[$key] : '';
            $this->sign($field('name'), $field('message'));

            return [303, ['Location' => '/guestbook'], ''];
        }

        $name = $path === '/' ? 'welcome' : substr($path, 1);
        if ($method !== 'GET' || ! in_array($name, $this->chains(), true)) {
            return [404, ['Content-Type' => 'text/plain; charset=utf-8'], "404 | Thread lost.\n"];
        }

        $cloth = (new Loom)->svg($this->chain($name), "Woven fabric: $name");
        $form = $name !== 'guestbook' ? '' : '<form method="post" action="/guestbook">'
            .'<input name="name" placeholder="Name" maxlength="14" required> '
            .'<input name="message" placeholder="Message" maxlength="70" required> <button>Weave</button></form>';
        if ($name === 'guestbook' && ($waiting = $this->apprentice->waiting())) {
            $form .= "<p>Chores waiting for the apprentice: $waiting</p>";
        }
        $links = implode(' ', array_map(
            fn ($chain) => '<a href="/'.($chain === 'welcome' ? '' : $chain)."\">$chain</a>",
            $this->chains(),
        ));

        return [200, ['Content-Type' => 'text/html; charset=utf-8'], '<!DOCTYPE html><html lang="en"><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width"><title>Laravel Jacquard</title>'
            .'<style>body{background:#2b2420;color:#f1e7d0;max-width:768px;margin:2em auto;padding:0 1em;font:16px serif}'
            .'svg{display:block;width:100%;margin:1em 0}a{color:inherit;margin-right:1em}</style>'
            ."<nav>$links</nav>$cloth$form</html>"];
    }
}
