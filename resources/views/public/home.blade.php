<x-layouts.public :scanner="true">
    {{-- ================= HERO + VERIFY PANEL ================= --}}
    <section class="hero" id="verify">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <span class="eyebrow mb-3"><i class="bi bi-shield-check"></i> Official verification service</span>
                    <h1 class="mb-3">Is this leaflet really from {{ $settings->get('institution_short_name') ?: $settings->get('institution_name') }}?</h1>
                    <p class="lead mb-4">{{ $settings->get('portal_tagline') }}</p>
                    <div class="trust-row">
                        <span><i class="bi bi-check2-circle me-1"></i> Free &amp; no account needed</span>
                        <span><i class="bi bi-qr-code-scan me-1"></i> Scan or type</span>
                        <span><i class="bi bi-lightning-charge me-1"></i> Instant result</span>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="verify-panel">
                        <ul class="nav nav-pills nav-fill mb-3 bg-light rounded-3 p-1" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="tab-manual" data-bs-toggle="pill" data-bs-target="#pane-manual" type="button" role="tab" aria-controls="pane-manual" aria-selected="true"><i class="bi bi-keyboard me-1"></i> Reference Number</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-scan" data-bs-toggle="pill" data-bs-target="#pane-scan" type="button" role="tab" aria-controls="pane-scan" aria-selected="false"><i class="bi bi-qr-code-scan me-1"></i> Scan QR Code</button>
                            </li>
                        </ul>
                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="pane-manual" role="tabpanel" aria-labelledby="tab-manual" tabindex="0">
                                <form action="{{ route('verify.reference') }}" method="GET" novalidate>
                                    <label for="reference" class="form-label">Enter the reference number printed on the leaflet</label>
                                    <div class="input-group input-group-lg mb-2">
                                        <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-muted"></i></span>
                                        <input type="text" id="reference" name="reference" value="{{ old('reference') }}"
                                            class="form-control verify-input @error('reference') is-invalid @enderror"
                                            placeholder="e.g. {{ app(\App\Services\ReferenceNumberGenerator::class)->format((int) now()->format('Y'), 1) }}"
                                            autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="100" required>
                                        @error('reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <button type="submit" class="btn btn-accent btn-lg w-100 mt-2"><i class="bi bi-shield-check me-1"></i> Verify Leaflet</button>
                                </form>
                                <p class="small text-muted mb-0 mt-3"><i class="bi bi-info-circle me-1"></i>The reference number usually appears near the QR code or at the bottom of the leaflet.</p>
                            </div>
                            <div class="tab-pane fade" id="pane-scan" role="tabpanel" aria-labelledby="tab-scan" tabindex="0">
                                <div id="qr-reader" data-verify-base="{{ url('/v') }}/">
                                    <div class="text-center p-4">
                                        <i class="bi bi-qr-code-scan fs-1 d-block mb-2"></i>
                                        Tap <strong class="text-white">Start camera</strong> to scan the leaflet's QR code
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <button type="button" id="scan-start" class="btn btn-accent flex-fill"><i class="bi bi-camera-video me-1"></i> Start camera</button>
                                    <button type="button" id="scan-stop" class="btn btn-outline-secondary flex-fill d-none"><i class="bi bi-stop-circle me-1"></i> Stop</button>
                                    <label class="btn btn-outline-primary flex-fill mb-0">
                                        <i class="bi bi-image me-1"></i> Upload photo
                                        <input type="file" id="scan-file" accept="image/*" class="d-none">
                                    </label>
                                </div>
                                <div id="scan-status" class="small mt-2 text-muted">Your camera is only used in your browser to read the code — no images are uploaded.</div>
                                <p class="small text-muted mb-0 mt-2">Can't scan? <a href="#" onclick="bootstrap.Tab.getOrCreateInstance(document.getElementById('tab-manual')).show(); return false;">Enter the reference number instead</a>.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ================= HOW IT WORKS ================= --}}
    <section class="section" id="how-it-works">
        <div class="container">
            <div class="text-center mb-5">
                <div class="small-caps mb-2">How verification works</div>
                <h2 class="section-title">Three steps to confirm authenticity</h2>
                <p class="text-muted mx-auto" style="max-width: 620px">Every official leaflet is registered and approved by the institution before release, and carries a unique reference number and a secure QR code.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="num">1</span>
                        <h3 class="h5 fw-bold">Find the code</h3>
                        <p class="text-muted mb-0">Locate the QR code or the reference number (for example <code>{{ app(\App\Services\ReferenceNumberGenerator::class)->format((int) now()->format('Y'), 25) }}</code>) on the leaflet.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="num">2</span>
                        <h3 class="h5 fw-bold">Scan or enter it</h3>
                        <p class="text-muted mb-0">Scan the QR code with your phone camera, or type the reference number into the verification box above.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="step-card">
                        <span class="num">3</span>
                        <h3 class="h5 fw-bold">Compare the details</h3>
                        <p class="text-muted mb-0">Check that the title, issuing office and dates shown match your leaflet exactly. Any difference means it may have been altered.</p>
                    </div>
                </div>
            </div>

            <div class="row g-3 mt-4">
                @foreach ([
                    ['bi-patch-check-fill', 'text-success', 'Valid', 'Approved, active and within its validity period.'],
                    ['bi-clock-history', 'text-orange', 'Expired', 'Genuine, but its validity period has ended.'],
                    ['bi-slash-circle-fill', 'text-dark', 'Revoked', 'Genuine, but withdrawn by the institution.'],
                    ['bi-hourglass-split', 'text-warning', 'Pending', 'Registered but not yet approved for circulation.'],
                    ['bi-shield-x', 'text-danger', 'Rejected', 'Was not approved — do not rely on it.'],
                    ['bi-x-octagon-fill', 'text-danger', 'Invalid', 'No official record — possibly fake.'],
                ] as [$icon, $color, $name, $text])
                    <div class="col-sm-6 col-lg-4">
                        <div class="outcome-chip">
                            <i class="bi {{ $icon }} {{ $color }}"></i>
                            <div><div class="fw-bold">{{ $name }}</div><div class="small text-muted">{{ $text }}</div></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= FAQ ================= --}}
    <section class="section section-alt" id="faq">
        <div class="container" style="max-width: 860px">
            <div class="text-center mb-5">
                <div class="small-caps mb-2">Questions</div>
                <h2 class="section-title">Frequently asked questions</h2>
            </div>
            <div class="accordion" id="faqAccordion">
                @foreach ([
                    ['Do I need an account to verify a leaflet?', 'No. Verification is free and open to everyone — students, parents, employers and members of the public. No registration or login is required.'],
                    ['What should I do if a leaflet shows as INVALID?', 'Do not act on it, make payments or share personal information based on it. Report the leaflet to the institution using the contact details at the bottom of this page.'],
                    ['The result says VALID but some details differ from my copy. Is it genuine?', 'No. A genuine leaflet must match the details shown on the verification result exactly. Differences in title, dates or issuing office suggest the leaflet has been altered.'],
                    ['Why does a genuine leaflet show as EXPIRED or REVOKED?', 'Expired leaflets were genuine but their validity period has ended. Revoked leaflets were withdrawn by the institution, for example because they were replaced by a corrected version. Neither should be relied on.'],
                    ['The camera scanner does not work on my phone. What can I do?', 'Make sure you allowed camera access for this site. Alternatively, upload a photo of the QR code using “Upload photo”, scan the code with your phone\'s built-in camera app, or type the reference number manually.'],
                    ['Is my information collected when I verify?', 'We record the time, verification method, result and basic technical information (such as IP address) to detect fraud and abuse. We do not ask for or store your name or contact details.'],
                ] as $i => [$q, $a])
                    <div class="accordion-item mb-2 rounded-3 overflow-hidden">
                        <h3 class="accordion-header">
                            <button class="accordion-button {{ $i ? 'collapsed' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#faq{{ $i }}" aria-expanded="{{ $i ? 'false' : 'true' }}" aria-controls="faq{{ $i }}">{{ $q }}</button>
                        </h3>
                        <div id="faq{{ $i }}" class="accordion-collapse collapse {{ $i ? '' : 'show' }}" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">{{ $a }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= REPORT CTA ================= --}}
    <section class="section">
        <div class="container">
            <div class="card border-0 shadow-sm" style="background: linear-gradient(135deg, var(--accent-soft), #fff)">
                <div class="card-body p-4 p-lg-5 d-lg-flex align-items-center justify-content-between gap-4">
                    <div>
                        <h2 class="h3 fw-bold mb-2">Found a suspicious leaflet?</h2>
                        <p class="text-muted mb-lg-0">Help protect students and the public by reporting fake or altered leaflets to the institution.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @if ($settings->get('institution_email'))
                            <a href="mailto:{{ $settings->get('institution_email') }}?subject={{ rawurlencode('Suspicious leaflet report') }}" class="btn btn-primary btn-lg"><i class="bi bi-envelope me-1"></i> Report by email</a>
                        @endif
                        @if ($settings->get('institution_phone'))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->get('institution_phone')) }}" class="btn btn-outline-primary btn-lg"><i class="bi bi-telephone me-1"></i> Call us</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
