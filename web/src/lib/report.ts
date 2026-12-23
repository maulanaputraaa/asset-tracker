import api from './api';

export type ReportType = 'assets' | 'costs' | 'workorders';

// Laporan dibuat async di queue worker; poll status lalu unduh file.
export async function downloadReport(type: ReportType, format: 'pdf' | 'excel', params?: Record<string, unknown>) {
    const { data } = await api.post(`/reports/${type}/${format}`, params ?? {});
    const id = data.id as string;

    for (let i = 0; i < 60; i++) {
        await new Promise((r) => setTimeout(r, 1000));
        const st = (await api.get<{ status: string }>(`/reports/exports/${id}`)).data;
        if (st.status === 'done') {
            const file = await api.get(`/reports/exports/${id}/download`, { responseType: 'blob' });
            const url = URL.createObjectURL(file.data as Blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `${type}-${format === 'excel' ? 'xlsx' : 'pdf'}`;
            a.click();
            URL.revokeObjectURL(url);
            return;
        }
    }
    throw new Error('Laporan belum selesai diproses. Coba lagi.');
}
