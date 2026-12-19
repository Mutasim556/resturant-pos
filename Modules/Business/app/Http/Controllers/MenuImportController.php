<?php

namespace Modules\Business\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\RestaurantMenuImportBatch;
use Modules\Business\Models\RestaurantMenuImportCandidate;
use Modules\Business\Models\RestaurantMenuPublicationRecord;
use Modules\Business\Services\MenuImportExtractionService;
use Modules\Business\Services\MenuImportPublicationService;
use Modules\Business\Services\MenuImportValidationService;

class MenuImportController extends Controller
{
    public function __construct(
        private readonly MenuImportExtractionService $extractionService,
        private readonly MenuImportValidationService $validationService,
        private readonly MenuImportPublicationService $publicationService,
    ) {}

    public function index(Request $request): InertiaResponse
    {
        $business = Business::query()->firstOrFail();

        $batches = RestaurantMenuImportBatch::query()
            ->where('business_id', $business->id)
            ->with(['sources', 'candidates', 'issues', 'corrections'])
            ->orderByDesc('id')
            ->get();

        $publications = RestaurantMenuPublicationRecord::query()
            ->where('business_id', $business->id)
            ->orderByDesc('menu_version')
            ->get();

        $branches = Branch::query()
            ->where('business_id', $business->id)
            ->select(['id', 'name', 'code'])
            ->get();

        $metrics = [
            'total_batches' => $batches->count(),
            'draft_imports' => $batches->whereIn('status', ['uploaded', 'draft', 'mapping_required', 'ready_for_draft_application', 'applied_to_draft_catalogue'])->count(),
            'validation_errors' => $batches->sum(fn ($b) => (int) ($b->summary_metrics['error_count'] ?? 0)),
            'ready_for_publication' => $batches->whereIn('status', ['ready_for_publication', 'applied_to_draft_catalogue'])->count(),
            'published_versions' => $publications->count(),
            'branch_activations_pending' => $publications->where('status', 'pending_distribution')->count(),
        ];

        return Inertia::render('Business::MenuImport/Index', [
            'batches' => $batches,
            'publications' => $publications,
            'branches' => $branches,
            'metrics' => $metrics,
            'csvTemplates' => array_keys(MenuImportExtractionService::CSV_TEMPLATES),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'import_name' => ['required', 'string', 'max:180'],
            'import_type' => ['required', 'in:pdf,csv,multi_csv'],
            'source_type' => ['required', 'string', 'max:40'],
            'branch_scope' => ['nullable', 'array'],
            'file' => ['required', 'file', 'max:15360'],
        ]);

        $business = Business::query()->firstOrFail();

        $batch = RestaurantMenuImportBatch::query()->create([
            'batch_uid' => (string) Str::ulid(),
            'business_id' => (string) $business->id,
            'import_name' => $validated['import_name'],
            'import_type' => $validated['import_type'],
            'status' => RestaurantMenuImportBatch::STATUS_UPLOADED,
            'branch_scope' => $validated['branch_scope'] ?? [],
            'created_by' => $request->user()?->id,
        ]);

        $this->extractionService->storeUploadedSource(
            $batch,
            $request->file('file'),
            $validated['source_type'],
            $request->user()
        );

        $this->extractionService->extractBatch($batch);
        $this->validationService->validateBatch($batch);

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Menu source uploaded, extracted, and validated.');
    }

    public function correctCandidate(Request $request, RestaurantMenuImportCandidate $candidate): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:180'],
            'price_gbp' => ['nullable', 'numeric', 'min:0'],
            'sku' => ['nullable', 'string', 'max:80'],
            'mapping_action' => ['nullable', 'in:create_new,update_existing,skip,resolve_conflict'],
            'evidence_note' => ['required', 'string', 'max:500'],
            'verify_price' => ['boolean'],
        ]);

        if (! empty($validated['mapping_action'])) {
            $candidate->update(['mapping_action' => $validated['mapping_action']]);
        }

        $updates = array_filter([
            'name' => $validated['name'] ?? null,
            'price_gbp' => $validated['price_gbp'] ?? null,
            'sku' => $validated['sku'] ?? null,
        ], static fn ($v) => $v !== null);

        $this->validationService->applyCorrection(
            $candidate,
            $updates,
            $validated['evidence_note'],
            (bool) ($validated['verify_price'] ?? false),
            $request->user()
        );

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Candidate correction saved and revalidated.');
    }

    public function revalidate(RestaurantMenuImportBatch $batch): RedirectResponse
    {
        $this->validationService->validateBatch($batch);

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Import batch revalidated.');
    }

    public function applyDraft(Request $request, RestaurantMenuImportBatch $batch): RedirectResponse
    {
        $this->publicationService->applyToDraftCatalogue($batch, $request->user());

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Valid candidates applied to draft catalogue.');
    }

    public function publish(Request $request, RestaurantMenuImportBatch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'branch_ids' => ['nullable', 'array'],
            'publication_reason' => ['required', 'string', 'max:500'],
            'allow_partial' => ['boolean'],
        ]);

        $business = Business::query()->firstOrFail();

        $this->publicationService->publish(
            $business,
            $batch,
            $validated['branch_ids'] ?? [],
            $validated['publication_reason'],
            $request->user(),
            (bool) ($validated['allow_partial'] ?? false)
        );

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Menu published atomically and distributed to selected branches.');
    }

    public function rollback(Request $request, RestaurantMenuPublicationRecord $publication): RedirectResponse
    {
        $validated = $request->validate([
            'rollback_reason' => ['required', 'string', 'max:500'],
        ]);

        $business = Business::query()->firstOrFail();

        $this->publicationService->rollback(
            $business,
            $publication,
            $validated['rollback_reason'],
            $request->user()
        );

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Menu rolled back safely to a new monotonically increasing version.');
    }

    public function archive(RestaurantMenuImportBatch $batch): RedirectResponse
    {
        $batch->update([
            'status' => RestaurantMenuImportBatch::STATUS_ARCHIVED,
            'archived_at' => now('UTC'),
        ]);

        return redirect()->route('restaurant.menu-import.index')
            ->with('success', 'Import batch archived.');
    }

    public function downloadTemplate(string $template): Response
    {
        $csv = $this->extractionService->buildCsvTemplate($template);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"menu-import-{$template}-template.csv\"",
        ]);
    }
}
