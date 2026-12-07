<?php

namespace App\Services;

use App\Enums\LeafletStatus;
use App\Enums\VerificationResult;
use App\Models\ActivityLog;
use App\Models\Leaflet;
use App\Models\User;
use App\Models\VerificationLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/** Aggregates dashboard statistics and chart series straight from the database. */
class DashboardService
{
    public function forUser(User $user): array
    {
        $global = $user->can('leaflets.view-any');
        $leaflets = fn (): Builder => Leaflet::query()->when(! $global, fn ($q) => $q->where('created_by', $user->id));
        $verifications = fn (): Builder => VerificationLog::query()->when(! $global,
            fn ($q) => $q->whereHas('leaflet', fn ($lq) => $lq->where('created_by', $user->id)));

        $byStatus = $leaflets()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $byResult = $verifications()->selectRaw('result, COUNT(*) as total')->groupBy('result')->pluck('total', 'result');

        $stats = [
            'total' => (int) $byStatus->sum(),
            'active' => (int) ($byStatus[LeafletStatus::Active->value] ?? 0),
            'pending' => (int) ($byStatus[LeafletStatus::Pending->value] ?? 0),
            'rejected' => (int) ($byStatus[LeafletStatus::Rejected->value] ?? 0),
            'expired' => (int) ($byStatus[LeafletStatus::Expired->value] ?? 0),
            'revoked' => (int) ($byStatus[LeafletStatus::Revoked->value] ?? 0),
            'drafts' => (int) ($byStatus[LeafletStatus::Draft->value] ?? 0),
            'verifications' => (int) $byResult->sum(),
            'successful' => (int) ($byResult[VerificationResult::Valid->value] ?? 0),
            'invalid' => (int) ($byResult[VerificationResult::Invalid->value] ?? 0),
        ];

        return [
            'global' => $global,
            'stats' => $stats,
            'statusChart' => [
                'labels' => collect(LeafletStatus::cases())->map->label()->values(),
                'values' => collect(LeafletStatus::cases())->map(fn ($s) => (int) ($byStatus[$s->value] ?? 0))->values(),
                'keys' => collect(LeafletStatus::cases())->map->value->values(),
            ],
            'verificationChart' => $this->verificationSeries($verifications, 30),
            'registrationChart' => $this->registrationSeries($leaflets, 12),
            'recentLeaflets' => $leaflets()->with(['category', 'creator'])->latest()->limit(6)->get(),
            'recentVerifications' => $verifications()->with('leaflet')->latest('created_at')->latest('id')->limit(8)->get(),
            'recentActivities' => $user->can('audit.view')
                ? ActivityLog::query()->with('user')->latest('created_at')->latest('id')->limit(8)->get()
                : ActivityLog::query()->with('user')->where('user_id', $user->id)->latest('created_at')->latest('id')->limit(8)->get(),
            'pendingQueue' => $user->can('leaflets.approve')
                ? Leaflet::query()->status(LeafletStatus::Pending)->with(['creator', 'category'])->oldest('submitted_at')->limit(5)->get()
                : collect(),
        ];
    }

    /** Daily verification counts (valid vs. other) for the last $days days. */
    private function verificationSeries(callable $query, int $days): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $rows = $query()
            ->where('created_at', '>=', $start)
            ->get(['created_at', 'result'])
            ->groupBy(fn ($l) => $l->created_at->toDateString());

        $labels = $valid = $failed = [];
        for ($d = $start->copy(); $d->lte(now()); $d->addDay()) {
            $day = $rows->get($d->toDateString(), collect());
            $labels[] = $d->format('d M');
            $valid[] = $day->filter(fn ($l) => $l->result === VerificationResult::Valid)->count();
            $failed[] = $day->reject(fn ($l) => $l->result === VerificationResult::Valid)->count();
        }

        return compact('labels', 'valid', 'failed');
    }

    /** Monthly registration counts for the last $months months. */
    private function registrationSeries(callable $query, int $months): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $rows = $query()->where('created_at', '>=', $start)->get(['created_at'])
            ->groupBy(fn ($l) => $l->created_at->format('Y-m'));

        $labels = $values = [];
        for ($m = $start->copy(); $m->lte(now()); $m->addMonth()) {
            $labels[] = $m->format('M Y');
            $values[] = $rows->get($m->format('Y-m'), collect())->count();
        }

        return compact('labels', 'values');
    }

    public static function greeting(?Carbon $now = null): string
    {
        $hour = ($now ?? now())->hour;

        return $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    }
}
