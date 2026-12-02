
<x-filament-panels::page>

    @php
        $accounts = $this->getConnectionRows();
        $configuration = $this->getSystemConfiguration();
    @endphp

    {{-- 1. STATUS PUBLIKASI OTOMATIS --}}

    <x-filament::section>

        <x-slot name="heading">
            Status Publikasi Otomatis
        </x-slot>

        <x-slot name="description">
            Distribusi konten website BATANI
            ke Facebook dan Instagram.
        </x-slot>

        <div class="space-y-4">

            <div class="flex items-center justify-between gap-4">

                <div>

                    <div class="font-semibold">
                        Automatic Social Media Publishing
                    </div>

                    <div class="text-sm text-gray-500">
                        Pengiriman konten melalui Laravel Queue
                        dan Meta Graph API.
                    </div>

                </div>

                @if ($configuration['publishing_enabled'])

                    <x-filament::badge color="success">
                        Aktif
                    </x-filament::badge>

                @else

                    <x-filament::badge color="warning">
                        Nonaktif
                    </x-filament::badge>

                @endif

            </div>

            @unless ($configuration['publishing_enabled'])

                <div class="rounded-lg border p-4 text-sm">

                    Publikasi otomatis masih dinonaktifkan.
                    Anda dapat memuat konfigurasi dan
                    melakukan verifikasi koneksi tanpa
                    mengirim postingan ke media sosial.

                </div>

            @endunless

        </div>

    </x-filament::section>

    {{-- 2. KONEKSI FACEBOOK DAN INSTAGRAM --}}

    <div style="
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(min(100%, 340px), 1fr));
        gap: 1.5rem;
    ">

        @foreach ($accounts as $account)

            <x-filament::section>

                <x-slot name="heading">
                    {{ $account['label'] }}
                </x-slot>

                <x-slot name="description">

                    @if ($account['platform'] === 'facebook')

                        Koneksi Facebook Pages API

                    @else

                        Koneksi Instagram API
                        dengan Facebook Login

                    @endif

                </x-slot>

                <div class="space-y-4">

                    {{-- IDENTITAS PLATFORM --}}

                    <div class="flex items-center gap-4">

                        @if ($account['platform'] === 'facebook')

                            <div style="
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                width: 56px;
                                height: 56px;
                                border-radius: 12px;
                                background: #1877F2;
                                color: white;
                                font-size: 36px;
                                font-weight: bold;
                                flex-shrink: 0;
                            ">
                                f
                            </div>

                        @else

                            <div style="
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                width: 56px;
                                height: 56px;
                                border-radius: 12px;
                                background: linear-gradient(
                                    135deg,
                                    #833AB4,
                                    #FD1D1D,
                                    #FCAF45
                                );
                                color: white;
                                font-size: 24px;
                                font-weight: bold;
                                flex-shrink: 0;
                            ">
                                IG
                            </div>

                        @endif

                        <div>

                            <div class="font-semibold">
                                {{ $account['name'] }}
                            </div>

                            <div class="text-sm text-gray-500">

                                @if ($account['username'])

                                    {{ '@' . $account['username'] }}

                                @else

                                    {{ $account['label'] }}

                                @endif

                            </div>

                        </div>

                    </div>

                    {{-- STATUS KONEKSI --}}

                    <x-filament::badge
                        :color="$account['status_color']"
                    >
                        {{ $account['status'] }}
                    </x-filament::badge>

                    <div class="border-t"></div>

                    {{-- INFORMASI AKUN --}}

                    <div class="space-y-3">

                        <div>

                            <div class="text-sm text-gray-500">
                                Account ID
                            </div>

                            <div class="font-medium">
                                {{ $account['account_id'] ?? '-' }}
                            </div>

                        </div>

                        <div>

                            <div class="text-sm text-gray-500">
                                Access Token
                            </div>

                            @if ($account['token_available'])

                                <x-filament::badge color="success">
                                    Tersimpan dan Terenkripsi
                                </x-filament::badge>

                            @elseif (! $account['token_readable'])

                                <x-filament::badge color="danger">
                                    Tidak Dapat Dibaca
                                </x-filament::badge>

                            @else

                                <x-filament::badge color="gray">
                                    Belum Tersedia
                                </x-filament::badge>

                            @endif

                        </div>

                        <div>

                            <div class="text-sm text-gray-500">
                                Kedaluwarsa Token
                            </div>

                            <div class="font-medium">

                                @if (! $account['token_available'])

                                    -

                                @else

                                    {{
                                        $account['token_expires_at']
                                        ?? 'Tidak ada tanggal tercatat'
                                    }}

                                @endif

                            </div>

                        </div>

                        <div>

                            <div class="text-sm text-gray-500">
                                Verifikasi Berhasil Terakhir
                            </div>

                            <div class="font-medium">

                                {{
                                    $account['connected_at']
                                    ?? 'Belum diverifikasi'
                                }}

                            </div>

                        </div>

                        <div>

                            <div class="text-sm text-gray-500">
                                Status Akun
                            </div>

                            @if ($account['is_active'])

                                <x-filament::badge color="success">
                                    Aktif
                                </x-filament::badge>

                            @else

                                <x-filament::badge color="gray">
                                    Nonaktif
                                </x-filament::badge>

                            @endif

                        </div>

                    </div>

                    <div class="border-t"></div>

                    {{-- TAUTAN PROFIL RESMI --}}

                    @if (
                        $account['platform'] === 'facebook'
                        && ctype_digit(
                            (string) $account['account_id']
                        )
                    )

                        <x-filament::button
                            tag="a"
                            :href="'https://www.facebook.com/'
                                . $account['account_id']"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="gray"
                            icon="heroicon-o-arrow-top-right-on-square"
                        >
                            Buka Facebook Page
                        </x-filament::button>

                    @elseif (
                        $account['platform'] === 'instagram'
                        && preg_match(
                            '/^[a-zA-Z0-9._]{1,30}$/',
                            (string) $account['username']
                        )
                    )

                        <x-filament::button
                            tag="a"
                            :href="'https://www.instagram.com/'
                                . $account['username'] . '/'"
                            target="_blank"
                            rel="noopener noreferrer"
                            color="gray"
                            icon="heroicon-o-arrow-top-right-on-square"
                        >
                            Buka Profil Instagram
                        </x-filament::button>

                    @endif

                </div>

            </x-filament::section>

        @endforeach

    </div>

    {{-- 3. KONFIGURASI META GRAPH API --}}

    <x-filament::section>

        <x-slot name="heading">
            Konfigurasi Meta Graph API
        </x-slot>

        <x-slot name="description">
            Informasi aplikasi yang menghubungkan
            CMS BATANI dengan platform Meta.
        </x-slot>

        <div style="
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 200px), 1fr));
            gap: 1.5rem;
        ">

            <div>

                <div class="text-sm text-gray-500">
                    Nama Aplikasi
                </div>

                <div class="font-semibold">
                    BATANI Content Publisher
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Meta App ID
                </div>

                <div class="font-semibold">
                    {{ $configuration['meta_app_id'] ?? '-' }}
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Graph API Version
                </div>

                <div class="font-semibold">
                    {{ $configuration['meta_version'] ?? '-' }}
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Jenis Publikasi
                </div>

                <div class="font-semibold">
                    Organic Content
                </div>

            </div>

        </div>

        <div class="mt-6 flex flex-wrap gap-3">

            <x-filament::button
                tag="a"
                href="https://developers.facebook.com/apps/"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                icon="heroicon-o-arrow-top-right-on-square"
            >
                Meta Developer
            </x-filament::button>

            <x-filament::button
                tag="a"
                href="https://developers.facebook.com/tools/explorer/"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                icon="heroicon-o-code-bracket"
            >
                Graph API Explorer
            </x-filament::button>

            <x-filament::button
                tag="a"
                href="https://developers.facebook.com/tools/debug/accesstoken/"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                icon="heroicon-o-shield-check"
            >
                Access Token Debugger
            </x-filament::button>

        </div>

    </x-filament::section>

    {{-- 4. AI CAPTION GENERATOR --}}

    <x-filament::section>

        <x-slot name="heading">
            AI Caption Generator
        </x-slot>

        <x-slot name="description">
            Pengolahan ringkasan, deskripsi, abstrak,
            dan spesifikasi publikasi menjadi
            caption Facebook dan Instagram.
        </x-slot>

        <div style="
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 200px), 1fr));
            gap: 1.5rem;
        ">

            <div>

                <div class="text-sm text-gray-500">
                    Provider
                </div>

                <div class="font-semibold">
                    Google Gemini
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Model AI
                </div>

                <div class="font-semibold">
                    {{ $configuration['gemini_model'] ?? '-' }}
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Status AI
                </div>

                @if (
                    $configuration['gemini_enabled']
                    && $configuration['gemini_key_available']
                    && $configuration['gemini_free_tier']
                )

                    <x-filament::badge color="success">
                        Terkonfigurasi
                    </x-filament::badge>

                @else

                    <x-filament::badge color="warning">
                        Menggunakan Template PHP
                    </x-filament::badge>

                @endif

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    API Key
                </div>

                @if ($configuration['gemini_key_available'])

                    <x-filament::badge color="success">
                        Tersedia
                    </x-filament::badge>

                @else

                    <x-filament::badge color="gray">
                        Belum Tersedia
                    </x-filament::badge>

                @endif

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Konfirmasi Free Tier
                </div>

                @if ($configuration['gemini_free_tier'])

                    <x-filament::badge color="success">
                        Dikonfirmasi Administrator
                    </x-filament::badge>

                @else

                    <x-filament::badge color="warning">
                        Belum Dikonfirmasi
                    </x-filament::badge>

                @endif

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Batas Request Internal
                </div>

                <div class="font-semibold">

                    {{
                        max(
                            0,
                            min(
                                10,
                                (int) $configuration['gemini_daily_limit']
                            )
                        )
                    }}

                    request / 24 jam

                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Caption per Request
                </div>

                <div class="font-semibold">
                    2 Caption
                </div>

                <div class="text-sm text-gray-500">
                    Facebook dan Instagram
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Generator Cadangan
                </div>

                <div class="font-semibold">
                    PHP Template
                </div>

                <div class="text-sm text-gray-500">
                    Tanpa API eksternal
                </div>

            </div>

        </div>

        <div class="mt-6 rounded-lg border p-4 text-sm">

            Sistem menggunakan Gemini apabila konfigurasi
            tersedia dan pemrosesan eksternal disetujui
            oleh administrator.

            Jika Gemini tidak tersedia atau batas penggunaan
            tercapai, sistem menggunakan generator PHP
            tanpa beralih ke layanan AI berbayar.

            Konfirmasi Free Tier merupakan pengaturan internal
            dan bukan pemeriksaan billing langsung ke Google.

        </div>

        <div class="mt-4 flex flex-wrap gap-3">

            <x-filament::button
                tag="a"
                href="https://aistudio.google.com/api-keys"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                icon="heroicon-o-key"
            >
                Google AI Studio
            </x-filament::button>

            <x-filament::button
                tag="a"
                href="https://aistudio.google.com/"
                target="_blank"
                rel="noopener noreferrer"
                color="gray"
                icon="heroicon-o-chart-bar"
            >
                Periksa Penggunaan AI
            </x-filament::button>

        </div>

    </x-filament::section>

    {{-- 5. QUEUE DAN SCHEDULER --}}

    <x-filament::section>

        <x-slot name="heading">
            Queue dan Scheduler
        </x-slot>

        <x-slot name="description">
            Infrastruktur otomatisasi pengiriman
            konten media sosial BATANI.
        </x-slot>

        <div style="
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 200px), 1fr));
            gap: 1.5rem;
        ">

            <div>

                <div class="text-sm text-gray-500">
                    Default Queue Connection
                </div>

                <div class="font-semibold">

                    {{
                        ucfirst(
                            (string) $configuration['queue_connection']
                        )
                    }}

                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Social Media Queue
                </div>

                <div class="font-semibold">
                    social-media
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Queue Connection
                </div>

                <div class="font-semibold">
                    Database
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Interval Scheduler
                </div>

                <div class="font-semibold">
                    Setiap 1 Menit
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Job Timeout
                </div>

                <div class="font-semibold">
                    150 Detik
                </div>

            </div>

            <div>

                <div class="text-sm text-gray-500">
                    Pencegahan Duplikasi
                </div>

                <div class="font-semibold">
                    Unique Job dan Database Lock
                </div>

            </div>

        </div>

        <div class="mt-6 rounded-lg border p-4 text-sm">

            Informasi di atas merupakan konfigurasi
            yang dirancang untuk sistem publikasi.

            Status worker dan scheduler yang benar-benar
            berjalan belum dipantau secara real-time
            melalui halaman ini.

        </div>

    </x-filament::section>

    {{-- 6. PILAR PUBLIKASI BATANI --}}

    <x-filament::section>

        <x-slot name="heading">
            Integrasi Empat Pilar Publikasi
        </x-slot>

        <x-slot name="description">
            Seluruh konten media sosial dikelola langsung
            melalui masing-masing modul publikasi.
        </x-slot>

        @php

            $pillars = [

                [
                    'name' => 'Berita',
                    'description' =>
                        'Informasi dan kegiatan perusahaan.',
                    'icon' => 'heroicon-o-newspaper',
                ],

                [
                    'name' => 'Publikasi Riset',
                    'description' =>
                        'Hasil penelitian, kajian, dan publikasi ilmiah.',
                    'icon' => 'heroicon-o-book-open',
                ],

                [
                    'name' => 'Project IT',
                    'description' =>
                        'Portofolio pengembangan sistem digital.',
                    'icon' => 'heroicon-o-computer-desktop',
                ],

                [
                    'name' => 'Project Teknologi',
                    'description' =>
                        'Riset dan inovasi teknologi terapan.',
                    'icon' => 'heroicon-o-cpu-chip',
                ],

            ];

        @endphp

        <div style="
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(min(100%, 210px), 1fr));
            gap: 1rem;
        ">

            @foreach ($pillars as $pillar)

                <div class="rounded-xl border p-4 space-y-3">

                    <x-filament::icon
                        :icon="$pillar['icon']"
                        class="h-8 w-8"
                    />

                    <div class="font-semibold">
                        {{ $pillar['name'] }}
                    </div>

                    <div class="text-sm text-gray-500">
                        {{ $pillar['description'] }}
                    </div>

                    <div class="flex flex-wrap gap-2">

                        <x-filament::badge color="gray">
                            Website
                        </x-filament::badge>

                        <x-filament::badge color="info">
                            Facebook
                        </x-filament::badge>

                        <x-filament::badge color="primary">
                            Instagram
                        </x-filament::badge>

                    </div>

                </div>

            @endforeach

        </div>

    </x-filament::section>

    {{-- 7. KEAMANAN DAN BIAYA API --}}

    <x-filament::section>

        <x-slot name="heading">
            Keamanan dan Pengendalian Biaya
        </x-slot>

        <x-slot name="description">
            Ketentuan penggunaan API dan perlindungan
            informasi koneksi BATANI.
        </x-slot>

        <div class="space-y-4">

            <div class="flex items-center justify-between gap-4">

                <div>
                    <div class="font-semibold">
                        Target Biaya Tambahan API
                    </div>

                    <div class="text-sm text-gray-500">
                        Publikasi organik dan AI Free Tier.
                    </div>
                </div>

                <x-filament::badge color="success">
                    Rp0
                </x-filament::badge>

            </div>

            <div class="border-t"></div>

            <div class="flex items-center justify-between gap-4">

                <div>
                    <div class="font-semibold">
                        Penyimpanan Access Token
                    </div>

                    <div class="text-sm text-gray-500">
                        Menggunakan encrypted cast Laravel.
                    </div>
                </div>

                <x-filament::badge color="success">
                    Enkripsi Database
                </x-filament::badge>

            </div>

            <div class="border-t"></div>

            <div class="flex items-center justify-between gap-4">

                <div>
                    <div class="font-semibold">
                        Persetujuan Publikasi
                    </div>

                    <div class="text-sm text-gray-500">
                        Caption harus ditinjau administrator
                        sebelum pengiriman.
                    </div>
                </div>

                <x-filament::badge color="info">
                    Review Required
                </x-filament::badge>

            </div>

            <div class="border-t"></div>

            <div class="rounded-lg border p-4 text-sm">

                Jangan membagikan Access Token,
                App Secret, Gemini API Key, atau APP_KEY.

                Token yang tidak mempunyai tanggal
                kedaluwarsa tetap dapat kehilangan akses
                apabila izin dicabut atau konfigurasi
                keamanan akun berubah.

                Periksa juga masa berlaku akses data Meta
                melalui Access Token Debugger.

                Pastikan billing Gemini tidak diaktifkan
                agar penggunaan tetap mengikuti Free Tier.

            </div>

        </div>

    </x-filament::section>

</x-filament-panels::page>
