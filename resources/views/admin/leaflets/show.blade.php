@php
    use App\Enums\LeafletStatus;
    $user = auth()->user();
    $qr = $leaflet->currentQrCode;
    $canReview = $user->can('review', $leaflet);
    $ownPending = $leaflet->status === LeafletStatus::Pending && $user->can('leaflets.approve') && ! $canReview;
@endphp
<x-layouts.admin :title="$leaflet->reference_number">
    <x-page-header :title="$leaflet->title" :breadcrumbs="['Leaflets' => route('admin.leaflets.index'), $leaflet->reference_number => null]">
        <x-slot:actions>
            @can('update', $leaflet)
                <a href="{{ route('admin.leaflets.edit', $leaflet) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endcan
            @can('submit', $leaflet)
                <form method="POST" action="{{ route('admin.leaflets.submit', $leaflet) }}" data-confirm="Submit this leaflet for approval? You will not be able to edit it while it is under review.">@csrf
                    <button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i> Submit for approval</button>
                </form>
            @endcan
            @can('revoke', $leaflet)
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#revokeModal"><i class="bi bi-slash-circle me-1"></i> Revoke</button>
            @endcan
            @can('restore', $leaflet)
                <form method="POST" action="{{ route('admin.leaflets.restore', $leaflet) }}" data-confirm="Restore this leaflet? It will verify as valid again (unless expired).">@csrf
                    <button class="btn btn-success" type="submit"><i class="bi bi-arrow-repeat me-1"></i> Restore</button>
                </form>
            @endcan
            @if ($user->can('replaceDocument', $leaflet) || $user->can('delete', $leaflet))
                <div class="dropdown">
                    <button class="btn btn-light btn-icon" data-bs-toggle="dropdown" aria-label="More actions"><i class="bi bi-three-dots-vertical"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        @can('replaceDocument', $leaflet)
                            <li><button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#replaceModal"><i class="bi bi-file-earmark-arrow-up me-2"></i>Replace document</button></li>
                        @endcan
                        @can('delete', $leaflet)
                            <li>
                                <form method="POST" action="{{ route('admin.leaflets.destroy', $leaflet) }}" data-confirm="Archive this leaflet? It will be hidden from lists and can be restored by an administrator.">@csrf @method('DELETE')
                                    <button class="dropdown-item text-danger" type="submit"><i class="bi bi-archive me-2"></i>Archive leaflet</button>
                                </form>
                            </li>
                        @endcan
                    </ul>
                </div>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Status banners --}}
    @if ($leaflet->status === LeafletStatus::Draft && $leaflet->review_note)
        <div class="alert alert-warning d-flex gap-2"><i class="bi bi-arrow-counterclockwise mt-1"></i><div><strong>Corrections requested by the reviewer:</strong> {{ $leaflet->review_note }}</div></div>
    @elseif ($leaflet->status === LeafletStatus::Rejected)
        <div class="alert alert-danger d-flex gap-2"><i class="bi bi-x-octagon mt-1"></i><div><strong>Rejected</strong> by {{ $leaflet->rejecter?->name }} on {{ $leaflet->rejected_at?->format('d M Y H:i') }}: {{ $leaflet->rejection_reason }}</div></div>
    @elseif ($leaflet->status === LeafletStatus::Revoked)
        <div class="alert alert-secondary d-flex gap-2"><i class="bi bi-slash-circle mt-1"></i><div><strong>Revoked</strong> by {{ $leaflet->revoker?->name }} on {{ $leaflet->revoked_at?->format('d M Y H:i') }}: {{ $leaflet->revocation_reason }}. Public verification reports this leaflet as withdrawn.</div></div>
    @elseif ($leaflet->status === LeafletStatus::Approved)
        <div class="alert alert-info d-flex gap-2"><i class="bi bi-calendar-check mt-1"></i><div>Approved and scheduled. It becomes publicly <strong>valid</strong> on {{ $leaflet->issue_date->format('d F Y') }}; until then verification reports it as not yet in circulation.</div></div>
    @elseif ($leaflet->status === LeafletStatus::Expired)
        <div class="alert alert-warning d-flex gap-2"><i class="bi bi-clock-history mt-1"></i><div>This leaflet expired on {{ $leaflet->expiry_date?->format('d F Y') }}. Verification reports it as <strong>expired</strong>.</div></div>
    @endif

    {{-- Review panel --}}
    @if ($leaflet->status === LeafletStatus::Pending)
        <div class="card mb-3 border-warning-subtle" style="background:#fffdf5">
            <div class="card-body d-lg-flex align-items-center justify-content-between gap-3">
                <div class="mb-3 mb-lg-0">
                    <div class="fw-semibold"><i class="bi bi-hourglass-split text-warning me-1"></i> Awaiting approval</div>
                    <div class="small text-muted">Submitted by {{ $leaflet->submitter?->name ?? $leaflet->creator?->name }} {{ $leaflet->submitted_at?->diffForHumans() }}. Review the details and document before deciding.</div>
                    @if ($ownPending)
                        <div class="small text-danger mt-1"><i class="bi bi-person-x me-1"></i>You registered or submitted this leaflet, so another administrator must review it.</div>
                    @endif
                </div>
                @if ($canReview)
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal"><i class="bi bi-check2-circle me-1"></i> Approve</button>
                        <button class="btn btn-outline-warning text-dark" data-bs-toggle="modal" data-bs-target="#correctionModal"><i class="bi bi-arrow-counterclockwise me-1"></i> Request corrections</button>
                        <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-x-circle me-1"></i> Reject</button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>Leaflet details</h2>
                    <x-status-badge :status="$leaflet->status" />
                </div>
                <div class="card-body">
                    <dl class="detail-list">
                        <dt>Reference number</dt>
                        <dd><code class="fs-6 text-dark">{{ $leaflet->reference_number }}</code>
                            <button class="btn btn-sm btn-link p-0 ms-2" data-copy="{{ $leaflet->reference_number }}"><i class="bi bi-clipboard"></i> Copy</button></dd>
                        <dt>Title</dt><dd>{{ $leaflet->title }}</dd>
                        <dt>Description</dt><dd class="fw-normal">{!! nl2br(e($leaflet->description ?: '—')) !!}</dd>
                        <dt>Category</dt><dd>{{ $leaflet->category?->name }}</dd>
                        <dt>Faculty</dt><dd>{{ $leaflet->faculty ?: '—' }}</dd>
                        <dt>Department</dt><dd>{{ $leaflet->department ?: '—' }}</dd>
                        <dt>Issuing office</dt><dd>{{ $leaflet->issuing_office }}</dd>
                        <dt>Issue date</dt><dd>{{ $leaflet->issue_date->format('d F Y') }}</dd>
                        <dt>Expiry date</dt><dd>{{ $leaflet->expiry_date?->format('d F Y') ?? 'No expiry' }}</dd>
                        <dt>Registered by</dt><dd>{{ $leaflet->creator?->name }} <span class="text-muted small">· {{ $leaflet->created_at->format('d M Y H:i') }}</span></dd>
                        @if ($leaflet->submitted_at)<dt>Submitted by</dt><dd>{{ $leaflet->submitter?->name }} <span class="text-muted small">· {{ $leaflet->submitted_at->format('d M Y H:i') }}</span></dd>@endif
                        @if ($leaflet->approved_at)<dt>Approved by</dt><dd>{{ $leaflet->approver?->name }} <span class="text-muted small">· {{ $leaflet->approved_at->format('d M Y H:i') }}</span></dd>@endif
                        @if ($leaflet->updater && $leaflet->updated_at->ne($leaflet->created_at))<dt>Last updated</dt><dd>{{ $leaflet->updater->name }} <span class="text-muted small">· {{ $leaflet->updated_at->format('d M Y H:i') }}</span></dd>@endif
                    </dl>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h2>Document</h2>
                    @can('downloadDocument', $leaflet)
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.leaflets.document', [$leaflet, 'inline' => 1]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light"><i class="bi bi-box-arrow-up-right me-1"></i>Open</a>
                            <a href="{{ route('admin.leaflets.document', $leaflet) }}" class="btn btn-sm btn-light"><i class="bi bi-download me-1"></i>Download</a>
                        </div>
                    @endcan
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-4 small mb-3">
                        <div><span class="text-muted">File:</span> <strong>{{ $leaflet->document_original_name }}</strong></div>
                        <div><span class="text-muted">Version:</span> <strong>{{ $leaflet->document_version }}</strong></div>
                        <div><span class="text-muted">Size:</span> <strong>{{ $leaflet->documentSizeForHumans() }}</strong></div>
                        <div><span class="text-muted">Public download:</span> <strong>{{ $leaflet->document_is_public ? 'Allowed when valid' : 'Private' }}</strong></div>
                    </div>
                    <div class="small text-muted mb-3">SHA-256: <code class="text-break">{{ $leaflet->document_hash }}</code></div>
                    @can('downloadDocument', $leaflet)
                        @if ($leaflet->isImageDocument())
                            <img src="{{ route('admin.leaflets.document', [$leaflet, 'inline' => 1]) }}" alt="Leaflet document preview" class="img-fluid rounded-3 border" style="max-height: 640px">
                        @elseif ($leaflet->document_mime === 'application/pdf')
                            <iframe src="{{ route('admin.leaflets.document', [$leaflet, 'inline' => 1]) }}" title="Leaflet document preview" class="w-100 rounded-3 border" style="height: 560px"></iframe>
                        @endif
                    @endcan
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2>Workflow history</h2></div>
                <div class="card-body">
                    <ul class="timeline">
                        @foreach ($leaflet->approvals as $h)
                            <li>
                                <span class="dot"><i class="bi {{ $h->actionIcon() }}"></i></span>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold">{{ $h->actionLabel() }}</span>
                                    @if ($h->from_status && $h->to_status && $h->from_status !== $h->to_status)
                                        <span class="small text-muted"><x-status-badge :status="$h->from_status" class="opacity-75" /> <i class="bi bi-arrow-right"></i> <x-status-badge :status="$h->to_status" /></span>
                                    @endif
                                </div>
                                @if ($h->comment)<div class="small mt-1">{{ $h->comment }}</div>@endif
                                <div class="meta">{{ $h->user?->name ?? 'System (automatic)' }} · {{ $h->created_at->format('d M Y H:i') }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            @if ($activities->isNotEmpty() && $user->can('audit.view'))
                <div class="card">
                    <div class="card-header"><h2>Audit trail</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>When</th><th>User</th><th>Action</th></tr></thead>
                            <tbody>
                            @foreach ($activities as $a)
                                <tr>
                                    <td class="small text-nowrap">{{ $a->created_at->format('d M Y H:i') }}</td>
                                    <td class="small">{{ $a->user?->name ?? 'System' }}</td>
                                    <td class="small"><a href="{{ route('admin.audit.show', $a) }}">{{ $a->description }}</a></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            <div class="card mb-3" id="qr">
                <div class="card-header"><h2>Verification QR code</h2></div>
                <div class="card-body text-center">
                    @if ($qr && $user->can('viewQr', $leaflet))
                        <div class="qr-frame mb-2"><img src="{{ route('admin.leaflets.qr.image', $leaflet) }}?v={{ $qr->version }}" alt="QR code for {{ $leaflet->reference_number }}"></div>
                        <div class="small text-muted mb-3">Version {{ $qr->version }} · issued {{ $qr->created_at->format('d M Y H:i') }}@if($qr->generator) by {{ $qr->generator->name }}@endif</div>
                        @if ($leaflet->status === LeafletStatus::Revoked)
                            <div class="alert alert-secondary small text-start">This leaflet is revoked — scanning this code shows a <strong>REVOKED</strong> result.</div>
                        @endif
                        <div class="d-grid gap-2">
                            <a href="{{ route('admin.leaflets.qr.download', $leaflet) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download PNG</a>
                            <div class="btn-group">
                                <a href="{{ route('admin.leaflets.qr.labels', $leaflet) }}" target="_blank" rel="noopener" class="btn btn-light"><i class="bi bi-printer me-1"></i> Print labels</a>
                                <a href="{{ route('admin.leaflets.qr.certificate', $leaflet) }}" class="btn btn-light"><i class="bi bi-award me-1"></i> Certificate</a>
                            </div>
                            <button class="btn btn-sm btn-link" data-copy="{{ app(\App\Services\QrCodeService::class)->verificationUrl($qr) }}"><i class="bi bi-link-45deg"></i> Copy verification link</button>
                            @can('regenerateQr', $leaflet)
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#regenerateModal"><i class="bi bi-arrow-clockwise me-1"></i> Regenerate QR code</button>
                            @endcan
                        </div>
                    @elseif (! $qr && $leaflet->status->isApprovedFamily())
                        <x-empty-state icon="bi-qr-code" title="No active QR code" message="The previous QR code was invalidated." />
                        @can('generateQr', $leaflet)
                            <form method="POST" action="{{ route('admin.leaflets.qr.generate', $leaflet) }}">@csrf
                                <button class="btn btn-primary"><i class="bi bi-qr-code me-1"></i> Generate QR code</button>
                            </form>
                        @endcan
                    @else
                        <x-empty-state icon="bi-qr-code" title="QR code not yet issued" message="A secure QR code is generated automatically when this leaflet is approved." />
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><h2>Public verification</h2></div>
                <div class="card-body">
                    @php $totalV = $verificationStats->sum(); @endphp
                    <div class="d-flex align-items-baseline gap-2 mb-3">
                        <span class="fs-2 fw-bold">{{ number_format($totalV) }}</span><span class="text-muted">verification {{ \Illuminate\Support\Str::plural('attempt', $totalV) }}</span>
                    </div>
                    @foreach (\App\Enums\VerificationResult::cases() as $r)
                        @if ($verificationStats[$r->value] ?? 0)
                            <div class="d-flex justify-content-between small mb-1"><x-result-badge :result="$r" /><strong>{{ $verificationStats[$r->value] }}</strong></div>
                        @endif
                    @endforeach
                    <a href="{{ route('verify.reference', ['reference' => $leaflet->reference_number]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light w-100 mt-3"><i class="bi bi-box-arrow-up-right me-1"></i> Test public verification</a>
                    @if ($recentVerifications->isNotEmpty())
                        <hr>
                        <div class="small-caps mb-2">Latest attempts</div>
                        @foreach ($recentVerifications as $v)
                            <a href="{{ route('admin.verifications.show', $v) }}" class="d-flex justify-content-between small py-1 text-body">
                                <span class="text-muted">{{ $v->created_at->format('d M H:i') }} · {{ $v->method->label() }}</span>
                                <x-result-badge :result="$v->result" />
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>

            @if ($leaflet->qrCodes->count() > 1)
                <div class="card">
                    <div class="card-header"><h2>QR credential history</h2></div>
                    <ul class="list-group list-group-flush small">
                        @foreach ($leaflet->qrCodes as $code)
                            <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                                <div>
                                    <div class="fw-semibold">Version {{ $code->version }}</div>
                                    <div class="text-muted">{{ $code->created_at->format('d M Y H:i') }}</div>
                                    @if (! $code->is_current)<div class="text-danger">{{ $code->invalidation_reason }}</div>@endif
                                </div>
                                <span class="badge {{ $code->is_current ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ $code->is_current ? 'Current' : 'Invalidated' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    {{-- ===== Modals ===== --}}
    @if ($canReview)
        <div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.leaflets.approve', $leaflet) }}" class="modal-content border-0 shadow">@csrf
                    <div class="modal-header"><h2 class="modal-title fs-5" id="approveModalLabel">Approve leaflet</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <p>Approving <strong>{{ $leaflet->reference_number }}</strong> makes it publicly verifiable {{ $leaflet->issue_date->isFuture() ? 'from '.$leaflet->issue_date->format('d M Y') : 'immediately' }} and generates its secure QR code.</p>
                        <label for="approve_comment" class="form-label">Comment (optional)</label>
                        <textarea id="approve_comment" name="comment" class="form-control" rows="3" maxlength="1000"></textarea>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success" type="submit"><i class="bi bi-check2-circle me-1"></i> Approve</button></div>
                </form>
            </div>
        </div>
        <x-reason-modal id="rejectModal" :action="route('admin.leaflets.reject', $leaflet)" title="Reject leaflet" button="Reject leaflet" label="Reason for rejection" help="Mandatory. The submitter will see this reason." />
        <x-reason-modal id="correctionModal" :action="route('admin.leaflets.request-correction', $leaflet)" title="Request corrections" button="Return for corrections" tone="warning" label="What needs to be corrected?" help="The leaflet returns to draft so the submitter can fix it and resubmit." />
    @endif
    @can('revoke', $leaflet)
        <x-reason-modal id="revokeModal" :action="route('admin.leaflets.revoke', $leaflet)" title="Revoke leaflet" button="Revoke leaflet" label="Reason for revocation"
            warning="Revoking withdraws this leaflet publicly. Anyone who verifies it will be told it has been withdrawn by the institution." />
    @endcan
    @can('regenerateQr', $leaflet)
        <x-reason-modal id="regenerateModal" :action="route('admin.leaflets.qr.regenerate', $leaflet)" title="Regenerate QR code" button="Regenerate" label="Reason for regeneration"
            warning="All previously printed QR codes for this leaflet will immediately stop working and report INVALID. Only do this if a code was compromised or misprinted." />
    @endcan
    @can('replaceDocument', $leaflet)
        <div class="modal fade" id="replaceModal" tabindex="-1" aria-labelledby="replaceModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.leaflets.replace-document', $leaflet) }}" enctype="multipart/form-data" class="modal-content border-0 shadow">@csrf
                    <div class="modal-header"><h2 class="modal-title fs-5" id="replaceModalLabel">Replace approved document</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body">
                        <div class="alert alert-warning small">The current QR code will be <strong>invalidated</strong> and the leaflet returns to <strong>Pending</strong> for re-approval. A new QR code is issued on approval.</div>
                        <label class="form-label required" for="replace_document">New document</label>
                        <input type="file" id="replace_document" name="document" class="form-control mb-3" accept=".pdf,.jpg,.jpeg,.png,.webp" required>
                        <label class="form-label required" for="replace_reason">Reason</label>
                        <textarea id="replace_reason" name="reason" class="form-control mb-3" rows="3" minlength="10" required></textarea>
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="confirm" value="1" id="replace_confirm" required><label class="form-check-label small" for="replace_confirm">I understand the current QR code will stop working.</label></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="submit">Replace document</button></div>
                </form>
            </div>
        </div>
    @endcan
</x-layouts.admin>
