<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";

import PublicLayout from "../layouts/PublicLayout.vue";
import { useSiteSettings } from "../composables/useSiteSettings";

defineProps({
    title: { type: String, default: "Layanan Perusahaan" },
});

const { companyName } = useSiteSettings();

const activeDivisionFilter = ref("all");
const hoveredStackIndex = ref(0);

const divisions = [
    {
        id: "ti-keamanan-digital",
        code: "01",
        shortLabel: "TI & Keamanan",
        name: "Divisi Teknologi Informasi & Keamanan Digital",
        summary:
            "Penguatan infrastruktur teknologi informasi, keamanan siber, tata kelola sistem, dan otentikasi digital.",
        cardBg: "bg-brand-blue",
        icon: "shield",
        services: [
            {
                icon: "shield",
                title: "Keamanan Informasi & Siber",
                description:
                    "Audit infrastruktur TI, uji penetrasi sistem, dan pendampingan kepatuhan standar keamanan data (seperti ISO 27001).",
            },
            {
                icon: "network",
                title: "Tata Kelola & Masterplan TI",
                description:
                    "Perencanaan cetak biru teknologi perusahaan, manajemen fasilitas komputer, dan pendampingan transformasi digital.",
            },
            {
                icon: "certificate",
                title: "Layanan Sertifikat Elektronik",
                description:
                    "Penyediaan infrastruktur dan dukungan operasional untuk otentikasi identitas digital dan tanda tangan elektronik yang aman dan sah.",
            },
        ],
    },
    {
        id: "manajemen-sdm",
        code: "02",
        shortLabel: "Manajemen & SDM",
        name: "Divisi Konsultasi Manajemen & Pengembangan SDM",
        summary:
            "Perumusan strategi bisnis, penyusunan SOP, pelatihan eksekutif, hingga penyaluran tenaga kerja global.",
        cardBg: "bg-sky-500",
        icon: "strategy",
        services: [
            {
                icon: "strategy",
                title: "Konsultasi Manajemen & Operasional",
                description:
                    "Pendampingan perumusan strategi bisnis, penyusunan SOP, dan optimalisasi tata kelola organisasi.",
            },
            {
                icon: "training",
                title: "Pelatihan Bisnis & Eksekutif (Training Center)",
                description:
                    "Penyelenggaraan in-house training, upgrading, dan lokakarya untuk peningkatan kapasitas SDM dan manajemen.",
            },
            {
                icon: "globe",
                title: "Seleksi & Penempatan Tenaga Kerja Global",
                description:
                    "Layanan asesmen, rekrutmen, dan penyaluran tenaga kerja profesional untuk memenuhi kebutuhan pasar luar negeri.",
            },
        ],
    },
    {
        id: "arsitektur-teknik-transportasi",
        code: "03",
        shortLabel: "Arsitektur & Teknik",
        name: "Divisi Arsitektur, Keinsinyuran & Transportasi",
        summary:
            "Perancangan desain arsitektur, studi kelayakan keinsinyuran, dan perencanaan sistem transportasi terpadu.",
        cardBg: "bg-[#1e40af]",
        icon: "compass",
        services: [
            {
                icon: "compass",
                title: "Desain Arsitektur",
                description:
                    "Perencanaan, perancangan ruang, dan desain visual bangunan yang fungsional serta estetis untuk berbagai kebutuhan proyek.",
            },
            {
                icon: "helmet",
                title: "Keinsinyuran & Konsultasi Teknis (Engineering)",
                description:
                    "Studi kelayakan teknis, manajemen proyek, dan pengawasan konstruksi infrastruktur.",
            },
            {
                icon: "route",
                title: "Konsultasi Sistem Transportasi",
                description:
                    "Analisis efisiensi rute, perencanaan sistem transportasi terpadu, dan optimasi logistik operasional.",
            },
        ],
    },
    {
        id: "manajemen-acara",
        code: "04",
        shortLabel: "Event (MICE)",
        name: "Divisi Manajemen Acara (Event Management)",
        summary:
            "Pengelolaan agenda korporasi, rapat kerja, konferensi, pameran, dan perjalanan insentif secara profesional.",
        cardBg: "bg-brand-navy",
        icon: "mic",
        services: [
            {
                icon: "mic",
                title: "Penyelenggaraan MICE",
                description:
                    "Manajemen profesional dan event organizing menyeluruh untuk Rapat Kerja (Raker), konferensi, pameran, hingga perjalanan insentif perusahaan.",
            },
        ],
    },
];

const visibleDivisions = computed(() => {
    if (activeDivisionFilter.value === "all") return divisions;
    return divisions.filter((d) => d.id === activeDivisionFilter.value);
});

function selectDivisionFromHero(id, idx) {
    hoveredStackIndex.value = idx;
    activeDivisionFilter.value = id;
    if (typeof document !== "undefined") {
        const el = document.getElementById("eksplorasi-layanan");
        if (el) {
            el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
}
</script>

<template>
    <Head :title="`${title} — ${companyName} Innovation Research`">
        <meta
            name="description"
            :content="`Layanan profesional PT. ${companyName} Innovation Research mencakup Teknologi Informasi & Keamanan Digital, Konsultasi Manajemen & SDM, Arsitektur & Keinsinyuran, serta Manajemen Acara (MICE).`"
        />
    </Head>

    <PublicLayout>
        <!-- ========================================================= -->
        <!-- 1. HERO TERPUSAT (KONSEP REFERENSI + BG GAMBAR & WARNA BATANI + ANIMASI) -->
        <!-- ========================================================= -->
        <section
            class="relative overflow-hidden bg-brand-navy pb-14 pt-10 text-white sm:pb-20 sm:pt-14"
        >
            <!-- Background Gambar + Overlay Gradasi Warna BATANI -->
            <div class="pointer-events-none absolute inset-0">
                <img
                    :src="'/images/nilai-ilustrasi.jpg'"
                    alt=""
                    aria-hidden="true"
                    class="h-full w-full object-cover opacity-25"
                />
                <div
                    class="absolute inset-0 bg-gradient-to-b from-[#061539]/90 via-brand-navy/85 to-[#0d3b8c]/92"
                />
            </div>

            <!-- Efek Cahaya Bergerak Lembut -->
            <div
                class="pointer-events-none absolute -left-20 top-10 h-64 w-64 animate-pulse rounded-full bg-sky-400/15 blur-3xl"
            />
            <div
                class="pointer-events-none absolute -right-20 bottom-6 h-72 w-72 animate-pulse rounded-full bg-brand-blue/25 blur-3xl"
            />

            <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Judul & Subjudul Rata Tengah -->
                <div class="mx-auto max-w-2xl text-center">
                    <h1
                        class="text-3xl font-extrabold tracking-[-0.03em] text-white sm:text-4xl lg:text-[46px]"
                    >
                        Layanan Terbaik
                        <span class="text-sky-300">{{ companyName }}</span>
                    </h1>
                    <p
                        class="mt-3 text-sm leading-relaxed text-slate-200/90 sm:text-base"
                    >
                        Solusi konsultan riset sosial, teknologi informasi,
                        pengembangan SDM, teknik, dan manajemen acara untuk
                        mendukung keputusan strategis organisasi Anda.
                    </p>
                </div>

                <!-- 4 Kartu Divisi Terpusat (Ikon Persegi Berwarna dengan Ikon Putih di Bawah) -->
                <div
                    class="mt-10 grid grid-cols-1 gap-5 sm:mt-12 sm:grid-cols-2 lg:grid-cols-4 lg:gap-6"
                >
                    <button
                        v-for="(div, idx) in divisions"
                        :key="div.id"
                        type="button"
                        @mouseenter="hoveredStackIndex = idx"
                        @click="selectDivisionFromHero(div.id, idx)"
                        class="group flex flex-col items-center rounded-[22px] border px-6 py-8 text-center transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
                        :class="
                            hoveredStackIndex === idx
                                ? '-translate-y-2 border-white bg-white text-brand-navy shadow-[0_26px_55px_-14px_rgba(6,21,57,0.5)]'
                                : 'border-white/25 bg-white/90 text-brand-navy backdrop-blur-md hover:-translate-y-1.5 hover:bg-white'
                        "
                    >
                        <!-- Kotak Ikon Berwarna dengan Ikon Putih di Bagian Bawah -->
                        <div
                            class="relative flex h-16 w-16 items-end justify-center overflow-hidden rounded-2xl pb-2 text-white shadow-md transition-transform duration-300 group-hover:scale-110"
                            :class="div.cardBg"
                        >
                            <!-- Shield -->
                            <svg
                                v-if="div.icon === 'shield'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-8 w-8"
                            >
                                <path
                                    d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <!-- Strategy -->
                            <svg
                                v-else-if="div.icon === 'strategy'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-8 w-8"
                            >
                                <path d="M9 3h6l-1 4h-4L9 3z" />
                                <path d="M10 7v4l-2 7h8l-2-7V7" />
                                <path d="M6 21h12" />
                            </svg>
                            <!-- Compass -->
                            <svg
                                v-else-if="div.icon === 'compass'"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-8 w-8"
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
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                class="h-8 w-8"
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

                        <h2
                            class="mt-6 text-base font-extrabold leading-snug text-brand-navy"
                        >
                            {{ div.shortLabel }}
                        </h2>
                        <p
                            class="mt-2.5 text-xs leading-relaxed text-slate-600 sm:text-[13px]"
                        >
                            {{ div.summary }}
                        </p>
                    </button>
                </div>
            </div>
        </section>

        <!-- ========================================================= -->
        <!-- 2. EKSPLORASI KONTEN LAYANAN (RINGAN, TERSTRUKTUR, NYAMAN DIBACA) -->
        <!-- ========================================================= -->
        <section
            id="eksplorasi-layanan"
            class="scroll-mt-24 border-t border-slate-100 bg-white py-12 sm:py-16"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Filter Pill Divisi agar Mudah Dibaca Per Bagian atau Semua -->
                <div
                    class="flex flex-col justify-between gap-4 pb-8 md:flex-row md:items-center"
                >
                    <div>
                        <p
                            class="text-xs font-bold uppercase tracking-[0.16em] text-brand-blue"
                        >
                            Rincian Layanan
                        </p>
                        <h2
                            class="mt-1 text-2xl font-bold tracking-[-0.02em] text-[#010203] sm:text-3xl"
                        >
                            Pilih divisi untuk membaca detail layanan
                        </h2>
                    </div>

                    <div
                        class="no-scrollbar flex gap-1.5 overflow-x-auto rounded-full bg-slate-100 p-1.5"
                    >
                        <button
                            type="button"
                            @click="activeDivisionFilter = 'all'"
                            class="shrink-0 whitespace-nowrap rounded-full px-4 py-1.5 text-xs font-semibold transition"
                            :class="
                                activeDivisionFilter === 'all'
                                    ? 'bg-[#010203] text-white shadow-2xs'
                                    : 'text-slate-600 hover:text-[#010203]'
                            "
                        >
                            Semua Divisi
                        </button>
                        <button
                            v-for="div in divisions"
                            :key="div.id"
                            type="button"
                            @click="activeDivisionFilter = div.id"
                            class="shrink-0 whitespace-nowrap rounded-full px-4 py-1.5 text-xs font-semibold transition"
                            :class="
                                activeDivisionFilter === div.id
                                    ? 'bg-[#010203] text-white shadow-2xs'
                                    : 'text-slate-600 hover:text-[#010203]'
                            "
                        >
                            {{ div.code }} · {{ div.shortLabel }}
                        </button>
                    </div>
                </div>

                <!-- Daftar Divisi dengan Tipografi Lega & Nyaman Dibaca -->
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="division in visibleDivisions"
                        :key="division.id"
                        class="grid grid-cols-1 gap-8 py-10 first:pt-4 lg:grid-cols-12 lg:gap-12"
                    >
                        <!-- Kiri: Identitas & Ringkasan Divisi -->
                        <div class="lg:col-span-4">
                            <span
                                class="inline-flex rounded-full bg-brand-ice px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                            >
                                Divisi {{ division.code }}
                            </span>
                            <h3
                                class="mt-3 text-xl font-bold leading-snug tracking-[-0.02em] text-[#010203] sm:text-2xl"
                            >
                                {{ division.name }}
                            </h3>
                            <p
                                class="mt-3 text-sm leading-relaxed text-slate-500"
                            >
                                {{ division.summary }}
                            </p>

                            <Link
                                href="/kontak"
                                class="mt-5 inline-flex items-center gap-2 text-xs font-bold text-brand-blue transition hover:text-brand-navy"
                            >
                                <span>Diskusikan Divisi Ini</span>
                                <span>→</span>
                            </Link>
                        </div>

                        <!-- Kanan: Kartu Layanan Bersih dengan Ruang Napas Luas -->
                        <div
                            class="grid gap-4 sm:gap-5 lg:col-span-8"
                            :class="
                                division.services.length === 1
                                    ? 'grid-cols-1'
                                    : 'grid-cols-1 sm:grid-cols-2'
                            "
                        >
                            <article
                                v-for="service in division.services"
                                :key="service.title"
                                class="group flex flex-col justify-between rounded-[22px] border border-slate-200/80 bg-[#F9FBFE] p-6 transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 hover:bg-white hover:shadow-ambient"
                            >
                                <div>
                                    <div
                                        class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white text-brand-blue shadow-2xs ring-1 ring-slate-200/60 transition group-hover:bg-brand-blue group-hover:text-white"
                                    >
                                        <!-- Shield -->
                                        <svg
                                            v-if="service.icon === 'shield'"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <path
                                                d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                            />
                                            <path d="m9 12 2 2 4-4" />
                                        </svg>
                                        <!-- Network -->
                                        <svg
                                            v-else-if="service.icon === 'network'"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <circle cx="12" cy="5" r="2.5" />
                                            <circle cx="5" cy="18" r="2.5" />
                                            <circle cx="19" cy="18" r="2.5" />
                                            <path d="M10.5 7.2 6.5 15.8" />
                                            <path d="M13.5 7.2 17.5 15.8" />
                                            <path d="M7.5 18h9" />
                                        </svg>
                                        <!-- Certificate -->
                                        <svg
                                            v-else-if="
                                                service.icon === 'certificate'
                                            "
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <path
                                                d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                                            />
                                            <polyline points="14 2 14 8 20 8" />
                                            <line x1="8" y1="13" x2="16" y2="13" />
                                            <line x1="8" y1="17" x2="13" y2="17" />
                                        </svg>
                                        <!-- Strategy -->
                                        <svg
                                            v-else-if="
                                                service.icon === 'strategy'
                                            "
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <path d="M9 3h6l-1 4h-4L9 3z" />
                                            <path
                                                d="M10 7v4l-2 7h8l-2-7V7"
                                            />
                                            <path d="M6 21h12" />
                                        </svg>
                                        <!-- Training -->
                                        <svg
                                            v-else-if="
                                                service.icon === 'training'
                                            "
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <rect
                                                x="3"
                                                y="4"
                                                width="18"
                                                height="12"
                                                rx="2"
                                            />
                                            <path d="M12 16v5" />
                                            <path d="M8 21h8" />
                                            <path d="M7 9h10" />
                                            <path d="M7 12h6" />
                                        </svg>
                                        <!-- Globe -->
                                        <svg
                                            v-else-if="service.icon === 'globe'"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <circle cx="12" cy="12" r="9" />
                                            <path d="M3.6 9h16.8" />
                                            <path d="M3.6 15h16.8" />
                                            <path
                                                d="M12 3a13.5 13.5 0 0 1 0 18 13.5 13.5 0 0 1 0-18z"
                                            />
                                        </svg>
                                        <!-- Compass -->
                                        <svg
                                            v-else-if="
                                                service.icon === 'compass'
                                            "
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <circle cx="12" cy="5" r="2" />
                                            <path d="M11 7 5 21" />
                                            <path d="M13 7 19 21" />
                                            <path d="M7 15h10" />
                                        </svg>
                                        <!-- Helmet -->
                                        <svg
                                            v-else-if="
                                                service.icon === 'helmet'
                                            "
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <path
                                                d="M4 14a8 8 0 0 1 16 0v2H4v-2z"
                                            />
                                            <path d="M12 6v8" />
                                            <path d="M2 16h20" />
                                        </svg>
                                        <!-- Route -->
                                        <svg
                                            v-else-if="service.icon === 'route'"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <path
                                                d="M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"
                                            />
                                            <path
                                                d="M12 2a6 6 0 0 1 6 6c0 4-6 9-6 9s-6-5-6-9a6 6 0 0 1 6-6z"
                                            />
                                            <path d="M4 20h16" />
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
                                            class="h-5 w-5"
                                        >
                                            <rect
                                                x="9"
                                                y="2"
                                                width="6"
                                                height="11"
                                                rx="3"
                                            />
                                            <path
                                                d="M5 10a7 7 0 0 0 14 0"
                                            />
                                            <path d="M12 17v5" />
                                            <path d="M8 22h8" />
                                        </svg>
                                    </div>

                                    <h4
                                        class="mt-4 text-base font-bold leading-snug text-[#010203]"
                                    >
                                        {{ service.title }}
                                    </h4>
                                    <p
                                        class="mt-2 text-sm leading-relaxed text-slate-600"
                                    >
                                        {{ service.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
