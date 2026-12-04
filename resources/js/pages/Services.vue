<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../layouts/PublicLayout.vue";
import { useSiteSettings } from "../composables/useSiteSettings";

defineProps({
    title: { type: String, default: "Layanan Perusahaan" },
});

const { companyName } = useSiteSettings();

const divisions = [
    {
        id: "ti-keamanan-digital",
        code: "01",
        name: "Teknologi Informasi & Keamanan Digital",
        icon: "shield",
        services: [
            {
                title: "Keamanan Informasi & Siber",
                description:
                    "Audit infrastruktur TI, uji penetrasi sistem, dan pendampingan kepatuhan standar keamanan data (seperti ISO 27001).",
            },
            {
                title: "Tata Kelola & Masterplan TI",
                description:
                    "Perencanaan cetak biru teknologi perusahaan, manajemen fasilitas komputer, dan pendampingan transformasi digital.",
            },
            {
                title: "Layanan Sertifikat Elektronik",
                description:
                    "Penyediaan infrastruktur dan dukungan operasional untuk otentikasi identitas digital dan tanda tangan elektronik yang aman dan sah.",
            },
        ],
    },
    {
        id: "manajemen-sdm",
        code: "02",
        name: "Konsultasi Manajemen & Pengembangan SDM",
        icon: "strategy",
        services: [
            {
                title: "Konsultasi Manajemen & Operasional",
                description:
                    "Pendampingan perumusan strategi bisnis, penyusunan SOP, dan optimalisasi tata kelola organisasi.",
            },
            {
                title: "Pelatihan Bisnis & Eksekutif (Training Center)",
                description:
                    "Penyelenggaraan in-house training, upgrading, dan lokakarya untuk peningkatan kapasitas SDM dan manajemen.",
            },
            {
                title: "Seleksi & Penempatan Tenaga Kerja Global",
                description:
                    "Layanan asesmen, rekrutmen, dan penyaluran tenaga kerja profesional untuk memenuhi kebutuhan pasar luar negeri.",
            },
        ],
    },
    {
        id: "arsitektur-teknik-transportasi",
        code: "03",
        name: "Arsitektur, Keinsinyuran & Transportasi",
        icon: "compass",
        services: [
            {
                title: "Desain Arsitektur",
                description:
                    "Perencanaan, perancangan ruang, dan desain visual bangunan yang fungsional serta estetis untuk berbagai kebutuhan proyek.",
            },
            {
                title: "Keinsinyuran & Konsultasi Teknis (Engineering)",
                description:
                    "Studi kelayakan teknis, manajemen proyek, dan pengawasan konstruksi infrastruktur.",
            },
            {
                title: "Konsultasi Sistem Transportasi",
                description:
                    "Analisis efisiensi rute, perencanaan sistem transportasi terpadu, dan optimasi logistik operasional.",
            },
        ],
    },
    {
        id: "manajemen-acara",
        code: "04",
        name: "Manajemen Acara (Event Management)",
        icon: "mic",
        services: [
            {
                title: "Penyelenggaraan MICE",
                description:
                    "Manajemen profesional dan event organizing menyeluruh untuk Rapat Kerja (Raker), konferensi, pameran, hingga perjalanan insentif perusahaan.",
            },
        ],
    },
];
</script>

<template>
    <Head :title="`${title} — ${companyName} Innovation Research`">
        <meta
            name="description"
            :content="`Layanan profesional ${companyName} Innovation Research mencakup Teknologi Informasi & Keamanan Digital, Konsultasi Manajemen & SDM, Arsitektur & Keinsinyuran, serta Manajemen Acara (MICE).`"
        />
    </Head>

    <PublicLayout>
        <section
            class="bg-gradient-to-b from-[#F2F7FD] via-white to-white pb-14 pt-6 sm:pb-20 sm:pt-10"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Header Ringkas -->
                <div
                    class="flex flex-col justify-between gap-4 border-b border-slate-200/70 pb-6 md:flex-row md:items-end"
                >
                    <div>
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                        >
                            Layanan Perusahaan
                        </p>
                        <h1
                            class="mt-1.5 text-3xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-4xl lg:text-[42px]"
                        >
                            Solusi Tepat.
                            <span
                                class="border-b-4 border-sky-300 pb-0.5 text-brand-blue"
                            >
                                Dampak Nyata.
                            </span>
                        </h1>
                    </div>
                    <p
                        class="max-w-md text-xs leading-relaxed text-ink-muted sm:text-sm"
                    >
                        Empat pilar layanan {{ companyName }} Innovation
                        Research yang siap mendukung transformasi dan
                        operasional organisasi Anda.
                    </p>
                </div>

                <!-- 2x2 Grid 4 Pilar Divisi Layanan (Gaya Offset Shadow Border) -->
                <div
                    class="mt-8 grid grid-cols-1 gap-7 sm:mt-10 md:grid-cols-2 lg:gap-8"
                >
                    <article
                        v-for="division in divisions"
                        :key="division.id"
                        class="flex flex-col justify-between rounded-[24px] border border-brand-navy/15 bg-white p-5 shadow-[6px_6px_0px_0px_rgba(15,82,186,0.85)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[8px_8px_0px_0px_rgba(10,37,88,0.95)] sm:p-7"
                    >
                        <div>
                            <!-- Header Kartu: Nama Divisi + Ikon -->
                            <div
                                class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4"
                            >
                                <div>
                                    <span
                                        class="inline-flex rounded-full bg-brand-ice px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                                    >
                                        Divisi {{ division.code }}
                                    </span>
                                    <h2
                                        class="mt-2 text-lg font-extrabold leading-snug text-brand-navy sm:text-xl"
                                    >
                                        {{ division.name }}
                                    </h2>
                                </div>

                                <div
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-ice text-brand-navy"
                                >
                                    <!-- Shield -->
                                    <svg
                                        v-if="division.icon === 'shield'"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-6 w-6"
                                    >
                                        <path
                                            d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                        />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                    <!-- Strategy -->
                                    <svg
                                        v-else-if="division.icon === 'strategy'"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-6 w-6"
                                    >
                                        <path d="M9 3h6l-1 4h-4L9 3z" />
                                        <path d="M10 7v4l-2 7h8l-2-7V7" />
                                        <path d="M6 21h12" />
                                    </svg>
                                    <!-- Compass -->
                                    <svg
                                        v-else-if="division.icon === 'compass'"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-6 w-6"
                                    >
                                        <circle cx="12" cy="5" r="2" />
                                        <path d="M11 7 5 21" />
                                        <path d="M13 7 19 21" />
                                        <path d="M7 15h10" />
                                    </svg>
                                    <!-- Mic -->
                                    <svg
                                        v-else
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        class="h-6 w-6"
                                    >
                                        <rect
                                            x="9"
                                            y="2"
                                            width="6"
                                            height="11"
                                            rx="3"
                                        />
                                        <path d="M5 10a7 7 0 0 0 14 0" />
                                        <path d="M12 17v5" />
                                        <path d="M8 22h8" />
                                    </svg>
                                </div>
                            </div>

                            <!-- Daftar Layanan di Dalam Divisi -->
                            <ul class="mt-4 space-y-3">
                                <li
                                    v-for="service in division.services"
                                    :key="service.title"
                                    class="rounded-2xl border border-slate-100 bg-surface/70 p-3.5"
                                >
                                    <div class="flex items-start gap-2.5">
                                        <span
                                            class="mt-1.5 inline-block h-2 w-2 shrink-0 rounded-full bg-brand-blue"
                                        />
                                        <div>
                                            <h3
                                                class="text-sm font-bold text-brand-navy"
                                            >
                                                {{ service.title }}
                                            </h3>
                                            <p
                                                class="mt-1 text-xs leading-relaxed text-ink-muted"
                                            >
                                                {{ service.description }}
                                            </p>
                                        </div>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <!-- Footer Kartu -->
                        <div
                            class="mt-5 flex items-center justify-between gap-3 pt-2"
                        >
                            <span
                                class="rounded-full bg-brand-mist px-3 py-1 text-[11px] font-semibold text-brand-navy"
                            >
                                {{ division.services.length }} Layanan Tersedia
                            </span>
                            <Link
                                href="/kontak"
                                class="btn-pill-navy inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold text-white transition active:translate-y-px"
                            >
                                <span>Konsultasi</span>
                                <span>›</span>
                            </Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
