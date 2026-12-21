import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '@/lib/api';
import type { Paginated } from '@/types';
import type { CreateDamageReportDto, DamageReport } from '@/types/damageReport';

export function useDamageReports() {
    return useQuery({
        queryKey: ['damage-reports'],
        queryFn: async () => (await api.get<Paginated<DamageReport>>('/damage-reports')).data,
        refetchOnWindowFocus: false,
    });
}

export function useCreateDamageReport() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async (data: CreateDamageReportDto) => {
            const fd = new FormData();
            fd.append('asset_id', String(data.asset_id));
            fd.append('complaint', data.complaint);
            if (data.photo) fd.append('photo', data.photo);
            return (await api.post<DamageReport>('/damage-reports', fd)).data;
        },
        onSuccess: () => qc.invalidateQueries({ queryKey: ['damage-reports'] }),
    });
}

export function useUpdateDamageReport() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async ({ id, status, technician_id }: { id: number; status: string; technician_id?: number }) =>
            (await api.patch<DamageReport>(`/damage-reports/${id}`, { status, technician_id })).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['damage-reports'] }),
    });
}
