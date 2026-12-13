<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Models\AuditEvent;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', AuditEvent::class);

        $business = Business::query()->first();
        $search = trim((string) $request->string('search'));
        $tab = (string) $request->string('tab', 'all');
        $severity = (string) $request->string('severity', '');
        $branchId = (string) $request->string('branch_id', '');
        $perPage = in_array((int) $request->integer('per_page', 25), [10, 25, 50, 100], true)
            ? (int) $request->integer('per_page', 25)
            : 25;

        $baseQuery = AuditEvent::query()
            ->when($business, fn ($q) => $q->where(function ($sub) use ($business) {
                $sub->whereNull('business_id')->orWhere('business_id', $business->id);
            }));

        $metrics = [
            'total' => (clone $baseQuery)->count(),
            'today' => (clone $baseQuery)->where('occurred_at', '>=', now('UTC')->startOfDay())->count(),
            'security' => (clone $baseQuery)->whereIn('severity', ['warning', 'high', 'critical'])->count(),
            'denied' => (clone $baseQuery)->where('event_status', 'denied')->count(),
        ];

        $events = (clone $baseQuery)
            ->with(['actor:id,name,email', 'branch:id,name,code'])
            ->when($tab === 'security', fn ($q) => $q->whereIn('severity', ['warning', 'high', 'critical']))
            ->when($tab === 'config', fn ($q) => $q->where('module', 'settings'))
            ->when($tab === 'auth', fn ($q) => $q->where('module', 'auth'))
            ->when($severity !== '', fn ($q) => $q->where('severity', $severity))
            ->when($branchId !== '', fn ($q) => $q->where('branch_id', $branchId))
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('description', 'like', "%{$search}%")
                    ->orWhere('event_type', 'like', "%{$search}%")
                    ->orWhere('module', 'like', "%{$search}%");
            }))
            ->latest('occurred_at')
            ->paginate($perPage)
            ->withQueryString();

        $branches = $business
            ? Branch::query()->where('business_id', $business->id)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        return Inertia::render('Business::AuditLogs/Index', [
            'events' => $events,
            'metrics' => $metrics,
            'branches' => $branches,
            'filters' => [
                'search' => $search,
                'tab' => $tab,
                'severity' => $severity,
                'branch_id' => $branchId,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export', AuditEvent::class);

        $business = Business::query()->first();
        $events = AuditEvent::query()
            ->when($business, fn ($q) => $q->where(function ($sub) use ($business) {
                $sub->whereNull('business_id')->orWhere('business_id', $business->id);
            }))
            ->with('actor:id,email')
            ->latest('occurred_at')
            ->limit(1000)
            ->get();

        return response()->streamDownload(function () use ($events): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Occurred At (UTC)', 'Module', 'Event Type', 'Severity', 'Status', 'Actor', 'Description']);
            foreach ($events as $event) {
                fputcsv($handle, [
                    $this->escapeCsv($event->id),
                    $this->escapeCsv($event->occurred_at?->toIso8601String() ?? ''),
                    $this->escapeCsv($event->module),
                    $this->escapeCsv($event->event_type),
                    $this->escapeCsv($event->severity),
                    $this->escapeCsv($event->event_status),
                    $this->escapeCsv($event->actor?->email ?? 'System'),
                    $this->escapeCsv($event->description),
                ]);
            }
            fclose($handle);
        }, 'audit-logs.csv', ['Content-Type' => 'text/csv']);
    }

    protected function escapeCsv(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
