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
const serviceQuery = ref("");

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
    const q = serviceQuery.value.trim().toLowerCase();
    const base =
        activeDivisionFilter.value === "all" || q
            ? divisions
            : divisions.filter((d) => d.id === activeDivisionFilter.value);

    if (!q) return base;

    return base
        .map((div) => {
            const divMatches =
                div.name.toLowerCase().includes(q) ||
                div.summary.toLowerCase().includes(q);
            const matchedServices = div.services.filter(
                (s) =>
                    s.title.toLowerCase().includes(q) ||
                    s.description.toLowerCase().includes(q),
            );
            if (divMatches) return div;
            if (matchedServices.length) {
                return { ...div, services: matchedServices };
            }
            return null;
        })
        .filter(Boolean);
});

function submitServiceSearch() {
    if (typeof document !== "undefined") {
        const el = document.getElementById("eksplorasi-layanan");
        if (el) {
            el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
}

function selectDivisionFromHero(id) {
    serviceQuery.value = "";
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
        <!-- 1. HERO 2-KOLOM (HEADLINE + SEARCH + NAVIGASI LAYANAN | 3 PANEL FOTO STAGGERED) -->
        <!-- ========================================================= -->
        <section
            class="relative overflow-hidden bg-gradient-to-br from-[#EEF5FF] via-white to-[#F7FAFF] pb-16 pt-8 sm:pb-24 sm:pt-12"
        >
            <!-- Ambient glow biru lembut di sisi kiri & kanan -->
            <div
                class="pointer-events-none absolute -left-24 top-10 h-72 w-72 rounded-full bg-brand-blue/10 blur-3xl"
            />
            <div
                class="pointer-events-none absolute right-10 top-12 h-80 w-80 rounded-full bg-sky-300/15 blur-3xl"
            />

            <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div
                    class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12"
                >
                    <!-- KOLOM KIRI: Judul Two-Tone, Deskripsi, Search Bar, dan Navigasi Tiap Layanan -->
                    <div class="lg:col-span-5">
                        <h1
                            class="text-3xl font-extrabold leading-[1.12] tracking-[-0.03em] text-[#0F172A] sm:text-4xl lg:text-[46px]"
                        >
                            Temukan
                            <span class="text-brand-blue">layanan</span>
                            yang Anda butuhkan
                        </h1>

                        <p
                            class="mt-4 max-w-md text-sm leading-relaxed text-slate-500 sm:text-[15px]"
                        >
                            PT. {{ companyName }} Innovation Research membantu
                            organisasi menghadirkan solusi riset, teknologi
                            informasi, pengembangan SDM, teknik, dan MICE dengan
                            lebih cepat dan terukur.
                        </p>

                        <!-- Search Bar ala Referensi -->
                        <form
                            @submit.prevent="submitServiceSearch"
                            class="mt-6 flex items-center gap-2 rounded-2xl border border-slate-200/80 bg-white p-2 shadow-[0_18px_40px_-14px_rgba(15,82,186,0.16)]"
                        >
                            <div class="flex flex-1 items-center gap-2.5 pl-2.5">
                                <svg
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    class="h-4 w-4 shrink-0 text-slate-400"
                                >
                                    <circle cx="11" cy="11" r="7" />
                                    <path d="m20 20-3.5-3.5" />
                                </svg>
                                <input
                                    v-model="serviceQuery"
                                    type="search"
                                    placeholder="Cari layanan atau divisi..."
                                    class="w-full bg-transparent text-sm text-brand-navy outline-none placeholder:text-slate-400"
                                />
                            </div>
                            <button
                                type="submit"
                                class="shrink-0 rounded-xl bg-gradient-to-r from-[#0F52BA] to-[#3B82F6] px-5 py-2.5 text-xs font-bold text-white shadow-sm transition hover:brightness-110 active:translate-y-px"
                            >
                                Cari
                            </button>
                        </form>

                        <!-- Navigasi Cepat Untuk Setiap Layanan / Divisi -->
                        <div class="mt-5">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.14em] text-slate-400"
                            >
                                Navigasi Divisi Layanan
                            </p>
                            <div class="mt-2.5 flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="selectDivisionFromHero('all')"
                                    class="inline-flex items-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                                    :class="
                                        activeDivisionFilter === 'all' &&
                                        !serviceQuery
                                            ? 'bg-brand-navy text-white shadow-xs'
                                            : 'border border-slate-200 bg-white text-slate-600 hover:border-brand-blue/40 hover:text-brand-blue'
                                    "
                                >
                                    Semua
                                </button>
                                <button
                                    v-for="div in divisions"
                                    :key="div.id"
                                    type="button"
                                    @click="selectDivisionFromHero(div.id)"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                                    :class="
                                        activeDivisionFilter === div.id
                                            ? 'bg-brand-blue text-white shadow-xs'
                                            : 'border border-slate-200 bg-white text-slate-600 hover:border-brand-blue/40 hover:text-brand-blue'
                                    "
                                >
                                    <span class="text-[10px] opacity-75">
                                        {{ div.code }}
                                    </span>
                                    <span>{{ div.shortLabel }}</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- KOLOM KANAN: 3 Panel Vertikal Staggered Berbagi Satu Foto + Kartu Kaca Mengambang -->
                    <div class="relative lg:col-span-7">
                        <div
                            class="relative mx-auto grid max-w-2xl grid-cols-3 items-start gap-3 pb-8 sm:gap-4 sm:pb-10"
                        >
                            <!-- Panel Kiri -->
                            <div
                                class="h-[230px] overflow-hidden rounded-[22px] bg-brand-navy shadow-ambient transition duration-500 hover:-translate-y-1 sm:h-[310px]"
                                :style="{
                                    backgroundImage: `linear-gradient(180deg, rgba(10,37,88,0.18), rgba(10,37,88,0.38)), url('/images/tujuan-ilustrasi.jpg')`,
                                    backgroundSize: '320% 115%',
                                    backgroundPosition: '8% 50%',
                                }"
                            />

                            <!-- Panel Tengah (Turun ke Bawah / Staggered) -->
                            <div
                                class="h-[245px] translate-y-6 overflow-hidden rounded-[22px] bg-brand-navy shadow-[0_24px_50px_-15px_rgba(15,82,186,0.38)] transition duration-500 hover:translate-y-5 sm:h-[330px] sm:translate-y-9 sm:hover:translate-y-8"
                                :style="{
                                    backgroundImage: `linear-gradient(180deg, rgba(10,37,88,0.12), rgba(10,37,88,0.35)), url('/images/tujuan-ilustrasi.jpg')`,
                                    backgroundSize: '320% 115%',
                                    backgroundPosition: '50% 50%',
                                }"
                            />

                            <!-- Panel Kanan -->
                            <div
                                class="h-[230px] overflow-hidden rounded-[22px] bg-brand-navy shadow-ambient transition duration-500 hover:-translate-y-1 sm:h-[310px]"
                                :style="{
                                    backgroundImage: `linear-gradient(180deg, rgba(10,37,88,0.18), rgba(10,37,88,0.38)), url('/images/tujuan-ilustrasi.jpg')`,
                                    backgroundSize: '320% 115%',
                                    backgroundPosition: '92% 50%',
                                }"
                            />

                            <!-- Frosted Glass Card Kiri -->
                            <div
                                class="pointer-events-none absolute left-2 top-1/2 hidden -translate-y-1/2 items-center gap-2.5 rounded-2xl border border-white/60 bg-white/85 px-3.5 py-2.5 shadow-xl backdrop-blur-md sm:flex"
                            >
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-blue text-xs font-extrabold text-white"
                                >
                                    4
                                </span>
                                <div>
                                    <p class="text-[11px] font-extrabold text-brand-navy">
                                        {{ companyName }} Services
                                    </p>
                                    <p class="text-[10px] text-slate-500">
                                        4 Divisi · 10 Layanan Terpadu
                                    </p>
                                </div>
                            </div>

                            <!-- Frosted Glass Icon Tengah Bawah -->
                            <div
                                class="pointer-events-none absolute bottom-1 left-1/2 hidden -translate-x-1/2 items-center gap-2 rounded-full border border-white/70 bg-white/90 px-3.5 py-1.5 shadow-lg backdrop-blur-md sm:flex"
                            >
                                <span
                                    class="h-2 w-2 rounded-full bg-brand-blue"
                                />
                                <span class="text-[11px] font-bold text-brand-navy">
                                    Riset · TI · SDM · Teknik · MICE
                                </span>
                            </div>
                        </div>
                    </div>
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
                <div
                    v-if="visibleDivisions.length"
                    class="divide-y divide-slate-100"
                >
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

                <div
                    v-else
                    class="mx-auto mt-6 max-w-lg rounded-[24px] border border-slate-200/80 bg-[#F9FBFE] p-8 text-center"
                >
                    <p class="font-display text-base font-bold text-brand-navy">
                        Layanan tidak ditemukan
                    </p>
                    <p class="mt-1.5 text-sm text-slate-500">
                        Tidak ada layanan yang cocok dengan kata kunci "{{
                            serviceQuery
                        }}".
                    </p>
                    <button
                        type="button"
                        @click="
                            serviceQuery = '';
                            activeDivisionFilter = 'all';
                        "
                        class="btn-pill-navy mt-5 inline-flex rounded-full px-5 py-2 text-xs font-semibold text-white"
                    >
                        Reset Pencarian
                    </button>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
