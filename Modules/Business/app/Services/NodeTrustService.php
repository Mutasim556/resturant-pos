<?php

namespace Modules\Business\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Business\Models\Branch;
use Modules\Business\Models\Business;
use Modules\Business\Models\NodeCredential;
use Modules\Business\Models\ServerNode;

class NodeTrustService
{
    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * @return array{node: ServerNode, raw_credential: string}
     */
    public function registerNode(Business $business, Branch $branch, User $actor, string $name, ?string $code = null): array
    {
        if ($branch->business_id !== $business->id || $branch->status === 'archived') {
            throw ValidationException::withMessages(['branch_id' => 'Invalid or archived branch.']);
        }

        return DB::transaction(function () use ($business, $branch, $actor, $name, $code): array {
            $nodeCode = strtoupper(trim((string) ($code ?: 'NODE-'.Str::upper(Str::random(6)))));
            if (ServerNode::query()->where('business_id', $business->id)->where('code', $nodeCode)->exists()) {
                throw ValidationException::withMessages(['code' => 'Node code already exists for this business.']);
            }

            $node = ServerNode::query()->create([
                'business_id' => $business->id,
                'branch_id' => $branch->id,
                'code' => $nodeCode,
                'name' => trim($name),
                'node_type' => 'branch_local',
                'status' => 'trusted',
                'credential_generation' => 1,
                'version' => 1,
            ]);

            $raw = Str::random(64);
            NodeCredential::query()->create([
                'server_node_id' => $node->id,
                'credential_digest' => $this->digest($raw),
                'generation' => 1,
                'status' => 'active',
                'expires_at' => now('UTC')->addDays(90),
            ]);

            $this->audit->record([
                'business_id' => $business->id,
                'branch_id' => $branch->id,
                'actor_user_id' => $actor->id,
                'module' => 'infrastructure',
                'event_type' => 'admin.nodes.registered',
                'action' => 'created',
                'subject_type' => ServerNode::class,
                'subject_id' => $node->id,
                'severity' => 'notice',
                'description' => "Registered server node {$node->code}",
            ]);

            return ['node' => $node, 'raw_credential' => $raw];
        });
    }

    public function verifyCredential(string $rawCredential): ?ServerNode
    {
        $cred = NodeCredential::query()
            ->where('credential_digest', $this->digest($rawCredential))
            ->where('status', 'active')
            ->first();

        if (! $cred || $cred->expires_at->isPast() || $cred->serverNode?->status !== 'trusted') {
            return null;
        }

        $cred->serverNode->update(['last_authenticated_at' => now('UTC')]);

        return $cred->serverNode;
    }

    public function rotateCredential(ServerNode $node, User $actor): string
    {
        return DB::transaction(function () use ($node, $actor): string {
            NodeCredential::query()
                ->where('server_node_id', $node->id)
                ->where('status', 'active')
                ->update(['status' => 'rotated', 'revoked_at' => now('UTC')]);

            $nextGen = $node->credential_generation + 1;
            $raw = Str::random(64);

            NodeCredential::query()->create([
                'server_node_id' => $node->id,
                'credential_digest' => $this->digest($raw),
                'generation' => $nextGen,
                'status' => 'active',
                'expires_at' => now('UTC')->addDays(90),
            ]);

            $node->update(['credential_generation' => $nextGen, 'version' => $node->version + 1]);

            $this->audit->record([
                'business_id' => $node->business_id,
                'branch_id' => $node->branch_id,
                'actor_user_id' => $actor->id,
                'module' => 'infrastructure',
                'event_type' => 'admin.nodes.credential_rotated',
                'action' => 'rotated',
                'subject_type' => ServerNode::class,
                'subject_id' => $node->id,
                'severity' => 'high',
                'description' => "Rotated credential for node {$node->code} to generation {$nextGen}",
            ]);

            return $raw;
        });
    }

    public function revokeNode(ServerNode $node, User $actor): ServerNode
    {
        return DB::transaction(function () use ($node, $actor): ServerNode {
            NodeCredential::query()
                ->where('server_node_id', $node->id)
                ->where('status', 'active')
                ->update(['status' => 'revoked', 'revoked_at' => now('UTC')]);

            $node->update([
                'status' => 'revoked',
                'revoked_at' => now('UTC'),
                'version' => $node->version + 1,
            ]);

            $this->audit->record([
                'business_id' => $node->business_id,
                'branch_id' => $node->branch_id,
                'actor_user_id' => $actor->id,
                'module' => 'infrastructure',
                'event_type' => 'admin.nodes.revoked',
                'action' => 'revoked',
                'subject_type' => ServerNode::class,
                'subject_id' => $node->id,
                'severity' => 'critical',
                'description' => "Revoked server node {$node->code}",
            ]);

            return $node->fresh();
        });
    }

    protected function digest(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
