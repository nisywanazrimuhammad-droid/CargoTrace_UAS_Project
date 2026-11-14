@extends('layouts.app')

@section('title', 'Notifications Center')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Notification Center</h1>
            <p class="text-xs text-slate-500 mt-1">In-app alerts on voyage status transitions, delays, and exceptions</p>
        </div>
        <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="px-3.5 py-1.5 border border-slate-300 hover:bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold transition">
                <i class="fa-solid fa-check-double mr-1 text-slate-500"></i> Mark All as Read
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm divide-y divide-slate-100 overflow-hidden">
        @forelse($notifications as $notif)
        <div class="p-4 flex items-start justify-between gap-3 {{ $notif->is_read ? 'bg-white' : 'bg-blue-50/40' }} transition">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs mt-0.5
                    @if($notif->type === 'EXCEPTION_OPENED') bg-amber-100 text-amber-700
                    @elseif($notif->type === 'DELAY_ALERT') bg-rose-100 text-rose-700
                    @elseif($notif->type === 'EXCEPTION_RESOLVED') bg-emerald-100 text-emerald-700
                    @else bg-blue-100 text-blue-700
                    @endif">
                    @if($notif->type === 'EXCEPTION_OPENED') <i class="fa-solid fa-triangle-exclamation"></i>
                    @elseif($notif->type === 'DELAY_ALERT') <i class="fa-solid fa-clock-rotate-left"></i>
                    @elseif($notif->type === 'EXCEPTION_RESOLVED') <i class="fa-solid fa-circle-check"></i>
                    @else <i class="fa-solid fa-bell"></i>
                    @endif
                </div>

                <div>
                    <div class="flex items-center gap-2">
                        <h4 class="font-bold text-xs text-slate-900">{{ $notif->title }}</h4>
                        @if(!$notif->is_read)
                        <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $notif->message }}</p>
                    <span class="text-[11px] text-slate-400 mt-1 block font-mono">
                        {{ $notif->created_at->format('M d, Y H:i') }} ({{ $notif->created_at->diffForHumans() }})
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if($notif->shipment_id)
                <a href="{{ route('shipments.show', $notif->shipment_id) }}" class="px-2.5 py-1 text-xs text-blue-600 font-semibold hover:bg-blue-50 rounded-lg transition">
                    View &rarr;
                </a>
                @endif

                @if(!$notif->is_read)
                <form action="{{ route('notifications.read', $notif->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="p-1 text-slate-400 hover:text-slate-600 rounded" title="Mark as read">
                        <i class="fa-solid fa-check text-xs"></i>
                    </button>
                </form>
                @endif
            </div>
        </div>
        @empty
        <div class="p-8 text-center text-slate-400 text-xs">
            <i class="fa-regular fa-bell-slash text-2xl mb-2 text-slate-300"></i>
            <p>You have no notifications at this time.</p>
        </div>
        @endforelse

        @if($notifications->hasPages())
        <div class="p-4 bg-slate-50/50">
            {{ $notifications->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
