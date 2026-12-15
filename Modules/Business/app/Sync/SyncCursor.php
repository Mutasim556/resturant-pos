<?php

namespace Modules\Business\Sync;

readonly class SyncCursor
{
    public function __construct(
        public string $sourceNodeId,
        public string $businessId,
        public ?string $branchId,
        public string $streamId,
        public int $streamSequence,
        public int $cursorVersion = 1,
    ) {}

    public function toOpaqueToken(): string
    {
        return base64_encode(json_encode([
            'v' => $this->cursorVersion,
            'n' => $this->sourceNodeId,
            'b' => $this->businessId,
            'br' => $this->branchId,
            's' => $this->streamId,
            'seq' => $this->streamSequence,
        ], JSON_THROW_ON_ERROR));
    }
}
