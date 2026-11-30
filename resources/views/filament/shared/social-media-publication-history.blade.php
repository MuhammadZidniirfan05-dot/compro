
<div class="space-y-6">

    {{-- IDENTITAS PUBLIKASI --}}

    <div class="rounded-xl border p-4 space-y-2">

        <div class="text-sm text-gray-500">
            {{ $history['platform'] }}
        </div>

        <div class="text-lg font-semibold">
            {{ $history['title'] }}
        </div>

        @if (! $history['configured'])

            <x-filament::badge color="gray">
                Belum Dikonfigurasi
            </x-filament::badge>

            <p class="text-sm text-gray-500">
                Belum ada distribusi media sosial
                untuk konten ini.
            </p>

        @else

            @php
                $statusColor = match ($history['status']) {
                    'published' => 'success',
                    'failed' => 'danger',
                    'scheduled', 'uncertain' => 'warning',
                    'publishing', 'queued' => 'info',
                    default => 'gray',
                };
            @endphp

            <x-filament::badge :color="$statusColor">
                {{ $history['status_label'] }}
            </x-filament::badge>

        @endif

    </div>

    @if ($history['configured'])

        {{-- INFORMASI DISTRIBUSI --}}

        <x-filament::section>

            <x-slot name="heading">
                Informasi Distribusi
            </x-slot>

            @php

                $details = [

                    'Akun Tujuan' =>
                        $history['account_name'],

                    'Sumber Caption' =>
                        $history['caption_source'],

                    'Jumlah Percobaan' =>
                        $history['attempt_count'],

                    'Waktu Persetujuan' =>
                        $history['approved_at'],

                    'Jadwal Publikasi' =>
                        $history['scheduled_at'],

                    'Percobaan Terakhir' =>
                        $history['last_attempt_at'],

                    'Waktu Terbit' =>
                        $history['published_at'],

                    'External Post ID' =>
                        $history['external_post_id'],

                    'External Container ID' =>
                        $history['external_container_id'],

                ];

            @endphp

            <div style="
                display: grid;
                grid-template-columns:
                    repeat(auto-fit, minmax(min(100%, 180px), 1fr));
                gap: 1rem;
            ">

                @foreach ($details as $label => $value)

                    <div>

                        <div class="text-sm text-gray-500">
                            {{ $label }}
                        </div>

                        <div
                            class="font-medium"
                            style="overflow-wrap: anywhere;"
                        >
                            {{ $value ?? '-' }}
                        </div>

                    </div>

                @endforeach

            </div>

            <div class="mt-4 flex flex-wrap gap-3">

                @if ($history['external_post_url'])

                    <x-filament::button
                        tag="a"
                        :href="$history['external_post_url']"
                        target="_blank"
                        rel="noopener noreferrer"
                        color="gray"
                        icon="heroicon-o-arrow-top-right-on-square"
                    >
                        Lihat Postingan
                    </x-filament::button>

                @endif

                @if ($history['account_url'])

                    <x-filament::button
                        tag="a"
                        :href="$history['account_url']"
                        target="_blank"
                        rel="noopener noreferrer"
                        color="gray"
                        icon="heroicon-o-arrow-top-right-on-square"
                    >
                        Buka Akun Media Sosial
                    </x-filament::button>

                @endif

            </div>

        </x-filament::section>

        {{-- CAPTION PUBLIKASI --}}

        <x-filament::section>

            <x-slot name="heading">
                Caption Publikasi
            </x-slot>

            <div
                class="rounded-lg border p-4 text-sm"
                style="
                    white-space: pre-wrap;
                    overflow-wrap: anywhere;
                "
            >{{ $history['caption'] ?: 'Caption belum tersedia.' }}</div>

        </x-filament::section>

        {{-- INFORMASI KEGAGALAN --}}

        @if (
            $history['status'] === 'failed'
            || $history['status'] === 'uncertain'
        )

            <x-filament::section>

                <x-slot name="heading">
                    Informasi Kegagalan
                </x-slot>

                <div class="space-y-3">

                    <div>

                        <div class="text-sm text-gray-500">
                            Error Code
                        </div>

                        <div class="font-semibold">
                            {{ $history['last_error_code'] ?? '-' }}
                        </div>

                    </div>

                    <div>

                        <div class="text-sm text-gray-500">
                            Pesan
                        </div>

                        <div class="text-sm">
                            {{
                                $history['last_error_message']
                                ?? 'Informasi belum tersedia.'
                            }}
                        </div>

                    </div>

                    @if ($history['status'] === 'uncertain')

                        <div class="rounded-lg border p-4 text-sm">

                            <x-filament::badge color="warning">
                                Verifikasi Manual Diperlukan
                            </x-filament::badge>

                            <p class="mt-3">
                                Meta mungkin telah menerima
                                permintaan publikasi.
                                Periksa akun tujuan sebelum
                                mengambil tindakan selanjutnya.
                                Pengiriman ulang tidak diizinkan
                                pada status ini.
                            </p>

                        </div>

                    @elseif ($history['can_retry'])

                        <div class="rounded-lg border p-4 text-sm">

                            <x-filament::badge color="info">
                                Dapat Disiapkan Ulang
                            </x-filament::badge>

                            <p class="mt-3">
                                Gunakan kolom Kelola untuk
                                mengembalikan distribusi ke Draft.
                                Perbaiki penyebab kegagalan,
                                tinjau caption, dan berikan
                                persetujuan ulang melalui
                                halaman Edit.
                            </p>

                        </div>

                    @else

                        <div class="rounded-lg border p-4 text-sm">

                            <x-filament::badge color="warning">
                                Perlu Peninjauan
                            </x-filament::badge>

                            <p class="mt-3">
                                Kegagalan belum dapat dinyatakan
                                aman untuk pengiriman ulang.
                            </p>

                        </div>

                    @endif

                </div>

            </x-filament::section>

        @endif

        {{-- RIWAYAT AKTIVITAS --}}

        <x-filament::section>

            <x-slot name="heading">
                Riwayat Distribusi
            </x-slot>

            <x-slot name="description">
                Menampilkan maksimal 50 aktivitas terakhir
                pada platform ini.
            </x-slot>

            @forelse ($history['logs'] as $log)

                <div class="rounded-xl border p-4 mb-3 space-y-2">

                    <div class="flex flex-wrap items-center justify-between gap-2">

                        <div class="font-semibold">

                            {{ $log['action'] }}

                        </div>

                        <x-filament::badge color="gray">

                            {{ $log['status'] }}

                        </x-filament::badge>

                    </div>

                    <div class="text-sm text-gray-500">

                        {{ $log['created_at'] ?? '-' }}

                        · Percobaan {{ $log['attempt_number'] }}

                    </div>

                    @if ($log['message'])

                        <div class="text-sm">

                            {{ $log['message'] }}

                        </div>

                    @endif

                    @if ($log['error_code'])

                        <div class="text-sm">

                            Error:
                            {{ $log['error_code'] }}

                        </div>

                    @endif

                    <div class="flex flex-wrap gap-4 text-sm text-gray-500">

                        @if ($log['http_status'] !== null)

                            <span>

                                HTTP {{ $log['http_status'] }}

                            </span>

                        @endif

                        @if ($log['duration_ms'] !== null)

                            <span>

                                {{ $log['duration_ms'] }} ms

                            </span>

                        @endif

                    </div>

                </div>

            @empty

                <div class="rounded-lg border p-4 text-sm text-gray-500">

                    Belum ada riwayat percobaan distribusi.

                </div>

            @endforelse

        </x-filament::section>

    @endif

</div>
