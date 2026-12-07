@php
    /** @var \App\Services\Verification\VerificationOutcome $outcome */
    $result = $outcome->result;
    $leaflet = $outcome->leaflet;
    $headline = match ($result) {
        \App\Enums\VerificationResult::Valid => 'This leaflet is authentic',
        \App\Enums\VerificationResult::Expired => 'Registered leaflet — no longer valid',
        \App\Enums\VerificationResult::Revoked => 'This leaflet has been withdrawn',
        \App\Enums\VerificationResult::Invalid => 'This leaflet could not be authenticated',
        \App\Enums\VerificationResult::Pending => 'Not approved for public circulation',
        \App\Enums\VerificationResult::Rejected => 'Not approved for public circulation',
    };
@endphp
<x-layouts.public :title="'Verification result: '.$result->shortLabel()">
    <section class="result-hero tone-{{ $result->value }}">
        <div class="container text-center">
            <div class="result-icon mb-3"><i class="bi {{ $result->icon() }}"></i></div>
            <div class="small-caps text-white-50 mb-2">Verification result · {{ $outcome->method->label() }}</div>
            <h1 class="fw-bold mb-2" style="font-size: clamp(1.6rem, 4vw, 2.4rem)">{{ $headline }}</h1>
            <span class="badge bg-white text-dark fs-6 px-3 py-2">{{ $result->shortLabel() }}</span>
        </div>
    </section>

    <section class="pb-5">
        <div class="container" style="max-width: 860px">
            <div class="card result-card border-0">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <x-brand-logo style="width:56px;height:56px" />
                        <div class="flex-grow-1">
                            <div class="fw-bold fs-5">{{ $settings->get('institution_name') }}</div>
                            <div class="text-muted small">{{ $settings->get('portal_title') }}</div>
                        </div>
                        @if ($outcome->isValid())
                            <div class="seal d-none d-sm-inline-flex"><i class="bi bi-patch-check-fill"></i>Verified<br>Authentic</div>
                        @endif
                    </div>

                    <div class="alert alert-{{ match($result->value) { 'valid' => 'success', 'expired', 'pending' => 'warning', 'revoked' => 'secondary', default => 'danger' } }} d-flex gap-2 mb-4" role="status">
                        <i class="bi {{ $result->icon() }} mt-1"></i>
                        <div>{{ $outcome->message }}</div>
                    </div>

                    @if ($outcome->showsLeafletDetails())
                        <h2 class="h6 small-caps mb-3">Registered leaflet details</h2>
                        <dl class="detail-list mb-4">
                            <dt>Leaflet title</dt><dd class="fs-6">{{ $leaflet->title }}</dd>
                            <dt>Reference number</dt><dd><code class="fs-6 text-dark">{{ $leaflet->reference_number }}</code></dd>
                            <dt>Category</dt><dd>{{ $leaflet->category?->name }}</dd>
                            <dt>Issuing office</dt><dd>{{ $leaflet->issuing_office }}</dd>
                            @if ($leaflet->faculty)<dt>Faculty</dt><dd>{{ $leaflet->faculty }}</dd>@endif
                            @if ($leaflet->department)<dt>Department</dt><dd>{{ $leaflet->department }}</dd>@endif
                            <dt>Issue date</dt><dd>{{ $leaflet->issue_date->format('l, d F Y') }}</dd>
                            <dt>Expiry date</dt><dd>{{ $leaflet->expiry_date ? $leaflet->expiry_date->format('l, d F Y') : 'No expiry date' }}</dd>
                            @if ($result === \App\Enums\VerificationResult::Revoked && $leaflet->revoked_at)
                                <dt>Withdrawn on</dt><dd class="text-danger">{{ $leaflet->revoked_at->format('d F Y') }}</dd>
                            @endif
                            <dt>Verified at</dt><dd>{{ $outcome->checkedAt->format('d F Y, H:i:s') }} ({{ config('app.timezone') }})</dd>
                        </dl>

                        @if ($outcome->isValid())
                            <div class="p-3 rounded-3 border bg-light small mb-4">
                                <i class="bi bi-eye me-1 text-primary"></i>
                                <strong>Compare carefully:</strong> the title, reference number, issuing office and dates on your leaflet must match the details above exactly.
                            </div>
                            @if ($outcome->documentIsPublic() && ! empty($token))
                                <a href="{{ route('verify.document', $token) }}" class="btn btn-outline-primary mb-4"><i class="bi bi-file-earmark-arrow-down me-1"></i> Download the official copy</a>
                            @endif
                        @endif
                    @else
                        <dl class="detail-list mb-4">
                            @if ($outcome->submittedReference && $result !== \App\Enums\VerificationResult::Invalid)
                                <dt>Reference number</dt><dd><code class="text-dark">{{ $outcome->submittedReference }}</code></dd>
                            @elseif ($outcome->submittedReference)
                                <dt>Submitted reference</dt><dd><code class="text-dark">{{ $outcome->submittedReference }}</code></dd>
                            @endif
                            <dt>Verified at</dt><dd>{{ $outcome->checkedAt->format('d F Y, H:i:s') }}</dd>
                        </dl>
                        @if (in_array($result, [\App\Enums\VerificationResult::Invalid, \App\Enums\VerificationResult::Rejected], true))
                            <div class="p-3 rounded-3 border small mb-4">
                                <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle text-danger me-1"></i> What should I do?</div>
                                <ul class="mb-0 ps-3 text-muted">
                                    <li>Check that you typed the reference number exactly as printed.</li>
                                    <li>Do not make payments or share personal details based on this leaflet.</li>
                                    <li>Report the leaflet to the institution using the contact details below.</li>
                                </ul>
                            </div>
                        @endif
                    @endif

                    <div class="small text-muted mb-4">Verification ID: <code>{{ strtoupper(substr($outcome->log->uuid, 0, 8)) }}</code> — quote this when contacting the institution about this result.</div>

                    <div class="d-flex flex-wrap gap-2 no-print">
                        <a href="{{ route('home') }}#verify" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i> Verify another leaflet</a>
                        <button type="button" class="btn btn-light" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print result</button>
                        @if (! $outcome->isValid() && $settings->get('institution_email'))
                            <a class="btn btn-outline-danger" href="mailto:{{ $settings->get('institution_email') }}?subject={{ rawurlencode('Leaflet verification: '.$result->shortLabel().' ('.strtoupper(substr($outcome->log->uuid, 0, 8)).')') }}"><i class="bi bi-flag me-1"></i> Report this leaflet</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
