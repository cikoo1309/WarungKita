<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Services\ActivityLogService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(SettingsService $settings): View
    {
        $values = $settings->all();

        return view('settings.edit', compact('values'));
    }

    public function update(
        UpdateSettingsRequest $request,
        SettingsService $settings,
        ActivityLogService $activityLog,
    ): RedirectResponse {
        $before = $settings->all();
        $settings->putMany($request->validated());
        $after = $settings->all();

        $activityLog->record(
            'settings.updated',
            'Pengaturan dasar diperbarui.',
            $request->user(),
            metadata: [
                'changed_keys' => array_keys(array_diff_assoc($after, $before)),
            ],
        );

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Pengaturan berhasil disimpan.');
    }
}
