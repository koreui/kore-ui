<?php

use Symfony\Component\Finder\Finder;

/**
 * Safari del iPhone hace zoom al enfocar un campo con letra de menos de 16 px, y
 * no lo deshace al salir. Los campos `sm` y `md` son de 12 y 14 px: con un
 * puntero táctil suben a 16 (`pointer-coarse:text-base`) y con ratón se quedan
 * como están.
 */
it('un campo de texto lleva 16 px con puntero táctil, sea del tamaño que sea', function (string $etiqueta, string $size) {
    $html = (string) $this->blade("<x-kore::{$etiqueta} name=\"campo\" label=\"Campo\" size=\"{$size}\" />");

    expect($html)->toContain('pointer-coarse:text-base');
})->with(['input', 'textarea', 'number', 'password', 'select', 'datepicker', 'time-picker', 'color-picker', 'tag-input', 'maskable mask="99"'])
    ->with(['sm', 'md']);

/**
 * Cepo para el próximo campo: una clase con las trazas de un control de texto y
 * letra pequeña que no declara su tamaño táctil.
 */
it('ninguna vista deja un control con letra pequeña sin su tamaño táctil', function () {
    $problemas = [];

    foreach (Finder::create()->files()->in(__DIR__.'/../../resources/views')->name('*.blade.php') as $vista) {
        foreach (preg_split('/\R/', $vista->getContents()) as $n => $linea) {
            $control = preg_match('/kore-control(?!-)|outline-none/', $linea) || preg_match('/=> .text-(xs|sm) py-(1\.5|2) px-(2\.5|3)\b/', $linea);

            if ($control && preg_match('/(?<![:\w-])text-(xs|sm|\[0\.8125rem\])(?![\w-])/', $linea) && ! str_contains($linea, 'pointer-coarse:text-base') && ! str_contains($linea, '<button')) {
                $problemas[] = $vista->getRelativePathname().':'.($n + 1).'  '.trim($linea);
            }
        }
    }

    expect($problemas)->toBe([]);
});
