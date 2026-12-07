@extends('feature-flags::layout')

@section('title', $flag->key)

@section('content')
    <p class="crumbs"><a href="{{ route('feature-flags.index') }}">Flags</a> / {{ $flag->key }}</p>

    <div class="page-head">
        <div>
            <p class="eyebrow">Flag</p>
            <h1 class="mono" style="font-size:28px">{{ $flag->key }}</h1>
            <p class="lede">{{ $flag->description }}</p>
        </div>
        <div class="head-actions">
            <span class="badge {{ $flag->enabled ? 'badge-on' : 'badge-off' }}" style="padding:8px 14px">{{ $flag->stateLabel() }}</span>
            <form method="post" action="{{ route('feature-flags.toggle', $flag) }}">
                @csrf
                <button class="btn" type="submit">{{ $flag->enabled ? 'Switch off' : 'Switch on' }}</button>
            </form>
        </div>
    </div>

    <div class="split">
        <div class="card">
            <div class="section-title"><h2>Switch and rollout</h2></div>
            <form method="post" action="{{ route('feature-flags.update', $flag) }}" class="stack">
                @csrf
                <label class="field">
                    <span>Description</span>
                    <input type="text" name="description" value="{{ $flag->description }}">
                </label>
                <label class="field">
                    <span>Rollout percentage</span>
                    <input type="number" name="rollout" min="0" max="100" value="{{ $flag->rollout }}">
                </label>
                <label class="row" style="font-size:13.5px;text-transform:none;letter-spacing:0;color:var(--ink)">
                    <input type="checkbox" name="enabled" value="1" @checked($flag->enabled)>
                    Enabled
                </label>
                <div><button class="btn btn-dark" type="submit">Save</button></div>
            </form>
        </div>

        <div class="card">
            <div class="section-title"><h2>Who sees this</h2></div>
            <form method="post" action="{{ route('feature-flags.evaluate', $flag) }}" class="row-end">
                @csrf
                <label class="field" style="flex:1">
                    <span>User id</span>
                    <input type="text" name="user" value="{{ session('evaluation')['context']['user'] ?? '' }}" placeholder="1042">
                </label>
                <label class="field" style="flex:1">
                    <span>Tenant id</span>
                    <input type="text" name="tenant" value="{{ session('evaluation')['context']['tenant'] ?? '' }}" placeholder="northwind">
                </label>
                <button class="btn" type="submit">Resolve</button>
            </form>

            @if ($evaluation)
                <div class="result {{ $evaluation['active'] ? 'on' : 'off' }}" style="margin-top:16px">
                    <span class="verdict">{{ $evaluation['active'] ? 'On' : 'Off' }}</span>
                    <span class="subtle">{{ $evaluation['detail'] }}</span>
                </div>
            @else
                <p class="subtle" style="margin:16px 0 0">Give it a user or a tenant and it will say which rule decided, and which bucket the id landed in.</p>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="section-title">
            <h2>Targets</h2>
            <span class="subtle">{{ $flag->targets->count() }} override{{ $flag->targets->count() === 1 ? '' : 's' }}</span>
        </div>

        <table>
            <thead>
                <tr><th>Type</th><th>Value</th><th>State</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($flag->targets as $target)
                <tr>
                    <td><span class="chip">{{ $target->type }}</span></td>
                    <td class="mono">{{ $target->value }}</td>
                    <td><span class="badge {{ $target->enabled ? 'badge-on' : 'badge-off' }}">{{ $target->enabled ? 'On' : 'Off' }}</span></td>
                    <td class="actions">
                        <form method="post" action="{{ route('feature-flags.targets.destroy', [$flag, $target]) }}">
                            @csrf
                            @method('delete')
                            <button class="btn btn-small btn-quiet" type="submit">Remove</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">No targets. This flag is decided by the switch and the percentage only.</td></tr>
            @endforelse
            </tbody>
        </table>

        <form class="row-end" method="post" action="{{ route('feature-flags.targets.store', $flag) }}" style="margin-top:16px">
            @csrf
            <label class="field">
                <span>Type</span>
                <select name="type">
                    <option value="user">user</option>
                    <option value="tenant">tenant</option>
                </select>
            </label>
            <label class="field" style="flex:1">
                <span>Value</span>
                <input type="text" name="value" placeholder="1042 or northwind">
            </label>
            <label class="field">
                <span>Override</span>
                <select name="enabled">
                    <option value="1">on</option>
                    <option value="0">off</option>
                </select>
            </label>
            <button class="btn" type="submit">Add target</button>
        </form>
    </div>
@endsection
