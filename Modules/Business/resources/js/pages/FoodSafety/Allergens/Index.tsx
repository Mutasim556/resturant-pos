import { Head } from '@inertiajs/react';
import { motion } from 'motion/react';
import { Eye, Pencil, Plus, ShieldAlert, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import {
    AllergenAssessmentWorkspace,
    type AllergenGroupItem,
    type AssessmentItem,
    type IngredientOption,
} from '../../../components/AllergenAssessmentWorkspace';
import { AllergenAssessmentDetailsDialog } from '../../../components/AllergenAssessmentDetailsDialog';

interface Props {
    groups: AllergenGroupItem[];
    ingredients: IngredientOption[];
    assessments: AssessmentItem[];
    metrics: {
        regulated_groups: number;
        assessed_ingredients: number;
        unknown_declarations: number;
        cross_contact_risks: number;
    };
}

const GROUP_GRADIENTS: Record<string, string> = {
    celery: 'from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]',
    gluten: 'from-[#FEF3C7] to-[#F5D477] text-[#5C3D0E] dark:from-[#493B18] dark:to-[#675321] dark:text-[#FEF3C7]',
    crustaceans: 'from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]',
    eggs: 'from-[#FCE7F3] to-[#F3B5D5] text-[#6B1D45] dark:from-[#482638] dark:to-[#673A53] dark:text-[#FCE7F3]',
    fish: 'from-[#DBEAFE] to-[#93C5FD] text-[#1E3A8A] dark:from-[#1D3557] dark:to-[#294D78] dark:text-[#DBEAFE]',
    lupin: 'from-[#EDE4FF] to-[#C9B4F5] text-[#3B1E78] dark:from-[#33264C] dark:to-[#51406F] dark:text-[#EDE4FF]',
    milk: 'from-[#DBEAFE] to-[#93C5FD] text-[#1E3A8A] dark:from-[#1D3557] dark:to-[#294D78] dark:text-[#DBEAFE]',
    molluscs: 'from-[#D1FAE5] to-[#86D7B5] text-[#144734] dark:from-[#143D32] dark:to-[#205C47] dark:text-[#D1FAE5]',
    mustard: 'from-[#FEF3C7] to-[#F5D477] text-[#5C3D0E] dark:from-[#493B18] dark:to-[#675321] dark:text-[#FEF3C7]',
    peanuts: 'from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]',
    sesame: 'from-[#E5F0D2] to-[#BAD68D] text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]',
    soybeans: 'from-[#D1FAE5] to-[#86D7B5] text-[#144734] dark:from-[#143D32] dark:to-[#205C47] dark:text-[#D1FAE5]',
    sulphites: 'from-[#EDE4FF] to-[#C9B4F5] text-[#3B1E78] dark:from-[#33264C] dark:to-[#51406F] dark:text-[#EDE4FF]',
    tree_nuts: 'from-[#FFE4D6] to-[#F2AC96] text-[#6B2D1B] dark:from-[#492D25] dark:to-[#694034] dark:text-[#FFE4D6]',
};

export default function AllergensIndex({ groups, ingredients, assessments, metrics }: Props) {
    const [tab, setTab] = useState<'groups' | 'assessments' | 'matrix'>('groups');
    const [createOpen, setCreateOpen] = useState(false);
    const [editingAssessment, setEditingAssessment] = useState<AssessmentItem | null>(null);
    const [viewingAssessment, setViewingAssessment] = useState<AssessmentItem | null>(null);

    const openCreate = () => {
        setEditingAssessment(null);
        setCreateOpen(true);
    };

    const openEdit = (a: AssessmentItem) => {
        setEditingAssessment(a);
        setCreateOpen(true);
    };

    return (
        <>
            <Head title="Allergen Catalogue" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">UK Allergen Catalogue & Assessments</h1>
                        <p className="text-sm text-muted-foreground">
                            Protected 14 regulated UK allergen groups, ingredient-level assessments, and source evidence.
                        </p>
                    </div>
                    <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={openCreate}>
                        <Plus className="mr-1.5 h-4 w-4" /> New Assessment
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Regulated Groups" value={metrics.regulated_groups} icon={ShieldCheck} variant="sage" />
                    <ColorfulMetricCard title="Assessed Ingredients" value={metrics.assessed_ingredients} icon={ShieldCheck} variant="blue" />
                    <ColorfulMetricCard title="Unknown Declarations" value={metrics.unknown_declarations} icon={ShieldAlert} variant="amber" />
                    <ColorfulMetricCard title="Cross-Contact Risks" value={metrics.cross_contact_risks} icon={ShieldAlert} variant="violet" />
                </div>

                <div className="flex flex-wrap gap-2 border-b pb-2">
                    {[
                        { id: 'groups', label: '14 Regulated Groups' },
                        { id: 'assessments', label: `Ingredient Assessments (${assessments.length})` },
                        { id: 'matrix', label: 'Allergen Matrix' },
                    ].map((t) => (
                        <button
                            key={t.id}
                            type="button"
                            onClick={() => setTab(t.id as 'groups' | 'assessments' | 'matrix')}
                            className={`rounded-full px-4 py-1.5 text-xs font-medium transition ${
                                tab === t.id ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                            }`}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                {tab === 'groups' && (
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {groups.map((g) => (
                            <motion.div key={g.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                <div className={`bg-gradient-to-br px-4 py-3 ${GROUP_GRADIENTS[g.code] ?? GROUP_GRADIENTS.celery}`}>
                                    <div className="font-mono text-[11px] uppercase opacity-80">#{g.sort_order} · {g.code}</div>
                                    <div className="text-base font-bold">{g.name}</div>
                                </div>
                                <div className="flex-1 space-y-2 p-4 text-xs">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">Status</span>
                                        <span className="font-medium text-emerald-700 dark:text-emerald-400">Protected UK Statutory</span>
                                    </div>
                                    {g.subtypes && g.subtypes.length > 0 && (
                                        <div className="flex flex-wrap gap-1 pt-1">
                                            {g.subtypes.map((st) => (
                                                <span key={st} className="rounded-full bg-muted px-2 py-0.5 text-[10px]">
                                                    {st}
                                                </span>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </motion.div>
                        ))}
                    </div>
                )}

                {tab === 'assessments' && (
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {assessments.length === 0 ? (
                            <div className="col-span-full rounded-2xl border border-dashed p-8 text-center text-sm text-muted-foreground">
                                No ingredient allergen assessments created yet. Click "New Assessment" to begin.
                            </div>
                        ) : (
                            assessments.map((a) => {
                                const containsCount = a.declarations.filter((d) => d.presence === 'contains').length;
                                const unknownCount = a.declarations.filter((d) => d.presence === 'unknown').length;
                                return (
                                    <div key={a.id} className="rounded-2xl border bg-card p-4 shadow-sm">
                                        <div className="flex items-center justify-between">
                                            <div>
                                                <div className="font-mono text-xs text-muted-foreground">{a.ingredient_code}</div>
                                                <div className="text-base font-bold">{a.ingredient_name}</div>
                                            </div>
                                            <span className="rounded-full bg-muted px-2.5 py-0.5 text-xs capitalize">{a.status}</span>
                                        </div>
                                        <div className="mt-3 grid grid-cols-2 gap-2 text-xs">
                                            <div className="rounded-xl bg-destructive/10 p-2 text-destructive">
                                                <div className="font-bold">{containsCount}</div>
                                                <div>Contains</div>
                                            </div>
                                            <div className="rounded-xl bg-amber-500/10 p-2 text-amber-700 dark:text-amber-300">
                                                <div className="font-bold">{unknownCount}</div>
                                                <div>Unknown</div>
                                            </div>
                                        </div>
                                        <div className="mt-3 flex items-center gap-2 border-t pt-3">
                                            <Button variant="outline" size="sm" className="flex-1 rounded-xl" onClick={() => setViewingAssessment(a)}>
                                                <Eye className="mr-1 h-3.5 w-3.5" /> View
                                            </Button>
                                            <Button size="sm" className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => openEdit(a)}>
                                                <Pencil className="mr-1 h-3.5 w-3.5" /> Edit Draft
                                            </Button>
                                        </div>
                                    </div>
                                );
                            })
                        )}
                    </div>
                )}

                {tab === 'matrix' && (
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full text-left text-xs">
                            <thead className="border-b bg-muted/30">
                                <tr>
                                    <th className="sticky left-0 bg-card px-3 py-2.5 font-semibold">Ingredient</th>
                                    {groups.map((g) => (
                                        <th key={g.id} className="px-2 py-2.5 font-medium">{g.name}</th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {assessments.map((a) => (
                                    <tr key={a.id}>
                                        <td className="sticky left-0 bg-card px-3 py-2 font-semibold">{a.ingredient_name}</td>
                                        {groups.map((g) => {
                                            const dec = a.declarations.find((d) => d.allergen_group_id === g.id);
                                            const pres = dec?.presence ?? 'unknown';
                                            return (
                                                <td key={g.id} className="px-2 py-2 capitalize">
                                                    <span
                                                        className={`rounded-full px-2 py-0.5 text-[10px] font-medium ${
                                                            pres === 'contains'
                                                                ? 'bg-destructive/15 text-destructive'
                                                                : pres === 'verified_absence'
                                                                  ? 'bg-blue-500/15 text-blue-700'
                                                                  : 'bg-muted text-muted-foreground'
                                                        }`}
                                                    >
                                                        {pres.replace('_', ' ')}
                                                    </span>
                                                </td>
                                            );
                                        })}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <AllergenAssessmentWorkspace
                open={createOpen}
                onOpenChange={setCreateOpen}
                groups={groups}
                ingredients={ingredients}
                editingAssessment={editingAssessment}
            />

            <AllergenAssessmentDetailsDialog
                assessment={viewingAssessment}
                open={!!viewingAssessment}
                onOpenChange={(open) => !open && setViewingAssessment(null)}
                onEdit={(a) => openEdit(a)}
            />
        </>
    );
}
