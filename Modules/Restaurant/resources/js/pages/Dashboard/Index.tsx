import { Head } from '@inertiajs/react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../layouts/RestaurantLayout';
import { restaurantNavigation } from '../../config/navigation';
import type { RestaurantDashboardProps } from '../../types';

export default function DashboardIndex({ module }: RestaurantDashboardProps) {
    return (
        <RestaurantLayout>
            <Head title="Restaurant Dashboard" />
            <div className="flex flex-col gap-6 p-6">
                <PageHeader
                    title="Restaurant Dashboard"
                    description="UK-focused, offline-first, multi-counter Restaurant POS and Administration System."
                    status={<StatusBadge label={`v${module.version} · Initial Setup`} tone="info" />}
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Initial Setup — No Operational Data Configured</CardTitle>
                        <CardDescription>
                            Defaults: {module.currency} · {module.displayLocale} · Schedule {module.scheduleTimezone} · Storage {module.storageTimezone}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="text-sm text-muted-foreground">
                        Live sales, orders, kitchen queues, and stock metrics will appear here once tenancy, menu, and POS modules are implemented in subsequent tasks.
                    </CardContent>
                </Card>

                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {restaurantNavigation.map((group) => (
                        <Card key={group.label}>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm font-medium">{group.label}</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ul className="space-y-1 text-sm text-muted-foreground">
                                    {group.items.map((item) => (
                                        <li key={item.title} className="flex items-center justify-between">
                                            <span>{item.title}</span>
                                            {item.planned ? (
                                                <Badge variant="outline" className="text-xs">Planned</Badge>
                                            ) : (
                                                <Badge variant="default" className="text-xs">Active</Badge>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </RestaurantLayout>
    );
}
