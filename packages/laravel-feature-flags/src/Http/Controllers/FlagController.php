<?php

namespace Mostafawebdev\FeatureFlags\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Mostafawebdev\FeatureFlags\Models\Flag;
use Mostafawebdev\FeatureFlags\Models\Target;
use Mostafawebdev\FeatureFlags\Support\FlagResolver;

class FlagController extends Controller
{
    public function index()
    {
        return view('feature-flags::index', [
            'flags' => Flag::query()->withCount('targets')->orderBy('key')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9._-]+$/', Rule::unique('feature_flags', 'key')],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        Flag::create([
            'key' => $data['key'],
            'description' => $data['description'] ?? null,
            'enabled' => false,
            'rollout' => 100,
        ]);

        return redirect()->route('feature-flags.show', $data['key'])->with('status', 'Flag created, off by default.');
    }

    public function show(Flag $flag, FlagResolver $resolver)
    {
        return view('feature-flags::show', [
            'flag' => $flag->load('targets'),
            'evaluation' => session('evaluation'),
        ]);
    }

    public function update(Request $request, Flag $flag): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['nullable', 'string', 'max:255'],
            'rollout' => ['required', 'integer', 'min:0', 'max:100'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        $flag->update([
            'description' => $data['description'] ?? null,
            'rollout' => $data['rollout'],
            'enabled' => (bool) ($data['enabled'] ?? false),
        ]);

        return back()->with('status', 'Saved. The cache entry was flushed.');
    }

    public function toggle(Flag $flag): RedirectResponse
    {
        $flag->update(['enabled' => ! $flag->enabled]);

        return back()->with('status', $flag->enabled ? 'Switched on.' : 'Switched off.');
    }

    public function storeTarget(Request $request, Flag $flag): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['user', 'tenant'])],
            'value' => ['required', 'string', 'max:120'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        Target::updateOrCreate(
            ['feature_flag_id' => $flag->id, 'type' => $data['type'], 'value' => $data['value']],
            ['enabled' => (bool) ($data['enabled'] ?? true)],
        );

        return back()->with('status', 'Target saved.');
    }

    public function destroyTarget(Flag $flag, Target $target): RedirectResponse
    {
        abort_unless($target->feature_flag_id === $flag->id, 404);

        $target->delete();

        return back()->with('status', 'Target removed.');
    }

    public function evaluate(Request $request, Flag $flag, FlagResolver $resolver): RedirectResponse
    {
        $context = array_filter([
            'user' => $request->string('user')->toString(),
            'tenant' => $request->string('tenant')->toString(),
        ], fn ($value) => $value !== '');

        return back()->with('evaluation', $resolver->explain($flag->key, $context) + ['context' => $context]);
    }
}
