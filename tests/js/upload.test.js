import { describe, expect, it } from 'vitest';
import KoreUpload from '../../resources/js/form/upload.js';

describe('KoreUpload: `accept`', () => {
    const acepta = (accept, name, type) => KoreUpload({})._matchesAccept({ name, type }, accept);

    it('`*/*` acepta cualquier archivo, también sin tipo', () => {
        expect(acepta('*/*', 'a.pdf', 'application/pdf')).toBe(true);
        expect(acepta('*/*', 'LEEME', '')).toBe(true);
    });

    it('lo demás sigue igual', () => {
        expect(acepta('image/*', 'a.png', 'image/png')).toBe(true);
        expect(acepta('image/*,.pdf', 'a.PDF', '')).toBe(true);
        expect(acepta('image/*', 'a.pdf', 'application/pdf')).toBe(false);
    });
});
