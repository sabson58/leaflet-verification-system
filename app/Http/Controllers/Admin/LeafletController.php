<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeafletStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leaflets\StoreLeafletRequest;
use App\Http\Requests\Leaflets\UpdateLeafletRequest;
use App\Models\ActivityLog;
use App\Models\Leaflet;
use App\Models\LeafletCategory;
use App\Services\LeafletService;
use App\Services\LeafletWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeafletController extends Controller
{
    public function __construct(private LeafletService $leaflets) {}

    public function index(Request $request, LeafletWorkflowService $workflow): View
    {
        $this->authorize('viewAny', Leaflet::class);
        $workflow->syncScheduledStatuses();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:'.implode(',', array_keys(LeafletStatus::options()))],
            'category' => ['nullable', 'string', 'max:140'],
            'department' => ['nullable', 'string', 'max:150'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'scope' => ['nullable', 'in:mine,all,archived'],
        ]);

        $user = $request->user();
        $scope = $filters['scope'] ?? ($user->can('leaflets.view-any') ? 'all' : 'mine');

        $leaflets = Leaflet::query()
            ->with(['category', 'creator'])
            ->when($scope === 'archived', fn ($q) => $q->onlyTrashed())
            ->when(! $user->can('leaflets.view-any') || $scope === 'mine', fn ($q) => $q->where('created_by', $user->id))
            ->filter($filters)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.leaflets.index', [
            'leaflets' => $leaflets,
            'filters' => $filters,
            'scope' => $scope,
            'categories' => LeafletCategory::query()->orderBy('name')->get(),
            'departments' => $this->leaflets->departments(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Leaflet::class);

        return view('admin.leaflets.create', [
            'leaflet' => new Leaflet(['issue_date' => now(), 'issuing_office' => 'Office of the Registrar']),
            'categories' => LeafletCategory::query()->active()->orderBy('name')->get(),
            'departments' => $this->leaflets->departments(),
        ]);
    }

    public function store(StoreLeafletRequest $request): RedirectResponse
    {
        $submit = $request->input('action') === 'submit' && $request->user()->can('leaflets.submit');
        $leaflet = $this->leaflets->create($request->validatedDetails(), $request->file('document'), $request->user(), $submit);

        return redirect()->route('admin.leaflets.show', $leaflet)->with('success', $submit
            ? "Leaflet {$leaflet->reference_number} registered and submitted for approval."
            : "Leaflet {$leaflet->reference_number} saved as draft.");
    }

    public function show(Request $request, Leaflet $leaflet): View
    {
        $this->authorize('view', $leaflet);

        $leaflet->load(['category', 'creator', 'updater', 'submitter', 'approver', 'rejecter', 'revoker',
            'currentQrCode.generator', 'qrCodes.generator', 'approvals.user']);

        return view('admin.leaflets.show', [
            'leaflet' => $leaflet,
            'activities' => ActivityLog::query()->with('user')
                ->where('subject_type', Leaflet::class)->where('subject_id', $leaflet->id)
                ->latest('created_at')->latest('id')->limit(50)->get(),
            'verificationStats' => $leaflet->verificationLogs()->selectRaw('result, COUNT(*) as total')->groupBy('result')->pluck('total', 'result'),
            'recentVerifications' => $request->user()->can('viewAny', \App\Models\VerificationLog::class)
                ? $leaflet->verificationLogs()->latest('created_at')->limit(10)->get() : collect(),
        ]);
    }

    public function edit(Leaflet $leaflet): View
    {
        $this->authorize('update', $leaflet);

        return view('admin.leaflets.edit', [
            'leaflet' => $leaflet,
            'categories' => LeafletCategory::query()->where('is_active', true)->orWhere('id', $leaflet->leaflet_category_id)->orderBy('name')->get(),
            'departments' => $this->leaflets->departments(),
        ]);
    }

    public function update(UpdateLeafletRequest $request, Leaflet $leaflet, LeafletWorkflowService $workflow): RedirectResponse
    {
        $this->leaflets->update($leaflet, $request->validatedDetails(), $request->file('document'), $request->user());

        if ($request->input('action') === 'submit' && $request->user()->can('submit', $leaflet->fresh())) {
            $workflow->submit($leaflet, $request->user());

            return redirect()->route('admin.leaflets.show', $leaflet)->with('success', 'Leaflet updated and submitted for approval.');
        }

        return redirect()->route('admin.leaflets.show', $leaflet)->with('success', 'Leaflet updated.');
    }

    public function destroy(Request $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorize('delete', $leaflet);
        $this->leaflets->archive($leaflet, $request->user());

        return redirect()->route('admin.leaflets.index')->with('success', "Leaflet {$leaflet->reference_number} archived.");
    }

    public function unarchive(Request $request, string $uuid): RedirectResponse
    {
        $leaflet = Leaflet::onlyTrashed()->where('uuid', $uuid)->firstOrFail();
        $this->authorize('unarchive', $leaflet);
        $this->leaflets->restoreArchived($leaflet, $request->user());

        return redirect()->route('admin.leaflets.show', $leaflet)->with('success', "Leaflet {$leaflet->reference_number} restored from archive.");
    }

    /** Private document download / inline preview for authorised staff. */
    public function document(Request $request, Leaflet $leaflet): StreamedResponse
    {
        $this->authorize('downloadDocument', $leaflet);
        abort_unless(Storage::disk(LeafletService::DISK)->exists($leaflet->document_path), 404);

        $name = str_replace('/', '-', $leaflet->reference_number).'.'.pathinfo($leaflet->document_path, PATHINFO_EXTENSION);
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        return Storage::disk(LeafletService::DISK)->response($leaflet->document_path, $name, [
            'Content-Type' => $leaflet->document_mime,
            'X-Content-Type-Options' => 'nosniff',
        ], $disposition);
    }
}
