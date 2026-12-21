import axios from 'axios';
import { useAuthStore } from '@/stores/authStore';

const api = axios.create({
    baseURL: process.env.NEXT_PUBLIC_API_URL || 'http://127.0.0.1:8000/api',
    headers: {
        'Accept': 'application/json',
    },
});

// Auto tempel bearer token ke setiap request
api.interceptors.request.use((config) => {
    const token = useAuthStore.getState().token;
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

// Tangani 401 / 403 → auto logout
api.interceptors.response.use(
    (res) => res,
    (err) => {
        if (err.response?.status === 401) {
            useAuthStore.getState().logout();
        }
        return Promise.reject(err);
    }
);

// Ambil pesan error dari respons API (422/403/404) untuk ditampilkan di form
export function apiError(e: unknown): string {
    const x = e as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } };
    const first = x?.response?.data?.errors && Object.values(x.response.data.errors)[0]?.[0];
    return first ?? x?.response?.data?.message ?? 'Terjadi kesalahan.';
}

export default api;
