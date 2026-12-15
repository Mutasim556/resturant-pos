<?php

namespace Modules\Business\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class SyncStreamSequenceService
{
    /**
     * Allocate the next gap-free sequence number for a stream inside an active transaction.
     */
    public function allocateNext(string $streamId): int
    {
        if (DB::transactionLevel() === 0) {
            throw new RuntimeException('SyncStreamSequenceService::allocateNext must be called inside an active database transaction.');
        }

        DB::table('sync_stream_sequences')->insertOrIgnore([
            'stream_id' => $streamId,
            'last_sequence' => 0,
            'updated_at' => now('UTC'),
        ]);

        $row = DB::table('sync_stream_sequences')
            ->where('stream_id', $streamId)
            ->lockForUpdate()
            ->first();

        $next = ((int) $row->last_sequence) + 1;

        DB::table('sync_stream_sequences')
            ->where('stream_id', $streamId)
            ->update([
                'last_sequence' => $next,
                'updated_at' => now('UTC'),
            ]);

        return $next;
    }
}
