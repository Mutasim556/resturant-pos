import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Building2, MapPin, Monitor, Users } from 'lucide-react';
import { StatusBadge } from '@/components/shared/status-badge';
import RestaurantLayout from '../../../../../Restaurant/resources/js/layouts/RestaurantLayout';
import type { CounterRecord } from '../../components/CounterCard';

interface CounterShowProps {
    counter: CounterRecord & {
        employee_assignments?: {
            id: string;
            employee?: { id: string; first_name: string; last_name: string; employee_code: string; job_title: string } | null;
        }[];
    };
}

export default function CounterShow({ counter }: CounterShowProps) {
    return (
        <RestaurantLayout
            breadcrumbs={[
                { title: 'Billing Counters', href: '/restaurant/counters' },
                { title: counter.name, href: `/restaurant/counters/${counter.id}` },
            ]}
        >
            <Head title={counter.name} />

            <div className="space-y-6 p-4 md:p-6">
                <Link
                    href="/restaurant/counters"
                    className="inline-flex items-center gap-2 rounded-full border border-border bg-background px-4 py-2 text-xs font-medium hover:bg-muted"
                >
                    <ArrowLeft className="h-3.5 w-3.5" />
                    Back to Billing Counters
                </Link>

                <div className="rounded-3xl border border-border bg-gradient-to-br from-[#DCECC1]/70 to-[#B8D68D]/40 p-6 dark:from-[#263D24] dark:to-[#405C32]">
                    <div className="flex flex-wrap items-center gap-4">
                        <div className="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/80 text-[#1C452C] dark:bg-white/15 dark:text-white">
                            <Monitor className="h-7 w-7" />
                        </div>
                        <div>
                            <div className="flex items-center gap-2.5">
                                <h1 className="text-2xl font-bold">{counter.name}</h1>
                                {counter.is_default && <StatusBadge label="Default" variant="info" />}
                                <StatusBadge label={counter.status} variant={counter.status === 'active' ? 'success' : 'warning'} />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                {counter.code} · {counter.counter_type.replace('_', ' ')}
                            </p>
                        </div>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div className="space-y-2 rounded-2xl border border-border bg-card p-5 text-sm">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Building2 className="h-4 w-4 text-[#2E5A3E]" />
                            Branch & Location
                        </h2>
                        <p className="text-muted-foreground">
                            Branch: <span className="font-medium text-foreground">{counter.branch?.name ?? '—'}</span>
                        </p>
                        <p className="flex items-center gap-2 text-muted-foreground">
                            <MapPin className="h-4 w-4" />
                            {counter.location_description || 'No physical location description'}
                        </p>
                    </div>

                    <div className="space-y-2 rounded-2xl border border-border bg-card p-5 text-sm">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Users className="h-4 w-4 text-[#2E5A3E]" />
                            Assigned Employees ({counter.employee_assignments?.length ?? 0})
                        </h2>
                        {counter.employee_assignments && counter.employee_assignments.length > 0 ? (
                            <ul className="space-y-1 text-muted-foreground">
                                {counter.employee_assignments.map((a) => (
                                    <li key={a.id}>
                                        {a.employee?.first_name} {a.employee?.last_name} ({a.employee?.employee_code})
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="text-muted-foreground">No employees assigned to this counter yet.</p>
                        )}
                    </div>
                </div>
            </div>
        </RestaurantLayout>
    );
}
