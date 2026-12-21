import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import api from '@/lib/api';
import type { Paginated } from '@/types';

export interface WorkOrder {
    id: number;
    asset_id: number;
    type: string;
    title: string;
    status: string;
    priority?: string;
    estimated_cost?: number;
    actual_cost?: number;
    due_date?: string;
    started_at?: string;
    completed_at?: string;
    asset?: { id: number; asset_code: string; name: string };
}

export interface CreateWorkOrderDto {
    asset_id: number;
    type: 'Preventive' | 'Corrective' | 'Inspection';
    title: string;
    priority?: 'low' | 'medium' | 'high' | 'urgent';
    due_date?: string;
    technician_id?: number;
}

export function useWorkOrders(filters: { status?: string } = {}) {
    return useQuery({
        queryKey: ['work-orders', filters],
        queryFn: async () =>
            (await api.get<Paginated<WorkOrder>>('/work-orders', { params: filters })).data,
        refetchOnWindowFocus: false,
    });
}

export function useCreateWorkOrder() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async (data: CreateWorkOrderDto) => (await api.post<WorkOrder>('/work-orders', data)).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['work-orders'] }),
    });
}

export function useUpdateWorkOrder() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async ({ id, status }: { id: number; status: string }) =>
            (await api.patch(`/work-orders/${id}`, { status })).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['work-orders'] }),
    });
}

export function useStartWorkOrder() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async (id: number) => (await api.post(`/work-orders/${id}/start`)).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['work-orders'] }),
    });
}

export function useCompleteWorkOrder() {
    const qc = useQueryClient();
    return useMutation({
        mutationFn: async ({ id, actual_cost, actual_hours }: { id: number; actual_cost?: number; actual_hours?: number }) =>
            (await api.post(`/work-orders/${id}/complete`, { actual_cost, actual_hours })).data,
        onSuccess: () => qc.invalidateQueries({ queryKey: ['work-orders'] }),
    });
}
