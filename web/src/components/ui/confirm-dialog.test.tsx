import { describe, expect, it, vi } from 'vitest';
import { fireEvent, render, screen } from '@testing-library/react';
import { ConfirmDialog } from './confirm-dialog';

describe('ConfirmDialog', () => {
    it('tidak render konten saat tertutup', () => {
        render(
            <ConfirmDialog open={false} title="Hapus aset?" onConfirm={() => {}} onOpenChange={() => {}} />
        );
        expect(screen.queryByText('Hapus aset?')).toBeNull();
    });

    it('menampilkan judul & memanggil onConfirm', () => {
        const onConfirm = vi.fn();
        render(
            <ConfirmDialog
                open
                title="Hapus aset?"
                description="Tindakan ini tidak bisa dibatalkan."
                confirmLabel="Hapus"
                onConfirm={onConfirm}
                onOpenChange={() => {}}
            />
        );
        expect(screen.getByText('Hapus aset?')).toBeTruthy();
        expect(screen.getByText('Tindakan ini tidak bisa dibatalkan.')).toBeTruthy();
        fireEvent.click(screen.getByRole('button', { name: 'Hapus' }));
        expect(onConfirm).toHaveBeenCalledTimes(1);
    });

    it('tombol batal memanggil onOpenChange(false)', () => {
        const onOpenChange = vi.fn();
        render(
            <ConfirmDialog open title="Hapus?" onConfirm={() => {}} onOpenChange={onOpenChange} />
        );
        fireEvent.click(screen.getByRole('button', { name: 'Batal' }));
        expect(onOpenChange).toHaveBeenCalledWith(false);
    });
});
