@extends('layouts.app')

@section('title', 'Aktivitas')

@section('content')
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Riwayat aktivitas</h1>
            <p class="mt-1 text-sm text-muted">Jejak perubahan penting di aplikasi.</p>
        </div>

        @if ($logs->isEmpty())
            <x-empty-state
                title="Belum ada aktivitas"
                description="Perubahan pengguna dan pengaturan akan muncul di sini."
            />
        @else
            <div class="space-y-3">
                @foreach ($logs as $log)
                    <x-card class="!p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $log->description }}</p>
                                <p class="mt-1 text-xs text-muted">
                                    {{ $log->created_at?->timezone($businessTimezone)->format('d M Y H:i') }}
                                    · {{ $log->user?->name ?? 'Sistem' }}
                                </p>
                                @if (! empty($log->metadata['changed_keys']))
                                    <p class="mt-2 text-xs text-muted">
                                        Perubahan: {{ implode(', ', $log->metadata['changed_keys']) }}
                                    </p>
                                @endif
                            </div>
                            <x-badge variant="info">{{ $log->action }}</x-badge>
                        </div>
                    </x-card>
                @endforeach
            </div>

            <div class="pt-2">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
