@extends('layouts.app')

@section('content')
<div class="container-fluid py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1">Platform Audit Logs</h1>
        <p class="text-muted mb-0">Review platform administration and subscription billing activity.</p>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('platform.audit-logs.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Search</label>
                    <input type="search" name="search" class="form-control" value="{{ $search }}" placeholder="Action, actor, email, business, IP...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Log source</label>
                    <select name="source" class="form-select">
                        <option value="all" @selected($source === 'all')>All sources</option>
                        <option value="platform" @selected($source === 'platform')>Platform</option>
                        <option value="billing" @selected($source === 'billing')>Billing</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $from }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $to }}">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary">Apply</button>
                    <a href="{{ route('platform.audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="text-muted small">{{ number_format($totalLogs) }} matching log entries (up to 250 per source)</div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Date</th><th>Source</th><th>Action</th><th>Target</th><th>Business</th><th>Actor</th><th>IP address</th><th>Changes</th></tr></thead>
                    <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log['created_at']?->format('d M Y H:i:s') ?? '—' }}</td>
                            <td>{{ $log['source'] }}</td>
                            <td><code>{{ $log['action'] }}</code></td>
                            <td>{{ class_basename($log['target_type'] ?? '—') }}{{ $log['target_id'] ? ' #' . $log['target_id'] : '' }}</td>
                            <td>{{ $log['business'] ?? '—' }}</td>
                            <td>
                                <div>{{ $log['actor'] }}</div>
                                @if($log['actor_email'])<div class="small text-muted">{{ $log['actor_email'] }}</div>@endif
                            </td>
                            <td>{{ $log['ip_address'] ?? '—' }}</td>
                            <td>
                                @if($log['before'] || $log['after'])
                                    <details>
                                        <summary class="text-primary" style="cursor:pointer;">View</summary>
                                        <div class="small mt-2">
                                            @if($log['before'])
                                                <strong>Before</strong>
                                                <pre class="bg-light rounded p-2 mt-1">{{ json_encode($log['before'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            @endif
                                            @if($log['after'])
                                                <strong>After</strong>
                                                <pre class="bg-light rounded p-2 mt-1">{{ json_encode($log['after'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                            @endif
                                        </div>
                                    </details>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No audit entries match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
