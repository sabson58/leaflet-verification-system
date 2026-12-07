<x-layouts.admin title="Settings">
    <x-page-header title="Institution & system settings" subtitle="Branding and identity shown across the public portal, documents and dashboard."
        :breadcrumbs="['Settings' => null]" />

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate>
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mb-3">
                    <div class="card-header"><h2>Institution information</h2></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8"><x-form.input name="institution_name" label="Institution name" :value="$values['institution_name']" :required="true" /></div>
                            <div class="col-md-4"><x-form.input name="institution_short_name" label="Short name / acronym" :value="$values['institution_short_name']" /></div>
                        </div>
                        <x-form.input name="institution_address" label="Address" :value="$values['institution_address']" />
                        <div class="row">
                            <div class="col-md-6"><x-form.input name="institution_email" type="email" label="Official email" :value="$values['institution_email']" /></div>
                            <div class="col-md-6"><x-form.input name="institution_phone" label="Official phone" :value="$values['institution_phone']" /></div>
                        </div>
                        <x-form.input name="institution_website" type="url" label="Official website" :value="$values['institution_website']" placeholder="https://" />
                    </div>
                </div>
                <div class="card mb-3">
                    <div class="card-header"><h2>Verification portal</h2></div>
                    <div class="card-body">
                        <x-form.input name="portal_title" label="Portal title" :value="$values['portal_title']" :required="true" />
                        <x-form.textarea name="portal_tagline" label="Homepage tagline" :value="$values['portal_tagline']" rows="2" />
                        <x-form.textarea name="footer_text" label="Footer text" :value="$values['footer_text']" rows="2" />
                        <div class="row">
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="primary_color">Primary colour</label>
                                <input type="color" class="form-control form-control-color w-100" id="primary_color" name="primary_color" value="{{ old('primary_color', $values['primary_color']) }}">
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="accent_color">Accent colour</label>
                                <input type="color" class="form-control form-control-color w-100" id="accent_color" name="accent_color" value="{{ old('accent_color', $values['accent_color']) }}">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-header"><h2>Reference numbers &amp; workflow</h2></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6"><x-form.input name="reference_prefix" label="Reference prefix" :value="$values['reference_prefix']" :required="true" help="e.g. UNI/LEAF or FPT/NOTICE" /></div>
                            <div class="col-md-6"><x-form.input name="reference_padding" type="number" min="3" max="10" label="Sequence digits" :value="$values['reference_padding']" :required="true" /></div>
                        </div>
                        <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Next references will look like <code>{{ $referenceExample }}</code>. Numbering restarts each year. Existing references never change.</div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="allow_self_approval" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="allow_self_approval" name="allow_self_approval" value="1" @checked(old('allow_self_approval', $values['allow_self_approval']) == '1')>
                            <label class="form-check-label" for="allow_self_approval">Allow reviewers to approve their own submissions</label>
                        </div>
                        <div class="form-text">Off by default (separation of duties). Individual users can also be granted the “approve own submissions” permission.</div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card mb-3">
                    <div class="card-header"><h2>Institution logo</h2></div>
                    <div class="card-body text-center">
                        <div class="mb-3 d-flex justify-content-center"><x-brand-logo style="width:110px;height:110px;font-size:1.6rem;border-radius:18px;border:1px solid var(--border)" /></div>
                        <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/png,image/jpeg,image/webp">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">PNG, JPG or WEBP, max 2 MB. A square image works best.</div>
                        @if ($values['institution_logo'])
                            <div class="form-check mt-2 text-start"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo"><label class="form-check-label small" for="remove_logo">Remove current logo</label></div>
                        @endif
                    </div>
                </div>
                <div class="card">
                    <div class="card-body d-grid">
                        <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-save me-1"></i> Save settings</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</x-layouts.admin>
