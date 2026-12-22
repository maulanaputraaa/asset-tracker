'use client';

import { Controller, type Control, type FieldValues, type Path } from 'react-hook-form';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from './select';

export type SelectOption = { value: string; label: string };

const triggerClass =
    'h-9 w-full rounded-md border border-input bg-card px-3 text-sm text-foreground';

type InnerProps = {
    value?: string;
    onChange?: (v: string) => void;
    options: SelectOption[];
    placeholder?: string;
    className?: string;
    ariaLabel?: string;
    id?: string;
    disabled?: boolean;
};

function Inner({ value, onChange, options, placeholder, className, ariaLabel, id, disabled }: InnerProps) {
    const items = Object.fromEntries(options.map((o) => [o.value, o.label]));
    return (
        <Select
            items={items}
            value={value === '' || value == null ? null : value}
            onValueChange={(v) => onChange?.((v as string | null) ?? '')}
            disabled={disabled}
        >
            <SelectTrigger
                className={className ? `${triggerClass} ${className}` : triggerClass}
                aria-label={ariaLabel}
                id={id}
            >
                <SelectValue placeholder={placeholder} />
            </SelectTrigger>
            <SelectContent>
                {options.map((o) => (
                    <SelectItem key={o.value} value={o.value}>
                        {o.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

/** Controlled select (filter bar, dsb.) */
export function SelectBox(props: InnerProps) {
    return <Inner {...props} />;
}

/** Select terikat react-hook-form */
export function SelectField<T extends FieldValues>({
    control,
    name,
    ...rest
}: Omit<InnerProps, 'value' | 'onChange'> & { control: Control<T>; name: Path<T> }) {
    return (
        <Controller
            control={control}
            name={name}
            render={({ field }) => (
                <Inner {...rest} value={(field.value as string | undefined) ?? ''} onChange={field.onChange} />
            )}
        />
    );
}
