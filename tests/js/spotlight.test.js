import { beforeEach, expect, test, vi } from 'vitest';
import KoreSpotlight from '../../resources/js/spotlight.js';

let guardado;

beforeEach(() => {
    guardado = {};
    vi.stubGlobal('localStorage', {
        getItem: (k) => guardado[k] ?? null,
        setItem: (k, v) => { guardado[k] = v; },
        removeItem: (k) => { delete guardado[k]; },
    });
});

test('guarda lo que se elige', () => {
    KoreSpotlight([], {}).addToHistory({ id: 'a', name: 'Inicio' });

    expect(JSON.parse(guardado['kore-spotlight-history'])).toMatchObject([{ id: 'a', name: 'Inicio' }]);
});

test('sin recientes no deja rastro en el navegador', () => {
    KoreSpotlight([], { showRecent: false }).addToHistory({ id: 'a', name: 'Inicio' });

    expect(guardado).toEqual({});
});
