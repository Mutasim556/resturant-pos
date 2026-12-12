import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Star } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { ConfirmationDialog } from '@/components/dialogs/confirmation-dialog';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface BranchDetail {
    id: string;
    code: string;
    name: string;
    display_name: string;
    address_line_1: string | null;
    city: string | null;
    postcode: string | null;
    country: string;
    timezone: string;
    status: string;
    trading_status: string;
    is_main_branch: boolean;
    version: number;
}

export default function BranchShow({ branch }: { branch: BranchDetail }) {
    const [archiveConfirmOpen, setArchiveConfirmOpen] = useState(false);

    const form = useForm({
        name: branch.name,
        display_name: branch.display_name,
        address_line_1: branch.address_line_1 ?? '',
        city: branch.city ?? '',
        postcode: branch.postcode ?? '',
        country: branch.country,
        timezone: branch.timezone,
        version: branch.version,
    });

    const handleSave = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch(`/restaurant/branches/${branch.id}`, {
            preserveScroll: true,
            onSuccess: () => toast.success('Branch details updated.'),
            onError: () => toast.error('Failed to update branch details.'),
        });
    };

    return (
        <>
            <Head title={branch.display_name} />
            <div className="flex flex-1 flex-col gap-5 bg-[#FAF8F3] p-6 text-[#20251F] dark:bg-[#0D120E] dark:text-[#EFF3E9]">
                <div>
                    <Link href="/restaurant/branches" className="inline-flex items-center gap-1.5 text-xs font-medium text-[#73776C] hover:underline">
                        <ArrowLeft className="h-3.5 w-3.5" />
                        Back to Branches
                    </Link>
                </div>

                <PageHeader
                    title={branch.display_name}
                    description={`Code: ${branch.code} · Timezone: ${branch.timezone}`}
                    status={
                        <div className="flex gap-2">
                            <StatusBadge label={branch.status} tone={branch.status === 'active' ? 'success' : 'warning'} />
                            <StatusBadge label={branch.trading_status} tone={branch.trading_status === 'OPEN' ? 'success' : 'neutral'} />
                            {branch.is_main_branch && <StatusBadge label="Main Branch" tone="info" />}
                        </div>
                    }
                    secondaryActions={
                        <div className="flex flex-wrap gap-2">
                            {!branch.is_main_branch && branch.status !== 'archived' && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.post(`/restaurant/branches/${branch.id}/set-main`, {}, {
                                            onSuccess: () => toast.success('Main branch updated.'),
                                        })
                                    }
                                    className="gap-1.5 rounded-full"
                                >
                                    <Star className="h-3.5 w-3.5" />
                                    Set as Main
                                </Button>
                            )}
                            {branch.status === 'archived' ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.post(`/restaurant/branches/${branch.id}/restore`, {}, {
                                            onSuccess: () => toast.success('Branch restored.'),
                                        })
                                    }
                                    className="rounded-full"
                                >
                                    Restore
                                </Button>
                            ) : (
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="sm"
                                    onClick={() => setArchiveConfirmOpen(true)}
                                    className="rounded-full"
                                >
                                    Archive
                                </Button>
                            )}
                        </div>
                    }
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Branch Details</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleSave} className="grid gap-4 md:grid-cols-2">
                            <div className="grid gap-1.5">
                                <Label htmlFor="name">Branch Name</Label>
                                <Input id="name" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="postcode">Postcode</Label>
                                <Input id="postcode" value={form.data.postcode} onChange={(e) => form.setData('postcode', e.target.value)} />
                            </div>
                            <div className="md:col-span-2 flex justify-end">
                                <Button type="submit" disabled={form.processing} className="rounded-full">
                                    Save Changes
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>

            <ConfirmationDialog
                open={archiveConfirmOpen}
                onOpenChange={setArchiveConfirmOpen}
                title="Archive this branch?"
                description="Archiving preserves historical records while hiding this branch from active operations. You can restore it later."
                confirmLabel="Archive Branch"
                destructive
                onConfirm={() => {
                    router.post(`/restaurant/branches/${branch.id}/archive`, {}, {
                        onSuccess: () => {
                            setArchiveConfirmOpen(false);
                            toast.success('Branch archived.');
                        },
                        onError: () => toast.error('Failed to archive branch.'),
                    });
                }}
            />
        </>
    );
}
