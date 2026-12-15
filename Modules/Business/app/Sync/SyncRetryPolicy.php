<?php

namespace Modules\Business\Sync;

class SyncRetryPolicy
{
    /** @var array<int, int> */
    public const BACKOFF_SECONDS = [2, 5, 10, 30, 60, 120, 300];

    public static function isRetryable(SyncConflictCode $code): bool
    {
        return in_array($code, [
            SyncConflictCode::DEPENDENCY_MISSING,
            SyncConflictCode::TIME_UNTRUSTED,
        ], true);
    }

    public static function delayForAttempt(int $attempt): int
    {
        $index = max(0, min($attempt - 1, count(self::BACKOFF_SECONDS) - 1));

        return self::BACKOFF_SECONDS[$index];
    }
}
