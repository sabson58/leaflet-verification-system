<?php

namespace App\Services\Reports;

use App\Enums\LeafletStatus;
use App\Models\Leaflet;
use App\Models\LeafletApproval;
use App\Models\User;
use App\Models\VerificationLog;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Defines every report: its filters, the query (with filters applied) and
 * how each record maps to a row. Screen, CSV and PDF output all use the same
 * definition, so exports always respect the applied filters.
 */
class ReportService
{
    public const TYPES = [
        'leaflets' => ['title' => 'Leaflet Registration Report', 'icon' => 'bi-file-earmark-text', 'description' => 'All registered leaflets with their category, department and status.', 'filters' => ['from', 'to', 'category', 'status', 'department']],
        'verifications' => ['title' => 'Verification Report', 'icon' => 'bi-shield-check', 'description' => 'Every public verification attempt and its outcome.', 'filters' => ['from', 'to', 'result', 'method', 'category', 'department']],
        'expired' => ['title' => 'Expired Leaflet Report', 'icon' => 'bi-clock-history', 'description' => 'Leaflets whose validity period has ended.', 'filters' => ['from', 'to', 'category', 'department']],
        'revoked' => ['title' => 'Revoked Leaflet Report', 'icon' => 'bi-slash-circle', 'description' => 'Leaflets withdrawn by the institution, with reasons.', 'filters' => ['from', 'to', 'category', 'department']],
        'staff-activity' => ['title' => 'Staff Activity Report', 'icon' => 'bi-people', 'description' => 'Registrations, submissions and reviews per staff member.', 'filters' => ['from', 'to']],
        'approvals' => ['title' => 'Approval Report', 'icon' => 'bi-check2-square', 'description' => 'Approval, rejection, correction and revocation decisions.', 'filters' => ['from', 'to', 'action', 'category', 'department']],
    ];

    public const APPROVAL_ACTIONS = [
        'approved' => 'Approved', 'rejected' => 'Rejected', 'correction_requested' => 'Correction requested',
        'revoked' => 'Revoked', 'restored' => 'Restored',
    ];

    public function definition(string $type): array
    {
        if (! isset(self::TYPES[$type])) {
            throw new InvalidArgumentException("Unknown report [{$type}]");
        }

        return self::TYPES[$type] + ['type' => $type, 'columns' => $this->columns($type)];
    }

    public function columns(string $type): array
    {
        return match ($type) {
            'leaflets' => ['Reference', 'Title', 'Category', 'Department', 'Issuing Office', 'Issue Date', 'Expiry Date', 'Status', 'Registered By', 'Registered On'],
            'verifications' => ['Date & Time', 'Submitted Reference', 'Leaflet', 'Method', 'Result', 'Reason', 'IP Address'],
            'expired' => ['Reference', 'Title', 'Category', 'Department', 'Issue Date', 'Expiry Date', 'Approved By'],
            'revoked' => ['Reference', 'Title', 'Category', 'Department', 'Revoked On', 'Revoked By', 'Reason'],
            'staff-activity' => ['Staff Member', 'Email', 'Role', 'Registered', 'Submitted', 'Approved', 'Rejected', 'Revoked', 'Total Actions', 'Last Login'],
            'approvals' => ['Date & Time', 'Reference', 'Title', 'Decision', 'By', 'Comment'],
        };
    }

    public function query(string $type, array $f): Builder
    {
        $from = $f['from'] ?? null;
        $to = $f['to'] ?? null;
        $leafletScope = function (Builder $q) use ($f) {
            $q->when($f['category'] ?? null, fn ($q, $c) => $q->whereHas('category', fn ($cq) => $cq->where('slug', $c)))
                ->when($f['department'] ?? null, fn ($q, $d) => $q->where('department', $d));
        };

        return match ($type) {
            'leaflets' => Leaflet::query()->with(['category', 'creator'])
                ->tap($leafletScope)
                ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                ->latest(),

            'verifications' => VerificationLog::query()->with('leaflet')
                ->when(($f['category'] ?? null) || ($f['department'] ?? null), fn ($q) => $q->whereHas('leaflet', $leafletScope))
                ->when($f['result'] ?? null, fn ($q, $r) => $q->where('result', $r))
                ->when($f['method'] ?? null, fn ($q, $m) => $q->where('method', $m))
                ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                ->latest('created_at')->latest('id'),

            'expired' => Leaflet::query()->with(['category', 'approver'])
                ->tap($leafletScope)
                ->where(fn ($q) => $q->where('status', LeafletStatus::Expired->value)
                    ->orWhere(fn ($q) => $q->where('status', LeafletStatus::Active->value)->whereDate('expiry_date', '<', now()->toDateString())))
                ->when($from, fn ($q) => $q->whereDate('expiry_date', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('expiry_date', '<=', $to))
                ->orderByDesc('expiry_date'),

            'revoked' => Leaflet::query()->with(['category', 'revoker'])
                ->tap($leafletScope)
                ->where('status', LeafletStatus::Revoked->value)
                ->when($from, fn ($q) => $q->whereDate('revoked_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('revoked_at', '<=', $to))
                ->orderByDesc('revoked_at'),

            'staff-activity' => User::query()->with('roles')
                ->withCount([
                    'leaflets as registered_count' => fn ($q) => $this->between($q, 'created_at', $from, $to),
                ])
                ->addSelect([
                    'submitted_count' => $this->approvalCount('submitted', $from, $to),
                    'approved_count' => $this->approvalCount('approved', $from, $to),
                    'rejected_count' => $this->approvalCount('rejected', $from, $to),
                    'revoked_count' => $this->approvalCount('revoked', $from, $to),
                    'actions_count' => \App\Models\ActivityLog::query()->selectRaw('COUNT(*)')->whereColumn('activity_logs.user_id', 'users.id')
                        ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                        ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to)),
                ])
                ->orderBy('name'),

            'approvals' => LeafletApproval::query()->with(['leaflet', 'user'])
                ->whereIn('action', array_keys(self::APPROVAL_ACTIONS))
                ->when($f['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
                ->when(($f['category'] ?? null) || ($f['department'] ?? null), fn ($q) => $q->whereHas('leaflet', $leafletScope))
                ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                ->latest('created_at')->latest('id'),

            default => throw new InvalidArgumentException("Unknown report [{$type}]"),
        };
    }

    /** Convert a record into a plain row of display strings matching columns(). */
    public function row(string $type, $r): array
    {
        $d = fn ($date, $fmt = 'd M Y') => $date ? $date->format($fmt) : '—';

        return match ($type) {
            'leaflets' => [$r->reference_number, $r->title, $r->category?->name, $r->department ?: '—', $r->issuing_office,
                $d($r->issue_date), $d($r->expiry_date), $r->status->label(), $r->creator?->name, $d($r->created_at)],
            'verifications' => [$d($r->created_at, 'd M Y H:i'), $r->submitted_reference ?: '—', $r->leaflet?->title ?? '—',
                $r->method->label(), $r->result->shortLabel(), $r->reasonLabel() ?? '—', $r->ip_address ?? '—'],
            'expired' => [$r->reference_number, $r->title, $r->category?->name, $r->department ?: '—', $d($r->issue_date), $d($r->expiry_date), $r->approver?->name ?? '—'],
            'revoked' => [$r->reference_number, $r->title, $r->category?->name, $r->department ?: '—', $d($r->revoked_at, 'd M Y H:i'), $r->revoker?->name ?? '—', $r->revocation_reason ?? '—'],
            'staff-activity' => [$r->name, $r->email, $r->primaryRoleName(), (int) $r->registered_count, (int) $r->submitted_count,
                (int) $r->approved_count, (int) $r->rejected_count, (int) $r->revoked_count, (int) $r->actions_count, $d($r->last_login_at, 'd M Y H:i')],
            'approvals' => [$d($r->created_at, 'd M Y H:i'), $r->leaflet?->reference_number, $r->leaflet?->title,
                self::APPROVAL_ACTIONS[$r->action] ?? $r->action, $r->user?->name ?? 'System', $r->comment ?? '—'],
        };
    }

    /** Human readable summary of applied filters (shown on PDF exports). */
    public function describeFilters(array $f): array
    {
        $labels = ['from' => 'From', 'to' => 'To', 'category' => 'Category', 'status' => 'Status', 'department' => 'Department',
            'result' => 'Result', 'method' => 'Method', 'action' => 'Decision'];

        return collect($f)->filter()->mapWithKeys(fn ($v, $k) => [$labels[$k] ?? $k => $v])->all();
    }

    private function approvalCount(string $action, ?string $from, ?string $to): Builder
    {
        return LeafletApproval::query()->selectRaw('COUNT(*)')
            ->whereColumn('leaflet_approvals.user_id', 'users.id')
            ->where('action', $action)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));
    }

    private function between(Builder $q, string $col, ?string $from, ?string $to): Builder
    {
        return $q->when($from, fn ($q) => $q->whereDate($col, '>=', $from))->when($to, fn ($q) => $q->whereDate($col, '<=', $to));
    }
}
