import { Head, router } from '@inertiajs/react';
import { motion } from 'motion/react';
import { Eye, Pencil, Plus, RotateCcw, Search, Trash2, UtensilsCrossed } from 'lucide-react';
import { useState } from 'react';
import { ColorfulMetricCard } from '@/components/shared/colorful-metric-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { RecipeFormWorkspace, type RecipeItem } from '../../../components/RecipeFormWorkspace';
import { RecipeDetailsDialog } from '../../../components/RecipeDetailsDialog';

interface Props {
    recipes: RecipeItem[];
    products: Array<{ id: string; name: string; sku: string }>;
    ingredients: Array<{ id: string; name: string; code: string; dimension: string; canonical_unit: string }>;
    metrics: {
        total_recipes: number;
        complete_recipes: number;
        unknown_findings: number;
        archived_recipes: number;
    };
}

export default function RecipesIndex({ recipes, products, ingredients, metrics }: Props) {
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState<'all' | 'active' | 'draft' | 'archived'>('all');
    const [viewMode, setViewMode] = useState<'cards' | 'table'>('cards');

    const [formOpen, setFormOpen] = useState(false);
    const [editingRecipe, setEditingRecipe] = useState<RecipeItem | null>(null);
    const [viewingRecipe, setViewingRecipe] = useState<RecipeItem | null>(null);

    const openCreate = () => {
        setEditingRecipe(null);
        setFormOpen(true);
    };

    const openEdit = (r: RecipeItem) => {
        setEditingRecipe(r);
        setFormOpen(true);
    };

    const filtered = recipes.filter((r) => {
        if (statusFilter === 'archived' && r.status !== 'archived') return false;
        if (statusFilter !== 'archived' && r.status === 'archived') return false;
        if (statusFilter === 'active' && r.status !== 'active') return false;
        if (statusFilter === 'draft' && r.status !== 'draft') return false;
        if (search && !r.name.toLowerCase().includes(search.toLowerCase())) return false;
        return true;
    });

    return (
        <>
            <Head title="Recipes & Allergen Propagation" />
            <div className="space-y-6 p-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Recipes & Allergen Propagation</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage versioned ingredient recipes and conservative 14-group UK allergen propagation.
                        </p>
                    </div>
                    <Button className="rounded-full bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={openCreate}>
                        <Plus className="mr-1.5 h-4 w-4" /> Add Recipe
                    </Button>
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <ColorfulMetricCard title="Total Recipes" value={metrics.total_recipes} icon={UtensilsCrossed} variant="sage" />
                    <ColorfulMetricCard title="Complete Recipes" value={metrics.complete_recipes} icon={UtensilsCrossed} variant="emerald" />
                    <ColorfulMetricCard title="Unknown Findings" value={metrics.unknown_findings} icon={UtensilsCrossed} variant="amber" />
                    <ColorfulMetricCard title="Archived" value={metrics.archived_recipes} icon={UtensilsCrossed} variant="violet" />
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border bg-card p-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <div className="relative">
                            <Search className="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                            <Input className="w-56 rounded-full pl-9" placeholder="Search recipes..." value={search} onChange={(e) => setSearch(e.target.value)} />
                        </div>
                        {(['all', 'active', 'draft', 'archived'] as const).map((st) => (
                            <button
                                key={st}
                                type="button"
                                onClick={() => setStatusFilter(st)}
                                className={`rounded-full px-3 py-1.5 text-xs font-medium capitalize ${
                                    statusFilter === st ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                {st}
                            </button>
                        ))}
                    </div>
                    <div className="flex items-center gap-1 rounded-full border p-1">
                        {(['cards', 'table'] as const).map((m) => (
                            <button
                                key={m}
                                type="button"
                                onClick={() => setViewMode(m)}
                                className={`rounded-full px-3 py-1 text-xs font-medium capitalize ${
                                    viewMode === m ? 'bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]' : 'text-muted-foreground'
                                }`}
                            >
                                {m}
                            </button>
                        ))}
                    </div>
                </div>

                {viewMode === 'cards' ? (
                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                        {filtered.map((r) => {
                            const containsCount = r.propagated_allergens.filter((a) => a.presence === 'contains').length;
                            const unknownCount = r.propagated_allergens.filter((a) => a.presence === 'unknown').length;
                            return (
                                <motion.div key={r.id} whileHover={{ y: -2 }} className="flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm">
                                    <div className="flex items-center justify-between bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] px-5 py-4 text-[#203D24] dark:from-[#263D24] dark:to-[#405C32] dark:text-[#DCECC1]">
                                        <div className="flex items-center gap-3">
                                            <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/50 dark:bg-black/20">
                                                <UtensilsCrossed className="h-5 w-5" />
                                            </div>
                                            <div>
                                                <div className="text-[11px] uppercase opacity-80">{r.target_type} recipe · Version {r.version_number}</div>
                                                <div className="text-lg font-bold">{r.name}</div>
                                            </div>
                                        </div>
                                        <span className="rounded-full bg-white/60 px-2.5 py-0.5 text-xs font-medium capitalize dark:bg-black/25">{r.status}</span>
                                    </div>
                                    <div className="flex-1 space-y-3 p-4 text-xs">
                                        <div className="grid grid-cols-2 gap-2.5">
                                            <div className="rounded-xl bg-[#E5F0D2]/70 p-2.5 text-[#203D24] dark:bg-[#263D24]/70 dark:text-[#DCECC1]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Ingredients</div>
                                                <div className="mt-0.5 text-sm font-bold">{r.ingredients.length}</div>
                                            </div>
                                            <div className="rounded-xl bg-[#DBEAFE]/70 p-2.5 text-[#1E3A8A] dark:bg-[#1D3557]/70 dark:text-[#DBEAFE]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Recipe Yield</div>
                                                <div className="mt-0.5 text-sm font-bold">Not shown</div>
                                            </div>
                                            <div className="rounded-xl bg-[#EDE4FF]/80 p-2.5 text-[#3B1E78] dark:bg-[#33264C]/70 dark:text-[#EDE4FF]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Contains</div>
                                                <div className="mt-0.5 text-sm font-bold">{containsCount} reported</div>
                                            </div>
                                            <div className="rounded-xl bg-[#FEF3C7]/80 p-2.5 text-[#5C3D0E] dark:bg-[#493B18]/70 dark:text-[#FEF3C7]">
                                                <div className="text-[10px] font-semibold uppercase opacity-80">Unknown Findings</div>
                                                <div className="mt-0.5 text-sm font-bold">{unknownCount}</div>
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2 border-t pt-3">
                                            <Button variant="outline" size="sm" className="flex-1 rounded-xl" onClick={() => setViewingRecipe(r)}>
                                                <Eye className="mr-1 h-3.5 w-3.5" /> View
                                            </Button>
                                            {r.status !== 'archived' ? (
                                                <>
                                                    <Button size="sm" className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => openEdit(r)}>
                                                        <Pencil className="mr-1 h-3.5 w-3.5" /> Edit Draft
                                                    </Button>
                                                    <Button variant="outline" size="sm" className="flex-1 rounded-xl border-destructive/40 text-destructive" onClick={() => router.post(`/restaurant/food-safety/recipes/${r.id}/archive`)}>
                                                        <Trash2 className="mr-1 h-3.5 w-3.5" /> Archive
                                                    </Button>
                                                </>
                                            ) : (
                                                <Button size="sm" className="flex-1 rounded-xl bg-[#24432B] text-white dark:bg-[#CADFA4] dark:text-[#203324]" onClick={() => router.post(`/restaurant/food-safety/recipes/${r.id}/restore`)}>
                                                    <RotateCcw className="mr-1 h-3.5 w-3.5" /> Restore
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </motion.div>
                            );
                        })}
                    </div>
                ) : (
                    <div className="overflow-x-auto rounded-2xl border bg-card">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b bg-muted/30 text-xs uppercase text-muted-foreground">
                                <tr>
                                    <th className="px-4 py-3">Recipe</th>
                                    <th className="px-4 py-3">Version</th>
                                    <th className="px-4 py-3">Ingredients</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {filtered.map((r) => (
                                    <tr key={r.id}>
                                        <td className="px-4 py-3 font-medium">{r.name}</td>
                                        <td className="px-4 py-3">v{r.version_number}</td>
                                        <td className="px-4 py-3">{r.ingredients.length}</td>
                                        <td className="px-4 py-3 capitalize">{r.status}</td>
                                        <td className="px-4 py-3 text-right">
                                            <Button variant="ghost" size="sm" onClick={() => setViewingRecipe(r)}>View</Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <RecipeFormWorkspace
                open={formOpen}
                onOpenChange={setFormOpen}
                editingRecipe={editingRecipe}
                products={products}
                ingredients={ingredients}
            />

            <RecipeDetailsDialog
                recipe={viewingRecipe}
                open={!!viewingRecipe}
                onOpenChange={(open) => !open && setViewingRecipe(null)}
                onEdit={(r) => openEdit(r)}
                onArchive={(r) => router.post(`/restaurant/food-safety/recipes/${r.id}/archive`)}
            />
        </>
    );
}
