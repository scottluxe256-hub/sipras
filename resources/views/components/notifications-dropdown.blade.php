<div class="dropdown" data-notification-feed data-feed-url="{{ route('notifications.feed') }}" data-unread-count="{{ $unreadNotificationCount }}" data-notifications-url="{{ route('notifications.index') }}">
    <button class="btn btn-outline-dark position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
        <i class="fa-solid fa-bell" aria-hidden="true"></i>
        <span class="ms-1">Notifikasi</span>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadNotificationCount > 0 ? '' : 'd-none' }}" data-notification-badge>{{ $unreadNotificationCount }}</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end p-2" style="min-width: 19rem">
        <div class="d-flex justify-content-between align-items-center px-2 py-1">
            <strong>Notifikasi terbaru</strong>
            <a href="{{ route('notifications.index') }}" class="small">Lihat semua</a>
        </div>
        @forelse ($recentNotifications as $notification)
            <form action="{{ route('notifications.open', $notification) }}" method="POST" class="border-top">
                @csrf
                <button type="submit" class="dropdown-item-text w-100 border-0 bg-transparent text-start px-2 py-2 {{ $notification->dibaca_pada ? 'text-muted' : '' }}">
                    <span class="d-flex justify-content-between gap-2">
                        <strong>{{ $notification->judul }}</strong>
                        @if (! $notification->dibaca_pada)
                            <span class="badge bg-warning text-dark">Baru</span>
                        @endif
                    </span>
                    <span class="small text-wrap d-block">{{ $notification->pesan }}</span>
                    <span class="small text-muted d-block mt-1">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->locale('id')->translatedFormat('d M Y, H:i') }} WIB</time>
                    </span>
                    <span class="small text-primary d-block mt-1">{{ $notification->complaint_id ? 'Buka pengaduan' : 'Lihat notifikasi' }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                </button>
            </form>
            @if (! $notification->dibaca_pada)
                <div class="px-2 pb-2">
                    <form action="{{ route('notifications.read', $notification) }}" method="POST" class="mt-1">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-link p-0">Tandai dibaca</button>
                    </form>
                </div>
            @endif
        @empty
            <div class="dropdown-item-text text-muted">Belum ada notifikasi.</div>
        @endforelse
    </div>
</div>
