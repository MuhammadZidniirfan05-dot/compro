<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../layouts/PublicLayout.vue";

defineProps({
    title: { type: String, default: "Layanan" },
});
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <section class="mx-auto max-w-6xl px-5 py-12 sm:px-8">
            <div class="border-b border-slate-200 pb-6">
                <p class="text-xs font-medium text-slate-500">
                    <Link href="/" class="hover:text-brand-blue">Beranda</Link>
                    / {{ title }}
                </p>
                <h1 class="mt-2 text-3xl font-bold text-brand-navy">
                    {{ title }}
                </h1>
                <p class="mt-2 text-sm text-slate-600">
                    Kerangka halaman layanan BATANI Innovation Research.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-3">
                <Link
                    href="/publikasi"
                    class="rounded-xl border border-slate-200 bg-white p-5 transition hover:border-brand-blue"
                >
                    <h2 class="text-base font-bold text-brand-navy">
                        Riset &amp; Kajian Ilmiah
                    </h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Penelitian terapan, evaluasi kebijakan, dan publikasi
                        ilmiah.
                    </p>
                </Link>
                <Link
                    href="/project-it"
                    class="rounded-xl border border-slate-200 bg-white p-5 transition hover:border-brand-blue"
                >
                    <h2 class="text-base font-bold text-brand-navy">
                        Pengembangan Project IT
                    </h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Sistem informasi, aplikasi web, dan dashboard analitik.
                    </p>
                </Link>
                <Link
                    href="/project-teknologi"
                    class="rounded-xl border border-slate-200 bg-white p-5 transition hover:border-brand-blue"
                >
                    <h2 class="text-base font-bold text-brand-navy">
                        Rekayasa Teknologi &amp; IoT
                    </h2>
                    <p class="mt-2 text-sm text-slate-600">
                        Perangkat sensor, telemetri, dan inovasi teknologi
                        lapangan.
                    </p>
                </Link>
            </div>
        </section>
    </PublicLayout>
</template>
