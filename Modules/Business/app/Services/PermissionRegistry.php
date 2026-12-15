<?php

namespace Modules\Business\Services;

class PermissionRegistry
{
    /**
     * Central permission catalogue.
     *
     * @return array<int, array{name: string, display_name: string, description: string, module: string, group: string, risk_level: string, is_available: bool}>
     */
    public static function all(): array
    {
        return [
            // Dashboard
            ['name' => 'admin.dashboard.view', 'display_name' => 'View Dashboard', 'description' => 'Access the restaurant administration dashboard.', 'module' => 'Dashboard', 'group' => 'Overview', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.dashboard.metrics', 'display_name' => 'View Operational Metrics', 'description' => 'View operational summary metrics.', 'module' => 'Dashboard', 'group' => 'Overview', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.dashboard.financials', 'display_name' => 'View Financial Summaries', 'description' => 'View sales and financial dashboard summaries.', 'module' => 'Dashboard', 'group' => 'Overview', 'risk_level' => 'medium', 'is_available' => false],

            // Business Profile
            ['name' => 'admin.business.view', 'display_name' => 'View Business Profile', 'description' => 'View restaurant business profile and settings.', 'module' => 'Business Profile', 'group' => 'Profile', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.business.update', 'display_name' => 'Update Business Identity & Branding', 'description' => 'Edit business name, branding, logo, and contact details.', 'module' => 'Business Profile', 'group' => 'Profile', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.business.legal', 'display_name' => 'Update Legal & VAT Settings', 'description' => 'Modify company registration and VAT details.', 'module' => 'Business Profile', 'group' => 'Compliance', 'risk_level' => 'high', 'is_available' => true],

            // Branches
            ['name' => 'admin.branches.view', 'display_name' => 'View Branches', 'description' => 'View restaurant branches and schedules.', 'module' => 'Branches', 'group' => 'Branches', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.branches.create', 'display_name' => 'Create Branches', 'description' => 'Create new restaurant branches.', 'module' => 'Branches', 'group' => 'Branches', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.branches.update', 'display_name' => 'Update Branches & Schedules', 'description' => 'Edit branch details, opening hours, and settings.', 'module' => 'Branches', 'group' => 'Branches', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.branches.archive', 'display_name' => 'Archive & Restore Branches', 'description' => 'Archive or restore restaurant branches.', 'module' => 'Branches', 'group' => 'Branches', 'risk_level' => 'high', 'is_available' => true],

            // Employees
            ['name' => 'admin.employees.view', 'display_name' => 'View Employees', 'description' => 'View employee directory and profiles.', 'module' => 'Employees', 'group' => 'Directory', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.employees.create', 'display_name' => 'Create Employees', 'description' => 'Add new employee profiles.', 'module' => 'Employees', 'group' => 'Directory', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.employees.update', 'display_name' => 'Update Employees', 'description' => 'Edit employee profiles, photos, and branch assignments.', 'module' => 'Employees', 'group' => 'Directory', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.employees.accounts', 'display_name' => 'Manage Employee Login Accounts', 'description' => 'Create, enable, or disable employee login accounts.', 'module' => 'Employees', 'group' => 'Access', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.employees.archive', 'display_name' => 'Archive & Restore Employees', 'description' => 'Archive or restore employee records.', 'module' => 'Employees', 'group' => 'Lifecycle', 'risk_level' => 'high', 'is_available' => true],

            // Roles & Permissions
            ['name' => 'admin.roles.view', 'display_name' => 'View Roles & Permissions', 'description' => 'View roles, permissions, and effective access.', 'module' => 'Roles & Permissions', 'group' => 'RBAC', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.roles.manage', 'display_name' => 'Create, Edit & Clone Roles', 'description' => 'Create, edit, clone, activate, and archive custom roles.', 'module' => 'Roles & Permissions', 'group' => 'RBAC', 'risk_level' => 'critical', 'is_available' => true],
            ['name' => 'admin.roles.assign', 'display_name' => 'Assign Roles to Employees', 'description' => 'Assign or remove authorised roles on employee accounts.', 'module' => 'Roles & Permissions', 'group' => 'RBAC', 'risk_level' => 'critical', 'is_available' => true],

            // Branch Assignments
            ['name' => 'admin.branch_assignments.view', 'display_name' => 'View Branch Assignments', 'description' => 'View employee-to-branch assignments and history.', 'module' => 'Branch Assignments', 'group' => 'Access', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.branch_assignments.manage', 'display_name' => 'Manage Branch Assignments', 'description' => 'Assign, transfer, and revoke employee branch access.', 'module' => 'Branch Assignments', 'group' => 'Access', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.branch_assignments.manage_business_wide', 'display_name' => 'Manage Business-Wide Branch Access', 'description' => 'Grant or revoke business-wide branch access.', 'module' => 'Branch Assignments', 'group' => 'Access', 'risk_level' => 'critical', 'is_available' => true],

            // Billing Counters
            ['name' => 'admin.counters.view', 'display_name' => 'View Billing Counters', 'description' => 'View billing counters and configurations.', 'module' => 'Billing Counters', 'group' => 'Counters', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.counters.create', 'display_name' => 'Create Billing Counters', 'description' => 'Create new billing counters.', 'module' => 'Billing Counters', 'group' => 'Counters', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.counters.update', 'display_name' => 'Update Billing Counters', 'description' => 'Edit billing counter details, preferences, and default counter.', 'module' => 'Billing Counters', 'group' => 'Counters', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.counters.archive', 'display_name' => 'Archive & Restore Billing Counters', 'description' => 'Archive or restore billing counters.', 'module' => 'Billing Counters', 'group' => 'Counters', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.counters.assign_employees', 'display_name' => 'Assign Employees to Counters', 'description' => 'Assign or revoke employee access to billing counters.', 'module' => 'Billing Counters', 'group' => 'Access', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'pos.counters.select', 'display_name' => 'Select Operational Counter', 'description' => 'Select an authorised billing counter context.', 'module' => 'Billing Counters', 'group' => 'POS', 'risk_level' => 'low', 'is_available' => true],

            // Devices
            ['name' => 'admin.devices.view', 'display_name' => 'View Registered Devices', 'description' => 'View registered devices and pending approvals.', 'module' => 'Devices', 'group' => 'Devices', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.devices.create', 'display_name' => 'Register Devices', 'description' => 'Create device registrations and generate pairing codes.', 'module' => 'Devices', 'group' => 'Devices', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.devices.approve', 'display_name' => 'Approve & Reject Devices', 'description' => 'Approve or reject pending device registrations.', 'module' => 'Devices', 'group' => 'Security', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.devices.manage', 'display_name' => 'Manage Device Lifecycle & Credentials', 'description' => 'Suspend, revoke, rotate credentials, replace, and archive devices.', 'module' => 'Devices', 'group' => 'Security', 'risk_level' => 'critical', 'is_available' => true],

            // Restaurant Settings
            ['name' => 'admin.settings.view', 'display_name' => 'View Restaurant Settings', 'description' => 'View restaurant operational settings and configuration history.', 'module' => 'Restaurant Settings', 'group' => 'Settings', 'risk_level' => 'low', 'is_available' => true],
            ['name' => 'admin.settings.update', 'display_name' => 'Update Restaurant Settings', 'description' => 'Edit business settings and branch/counter overrides.', 'module' => 'Restaurant Settings', 'group' => 'Settings', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.settings.reset', 'display_name' => 'Reset Settings to Inherited', 'description' => 'Reset overridden settings back to inherited values.', 'module' => 'Restaurant Settings', 'group' => 'Settings', 'risk_level' => 'medium', 'is_available' => true],

            // Audit Logs
            ['name' => 'admin.audit.view', 'display_name' => 'View Audit Logs', 'description' => 'View central audit logs and activity timeline.', 'module' => 'Audit Logs', 'group' => 'Audit', 'risk_level' => 'medium', 'is_available' => true],
            ['name' => 'admin.audit.view_security', 'display_name' => 'View Security Events', 'description' => 'View authentication failures and security denials.', 'module' => 'Audit Logs', 'group' => 'Security', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.audit.export', 'display_name' => 'Export Audit Logs', 'description' => 'Export authorised audit events to CSV.', 'module' => 'Audit Logs', 'group' => 'Audit', 'risk_level' => 'high', 'is_available' => true],

            // Infrastructure
            ['name' => 'admin.infrastructure.view', 'display_name' => 'View Server Infrastructure', 'description' => 'View node deployment mode, readiness, and capabilities.', 'module' => 'Infrastructure', 'group' => 'System', 'risk_level' => 'high', 'is_available' => true],
            ['name' => 'admin.infrastructure.nodes.manage', 'display_name' => 'Manage Server Nodes & Credentials', 'description' => 'Register, approve, rotate, suspend, and revoke server nodes.', 'module' => 'Infrastructure', 'group' => 'Security', 'risk_level' => 'critical', 'is_available' => true],
            ['name' => 'admin.infrastructure.time.view', 'display_name' => 'View Time Health Diagnostics', 'description' => 'View clock skew observations and trusted time status.', 'module' => 'Infrastructure', 'group' => 'System', 'risk_level' => 'medium', 'is_available' => true],

            // Future POS & Operational Modules (registered as unavailable until implemented)
            ['name' => 'pos.orders.create', 'display_name' => 'Create POS Orders', 'description' => 'Create and edit unpaid POS orders.', 'module' => 'POS', 'group' => 'Orders', 'risk_level' => 'low', 'is_available' => false],
            ['name' => 'pos.payments.accept', 'display_name' => 'Accept POS Payments', 'description' => 'Accept cash, card, and split payments.', 'module' => 'POS', 'group' => 'Payments', 'risk_level' => 'medium', 'is_available' => false],
            ['name' => 'pos.refunds.approve', 'display_name' => 'Approve Refunds', 'description' => 'Approve customer refunds and voids.', 'module' => 'POS', 'group' => 'Refunds', 'risk_level' => 'critical', 'is_available' => false],
            ['name' => 'kitchen.orders.view', 'display_name' => 'View Kitchen Display', 'description' => 'View and prepare kitchen orders.', 'module' => 'Kitchen', 'group' => 'KDS', 'risk_level' => 'low', 'is_available' => false],
            ['name' => 'inventory.stock.manage', 'display_name' => 'Manage Inventory & Stock', 'description' => 'Manage ingredients, recipes, and stock levels.', 'module' => 'Inventory', 'group' => 'Stock', 'risk_level' => 'medium', 'is_available' => false],
            ['name' => 'reports.sales.view', 'display_name' => 'View Sales & VAT Reports', 'description' => 'View and export financial and VAT reports.', 'module' => 'Reports', 'group' => 'Finance', 'risk_level' => 'high', 'is_available' => false],
        ];
    }
}
