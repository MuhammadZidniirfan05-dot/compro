<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";

import PublicLayout from "../layouts/PublicLayout.vue";
import { useSiteSettings } from "../composables/useSiteSettings";
import { mediaUrl } from "../utils/media";

const props = defineProps({
    title: { type: String, default: "Layanan Perusahaan" },
    divisions: { type: Array, default: () => [] },
});

const { companyName } = useSiteSettings();

const activeDivisionFilter = ref("all");
const serviceQuery = ref("");

const fallbackDivisions = [
    {
        id: "ti-keamanan-digital",
        code: "01",
        shortLabel: "TI & Keamanan",
        name: "Divisi Sistem Informasi, Teknologi Informasi dan Keamanan Digital",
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
            {
                icon: "server",
                title: "Sistem Informasi (Software) & Infrastruktur Teknologi Informasi",
                description:
                    "Perancangan dan pembangunan sistem informasi terpadu, didukung penyediaan infrastruktur jaringan, server, dan cloud.",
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

const divisions = computed(() =>
    props.divisions?.length ? props.divisions : fallbackDivisions,
);

const visibleDivisions = computed(() => {
    const list = divisions.value;
    const q = serviceQuery.value.trim().toLowerCase();
    const base =
        activeDivisionFilter.value === "all" || q
            ? list
            : list.filter(
                  (d) => (d.slug || d.id) === activeDivisionFilter.value,
              );

    if (!q) return base;

    return base
        .map((div) => {
            const divMatches =
                div.name.toLowerCase().includes(q) ||
                (div.summary || "").toLowerCase().includes(q);
            const matchedServices = (div.services || []).filter(
                (s) =>
                    s.title.toLowerCase().includes(q) ||
                    (s.description || "").toLowerCase().includes(q),
            );
            if (divMatches) return div;
            if (matchedServices.length) {
                return { ...div, services: matchedServices };
            }
            return null;
        })
        .filter(Boolean);
});

const divisionImages = {
    "ti-keamanan-digital": "/images/services/ti-keamanan-digital.webp",
    "manajemen-sdm": "/images/services/manajemen-sdm.webp",
    "arsitektur-teknik-transportasi": "/images/services/arsitektur-teknik.webp",
    "manajemen-acara": "/images/services/manajemen-acara.webp",
};

function divisionKey(division) {
    return division.slug || division.id;
}

function divisionImage(division) {
    return (
        mediaUrl(division.image) ||
        divisionImages[divisionKey(division)] ||
        "/images/services/ti-keamanan-digital.webp"
    );
}

function divisionLayout(division, index) {
    if (division.layout_variant) return division.layout_variant;
    const key = divisionKey(division);
    if (key === "ti-keamanan-digital") return "overlap-right";
    if (key === "manajemen-sdm") return "bento-top";
    if (key === "arsitektur-teknik-transportasi") return "navy-glass";
    if (key === "manajemen-acara") return "showcase-center";
    return ["overlap-right", "bento-top", "navy-glass", "showcase-center"][
        index % 4
    ];
}

function submitServiceSearch() {
    if (typeof document !== "undefined") {
        const firstId = visibleDivisions.value[0]?.id || "ti-keamanan-digital";
        const el = document.getElementById(firstId);
        if (el) {
            el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
}

const scrollProgress = ref(0);
let sectionObserver = null;

const sectionDirections = ["up", "left", "right", "down"];

function handleScrollProgress() {
    if (typeof window === "undefined") return;
    const doc = document.documentElement;
    const maxScroll = doc.scrollHeight - window.innerHeight;
    scrollProgress.value =
        maxScroll > 0
            ? Math.min(100, Math.max(0, (window.scrollY / maxScroll) * 100))
            : 0;
}

function initFadeSections() {
    if (typeof window === "undefined") return;

    if (sectionObserver) {
        sectionObserver.disconnect();
        sectionObserver = null;
    }

    const elements = Array.from(
        document.querySelectorAll("[data-fade-section]"),
    );

    if (!elements.length) return;

    const reduceMotion = window.matchMedia?.(
        "(prefers-reduced-motion: reduce)",
    )?.matches;

    if (reduceMotion || typeof IntersectionObserver === "undefined") {
        elements.forEach((el) => el.classList.add("fade-section-visible"));
        return;
    }

    elements.forEach((el) => {
        el.classList.add("fade-section");
        if (!el.classList.contains("fade-section-visible")) {
            el.classList.add("fade-section-hidden");
        }
        const children = Array.from(el.querySelectorAll("article, .group"));
        children.forEach((child, idx) => {
            child.classList.add("stagger-item");
            child.style.setProperty(
                "--stagger-delay",
                `${Math.min(idx, 6) * 85}ms`,
            );
        });
    });

    sectionObserver = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.classList.add("fade-section-visible");
                    entry.target.classList.remove("fade-section-hidden");
                } else {
                    entry.target.classList.remove("fade-section-visible");
                    entry.target.classList.add("fade-section-hidden");
                }
            }
        },
        {
            threshold: 0.12,
            rootMargin: "-6% 0px -6% 0px",
        },
    );

    elements.forEach((el) => sectionObserver.observe(el));
}

onMounted(() => {
    initFadeSections();
    handleScrollProgress();
    window.addEventListener("scroll", handleScrollProgress, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener("scroll", handleScrollProgress);
    if (sectionObserver) {
        sectionObserver.disconnect();
        sectionObserver = null;
    }
});

watch(
    () => visibleDivisions.value.length,
    async () => {
        await nextTick();
        initFadeSections();
    },
);

function selectDivisionFromHero(id) {
    serviceQuery.value = "";
    activeDivisionFilter.value = "all";
    if (typeof document !== "undefined") {
        const el = document.getElementById(id);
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
        <!-- Scroll Progress Indicator -->
        <div
            aria-hidden="true"
            class="pointer-events-none fixed left-0 top-0 z-50 h-[3px] bg-gradient-to-r from-brand-blue via-sky-400 to-brand-navy transition-[width] duration-150 ease-out"
            :style="{ width: `${scrollProgress}%` }"
        />

        <!-- ========================================================= -->
        <!-- 1+. SATU DIVISI LAYANAN PER SECTION (DESAIN BERVARIASI)   -->
        <!-- ========================================================= -->
        <template v-if="visibleDivisions.length">
            <section
                v-for="(division, dIdx) in visibleDivisions"
                :key="divisionKey(division)"
                :id="divisionKey(division)"
                :data-fade-section="sectionDirections[dIdx % sectionDirections.length]"
                class="scroll-mt-24 overflow-x-hidden border-t border-slate-100 py-14 sm:py-20"
                :class="{
                    'bg-gradient-to-br from-[#EAF3FD] via-white to-[#DCEBFB]/70 border-t-0':
                        divisionLayout(division, dIdx) === 'overlap-right',
                    'bg-[#DCEBFB]/60':
                        divisionLayout(division, dIdx) === 'bento-top',
                    'bg-white':
                        divisionLayout(division, dIdx) === 'navy-glass',
                    'bg-gradient-to-b from-[#DCEBFB]/45 to-white':
                        divisionLayout(division, dIdx) === 'showcase-center',
                }"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <!-- LAYOUT 1: KARTU PUTIH OVERLAP KIRI + FOTO TINGGI KANAN -->
                    <div
                        v-if="divisionLayout(division, dIdx) === 'overlap-right'"
                        class="grid grid-cols-1 items-stretch gap-8 lg:grid-cols-12 lg:gap-8"
                    >
                        <div
                            class="relative z-10 flex flex-col justify-center lg:col-span-7"
                        >
                            <h2
                                class="max-w-2xl text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-[#010203] sm:text-3xl lg:text-[34px]"
                            >
                                {{ division.name }}
                            </h2>

                            <p
                                class="mt-3 max-w-xl text-base leading-relaxed text-slate-600 sm:text-[17px]"
                            >
                                {{ division.summary }}
                            </p>

                            <div class="mt-7 grid grid-cols-1 gap-4 lg:-mr-16">
                                <article
                                    v-for="(service, sIdx) in division.services"
                                    :key="service.title"
                                    class="group flex items-start gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.06)] transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-[0_18px_40px_rgba(12,45,107,0.1)] sm:p-6"
                                >
                                    <span
                                        class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-ice text-brand-blue transition group-hover:bg-brand-blue group-hover:text-white"
                                    >
                                        <!-- Shield / Keamanan -->
                                        <svg
                                            v-if="sIdx % 4 === 0"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <path
                                                d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"
                                            />
                                            <path d="m9 12 2 2 4-4" />
                                        </svg>
                                        <!-- Network / Tata Kelola TI -->
                                        <svg
                                            v-else-if="sIdx % 4 === 1"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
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
                                        <!-- Document / Sertifikat Elektronik -->
                                        <svg
                                            v-else-if="sIdx % 4 === 2"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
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
                                        <!-- Server / Software & Infrastruktur TI -->
                                        <svg
                                            v-else
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-5 w-5"
                                        >
                                            <rect x="2" y="3" width="20" height="8" rx="2" />
                                            <rect x="2" y="13" width="20" height="8" rx="2" />
                                            <line x1="6" y1="7" x2="6.01" y2="7" />
                                            <line x1="6" y1="17" x2="6.01" y2="17" />
                                        </svg>
                                    </span>

                                    <div class="min-w-0">
                                        <h3
                                            class="text-lg font-bold leading-snug text-[#010203] sm:text-[19px]"
                                        >
                                            {{ service.title }}
                                        </h3>
                                        <p
                                            class="mt-1.5 text-base leading-relaxed text-slate-600"
                                        >
                                            {{ service.description }}
                                        </p>
                                    </div>
                                </article>
                            </div>
                        </div>

                        <div class="lg:col-span-5">
                            <div
                                class="h-full min-h-[300px] overflow-hidden rounded-[24px] bg-brand-mist shadow-ambient sm:min-h-[380px] lg:min-h-[460px]"
                            >
                                <img
                                    :src="divisionImage(division)"
                                    :alt="division.name"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- LAYOUT 2: FOTO KIRI + HEADER KANAN, DI BAWAH 3 KARTU HORIZONTAL -->
                    <div v-else-if="divisionLayout(division, dIdx) === 'bento-top'">
                        <div
                            class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10"
                        >
                            <div class="lg:col-span-5">
                                <div
                                    class="aspect-[16/10] overflow-hidden rounded-[24px] bg-brand-mist shadow-ambient"
                                >
                                    <img
                                        :src="divisionImage(division)"
                                        :alt="division.name"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                            </div>

                            <div class="lg:col-span-7">
                                <h2
                                    class="text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-[#010203] sm:text-3xl lg:text-[34px]"
                                >
                                    {{ division.name }}
                                </h2>
                                <p
                                    class="mt-3 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-[17px]"
                                >
                                    {{ division.summary }}
                                </p>
                                <div
                                    v-if="(division.highlights || []).length"
                                    class="mt-5 flex flex-wrap gap-2"
                                >
                                    <span
                                        v-for="tag in division.highlights"
                                        :key="tag"
                                        class="rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs ring-1 ring-slate-200/70"
                                    >
                                        {{ tag }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="mt-9 grid grid-cols-1 gap-5 md:grid-cols-3"
                        >
                            <article
                                v-for="(service, sIdx) in division.services"
                                :key="service.title"
                                class="flex flex-col justify-between rounded-[22px] border border-slate-200/80 border-t-4 border-t-brand-blue bg-white p-6 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:shadow-ambient"
                            >
                                <div>
                                    <div class="flex items-start gap-3.5">
                                        <span
                                            class="mt-0.5 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-ice text-brand-blue"
                                        >
                                            <!-- Chart / Konsultasi Manajemen -->
                                            <svg
                                                v-if="sIdx % 3 === 0"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-5 w-5"
                                            >
                                                <line x1="18" y1="20" x2="18" y2="10" />
                                                <line x1="12" y1="20" x2="12" y2="4" />
                                                <line x1="6" y1="20" x2="6" y2="14" />
                                            </svg>
                                            <!-- Users / Pelatihan Bisnis & Eksekutif -->
                                            <svg
                                                v-else-if="sIdx % 3 === 1"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-5 w-5"
                                            >
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                                <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                            </svg>
                                            <!-- Globe / Tenaga Kerja Global -->
                                            <svg
                                                v-else
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-5 w-5"
                                            >
                                                <circle cx="12" cy="12" r="9" />
                                                <path d="M3.6 9h16.8" />
                                                <path d="M3.6 15h16.8" />
                                                <path d="M12 3a13.5 13.5 0 0 1 0 18 13.5 13.5 0 0 1 0-18z" />
                                            </svg>
                                        </span>
                                        <h3
                                            class="text-lg font-bold leading-snug text-[#010203] sm:text-[19px]"
                                        >
                                            {{ service.title }}
                                        </h3>
                                    </div>
                                    <p
                                        class="mt-3 text-base leading-relaxed text-slate-600"
                                    >
                                        {{ service.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>

                    <!-- LAYOUT 3: EDITORIAL PUTIH + FOTO CUTOUT ARCH KIRI + 3 IKON MINIMALIS KANAN -->
                    <div v-else-if="divisionLayout(division, dIdx) === 'navy-glass'">
                        <!-- Baris Atas: Judul Editorial Besar -->
                        <div>
                            <h2
                                class="max-w-3xl font-display text-2xl font-extrabold uppercase leading-[1.12] tracking-[0.01em] text-brand-navy sm:text-3xl lg:text-[40px]"
                            >
                                {{ division.name }}
                            </h2>
                        </div>

                        <!-- Baris Utama: Foto Cutout Arsitektural Kiri + Ringkasan & 3 Ikon Layanan Kanan -->
                        <div
                            class="mt-8 grid grid-cols-1 items-center gap-10 lg:mt-10 lg:grid-cols-12 lg:gap-12"
                        >
                            <div class="lg:col-span-5">
                                <svg class="absolute h-0 w-0" aria-hidden="true">
                                    <defs>
                                        <clipPath
                                            :id="`arch-mask-${divisionKey(division)}`"
                                            clipPathUnits="objectBoundingBox"
                                        >
                                            <path
                                                d="M 0,0 L 1,0 L 1,0.16 C 0.86,0.16 0.86,0.34 1,0.34 L 1,0.66 C 0.86,0.66 0.86,0.84 1,0.84 L 1,1 L 0,1 L 0,0.84 C 0.14,0.84 0.14,0.66 0,0.66 L 0,0.34 C 0.14,0.34 0.14,0.16 0,0.16 Z"
                                            />
                                        </clipPath>
                                    </defs>
                                </svg>
                                <div class="mx-auto aspect-square max-w-[440px] overflow-hidden">
                                    <img
                                        :src="divisionImage(division)"
                                        :alt="division.name"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                        :style="{
                                            clipPath: `url(#arch-mask-${divisionKey(division)})`,
                                        }"
                                    />
                                </div>
                            </div>

                            <div class="lg:col-span-7">
                                <p
                                    class="max-w-xl text-base leading-relaxed text-slate-600 sm:text-[17px]"
                                >
                                    {{ division.summary }}
                                </p>

                                <div
                                    class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-3"
                                >
                                    <article
                                        v-for="(service, sIdx) in division.services"
                                        :key="service.title"
                                        class="flex flex-col items-start"
                                    >
                                        <div
                                            class="flex h-10 w-10 items-center justify-center text-brand-navy"
                                        >
                                            <svg
                                                v-if="sIdx % 3 === 0"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.6"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-9 w-9"
                                            >
                                                <circle cx="12" cy="12" r="9" />
                                                <polygon
                                                    points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"
                                                />
                                            </svg>
                                            <svg
                                                v-else-if="sIdx % 3 === 1"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.6"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-9 w-9"
                                            >
                                                <path d="M4 14a8 8 0 0 1 16 0v2H4v-2z" />
                                                <path d="M12 6v8" />
                                                <path d="M2 16h20" />
                                            </svg>
                                            <svg
                                                v-else
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.6"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-9 w-9"
                                            >
                                                <circle cx="12" cy="12" r="9" />
                                                <circle cx="12" cy="12" r="3" />
                                                <path d="M12 3v6M12 15v6M3 12h6M15 12h6" />
                                            </svg>
                                        </div>

                                        <h3
                                            class="mt-3 text-sm font-extrabold uppercase leading-snug tracking-[0.06em] text-brand-navy sm:text-[15px]"
                                        >
                                            {{ service.title }}
                                        </h3>
                                        <p
                                            class="mt-1.5 text-sm leading-relaxed text-slate-500"
                                        >
                                            {{ service.description }}
                                        </p>
                                    </article>
                                </div>

                                <div class="mt-8">
                                    <Link
                                        href="/kontak"
                                        class="inline-flex items-center gap-2 rounded-md bg-brand-navy px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-brand-blue"
                                    >
                                        <span>Konsultasi Proyek</span>
                                        <span>→</span>
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- LAYOUT 4: SHOWCASE FEATURE CARD TERPUSAT -->
                    <div v-else>
                        <div class="mx-auto max-w-2xl text-center">
                            <h2
                                class="text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-[#010203] sm:text-3xl lg:text-[34px]"
                            >
                                {{ division.name }}
                            </h2>
                            <p
                                class="mt-3 text-base leading-relaxed text-slate-600 sm:text-[17px]"
                            >
                                {{ division.summary }}
                            </p>
                        </div>

                        <div
                            class="mt-8 grid grid-cols-1 items-center gap-6 overflow-hidden rounded-[28px] border border-slate-200/80 bg-gradient-to-br from-[#F7FAFF] via-white to-[#EDF4FD] p-5 shadow-ambient md:grid-cols-12 md:gap-8 md:p-8"
                        >
                            <div class="md:col-span-6">
                                <div
                                    class="aspect-[16/10] overflow-hidden rounded-[20px] bg-brand-mist"
                                >
                                    <img
                                        :src="divisionImage(division)"
                                        :alt="division.name"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                            </div>

                            <div class="space-y-4 md:col-span-6">
                                <article
                                    v-for="service in division.services"
                                    :key="service.title"
                                    class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-2xs sm:p-6"
                                >
                                    <h3
                                        class="text-xl font-bold leading-snug text-[#010203]"
                                    >
                                        {{ service.title }}
                                    </h3>
                                    <p
                                        class="mt-2 text-base leading-relaxed text-slate-600"
                                    >
                                        {{ service.description }}
                                    </p>
                                    <div
                                        v-if="(division.highlights || []).length"
                                        class="mt-4 flex flex-wrap gap-2"
                                    >
                                        <span
                                            v-for="tag in division.highlights"
                                            :key="tag"
                                            class="rounded-full bg-brand-ice px-3 py-1 text-[11px] font-semibold text-brand-blue"
                                        >
                                            {{ tag }}
                                        </span>
                                    </div>
                                </article>

                                <Link
                                    href="/kontak"
                                    class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-6 py-2.5 text-xs font-semibold text-white transition"
                                >
                                    <span>Konsultasikan Agenda Acara</span>
                                    <span>→</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </template>

        <section
            v-else
            class="border-t border-slate-100 bg-white py-16"
        >
            <div class="mx-auto max-w-lg px-4">
                <div
                    class="rounded-[24px] border border-slate-200/80 bg-[#F9FBFE] p-8 text-center"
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

<style scoped>
.fade-section {
    transition:
        opacity 1200ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 1200ms cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
    backface-visibility: hidden;
}

.fade-section-hidden {
    opacity: 0;
}

.fade-section-hidden[data-fade-section="up"] {
    transform: translate3d(0, 32px, 0);
}

.fade-section-hidden[data-fade-section="down"] {
    transform: translate3d(0, -28px, 0);
}

.fade-section-hidden[data-fade-section="left"] {
    transform: translate3d(-34px, 0, 0);
}

.fade-section-hidden[data-fade-section="right"] {
    transform: translate3d(34px, 0, 0);
}

.fade-section-visible {
    opacity: 1;
    transform: translate3d(0, 0, 0);
}

:deep(.stagger-item) {
    transition:
        opacity 950ms cubic-bezier(0.22, 1, 0.36, 1),
        transform 950ms cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--stagger-delay, 0ms);
    will-change: opacity, transform;
    backface-visibility: hidden;
}

.fade-section-hidden :deep(.stagger-item) {
    opacity: 0;
    transform: translate3d(0, 18px, 0);
}

.fade-section-visible :deep(.stagger-item) {
    opacity: 1;
    transform: translate3d(0, 0, 0);
}
</style>
