<?php

namespace Modules\Business\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Business\Services\DeploymentReadinessService;
use Modules\Business\Services\EffectivePermissionService;

class InfrastructureController extends Controller
{
    public function __construct(
        protected DeploymentReadinessService $readiness,
        protected EffectivePermissionService $permissions
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($this->permissions->hasPermission($request->user(), 'admin.infrastructure.view'), 403);

        return Inertia::render('Business::Infrastructure/Index', [
            'report' => $this->readiness->evaluate(),
        ]);
    }
}
