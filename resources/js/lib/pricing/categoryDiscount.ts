import { evaluateProductDiscount, type DiscountableLine } from './productDiscount';

export interface CategoryNode {
    id: number | string;
    parent_id?: number | string | null;
}

export interface CategoryDiscountCampaign {
    targets: {
        category_ids: Array<number | string>;
        include_descendants?: boolean;
        excluded_category_ids?: Array<number | string>;
        excluded_product_ids?: Array<number | string>;
        excluded_variant_ids?: Array<number | string>;
    };
    modifier_policy?: 'base_only' | 'include_all_paid' | 'include_selected' | 'exclude_selected';
    included_modifier_names?: string[];
    excluded_modifier_names?: string[];
    rewards: { type: 'percentage' | 'fixed_amount'; percentage_bps?: number; amount_pence?: number };
    conditions?: { min_spend_pence?: number | null; max_spend_pence?: number | null };
    caps?: { max_discount_pence?: number | null };
}

export function resolveEligibleCategoryIds(
    allCategories: CategoryNode[],
    selectedCategoryIds: Array<number | string>,
    includeDescendants: boolean,
    excludedCategoryIds: Array<number | string> = []
): string[] {
    const childrenByParent = new Map<string, string[]>();
    for (const cat of allCategories) {
        if (cat.parent_id !== undefined && cat.parent_id !== null) {
            const pid = String(cat.parent_id);
            const list = childrenByParent.get(pid) ?? [];
            list.push(String(cat.id));
            childrenByParent.set(pid, list);
        }
    }

    const eligible = new Set<string>();
    const queue = selectedCategoryIds.map(String);
    const visited = new Set<string>();

    while (queue.length > 0) {
        const cid = queue.shift()!;
        if (visited.has(cid)) continue;
        visited.add(cid);
        eligible.add(cid);

        if (includeDescendants) {
            for (const childId of childrenByParent.get(cid) ?? []) {
                if (!visited.has(childId)) queue.push(childId);
            }
        }
    }

    for (const ex of excludedCategoryIds) {
        eligible.delete(String(ex));
    }

    return Array.from(eligible);
}

export function evaluateCategoryDiscount(
    campaign: CategoryDiscountCampaign,
    allCategories: CategoryNode[],
    lines: Array<DiscountableLine & { category_id?: number | string | null }>
) {
    if (campaign.conditions?.min_spend_pence || campaign.conditions?.max_spend_pence || campaign.caps?.max_discount_pence) {
        throw new Error('UNSUPPORTED_CAPABILITY: Spend thresholds and configurable caps belong to R052/R053.');
    }

    const eligibleCatIds = new Set(
        resolveEligibleCategoryIds(
            allCategories,
            campaign.targets.category_ids,
            Boolean(campaign.targets.include_descendants),
            campaign.targets.excluded_category_ids ?? []
        )
    );
    const excludedProds = new Set((campaign.targets.excluded_product_ids ?? []).map(String));

    const eligibleProductIds = new Set<string>();
    for (const line of lines) {
        const pid = String(line.product_id);
        const cid = line.category_id !== undefined && line.category_id !== null ? String(line.category_id) : '';
        if (cid !== '' && eligibleCatIds.has(cid) && !excludedProds.has(pid)) {
            eligibleProductIds.add(pid);
        }
    }

    return {
        ...evaluateProductDiscount(
            {
                targets: {
                    product_ids: Array.from(eligibleProductIds),
                    excluded_variant_ids: campaign.targets.excluded_variant_ids,
                },
                modifier_policy: campaign.modifier_policy,
                included_modifier_names: campaign.included_modifier_names,
                excluded_modifier_names: campaign.excluded_modifier_names,
                rewards: campaign.rewards,
            },
            lines
        ),
        resolved_category_ids: Array.from(eligibleCatIds),
    };
}
