export type OpnameItemStatus = { asset_id?: number | null; status: string };

const SCANNED = ['Found', 'Partial', 'Wrong Location'];

// Hitung progres opname: item Missing/Unregistered bukan hasil scan; Unregistered tidak masuk denominator aset terdaftar.
export function opnameProgress(items: OpnameItemStatus[] = []) {
    const expected = items.filter((i) => i.asset_id != null);
    return {
        scanned: expected.filter((i) => SCANNED.includes(i.status)).length,
        total: expected.length,
        missing: expected.filter((i) => i.status === 'Missing').length,
    };
}
