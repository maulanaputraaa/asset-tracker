import { describe, expect, it, vi } from 'vitest';

vi.mock('@/stores/authStore', () => ({
    useAuthStore: { getState: () => ({ token: null, logout: () => {} }) },
}));

import { apiError } from './api';

describe('apiError', () => {
    it('ambil pesan validasi pertama dari errors', () => {
        const e = { response: { data: { message: 'invalid', errors: { name: ['Nama wajib diisi.'], site: ['Site invalid'] } } } };
        expect(apiError(e)).toBe('Nama wajib diisi.');
    });

    it('pakai message kalau tidak ada errors', () => {
        expect(apiError({ response: { data: { message: 'Forbidden' } } })).toBe('Forbidden');
    });

    it('fallback kalau bukan error API', () => {
        expect(apiError(new Error('network'))).toBe('Terjadi kesalahan.');
        expect(apiError(undefined)).toBe('Terjadi kesalahan.');
    });

    it('sembunyikan pesan mentah dari 5xx', () => {
        expect(apiError({ response: { status: 500, data: { message: 'SQLSTATE[42S22] ...' } } }))
            .toBe('Terjadi kesalahan pada server.');
    });
});
