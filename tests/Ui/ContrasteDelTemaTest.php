<?php

/**
 * Contraste WCAG de la paleta, calculado desde los tokens de `kore-theme.css`.
 *
 * La medida de verdad —con el navegador componiendo capas— está en
 * `demo/e2e/specs/50-presentacion-color.spec.js`. Esta corre con el resto de la
 * suite y avisa en cuanto alguien mueve un token por debajo de 4,5.
 */

/** Los tokens `--kore-*: oklch(...)` de un tema, con el claro de base. */
function tokensDelTema(string $tema): array
{
    $css = file_get_contents(__DIR__.'/../../resources/css/kore-theme.css');
    [$claro, $oscuro] = explode('.dark, [data-theme="dark"] {', $css, 2);
    $oscuro = substr($oscuro, 0, strpos($oscuro, "\n  }"));

    $leer = function (string $trozo): array {
        preg_match_all('/^\s*--kore-([\w-]+):\s*oklch\(([\d.]+) ([\d.]+) ([\d.]+)\);/m', $trozo, $m, PREG_SET_ORDER);

        return array_column(array_map(fn ($x) => [$x[1], [(float) $x[2], (float) $x[3], (float) $x[4]]], $m), 1, 0);
    };

    return $tema === 'claro' ? $leer($claro) : array_merge($leer($claro), $leer($oscuro));
}

/** oklch → sRGB recortado a la gama, como lo pinta el navegador (0–1 con gamma). */
function aRgb(array $oklch): array
{
    [$l, $c, $h] = $oklch;
    $a = $c * cos(deg2rad($h));
    $b = $c * sin(deg2rad($h));
    $L = ($l + 0.3963377774 * $a + 0.2158037573 * $b) ** 3;
    $M = ($l - 0.1055613458 * $a - 0.0638541728 * $b) ** 3;
    $S = ($l - 0.0894841775 * $a - 1.2914855480 * $b) ** 3;

    return array_map(function ($v) {
        $v = min(1, max(0, $v));

        return $v <= 0.0031308 ? 12.92 * $v : 1.055 * $v ** (1 / 2.4) - 0.055;
    }, [
        4.0767416621 * $L - 3.3077115913 * $M + 0.2309699292 * $S,
        -1.2684380046 * $L + 2.6097574011 * $M - 0.3413193965 * $S,
        -0.0041960863 * $L - 0.7034186147 * $M + 1.7076147010 * $S,
    ]);
}

function contraste(array $uno, array $otro): float
{
    $luz = fn (array $rgb) => array_sum(array_map(
        fn ($v, $peso) => $peso * ($v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4),
        $rgb,
        [0.2126, 0.7152, 0.0722],
    ));
    [$a, $b] = [$luz($uno), $luz($otro)];

    return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
}

function tinte(array $color, float $alfa, array $fondo): array
{
    return array_map(fn ($c, $f) => $c * $alfa + $f * (1 - $alfa), $color, $fondo);
}

it('el texto de un sólido se lee, también con el ratón encima', function (string $tema, string $color) {
    $t = tokensDelTema($tema);
    [$l, $c, $h] = $t[$color];

    expect(contraste(aRgb($t["{$color}-fg"]), aRgb($t[$color])))->toBeGreaterThanOrEqual(4.5)
        // `--color-kore-*-hover`: el color base al 90 % con negro, en oklab.
        ->and(contraste(aRgb($t["{$color}-fg"]), aRgb([$l * .9, $c * .9, $h])))->toBeGreaterThanOrEqual(4.5);
})->with(['claro', 'oscuro'])->with(['primary', 'destructive', 'success', 'warning', 'info']);

it('el color como texto se lee sobre su propio tinte', function (string $tema, string $color) {
    $t = tokensDelTema($tema);

    foreach (['bg', 'surface'] as $fondo) {
        foreach ([.1, .2] as $alfa) {
            expect(contraste(aRgb($t["{$color}-text"]), tinte(aRgb($t[$color]), $alfa, aRgb($t[$fondo]))))
                ->toBeGreaterThanOrEqual(4.5, "{$color}-text al {$alfa} sobre {$fondo} ({$tema})");
        }
    }
})->with(['claro', 'oscuro'])->with(['primary', 'destructive', 'success', 'warning', 'info']);

it('los textos neutros se leen sobre sus fondos', function (string $tema) {
    $t = tokensDelTema($tema);

    foreach ([['muted-fg', 'bg'], ['muted-fg', 'surface'], ['muted-fg', 'field'], ['muted-fg', 'muted'], ['fg', 'input']] as [$texto, $fondo]) {
        expect(contraste(aRgb($t[$texto]), aRgb($t[$fondo])))->toBeGreaterThanOrEqual(4.5, "{$texto} sobre {$fondo} ({$tema})");
    }
})->with(['claro', 'oscuro']);

it('ninguna vista transparenta un sólido al pasar el ratón: en claro lo aclara', function () {
    $vistas = glob(__DIR__.'/../../resources/views/{*,*/*,*/*/*,*/*/*/*}.blade.php', GLOB_BRACE);
    $malas = array_filter($vistas, fn ($v) => preg_match('/hover:bg-kore-(primary|destructive|success|warning|info)\/90/', file_get_contents($v)));

    expect($vistas)->not->toBeEmpty()->and(array_values($malas))->toBe([]);
});
