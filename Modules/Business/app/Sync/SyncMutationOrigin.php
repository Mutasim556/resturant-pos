<?php

namespace Modules\Business\Sync;

/**
 * Internal-only mutation origin context to prevent outbox replication loops
 * when applying authoritative remote events through the persistent inbox.
 */
final class SyncMutationOrigin
{
    private static bool $applyingRemoteEvent = false;

    public static function isApplyingRemoteEvent(): bool
    {
        return self::$applyingRemoteEvent;
    }

    /**
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public static function runAsRemoteApplication(callable $callback): mixed
    {
        $previous = self::$applyingRemoteEvent;
        self::$applyingRemoteEvent = true;

        try {
            return $callback();
        } finally {
            self::$applyingRemoteEvent = $previous;
        }
    }
}
