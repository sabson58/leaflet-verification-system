<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VerificationMethod;
use App\Enums\VerificationResult;
use App\Http\Controllers\Controller;
use App\Models\VerificationLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', VerificationLog::class);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'result' => ['nullable', 'in:'.implode(',', array_keys(VerificationResult::options()))],
            'method' => ['nullable', 'in:'.implode(',', array_keys(VerificationMethod::options()))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $base = VerificationLog::query()
            ->when(! $user->can('verifications.view-any'), fn ($q) => $q->whereHas('leaflet', fn ($lq) => $lq->where('created_by', $user->id)));

        $logs = (clone $base)->with('leaflet')->filter($filters)
            ->latest('created_at')->latest('id')->paginate(20)->withQueryString();

        $summary = (clone $base)->filter($filters)->selectRaw('result, COUNT(*) as total')->groupBy('result')->pluck('total', 'result');

        return view('admin.verifications.index', compact('logs', 'filters', 'summary'));
    }

    public function show(VerificationLog $verification): View
    {
        $this->authorize('view', $verification);
        $verification->load(['leaflet.category', 'qrCode']);

        return view('admin.verifications.show', ['log' => $verification]);
    }
}
