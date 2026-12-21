<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\License;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LicenseController extends Controller
{
    public function blocked()
    {
        $license = License::current();
        if ($license->isUsable() || request()->user()?->isSupport()) {
            return redirect()->route('dashboard');
        }

        return view('license.blocked', [
            'license' => $license,
            'reason' => $license->blockReason(),
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()?->isSupport(), 403);

        $data = $request->validate([
            'status' => ['required', Rule::in(License::statuses())],
            'trial_ends_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'white_label_enabled' => ['nullable', 'boolean'],
            'company_label' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $license = License::firstOrCreateSingleton();
        $license->fill([
            'status' => $data['status'],
            'trial_ends_at' => $data['trial_ends_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'white_label_enabled' => $request->boolean('white_label_enabled'),
            'company_label' => $data['company_label'] ?? null,
            'notes' => $data['notes'] ?? null,
            'updated_by' => $request->user()->id,
        ]);
        $license->save();

        return redirect()
            ->route('company.edit')
            ->with('status', __('Licencia actualizada.'));
    }
}
