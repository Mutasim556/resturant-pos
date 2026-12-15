import { motion, AnimatePresence } from 'motion/react';
import { Pencil, Trash2, UtensilsCrossed } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { RecipeItem } from './RecipeFormWorkspace';

interface Props {
    recipe: RecipeItem | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onEdit: (recipe: RecipeItem) => void;
    onArchive: (recipe: RecipeItem) => void;
}

const TABS = [
    { id: 'overview', label: 'Overview' },
    { id: 'ingredients', label: 'Ingredients' },
    { id: 'preparation', label: 'Preparation' },
    { id: 'modifiers', label: 'Modifiers' },
    { id: 'allergens', label: 'Allergens' },
    { id: 'versions', label: 'Versions' },
] as const;

type TabId = (typeof TABS)[number]['id'];

export function RecipeDetailsDialog({ recipe, open, onOpenChange, onEdit, onArchive }: Props) {
    const [tab, setTab] = useState<TabId>('overview');

    if (!recipe) return null;

    const unknownCount = recipe.propagated_allergens.filter((a) => a.presence === 'unknown').length;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90dvh] w-[96vw] max-w-[1150px] flex-col gap-0 overflow-hidden p-0 sm:max-w-[1150px]">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle>Recipe Details — {recipe.name}</DialogTitle>
                </DialogHeader>

                <div className="flex-1 space-y-6 overflow-y-auto p-6">
                    <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] p-6 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                        <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full border border-white/30 bg-white/10" />
                        <div className="relative flex items-center gap-4">
                            <div className="flex h-16 w-16 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                <UtensilsCrossed className="h-8 w-8" />
                            </div>
                            <div>
                                <div className="text-xs font-medium capitalize opacity-85">
                                    {recipe.target_type} recipe · Version {recipe.version_number}
                                </div>
                                <h2 className="mt-1 text-2xl font-bold">{recipe.name}</h2>
                                <div className="mt-0.5 text-xs capitalize opacity-85">{recipe.status} configuration</div>
                            </div>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <ColorfulMetricCard title="Ingredients" value={recipe.ingredients.length} icon={UtensilsCrossed} variant="sage" />
                        <ColorfulMetricCard title="Yield" value={1} icon={UtensilsCrossed} variant="blue" />
                        <ColorfulMetricCard title="Unknown Findings" value={unknownCount} icon={UtensilsCrossed} variant="amber" />
                        <ColorfulMetricCard title="Recipe Version" value={recipe.version_number} icon={UtensilsCrossed} variant="violet" />
                    </div>

                    <div className="flex flex-wrap gap-2 border-b pb-2">
                        {TABS.map((t) => (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => setTab(t.id)}
                                className={`rounded-full px-4 py-1.5 text-xs font-medium transition ${
                                    tab === t.id ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                {t.label}
                            </button>
                        ))}
                    </div>

                    <AnimatePresence mode="wait">
                        {tab === 'overview' && (
                            <motion.div key="ov" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2 rounded-2xl border p-4 text-sm">
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Recipe Name</span><span className="font-semibold">{recipe.name}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Target Type</span><span className="capitalize">{recipe.target_type}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Version</span><span>v{recipe.version_number}</span></div>
                                <div className="flex justify-between border-b pb-2"><span className="text-muted-foreground">Status</span><span className="capitalize">{recipe.status}</span></div>
                                <div className="flex justify-between"><span className="text-muted-foreground">Ingredient Count</span><span>{recipe.ingredients.length}</span></div>
                            </motion.div>
                        )}
                        {tab === 'ingredients' && (
                            <motion.div key="ing" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="space-y-2">
                                {recipe.ingredients.map((ri) => (
                                    <div key={ri.id} className="flex justify-between rounded-2xl border p-3 text-sm">
                                        <span className="font-semibold">{ri.ingredient_name}</span>
                                        <span>{ri.quantity} {ri.unit_code} ({ri.canonical_quantity} {ri.canonical_unit})</span>
                                    </div>
                                ))}
                            </motion.div>
                        )}
                        {tab === 'preparation' && (
                            <motion.div key="pr" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                Preparation notes and shared-equipment cross-contact references.
                            </motion.div>
                        )}
                        {tab === 'modifiers' && (
                            <motion.div key="md" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground">
                                Modifier ingredient additions, removals, and substitutions.
                            </motion.div>
                        )}
                        {tab === 'allergens' && (
                            <motion.div key="al" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                {recipe.propagated_allergens.map((a) => (
                                    <div key={a.allergen_group_id} className="flex items-center justify-between rounded-xl border p-2.5 text-xs">
                                        <span className="font-medium">{a.name}</span>
                                        <span className="rounded-full bg-muted px-2.5 py-0.5 capitalize">{a.presence.replace('_', ' ')}</span>
                                    </div>
                                ))}
                            </motion.div>
                        )}
                        {tab === 'versions' && (
                            <motion.div key="vr" initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0, y: -6 }} className="rounded-2xl border p-4 text-sm">
                                Total versions: <strong>{recipe.versions_count}</strong> (Current: <strong>v{recipe.version_number}</strong>).
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>

                <div className="flex items-center justify-between border-t bg-background px-6 py-3.5">
                    {recipe.status !== 'archived' ? (
                        <Button variant="outline" className="rounded-full border-destructive/40 text-destructive" onClick={() => { onOpenChange(false); onArchive(recipe); }}>
                            <Trash2 className="mr-1.5 h-4 w-4" /> Archive
                        </Button>
                    ) : <div />}
                    <div className="flex items-center gap-2">
                        {recipe.status !== 'archived' && (
                            <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => { onOpenChange(false); onEdit(recipe); }}>
                                <Pencil className="mr-1.5 h-4 w-4" /> Edit Draft
                            </Button>
                        )}
                        <Button variant="outline" className="rounded-full" onClick={() => onOpenChange(false)}>Close</Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}
