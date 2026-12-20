import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '@/lib/api';
import type { Paginated } from '@/types';
import type { Transfer, TransferFormValues } from '@/types/transfer';
import type { LocationHistory } from '@/types/locationHistory';

export function useTransfers(filters: { status?: string } = {}) {
    return useQuery({
        queryKey: ['transfers', filters],
        queryFn: async () =>
            (await api.get<Paginated<Transfer>>('/transfers', { params: filters })).data,
        refetchOnWindowFocus: false,
    });
}

export function useCreateTransfer() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async (data: TransferFormValues) => (await api.post('/transfers', data)).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['transfers'] }),
    });
}

export function useUpdateTransfer() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async ({ id, ...data }: { id: number; status?: string; reason?: string }) =>
            (await api.patch(`/transfers/${id}`, data)).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['transfers'] }),
    });
}

export function useDispatchTransfer() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async (id: number) => (await api.post(`/transfers/${id}/dispatch`)).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['transfers'] }),
    });
}

export function useReceiveTransfer() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async (id: number) => (await api.post(`/transfers/${id}/receive`)).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['transfers'] }),
    });
}

export function useLocationHistories(assetId?: number) {
    return useQuery({
        queryKey: ['location-histories', assetId],
        queryFn: async () =>
            (await api.get<Paginated<LocationHistory>>('/location-histories', {
                params: assetId ? { asset_id: assetId } : {},
            })).data,
        refetchOnWindowFocus: false,
    });
}
