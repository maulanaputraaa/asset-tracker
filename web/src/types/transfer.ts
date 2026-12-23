export interface Transfer {
    id: number;
    status: string; // Draft | Approved | In Transit | Received
    reason?: string;
    from_site_id: number;
    to_site_id: number;
    to_location_id?: number;
    dispatched_at?: string;
    received_at?: string;
    requires_approval?: boolean;
    asset?: {
        id: number;
        asset_code: string;
        name: string;
        status: string;
    };
}

export interface TransferFormValues {
    asset_ids: number[];
    from_site_id: number;
    to_site_id: number;
    to_location_id?: number;
    reason: string;
}
