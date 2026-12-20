import { useQuery } from '@tanstack/react-query';
import api from '@/lib/api';
import type { AssetCategory, Department, Location, Site, Vendor } from '@/types';

export function useCategories() {
    return useQuery({
        queryKey: ['categories'],
        queryFn: async () => (await api.get<AssetCategory[]>('/categories')).data,
        refetchOnWindowFocus: false,
    });
}

export function useVendors() {
    return useQuery({
        queryKey: ['vendors'],
        queryFn: async () => (await api.get<Vendor[]>('/vendors')).data,
        refetchOnWindowFocus: false,
    });
}

export function useLocations(siteId?: number) {
    return useQuery({
        queryKey: ['locations', siteId],
        queryFn: async () =>
            (await api.get<Location[]>('/locations', { params: siteId ? { site_id: siteId } : {} })).data,
        refetchOnWindowFocus: false,
    });
}

export function useDepartments() {
    return useQuery({
        queryKey: ['departments'],
        queryFn: async () => (await api.get<Department[]>('/departments')).data,
        refetchOnWindowFocus: false,
    });
}

export function useSites() {
    return useQuery({
        queryKey: ['sites'],
        queryFn: async () => (await api.get<Site[]>('/sites')).data,
        refetchOnWindowFocus: false,
    });
}

export function usePendingApprovals() {
    return useQuery({
        queryKey: ['approvals', 'pending'],
        queryFn: async () => (await api.get<unknown[]>('/approvals/pending')).data,
        refetchOnWindowFocus: false,
    });
}
