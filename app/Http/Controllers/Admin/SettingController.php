<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Services\AuditLogger;
use App\Services\ReferenceNumberGenerator;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(SettingsService $settings, ReferenceNumberGenerator $references): View
    {
        $this->authorize('settings.manage');

        return view('admin.settings.edit', [
            'values' => $settings->all(),
            'referenceExample' => $references->format((int) now()->format('Y'), 1),
        ]);
    }

    public function update(SettingsRequest $request, SettingsService $settings, AuditLogger $audit): RedirectResponse
    {
        $data = collect($request->validated())->except(['logo', 'remove_logo'])->all();
        $data['allow_self_approval'] = $request->boolean('allow_self_approval') ? '1' : '0';
        $data['reference_prefix'] = strtoupper($data['reference_prefix']);

        $before = $settings->all();

        if ($request->boolean('remove_logo') && $before['institution_logo']) {
            Storage::disk('public')->delete($before['institution_logo']);
            $data['institution_logo'] = null;
        }
        if ($request->hasFile('logo')) {
            if ($before['institution_logo']) {
                Storage::disk('public')->delete($before['institution_logo']);
            }
            $data['institution_logo'] = $request->file('logo')->store('branding', 'public');
        }

        $settings->setMany($data);

        $changes = collect($data)->filter(fn ($v, $k) => ($before[$k] ?? null) != $v)
            ->map(fn ($v, $k) => ['old' => $before[$k] ?? null, 'new' => $v])->all();
        $audit->log('settings.updated', 'Updated institution settings', null, ['changes' => $changes]);

        return back()->with('success', 'Settings saved.');
    }
}
