@extends('feature-flags::layout')

@section('title', 'Flags')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Feature flags</p>
            <h1>{{ $flags->count() }} flag{{ $flags->count() === 1 ? '' : 's' }}</h1>
            <p class="lede">A flag resolves in one cached lookup. Targets beat the percentage, the percentage beats nothing.</p>
        </div>
    </div>

    <div class="card table-card">
        <table>
            <thead>
                <tr>
                    <th>Key</th>
                    <th>Description</th>
                    <th>State</th>
                    <th>Targets</th>
                    <th>Updated</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @foreach ($flags as $flag)
                <tr>
                    <td><a class="strong mono" href="{{ route('feature-flags.show', $flag) }}">{{ $flag->key }}</a></td>
                    <td class="subtle">{{ $flag->description }}</td>
                    <td>
                        <span class="badge {{ $flag->enabled ? 'badge-on' : 'badge-off' }}">{{ $flag->stateLabel() }}</span>
                    </td>
                    <td class="subtle">{{ $flag->targets_count }}</td>
                    <td class="subtle">{{ $flag->updated_at->diffForHumans() }}</td>
                    <td class="actions">
                        <form method="post" action="{{ route('feature-flags.toggle', $flag) }}">
                            @csrf
                            <button class="btn btn-small" type="submit">{{ $flag->enabled ? 'Switch off' : 'Switch on' }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="section-title"><h2>New flag</h2></div>
        <form class="row-end" method="post" action="{{ route('feature-flags.store') }}">
            @csrf
            <label class="field" style="flex: 0 0 260px">
                <span>Key</span>
                <input type="text" name="key" value="{{ old('key') }}" placeholder="checkout.new-cart" required>
            </label>
            <label class="field" style="flex: 1">
                <span>Description</span>
                <input type="text" name="description" value="{{ old('description') }}" placeholder="What this flag switches">
            </label>
            <button class="btn btn-dark" type="submit">Create flag</button>
        </form>
        @error('key')<p class="subtle" style="color:var(--danger);margin-top:10px">{{ $message }}</p>@enderror
    </div>
@endsection
