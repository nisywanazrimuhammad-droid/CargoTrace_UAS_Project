@extends('layouts.app')

@section('title', 'Audit Log Trail')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">System Audit Logs</h1>
            <p class="text-xs text-slate-500 mt-1">Enterprise tamper-evident audit trail recording actor, action, timestamp, and entity payload (Slide 10 & 11)</p>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <form action="{{ route('audit-logs.index') }}" method="GET" class="flex flex-wrap items-center gap-3 text-xs">
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Filter Action</label>
                <input type="text" name="action" value="{{ request('action') }}" placeholder="e.g. TRANSITION_STATUS" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase mb-1">Entity Type</label>
                <input type="text" name="entity_type" value="{{ request('entity_type') }}" placeholder="e.g. Shipment" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs text-slate-800">
            </div>
            <div class="pt-4">
                <button type="submit" class="px-3.5 py-1.5 bg-slate-900 text-white rounded-xl font-semibold shadow-sm hover:bg-slate-800 transition">
                    Filter Logs
                </button>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold border-b border-slate-100">
                    <th class="py-3 px-4">Timestamp</th>
                    <th class="py-3 px-4">Actor</th>
                    <th class="py-3 px-4">Action</th>
                    <th class="py-3 px-4">Entity</th>
                    <th class="py-3 px-4">IP Address</th>
                    <th class="py-3 px-4">Payload Delta</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                @forelse($logs as $log)
                <tr class="hover:bg-slate-50/50">
                    <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                    <td class="py-3 px-4 font-sans font-semibold text-slate-800 whitespace-nowrap">
                        {{ $log->user?->name ?? 'System/Guest' }}
                        @if($log->user)
                        <span class="text-[10px] text-slate-400 block font-mono">{{ $log->user->role }}</span>
                        @endif
                    </td>
                    <td class="py-3 px-4">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-800">
                            {{ $log->action }}
                        </span>
                    </td>
                    <td class="py-3 px-4 font-sans text-slate-700 whitespace-nowrap">
                        {{ $log->entity_type }} #{{ $log->entity_id ?? '-' }}
                    </td>
                    <td class="py-3 px-4 text-slate-400">{{ $log->ip_address }}</td>
                    <td class="py-3 px-4 font-sans">
                        <details class="cursor-pointer">
                            <summary class="text-blue-600 hover:underline text-[10px] font-semibold">Inspect JSON</summary>
                            <div class="mt-1 p-2 bg-slate-900 text-slate-200 rounded text-[10px] font-mono max-w-sm overflow-auto">
                                <pre>{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            </div>
                        </details>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="py-8 text-center text-slate-400 font-sans text-xs">No audit logs recorded yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($logs->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
