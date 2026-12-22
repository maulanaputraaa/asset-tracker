import { describe, expect, it } from 'vitest';
import { opnameProgress } from './opname';

describe('opnameProgress', () => {
    it('item Missing tidak dihitung sudah discan', () => {
        const p = opnameProgress([
            { asset_id: 18, status: 'Found' },
            { asset_id: 19, status: 'Missing' },
        ]);
        expect(p).toEqual({ scanned: 1, total: 2, missing: 1 });
    });

    it('Unregistered di luar denominator; Wrong Location tetap dihitung scan', () => {
        const p = opnameProgress([
            { asset_id: 1, status: 'Wrong Location' },
            { asset_id: null, status: 'Unregistered' },
            { asset_id: 2, status: 'Not Scanned' },
        ]);
        expect(p).toEqual({ scanned: 1, total: 2, missing: 0 });
    });

    it('daftar kosong aman', () => {
        expect(opnameProgress()).toEqual({ scanned: 0, total: 0, missing: 0 });
    });
});
