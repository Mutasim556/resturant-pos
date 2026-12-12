import { Check, ChevronsUpDown, X } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export interface SelectOption {
    value: string;
    label: string;
    description?: string;
    disabled?: boolean;
}

export interface SearchableSelectProps {
    options: SelectOption[];
    value?: string;
    onChange: (value: string | undefined) => void;
    placeholder?: string;
    searchPlaceholder?: string;
    emptyText?: string;
    disabled?: boolean;
}

export function SearchableSelect({
    options,
    value,
    onChange,
    placeholder = 'Select an option...',
    searchPlaceholder = 'Search...',
    emptyText = 'No results found.',
    disabled = false,
}: SearchableSelectProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');

    const selected = options.find((o) => o.value === value);
    const filtered = options.filter((o) =>
        o.label.toLowerCase().includes(query.trim().toLowerCase()),
    );

    return (
        <div className="relative">
            <Button
                type="button"
                variant="outline"
                role="combobox"
                aria-expanded={open}
                disabled={disabled}
                onClick={() => setOpen((prev) => !prev)}
                className="w-full justify-between font-normal"
            >
                <span className="truncate">{selected ? selected.label : placeholder}</span>
                <span className="flex items-center gap-1">
                    {selected && (
                        <X
                            className="h-3.5 w-3.5 text-muted-foreground hover:text-foreground"
                            onClick={(e) => {
                                e.stopPropagation();
                                onChange(undefined);
                            }}
                        />
                    )}
                    <ChevronsUpDown className="h-4 w-4 opacity-50" />
                </span>
            </Button>

            {open && (
                <div className="absolute z-50 mt-1 w-full rounded-md border bg-popover p-2 text-popover-foreground shadow-md">
                    <Input
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder={searchPlaceholder}
                        className="mb-2 h-8"
                        autoFocus
                    />
                    <div className="max-h-56 overflow-y-auto">
                        {filtered.length === 0 ? (
                            <p className="py-4 text-center text-xs text-muted-foreground">{emptyText}</p>
                        ) : (
                            filtered.map((opt) => (
                                <button
                                    key={opt.value}
                                    type="button"
                                    disabled={opt.disabled}
                                    onClick={() => {
                                        onChange(opt.value);
                                        setOpen(false);
                                        setQuery('');
                                    }}
                                    className="flex w-full items-center justify-between rounded-sm px-2 py-1.5 text-left text-sm hover:bg-accent disabled:opacity-50"
                                >
                                    <div>
                                        <div>{opt.label}</div>
                                        {opt.description && (
                                            <div className="text-xs text-muted-foreground">{opt.description}</div>
                                        )}
                                    </div>
                                    {opt.value === value && <Check className="h-4 w-4" />}
                                </button>
                            ))
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
