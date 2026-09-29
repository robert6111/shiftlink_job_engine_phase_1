<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Enums\PayBasis;
use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\WorkType;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\ChannelRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Platform settings.
 *
 * Only application settings stored in the database are shown. Environment
 * values, database credentials, API keys and private keys are never read or
 * displayed here.
 */
class SettingController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ChannelRegistry $channels,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'groups' => SystemSetting::orderBy('group')->orderBy('key')->get()->groupBy('group'),
            // Read-only: the approved matching weights are fixed in Phase 1.
            'weights' => config('shiftlink.matching.weights'),
            'workTypes' => WorkType::orderBy('sort_order')->get(),
            'payBases' => PayBasis::options(),
            'channels' => $this->channels->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $submitted = $request->input('settings', []);

        $editable = SystemSetting::where('is_editable', true)->get()->keyBy('key');

        $rules = [];
        foreach ($editable as $key => $setting) {
            $rules['settings.'.$key] = match ($setting->type) {
                'integer' => ['nullable', 'integer', 'min:0', 'max:100000'],
                'boolean' => ['nullable'],
                default => ['nullable', 'string', 'max:500'],
            };
        }

        $request->validate($rules);

        $changed = [];

        DB::transaction(function () use ($submitted, $editable, &$changed) {
            foreach ($editable as $key => $setting) {
                $value = $setting->type === 'boolean'
                    ? (isset($submitted[$key]) ? '1' : '0')
                    : (string) ($submitted[$key] ?? '');

                if ($value !== (string) $setting->value) {
                    $changed[$key] = ['from' => $setting->value, 'to' => $value];
                    $setting->update(['value' => $value]);
                }
            }
        });

        if ($changed !== []) {
            $this->audit->log(
                action: AuditAction::SettingUpdated,
                summary: count($changed).' platform '.Str::plural('setting', count($changed)).' updated',
                before: collect($changed)->map(fn ($c) => $c['from'])->all(),
                after: collect($changed)->map(fn ($c) => $c['to'])->all(),
            );
        }

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', $changed === [] ? 'No changes to save.' : 'Settings saved.');
    }
}
