<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

/**
 * bin/palette.php runs once per app and nobody looks at its numbers again, so the
 * contrast is worked out here, separately from the script's own sums.
 *
 * @return array{light: array<string, string>, dark: array<string, string>}
 */
function palette(string $accent): array
{
    $process = new Process([PHP_BINARY, 'bin/palette.php', $accent], dirname(__DIR__, 2));
    $process->mustRun();

    return paletteBlocks($process->getOutput());
}

/** @return array{light: array<string, string>, dark: array<string, string>} */
function paletteBlocks(string $css): array
{
    $block = function (string $selector) use ($css): array {
        preg_match('/^'.preg_quote($selector, '/').' \{(.*?)^\}/ms', $css, $body);
        preg_match_all('/--([a-z0-9-]+): (.+?);/', $body[1] ?? '', $tokens);

        return array_combine($tokens[1], $tokens[2]);
    };

    return ['light' => $block(':root'), 'dark' => $block('.dark')];
}

function paletteLuminance(string $colour): float
{
    if (preg_match('/^hsl\(0 0% ([\d.]+)%\)$/', $colour, $grey) === 1) {
        $channels = array_fill(0, 3, (float) $grey[1] / 100);
    } else {
        expect($colour)->toMatch('/^#[0-9a-f]{6}$/');
        $channels = array_map(fn (string $hex): float => hexdec($hex) / 255, str_split(substr($colour, 1), 2));
    }

    [$r, $g, $b] = array_map(
        fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
        $channels,
    );

    return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
}

function paletteContrast(string $a, string $b): float
{
    $luminance = [paletteLuminance($a), paletteLuminance($b)];

    return (max($luminance) + 0.05) / (min($luminance) + 0.05);
}

/** Every pair of text and background that the components put together. */
function expectReadable(array $tokens, string $where): void
{
    $pairs = [
        ['primary-foreground', 'primary'],
        ['brand-foreground', 'brand'],
        ['destructive-foreground', 'destructive'],
        ['secondary-foreground', 'secondary'],
        ['accent-foreground', 'accent'],
        ['sidebar-foreground', 'sidebar'],
        ['sidebar-primary-foreground', 'sidebar-primary'],
        ['muted-foreground', 'background'],
        ['muted-foreground', 'card'],
        ['muted-foreground', 'muted'],
        ['muted-foreground', 'accent'],
        ['good', 'good-soft'],
        ['warn', 'warn-soft'],
        ['bad', 'bad-soft'],
        ['info', 'info-soft'],
        ['good', 'background'],
        ['bad', 'background'],
    ];

    foreach ($pairs as [$text, $background]) {
        expect(paletteContrast($tokens[$text], $tokens[$background]))
            ->toBeGreaterThanOrEqual(4.5, "{$where}: {$text} on {$background}");
    }
}

it('makes readable text for every accent in the family', function (string $accent) {
    $palette = palette($accent);

    expectReadable($palette['light'], "{$accent} light");
    expectReadable($palette['dark'], "{$accent} dark");
})->with([
    'tracker' => '#c74e25',
    'status' => '#475569',
    'kiln' => '#a21caf',
    'chronos' => '#0e7490',
    'flare' => '#7c3aed',
    'snag' => '#be123c',
    'depot' => '#0b6b4f',
    'ops' => '#2563eb',
    'zero' => '#5558d9',
    'cms' => '#4b3fd0',
    'draft' => '#c2410c',
]);

it('ships readable text in the colourless base', function () {
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');
    $palette = paletteBlocks($css);

    // Its sidebar greys carry a hue, which the sums above do not read.
    $palette['light']['sidebar-foreground'] = '#3f3f46';
    $palette['dark']['sidebar'] = '#18181b';

    expectReadable($palette['light'], 'base light');
    expectReadable($palette['dark'], 'base dark');
});

it('prints every variable the stylesheet has', function () {
    $css = (string) file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');

    // The output is pasted over both blocks, so what it lacks is gone from the app.
    $missing = array_diff(
        array_keys(paletteBlocks($css)['light']),
        array_keys(palette('#475569')['light']),
    );

    expect($missing)->toBe([]);
});

// What the owner saw in the mockups. Close is enough; neon is not.
it('gives a calm dark colour for grey-blue, teal and green', function (string $accent, string $mockup) {
    $channels = fn (string $hex): array => array_map(hexdec(...), str_split(substr($hex, 1), 2));

    $off = array_map(
        fn (int $a, int $b): int => abs($a - $b),
        $channels(palette($accent)['dark']['primary']),
        $channels($mockup),
    );

    expect(max($off))->toBeLessThanOrEqual(20);
})->with([
    'grey-blue' => ['#475569', '#94a3b8'],
    'teal' => ['#0e7490', '#4fb6d0'],
    'green' => ['#0b6b4f', '#5fd0a5'],
]);

it('keeps the icon colour the same in dark mode', function () {
    $palette = palette('#0e7490');

    expect($palette['light']['brand'])->toBe('#0e7490')
        ->and($palette['dark']['brand'])->toBe('#0e7490')
        ->and($palette['dark']['primary'])->not->toBe('#0e7490');
});

it('does not invent a hue for a grey accent', function () {
    $dark = palette('#555555')['dark']['primary'];

    expect(array_unique(str_split(substr($dark, 1), 2)))->toHaveCount(1);
});
