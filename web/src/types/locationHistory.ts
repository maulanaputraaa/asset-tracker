export type ChangedBy = {
    id: number;
    name: string;
    email: string;
};

export interface LocationHistory {
    id: number;
    asset_id: number;
    from_site_id?: number;
    to_site_id: number;
    from_location_id?: number;
    to_location_id?: number;
    changed_at: string;
    changed_by?: ChangedBy;
    reason: string;
}
