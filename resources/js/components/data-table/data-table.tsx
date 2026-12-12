import { ArrowUpDown } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { EmptyState, ErrorState, LoadingSkeleton } from '@/components/feedback/states';

export interface DataTableColumn<T> {
    key: string;
    header: string;
    sortable?: boolean;
    render: (row: T) => ReactNode;
}

export interface DataTableProps<T extends { id: string | number }> {
    columns: DataTableColumn<T>[];
    data: T[];
    total?: number;
    page?: number;
    pageSize?: 10 | 25 | 50 | 100;
    search?: string;
    loading?: boolean;
    error?: string | null;
    emptyTitle?: string;
    onSearchChange?: (value: string) => void;
    onPageChange?: (page: number) => void;
    onPageSizeChange?: (size: 10 | 25 | 50 | 100) => void;
    onSortChange?: (key: string) => void;
}

export function DataTable<T extends { id: string | number }>({
    columns,
    data,
    total = data.length,
    page = 1,
    pageSize = 10,
    search = '',
    loading = false,
    error = null,
    emptyTitle = 'No records found',
    onSearchChange,
    onPageChange,
    onPageSizeChange,
    onSortChange,
}: DataTableProps<T>) {
    const totalPages = Math.max(1, Math.ceil(total / pageSize));

    return (
        <div className="space-y-4">
            {onSearchChange && (
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Input
                        value={search}
                        onChange={(e) => onSearchChange(e.target.value)}
                        placeholder="Search..."
                        className="max-w-xs"
                    />
                    {onPageSizeChange && (
                        <select
                            aria-label="Rows per page"
                            value={pageSize}
                            onChange={(e) => onPageSizeChange(Number(e.target.value) as 10 | 25 | 50 | 100)}
                            className="h-9 rounded-md border bg-background px-2.5 text-sm"
                        >
                            {[10, 25, 50, 100].map((size) => (
                                <option key={size} value={size}>
                                    {size} / page
                                </option>
                            ))}
                        </select>
                    )}
                </div>
            )}

            {loading ? (
                <LoadingSkeleton rows={5} />
            ) : error ? (
                <ErrorState description={error} />
            ) : data.length === 0 ? (
                <EmptyState title={emptyTitle} />
            ) : (
                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b bg-muted/50 text-xs uppercase text-muted-foreground">
                            <tr>
                                {columns.map((col) => (
                                    <th key={col.key} className="px-4 py-3 font-medium">
                                        {col.sortable && onSortChange ? (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                className="-ml-2 h-7 gap-1"
                                                onClick={() => onSortChange(col.key)}
                                            >
                                                {col.header}
                                                <ArrowUpDown className="h-3.5 w-3.5" />
                                            </Button>
                                        ) : (
                                            col.header
                                        )}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {data.map((row) => (
                                <tr key={row.id} className="hover:bg-muted/30">
                                    {columns.map((col) => (
                                        <td key={col.key} className="px-4 py-3">
                                            {col.render(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            {onPageChange && totalPages > 1 && (
                <div className="flex items-center justify-between text-xs text-muted-foreground">
                    <span>
                        Page {page} of {totalPages} ({total} total)
                    </span>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={page <= 1}
                            onClick={() => onPageChange(page - 1)}
                        >
                            Previous
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={page >= totalPages}
                            onClick={() => onPageChange(page + 1)}
                        >
                            Next
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
