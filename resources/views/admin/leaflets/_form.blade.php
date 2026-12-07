{{-- Shared leaflet form (create / edit). Expects $leaflet, $categories, $departments. --}}
@php $editing = $leaflet->exists; @endphp
<div class="row g-3">
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header"><h2>Leaflet information</h2></div>
            <div class="card-body">
                <x-form.input name="title" label="Leaflet title" :value="$leaflet->title" :required="true" maxlength="255" placeholder="e.g. Second Semester Examination Timetable" />
                <x-form.textarea name="description" label="Description / summary" :value="$leaflet->description" rows="4" help="A short summary of what the leaflet announces. Not shown publicly unless the leaflet is verified." />
                <div class="row">
                    <div class="col-md-6">
                        <x-form.select name="leaflet_category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$leaflet->leaflet_category_id" placeholder="Select a category" :required="true" />
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="issuing_office" label="Issuing office" :value="$leaflet->issuing_office" :required="true" maxlength="150" list="offices" />
                        <datalist id="offices">
                            @foreach (['Office of the Registrar', 'Admissions Office', 'Examinations and Records', 'Academic Affairs', 'Student Affairs Division', 'Bursary', 'Public Relations Unit', 'Office of the Vice-Chancellor'] as $o)<option value="{{ $o }}">@endforeach
                        </datalist>
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="faculty" label="Faculty / School" :value="$leaflet->faculty" maxlength="150" help="Optional" />
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="department" label="Department" :value="$leaflet->department" maxlength="150" list="departments" help="Optional" />
                        <datalist id="departments">@foreach ($departments as $d)<option value="{{ $d }}">@endforeach</datalist>
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="issue_date" type="date" label="Issue date" :value="$leaflet->issue_date" :required="true" help="Becomes publicly valid from this date once approved." />
                    </div>
                    <div class="col-md-6">
                        <x-form.input name="expiry_date" type="date" label="Expiry date" :value="$leaflet->expiry_date" help="Optional. Verification reports EXPIRED after this date." />
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2>Leaflet document</h2></div>
            <div class="card-body">
                @if ($editing)
                    <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-light mb-3 small">
                        <i class="bi {{ $leaflet->isImageDocument() ? 'bi-file-earmark-image' : 'bi-file-earmark-pdf' }} fs-4 text-danger"></i>
                        <div class="min-w-0">
                            <div class="fw-semibold text-truncate">{{ $leaflet->document_original_name }}</div>
                            <div class="text-muted">Version {{ $leaflet->document_version }} · {{ $leaflet->documentSizeForHumans() }}</div>
                        </div>
                    </div>
                @endif
                <label for="document" class="form-label {{ $editing ? '' : 'required' }}">{{ $editing ? 'Replace document' : 'Upload document' }}</label>
                <input type="file" id="document" name="document" class="form-control @error('document') is-invalid @enderror"
                    accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp" data-preview="#docPreview" @if(! $editing) required @endif>
                @error('document')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div id="docPreview" class="small text-primary mt-1"></div>
                <div class="form-text">PDF, JPG, PNG or WEBP · max {{ round(config('leaflets.document_max_kb') / 1024) }} MB. Stored privately; a SHA-256 fingerprint is recorded.</div>

                <div class="form-check form-switch mt-3">
                    <input type="hidden" name="document_is_public" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="document_is_public" name="document_is_public" value="1" @checked(old('document_is_public', $leaflet->document_is_public))>
                    <label class="form-check-label" for="document_is_public">Allow public download after verification</label>
                </div>
                <div class="form-text">When enabled, people who verify a <strong>valid</strong> leaflet via its QR code can download the official copy.</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <div class="small text-muted mb-3"><i class="bi bi-info-circle me-1"></i>
                    @if ($editing)
                        Reference <code>{{ $leaflet->reference_number }}</code> stays the same.
                    @else
                        A unique reference number is generated automatically when you save.
                    @endif
                    Leaflets become publicly verifiable only after an administrator approves them.
                </div>
                <div class="d-grid gap-2">
                    @can('leaflets.submit')
                        <button type="submit" name="action" value="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i> Save &amp; submit for approval</button>
                    @endcan
                    <button type="submit" name="action" value="draft" class="btn btn-outline-primary"><i class="bi bi-save me-1"></i> Save as draft</button>
                    <a href="{{ $editing ? route('admin.leaflets.show', $leaflet) : route('admin.leaflets.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</div>
