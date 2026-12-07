<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeafletStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leaflets\ReasonRequest;
use App\Http\Requests\Leaflets\ReplaceDocumentRequest;
use App\Models\Leaflet;
use App\Services\LeafletWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Approval workflow actions: submit, approve, reject, correct, revoke, restore. */
class LeafletWorkflowController extends Controller
{
    public function __construct(private LeafletWorkflowService $workflow) {}

    /** Approval queue for reviewers. */
    public function queue(Request $request): View
    {
        abort_unless($request->user()->can('leaflets.approve'), 403);

        $pending = Leaflet::query()->status(LeafletStatus::Pending)
            ->with(['category', 'creator', 'submitter'])
            ->oldest('submitted_at')
            ->paginate(15);

        return view('admin.leaflets.approvals', compact('pending'));
    }

    public function submit(Request $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorize('submit', $leaflet);
        $this->workflow->submit($leaflet, $request->user());

        return back()->with('success', 'Leaflet submitted for approval.');
    }

    public function approve(Request $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorizeReview($request, $leaflet);
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:1000']]);

        $this->workflow->approve($leaflet, $request->user(), $data['comment'] ?? null);

        $message = $leaflet->status === LeafletStatus::Active
            ? 'Leaflet approved and is now publicly verifiable. A QR code has been generated.'
            : 'Leaflet approved. It becomes publicly valid on its issue date ('.$leaflet->issue_date->format('d M Y').'). A QR code has been generated.';

        return redirect()->route('admin.leaflets.show', $leaflet)->with('success', $message);
    }

    public function reject(ReasonRequest $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorizeReview($request, $leaflet);
        $this->workflow->reject($leaflet, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.leaflets.show', $leaflet)->with('success', 'Leaflet rejected. The submitter can see the reason.');
    }

    public function requestCorrection(ReasonRequest $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorizeReview($request, $leaflet);
        $this->workflow->requestCorrection($leaflet, $request->user(), $request->validated('reason'));

        return redirect()->route('admin.leaflets.show', $leaflet)->with('success', 'Leaflet returned to the submitter for corrections.');
    }

    public function revoke(ReasonRequest $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorize('revoke', $leaflet);
        $this->workflow->revoke($leaflet, $request->user(), $request->validated('reason'));

        return back()->with('success', 'Leaflet revoked. Public verification now reports it as withdrawn.');
    }

    public function restore(Request $request, Leaflet $leaflet): RedirectResponse
    {
        $this->authorize('restore', $leaflet);
        $data = $request->validate(['comment' => ['nullable', 'string', 'max:1000']]);
        $this->workflow->restore($leaflet, $request->user(), $data['comment'] ?? null);

        return back()->with('success', "Leaflet restored with status: {$leaflet->status->label()}.");
    }

    public function replaceDocument(ReplaceDocumentRequest $request, Leaflet $leaflet): RedirectResponse
    {
        $this->workflow->replaceApprovedDocument($leaflet, $request->user(), $request->file('document'), $request->validated('reason'));

        return back()->with('success', 'Document replaced. The previous QR code is now invalid and the leaflet is awaiting re-approval.');
    }

    private function authorizeReview(Request $request, Leaflet $leaflet): void
    {
        if ($request->user()->can('review', $leaflet)) {
            return;
        }

        $own = $leaflet->isOwnedBy($request->user()) || (int) $leaflet->submitted_by === (int) $request->user()->id;
        abort(403, $own && $request->user()->can('leaflets.approve')
            ? 'You cannot review a leaflet you registered or submitted. Another administrator must review it.'
            : 'You are not authorised to review this leaflet.');
    }
}
