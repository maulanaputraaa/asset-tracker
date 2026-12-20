export * from './asset';
export * from './user';
export * from './transfer';
export * from './locationHistory';
export * from './damageReport';

// Bentuk response paginator Laravel
export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
}
