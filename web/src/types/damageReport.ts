// Enum status laporan kerusakan
export type DamageReportStatus = 'Pending' | 'Triage' | 'Done';

// DTO untuk create damage report
export type CreateDamageReportDto = {
    asset_id: number;
    complaint: string;
    photo?: File;
};

// Response dari API
export interface DamageReport {
    id: number;
    asset_id: number;
    tenant_id: number;
    reported_by?: number;
    complaint: string;
    photo_path?: string;
    status: DamageReportStatus;
    created_at: string;
    updated_at: string;
    asset?: {
        id: number;
        asset_code: string;
        name: string;
    };
}
