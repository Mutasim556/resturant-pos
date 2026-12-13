<?php

namespace Modules\Business\Services;

class SettingsRegistry
{
    /**
     * @return array<string, array{
     *   key: string,
     *   display_name: string,
     *   description: string,
     *   category: string,
     *   type: string,
     *   default: mixed,
     *   options?: array<int, string>,
     *   scopes: array<int, string>,
     *   availability: string,
     *   restrictive?: bool
     * }>
     */
    public static function all(): array
    {
        return [
            'restaurant.general.default_language' => [
                'key' => 'restaurant.general.default_language',
                'display_name' => 'Default Language',
                'description' => 'Primary display language for restaurant interfaces.',
                'category' => 'general',
                'type' => 'enum',
                'default' => 'en-GB',
                'options' => ['en-GB', 'en-US'],
                'scopes' => ['business', 'branch'],
                'availability' => 'active',
            ],
            'restaurant.general.time_format' => [
                'key' => 'restaurant.general.time_format',
                'display_name' => 'Time Format',
                'description' => 'Display format for operational schedules and timestamps.',
                'category' => 'general',
                'type' => 'enum',
                'default' => '24h',
                'options' => ['24h', '12h'],
                'scopes' => ['business', 'branch'],
                'availability' => 'active',
            ],
            'restaurant.service_channels.takeaway_enabled' => [
                'key' => 'restaurant.service_channels.takeaway_enabled',
                'display_name' => 'Takeaway Channel Enabled',
                'description' => 'Allow takeaway service channel.',
                'category' => 'service_channels',
                'type' => 'boolean',
                'default' => true,
                'scopes' => ['business', 'branch', 'counter'],
                'availability' => 'active',
                'restrictive' => true,
            ],
            'restaurant.service_channels.dine_in_enabled' => [
                'key' => 'restaurant.service_channels.dine_in_enabled',
                'display_name' => 'Dine-in Channel Enabled',
                'description' => 'Allow dine-in table service channel.',
                'category' => 'service_channels',
                'type' => 'boolean',
                'default' => true,
                'scopes' => ['business', 'branch', 'counter'],
                'availability' => 'active',
                'restrictive' => true,
            ],
            'restaurant.orders.require_cancellation_reason' => [
                'key' => 'restaurant.orders.require_cancellation_reason',
                'display_name' => 'Require Cancellation Reason',
                'description' => 'Require staff to enter a reason when cancelling an unpaid order.',
                'category' => 'orders',
                'type' => 'boolean',
                'default' => true,
                'scopes' => ['business', 'branch', 'counter'],
                'availability' => 'active',
            ],
            'restaurant.orders.default_service_channel' => [
                'key' => 'restaurant.orders.default_service_channel',
                'display_name' => 'Default Service Channel',
                'description' => 'Default channel preselected when starting a new order.',
                'category' => 'orders',
                'type' => 'enum',
                'default' => 'dine_in',
                'options' => ['dine_in', 'takeaway', 'collection'],
                'scopes' => ['business', 'branch', 'counter'],
                'availability' => 'active',
            ],
            'restaurant.receipts.show_logo' => [
                'key' => 'restaurant.receipts.show_logo',
                'display_name' => 'Show Business Logo on Receipt',
                'description' => 'Print restaurant logo at the top of customer receipts.',
                'category' => 'receipts',
                'type' => 'boolean',
                'default' => true,
                'scopes' => ['business', 'branch', 'counter'],
                'availability' => 'active',
            ],
            'restaurant.receipts.paper_width' => [
                'key' => 'restaurant.receipts.paper_width',
                'display_name' => 'Receipt Paper Width',
                'description' => 'Thermal receipt paper width.',
                'category' => 'receipts',
                'type' => 'enum',
                'default' => '80mm',
                'options' => ['58mm', '80mm'],
                'scopes' => ['business', 'branch', 'counter', 'device'],
                'availability' => 'active',
            ],
            'restaurant.receipts.footer_message' => [
                'key' => 'restaurant.receipts.footer_message',
                'display_name' => 'Receipt Footer Message',
                'description' => 'Thank-you message printed at the bottom of receipts.',
                'category' => 'receipts',
                'type' => 'string',
                'default' => 'Thank you for dining with us!',
                'scopes' => ['business', 'branch', 'counter'],
                'availability' => 'active',
            ],
            'restaurant.security.session_timeout_minutes' => [
                'key' => 'restaurant.security.session_timeout_minutes',
                'display_name' => 'POS Session Timeout (Minutes)',
                'description' => 'Idle timeout before requiring re-authentication.',
                'category' => 'security',
                'type' => 'integer',
                'default' => 30,
                'scopes' => ['business', 'branch'],
                'availability' => 'active',
            ],
            'restaurant.kitchen.show_waiting_time' => [
                'key' => 'restaurant.kitchen.show_waiting_time',
                'display_name' => 'Display Estimated Waiting Time',
                'description' => 'Show dynamic kitchen waiting time estimates.',
                'category' => 'kitchen',
                'type' => 'boolean',
                'default' => true,
                'scopes' => ['business', 'branch'],
                'availability' => 'planned',
            ],
        ];
    }

    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
