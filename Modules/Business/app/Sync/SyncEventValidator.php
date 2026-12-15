<?php

namespace Modules\Business\Sync;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SyncEventValidator
{
    private const PROHIBITED_KEYS = ['password', 'token', 'secret', 'pairing_code', 'credential', 'cvv', 'card_number'];

    /**
     * @param  array<string, mixed>  $envelope
     */
    public function validate(array $envelope, SyncDirection $direction): void
    {
        $required = [
            'event_id',
            'event_type',
            'envelope_version',
            'payload_schema_version',
            'source_node_id',
            'business_id',
            'stream_id',
            'stream_sequence',
            'aggregate_type',
            'aggregate_id',
            'aggregate_version',
            'occurred_at',
            'recorded_at',
            'payload',
        ];

        foreach ($required as $field) {
            if (! array_key_exists($field, $envelope) || $envelope[$field] === null || $envelope[$field] === '') {
                throw ValidationException::withMessages([$field => "Missing required envelope field [{$field}]."]);
            }
        }

        if (! Str::isUlid((string) $envelope['event_id'])) {
            throw ValidationException::withMessages(['event_id' => 'event_id must be a valid ULID.']);
        }

        if (! in_array((int) $envelope['envelope_version'], SyncEventRegistry::SUPPORTED_ENVELOPE_VERSIONS, true)) {
            throw ValidationException::withMessages(['envelope_version' => 'Unsupported envelope_version.']);
        }

        $def = SyncEventRegistry::get((string) $envelope['event_type']);
        if (! $def) {
            throw ValidationException::withMessages(['event_type' => 'Unknown event_type.']);
        }

        if (! in_array((int) $envelope['payload_schema_version'], $def['payload_versions'], true)) {
            throw ValidationException::withMessages(['payload_schema_version' => 'Unsupported payload_schema_version.']);
        }

        if ($def['direction'] !== $direction) {
            throw ValidationException::withMessages(['event_type' => 'Event direction violates entity ownership.']);
        }

        if ((int) $envelope['aggregate_version'] < 1 || (int) $envelope['stream_sequence'] < 1) {
            throw ValidationException::withMessages(['aggregate_version' => 'Versions and sequences must be >= 1.']);
        }

        $this->assertUtcTimestamp((string) $envelope['occurred_at'], 'occurred_at');
        $this->assertUtcTimestamp((string) $envelope['recorded_at'], 'recorded_at');

        if (! is_array($envelope['payload'])) {
            throw ValidationException::withMessages(['payload' => 'Payload must be an array/object.']);
        }

        $this->assertNoProhibitedFields($envelope['payload']);
        $this->assertIntegerPence($envelope['payload']);
    }

    protected function assertUtcTimestamp(string $value, string $field): void
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d+)?Z$/', $value)) {
            throw ValidationException::withMessages([$field => "{$field} must be an ISO-8601 UTC timestamp ending in Z."]);
        }
    }

    protected function assertNoProhibitedFields(array $data): void
    {
        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);
            foreach (self::PROHIBITED_KEYS as $prohibited) {
                if (str_contains($lower, $prohibited)) {
                    throw ValidationException::withMessages(['payload' => "Prohibited sensitive field [{$key}] in payload."]);
                }
            }
            if (is_array($value)) {
                $this->assertNoProhibitedFields($value);
            }
        }
    }

    protected function assertIntegerPence(array $data): void
    {
        foreach ($data as $key => $value) {
            $lower = strtolower((string) $key);
            if ((str_contains($lower, 'amount') || str_contains($lower, 'price') || str_contains($lower, 'total')) && is_float($value)) {
                throw ValidationException::withMessages(['payload' => "Monetary field [{$key}] must be integer pence, not float."]);
            }
            if (is_array($value)) {
                $this->assertIntegerPence($value);
            }
        }
    }
}
