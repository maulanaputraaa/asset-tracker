import { describe, expect, it, vi } from 'vitest';
import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { useForm } from 'react-hook-form';
import { SelectBox, SelectField } from './select-field';

const options = [
    { value: '1', label: 'Site A' },
    { value: '2', label: 'Site B' },
];

function triggerText(container: HTMLElement) {
    return container.querySelector('[data-slot="select-trigger"]')?.textContent ?? '';
}

describe('SelectBox', () => {
    it('menampilkan placeholder saat nilai kosong', () => {
        const { container } = render(<SelectBox options={options} placeholder="Pilih site" ariaLabel="Site" />);
        expect(triggerText(container)).toContain('Pilih site');
    });

    it('menampilkan label opsi terpilih', () => {
        const { container } = render(<SelectBox options={options} value="2" ariaLabel="Site" />);
        expect(triggerText(container)).toContain('Site B');
    });
});

function FormHarness({ onValue }: { onValue: (v: string) => void }) {
    const { control, handleSubmit } = useForm<{ site_id: string }>({
        defaultValues: { site_id: '1' },
    });
    return (
        <form onSubmit={handleSubmit((d) => onValue(d.site_id))}>
            <SelectField control={control} name="site_id" options={options} placeholder="Pilih site" ariaLabel="Site" />
            <button type="submit">Kirim</button>
        </form>
    );
}

describe('SelectField', () => {
    it('terhubung ke react-hook-form (default value + submit)', async () => {
        const onValue = vi.fn();
        const { container } = render(<FormHarness onValue={onValue} />);
        expect(triggerText(container)).toContain('Site A');
        fireEvent.click(screen.getByRole('button', { name: 'Kirim' }));
        await waitFor(() => expect(onValue).toHaveBeenCalledWith('1'));
    });
});
