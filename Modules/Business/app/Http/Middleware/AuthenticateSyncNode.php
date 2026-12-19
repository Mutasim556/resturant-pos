<?php

namespace Modules\Business\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Business\Models\ServerNode;
use Modules\Business\Services\NodeTrustService;
use Modules\Business\Services\RequestSequenceService;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateSyncNode
{
    public function __construct(
        private readonly NodeTrustService $nodeTrustService,
        private readonly RequestSequenceService $sequenceService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $nodeCode = (string) $request->header('X-Node-Code', '');
        $token = (string) $request->bearerToken();
        $sequence = (int) $request->header('X-Request-Sequence', '0');

        if ($nodeCode === '' || $token === '' || $sequence < 1) {
            return response()->json([
                'error' => 'AUTHENTICATION_FAILED',
                'message' => 'Missing required sync node authentication headers.',
            ], 401);
        }

        $node = $this->nodeTrustService->verifyCredential($token);
        if (! $node || $node->code !== $nodeCode) {
            return response()->json([
                'error' => 'CREDENTIAL_REVOKED',
                'message' => 'Invalid, expired, or revoked node credential.',
            ], 401);
        }

        try {
            $this->sequenceService->accept('server_node', (string) $node->id, (int) $node->credential_generation, $sequence);
        } catch (\Illuminate\Validation\ValidationException) {
            return response()->json([
                'error' => 'REPLAY_DETECTED',
                'message' => 'Monotonic request sequence violation or replay detected.',
            ], 409);
        }

        $request->attributes->set('sync_node', $node);

        return $next($request);
    }
}
