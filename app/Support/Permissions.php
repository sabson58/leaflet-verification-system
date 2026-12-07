<?php

namespace App\Support;

use App\Models\User;

/** Single source of truth for granular permissions and default role grants. */
final class Permissions
{
    public const GROUPS = [
        'Dashboard' => [
            'dashboard.view' => 'Access the administrative dashboard',
        ],
        'Leaflets' => [
            'leaflets.view-any' => 'View all leaflets (not only own)',
            'leaflets.create' => 'Register new leaflets',
            'leaflets.update' => 'Edit own draft / rejected leaflets',
            'leaflets.update-any' => 'Edit any draft / rejected leaflet',
            'leaflets.submit' => 'Submit leaflets for approval',
            'leaflets.replace-document' => 'Replace the document of an approved leaflet',
            'leaflets.delete' => 'Archive draft or rejected leaflets',
            'leaflets.download' => 'Download private leaflet documents',
        ],
        'Approval Workflow' => [
            'leaflets.approve' => 'Approve, reject or request corrections',
            'leaflets.approve-own' => 'Approve own submissions (separation-of-duty override)',
            'leaflets.revoke' => 'Revoke approved leaflets',
            'leaflets.restore' => 'Restore revoked leaflets and archived records',
        ],
        'QR Codes' => [
            'qr.view' => 'Preview, download and print QR codes',
            'qr.generate' => 'Generate missing QR codes for approved leaflets',
            'qr.regenerate' => 'Regenerate QR codes (invalidates old codes)',
        ],
        'Verification Records' => [
            'verifications.view-any' => 'View all verification attempts',
            'verifications.view-own' => 'View verification attempts for own leaflets',
        ],
        'Administration' => [
            'categories.manage' => 'Manage leaflet categories',
            'users.manage' => 'Manage staff accounts',
            'roles.manage' => 'Manage roles and their permissions',
            'audit.view' => 'View audit logs',
            'reports.view' => 'View and export reports',
            'settings.manage' => 'Configure institution & system settings',
        ],
    ];

    /** Permissions that only a Super Administrator may grant to others. */
    public const PRIVILEGED = ['roles.manage', 'settings.manage', 'users.manage', 'leaflets.approve-own'];

    public static function all(): array
    {
        return collect(self::GROUPS)->flatMap(fn ($g) => array_keys($g))->values()->all();
    }

    public static function defaultRoles(): array
    {
        return [
            // Super Administrator receives every ability through Gate::before.
            User::SUPER_ADMIN => self::all(),
            User::ADMINISTRATOR => [
                'dashboard.view', 'leaflets.view-any', 'leaflets.create', 'leaflets.update', 'leaflets.update-any',
                'leaflets.submit', 'leaflets.replace-document', 'leaflets.delete', 'leaflets.download',
                'leaflets.approve', 'leaflets.revoke', 'leaflets.restore',
                'qr.view', 'qr.generate', 'qr.regenerate',
                'verifications.view-any', 'verifications.view-own', 'categories.manage', 'audit.view', 'reports.view',
            ],
            User::STAFF => [
                'dashboard.view', 'leaflets.create', 'leaflets.update', 'leaflets.submit', 'leaflets.download', 'leaflets.delete',
                'qr.view', 'qr.generate', 'verifications.view-own',
            ],
        ];
    }

    public static function systemRoles(): array
    {
        return array_keys(self::defaultRoles());
    }
}
