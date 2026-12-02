<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Link } from "@inertiajs/vue3";

import PublicLayout from "../layouts/PublicLayout.vue";
import SeoHead from "../components/SeoHead.vue";
import HorizontalCarousel from "../components/HorizontalCarousel.vue";
import YoutubeVideoCard from "../components/YoutubeVideoCard.vue";
import { useSiteSettings } from "../composables/useSiteSettings";
import { useParallax } from "../composables/useParallax";
import { mediaUrl } from "../utils/media";
import { formatDate } from "../utils/date";

const props = defineProps({
    about: {
        type: Object,
        default: null,
    },
    latestNews: {
        type: Array,
        default: () => [],
    },
    latestPublications: {
        type: Array,
        default: () => [],
    },
    latestProjects: {
        type: Array,
        default: () => [],
    },
    latestTechnologyProjects: {
        type: Array,
        default: () => [],
    },
    companyValues: {
        type: Array,
        default: () => [],
    },
    achievements: {
        type: Array,
        default: () => [],
    },
});

const {
    companyName,
    companyTagline,
    companyDescription,
    companyProfileVideoUrl,
} = useSiteSettings();

// ==========================================
// 1. HERO 3 GAMBAR AUTO-ROTATING TRIPTYCH
// ==========================================

const heroSlides = [
    {
        image: "/images/hero/hero-1.jpg",
        label: "Smart Farming & Sensor IoT",
        alt: "Lahan pertanian presisi berbasis sensor IoT BATANI",
    },
    {
        image: "/images/hero/hero-2.jpg",
        label: "Riset & Analisis Laboratorium",
        alt: "Tim peneliti BATANI menganalisis data bioteknologi dan tanah",
    },
    {
        image: "/images/hero/hero-3.jpg",
        label: "Drone & Telemetri Mandiri",
        alt: "Wahana drone pertanian dan stasiun telemetri surya BATANI",
    },
];

const activeSlide = ref(0);
let slideTimer = null;

function startTimer() {
    stopTimer();
    slideTimer = window.setInterval(() => {
        activeSlide.value = (activeSlide.value + 1) % heroSlides.length;
    }, 3000);
}

function stopTimer() {
    if (slideTimer !== null) {
        window.clearInterval(slideTimer);
        slideTimer = null;
    }
}

function selectSlide(idx) {
    activeSlide.value = idx;
    startTimer();
}

onMounted(() => {
    startTimer();
});

onUnmounted(() => {
    stopTimer();
});

const triptychSlides = computed(() => {
    const total = heroSlides.length;
    const prev = (activeSlide.value + total - 1) % total;
    const curr = activeSlide.value;
    const next = (activeSlide.value + 1) % total;

    return {
        left: { ...heroSlides[prev], index: prev },
        center: { ...heroSlides[curr], index: curr },
        right: { ...heroSlides[next], index: next },
    };
});

// Parallax ringan pada lapisan visual
const { targetRef: heroRef, offset: heroParallax } = useParallax(0.18, 90);
const { targetRef: impactRef, offset: impactParallax } = useParallax(0.16, 70);

// ==========================================
// 2. 4 PILAR AKSES CEPAT (STRIP IKON JPG)
// ==========================================

const quickAccessItems = [
    {
        key: "publikasi",
        label: "Publikasi Riset",
        caption: "Kajian & dokumen ilmiah",
        iconImage: "/images/icons/publikasi.jpg",
        href: "/publikasi",
    },
    {
        key: "berita",
        label: "Berita",
        caption: "Kabar & kegiatan terbaru",
        iconImage: "/images/icons/berita.jpg",
        href: "/berita",
    },
    {
        key: "project-it",
        label: "Project IT",
        caption: "Sistem & aplikasi digital",
        iconImage: "/images/icons/project-it.jpg",
        href: "/project-it",
    },
    {
        key: "project-teknologi",
        label: "Project Teknologi",
        caption: "IoT & rekayasa lapangan",
        iconImage: "/images/icons/project-teknologi.jpg",
        href: "/project-teknologi",
    },
];

const aboutSummary = computed(
    () =>
        props.about?.excerpt ||
        companyDescription.value ||
        "BATANI Innovation Research adalah lembaga riset dan pengembangan teknologi yang mengerjakan kajian ilmiah, sistem informasi, serta perangkat teknologi terapan untuk sektor pertanian dan industri.",
);

// Split manifesto untuk efek dua warna khas Opteam (gelap -> abu lembut)
const manifestoSplit = computed(() => {
    const text = aboutSummary.value.trim();
    const words = text.split(/\s+/);
    const cut = Math.max(8, Math.ceil(words.length * 0.52));
    return {
        lead: words.slice(0, cut).join(" "),
        rest: words.slice(cut).join(" "),
    };
});

const developmentStatusLabels = {
    concept: "Konsep",
    research: "Riset & Pengembangan",
    prototype: "Prototipe",
    testing: "Pengujian",
    implementation: "Implementasi",
    completed: "Selesai",
};

function formatStatus(status) {
    if (!status) return null;
    return developmentStatusLabels[status] || status;
}
</script>

<template>
    <SeoHead
        title="Beranda"
        :description="
            companyTagline ||
            companyDescription ||
            'BATANI Innovation Research — Riset Terapan, Proyek IT, dan Teknologi Presisi.'
        "
    />

    <PublicLayout :transparent-header="true">
        <!-- ===================================================== -->
        <!-- SECTION 1: HERO BACKGROUND 3 GAMBAR (TIAP 3 DETIK)    -->
        <!-- ===================================================== -->
        <section
            ref="heroRef"
            class="relative overflow-hidden bg-brand-deep pb-16 pt-32 sm:pt-36"
        >
            <!-- Background 3 Foto Berganti Otomatis Setiap 3 Detik + Parallax -->
            <div
                class="pointer-events-none absolute -inset-y-24 inset-x-0 will-change-transform"
                :style="{ transform: `translate3d(0, ${heroParallax}px, 0)` }"
            >
                <div
                    v-for="(slide, idx) in heroSlides"
                    :key="slide.image"
                    class="absolute inset-0 transition-opacity duration-1000 ease-in-out"
                    :class="activeSlide === idx ? 'opacity-100' : 'opacity-0'"
                >
                    <img
                        :src="slide.image"
                        :alt="slide.alt"
                        class="h-full w-full object-cover"
                    />
                </div>

                <!-- Atmospheric Blue-to-White Overlay (Foto Terlihat Jelas, Meleleh ke Putih di Bawah) -->
                <div
                    class="absolute inset-0 bg-gradient-to-b from-[#132952]/75 via-[#1F4A8A]/62 via-55% to-white"
                />
            </div>

            <div
                class="hero-enter relative z-10 mx-auto max-w-6xl px-5 text-center sm:px-8"
            >
                <!-- Micro Pill Eyebrow Bersih -->
                <div
                    class="inline-flex items-center rounded-full border border-white/35 bg-white/90 px-4 py-1.5 text-xs font-semibold text-brand-navy shadow-sm backdrop-blur-md"
                >
                    <span>BATANI Innovation Research</span>
                </div>

                <!-- Headline Editorial Mixed Sans + Italic Serif + Inline Icon -->
                <h1
                    class="mx-auto mt-6 max-w-4xl text-4xl font-bold leading-[1.12] tracking-[-0.03em] text-white sm:text-5xl lg:text-[62px]"
                >
                    <span class="inline-flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                        <span>Wujudkan</span>
                        <span
                            class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-deep/90 text-brand-sky shadow-lg ring-1 ring-white/25 sm:h-13 sm:w-13"
                            aria-hidden="true"
                        >
                            <svg
                                class="h-6 w-6"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.9"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5"
                                />
                            </svg>
                        </span>
                        <span>Riset &amp; Teknologi</span>
                    </span>
                    <br />
                    <span
                        class="font-editorial-italic text-[1.12em] font-normal text-white"
                    >
                        Menjadi Solusi Nyata Berkelanjutan
                    </span>
                </h1>

                <p
                    class="mx-auto mt-5 max-w-2xl text-base leading-relaxed text-white/90 sm:text-lg"
                >
                    Menggabungkan kajian ilmiah, perangkat IoT pertanian
                    presisi, dan rekayasa sistem digital untuk dampak yang
                    terukur di lapangan.
                </p>

                <!-- Primary Glossy Pill CTA -->
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <Link
                        href="/publikasi"
                        class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-7 py-3.5 text-sm font-semibold text-white transition hover:-translate-y-0.5 active:translate-y-px"
                    >
                        <span>Jelajahi Publikasi Riset</span>
                        <span>→</span>
                    </Link>
                    <Link
                        href="/tentang-kami"
                        class="inline-flex items-center rounded-full border border-white/40 bg-white/85 px-6 py-3.5 text-sm font-semibold text-brand-navy backdrop-blur-md transition hover:-translate-y-0.5 hover:bg-white"
                    >
                        Tentang BATANI
                    </Link>
                </div>

                <!-- 3-Card Perspective Triptych (Auto-Rotating 3 Gambar Hero) -->
                <div
                    class="relative mx-auto mt-14 max-w-5xl will-change-transform"
                    :style="{
                        transform: `translate3d(0, ${-heroParallax * 0.25}px, 0)`,
                    }"
                >
                    <div
                        class="grid grid-cols-1 items-center gap-5 md:grid-cols-12 md:gap-4"
                    >
                        <!-- Kartu Kiri (Miring Halus) -->
                        <button
                            type="button"
                            @click="selectSlide(triptychSlides.left.index)"
                            class="group relative hidden aspect-[4/3] overflow-hidden rounded-[22px] border-4 border-white/90 bg-brand-deep shadow-ambient transition duration-500 hover:-translate-y-1 md:col-span-3 md:block md:-rotate-3"
                        >
                            <img
                                :src="triptychSlides.left.image"
                                :alt="triptychSlides.left.alt"
                                class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                            />
                            <div
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white/85 to-transparent"
                            />
                        </button>

                        <!-- Kartu Tengah Spotlight (Utama) -->
                        <div
                            class="relative aspect-[16/10] overflow-hidden rounded-[26px] border-[5px] border-white bg-brand-deep shadow-[0_28px_65px_-16px_rgba(16,30,61,0.32)] md:col-span-6"
                        >
                            <img
                                :key="triptychSlides.center.image"
                                :src="triptychSlides.center.image"
                                :alt="triptychSlides.center.alt"
                                class="h-full w-full object-cover transition duration-700"
                            />
                            <div
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-gradient-to-t from-brand-deep/75 via-brand-deep/20 to-transparent"
                            />
                            <div
                                class="absolute bottom-4 left-5 right-5 flex items-center justify-between text-left text-white"
                            >
                                <span
                                    class="rounded-full bg-white/15 px-3.5 py-1 text-xs font-medium backdrop-blur-md"
                                >
                                    {{ triptychSlides.center.label }}
                                </span>
                                <span class="text-xs font-semibold text-white/80">
                                    0{{ activeSlide + 1 }} / 0{{ heroSlides.length }}
                                </span>
                            </div>
                        </div>

                        <!-- Kartu Kanan (Miring Halus) -->
                        <button
                            type="button"
                            @click="selectSlide(triptychSlides.right.index)"
                            class="group relative hidden aspect-[4/3] overflow-hidden rounded-[22px] border-4 border-white/90 bg-brand-deep shadow-ambient transition duration-500 hover:-translate-y-1 md:col-span-3 md:block md:rotate-3"
                        >
                            <img
                                :src="triptychSlides.right.image"
                                :alt="triptychSlides.right.alt"
                                class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                            />
                            <div
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white/85 to-transparent"
                            />
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 2: STRIP 4 PILAR (IKON JPG) + KARTU FITUR     -->
        <!-- ===================================================== -->
        <section
            class="relative z-20 bg-gradient-to-b from-white via-brand-mist/70 via-20% to-brand-mist pb-14 pt-2 sm:pb-20 sm:pt-3"
        >
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <!-- Strip Putih Horizontal 4 Pilar: Mobile 2 kolom, Tablet 4 kolom ringkas, Desktop 4 kolom penuh -->
                <div
                    class="mx-auto -mt-1 max-w-5xl rounded-[24px] border border-slate-200/80 bg-white px-2.5 py-2.5 shadow-ambient sm:px-4 sm:py-3 lg:px-5 lg:py-3.5"
                >
                    <div
                        class="grid grid-cols-2 gap-1.5 md:grid-cols-4 md:gap-0 md:divide-x md:divide-slate-100"
                    >
                        <Link
                            v-for="item in quickAccessItems"
                            :key="item.key"
                            :href="item.href"
                            class="group flex flex-col items-center gap-2 rounded-2xl px-2 py-2.5 text-center transition duration-200 hover:bg-brand-mist md:px-2.5 md:py-2 lg:flex-row lg:gap-3.5 lg:px-3.5 lg:py-2.5 lg:text-left"
                        >
                            <span
                                class="h-11 w-11 shrink-0 overflow-hidden rounded-full shadow-md shadow-brand-blue/20 ring-3 ring-brand-ice transition duration-300 group-hover:-translate-y-0.5 group-hover:scale-105 group-hover:ring-brand-blue/25 lg:h-14 lg:w-14 lg:ring-4"
                            >
                                <img
                                    :src="item.iconImage"
                                    :alt="item.label"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </span>

                            <div class="min-w-0">
                                <p
                                    class="font-display text-[13px] font-bold leading-snug text-brand-navy transition group-hover:text-brand-blue lg:text-[15px]"
                                >
                                    {{ item.label }}
                                </p>
                                <p
                                    class="mt-0.5 text-[11px] leading-snug text-ink-muted lg:text-xs"
                                >
                                    {{ item.caption }}
                                </p>
                            </div>
                        </Link>
                    </div>
                </div>

                <!-- Kartu Profil Perusahaan & Video YouTube (2 Kolom) -->
                <div
                    class="mt-10 rounded-[24px] border border-slate-200/80 bg-white p-6 shadow-ambient sm:p-8 lg:p-10"
                >
                    <div
                        class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12"
                    >
                        <!-- Kolom Kiri: Profil / Deskripsi Perusahaan -->
                        <div class="lg:col-span-5">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand-blue"
                            >
                                Sekilas Tentang {{ companyName }}
                            </p>
                            <h2
                                class="mt-3 text-2xl font-bold leading-snug tracking-[-0.02em] text-brand-navy sm:text-[28px]"
                            >
                                {{
                                    about?.title ||
                                    `Profil ${companyName} Innovation Research`
                                }}
                            </h2>
                            <p
                                class="mt-4 text-sm leading-relaxed text-ink-muted sm:text-[15px]"
                            >
                                {{ aboutSummary }}
                            </p>
                            <div class="mt-6 flex flex-wrap items-center gap-4">
                                <Link
                                    href="/tentang-kami"
                                    class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold text-white transition active:translate-y-px"
                                >
                                    <span>Baca Profil Lengkap</span>
                                    <span>→</span>
                                </Link>
                                <Link
                                    href="/visi-misi"
                                    class="text-sm font-semibold text-brand-blue transition hover:text-brand-navy"
                                >
                                    Visi &amp; Misi →
                                </Link>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Video Profil YouTube -->
                        <div class="lg:col-span-7">
                            <YoutubeVideoCard
                                :youtube-url="companyProfileVideoUrl || ''"
                                :fallback-image="about?.featured_image || ''"
                                :title="`Profil ${companyName} Innovation Research`"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 4: PUBLIKASI RISET (PINNED HORIZONTAL SCROLL) -->
        <!-- ===================================================== -->
        <HorizontalCarousel
            eyebrow="Katalog Ilmiah"
            title="Publikasi Riset &"
            title-italic="Kajian Terapan"
            subtitle="Gulir ke bawah untuk menelusuri laporan penelitian, makalah ilmiah, dan dokumen kajian BATANI."
            view-all-href="/publikasi"
            bg-class="bg-surface"
        >
            <template v-if="latestPublications.length">
                <Link
                    v-for="item in latestPublications"
                    :key="item.id"
                    :href="`/publikasi/${item.slug}`"
                    class="group flex w-[82vw] max-w-[370px] shrink-0 flex-col overflow-hidden rounded-[24px] border border-slate-200/70 bg-white p-3 shadow-ambient transition duration-300 hover:-translate-y-1"
                >
                    <div
                        class="aspect-[16/10] w-full overflow-hidden rounded-[16px] bg-brand-mist"
                    >
                        <img
                            v-if="mediaUrl(item.cover_image)"
                            :src="mediaUrl(item.cover_image)"
                            :alt="item.title"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-brand-navy p-6 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"
                        >
                            Publikasi Riset
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col px-3 pb-3 pt-5">
                        <p class="text-xs font-medium text-brand-blue">
                            {{ formatDate(item.publication_date, "Terbaru") }}
                            <span v-if="item.authors" class="text-slate-400">
                                &middot; {{ item.authors }}
                            </span>
                        </p>
                        <h3
                            class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-brand-navy group-hover:text-brand-blue"
                        >
                            {{ item.title }}
                        </h3>
                        <p
                            v-if="item.abstract"
                            class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-ink-muted"
                        >
                            {{ item.abstract }}
                        </p>
                        <span
                            class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy group-hover:text-brand-blue"
                        >
                            <span>Baca Publikasi</span>
                            <span>→</span>
                        </span>
                    </div>
                </Link>
            </template>

            <div
                v-else
                class="w-[82vw] max-w-[480px] rounded-[24px] border border-slate-200 bg-white px-6 py-12 text-center text-sm text-ink-muted"
            >
                Belum ada publikasi riset yang ditayangkan.
            </div>
        </HorizontalCarousel>

        <!-- ===================================================== -->
        <!-- SECTION 5: PROJECT TEKNOLOGI (PINNED HORIZONTAL)      -->
        <!-- ===================================================== -->
        <HorizontalCarousel
            eyebrow="Rekayasa Lapangan"
            title="Project"
            title-italic="Teknologi"
            subtitle="Gulir ke bawah untuk menelusuri perangkat sensor, prototipe IoT, dan inovasi teknologi terapan."
            view-all-href="/project-teknologi"
            bg-class="bg-white"
        >
            <template v-if="latestTechnologyProjects.length">
                <Link
                    v-for="project in latestTechnologyProjects"
                    :key="project.id"
                    :href="`/project-teknologi/${project.slug}`"
                    class="group flex w-[82vw] max-w-[370px] shrink-0 flex-col overflow-hidden rounded-[24px] border border-slate-200/70 bg-brand-mist p-3 transition duration-300 hover:-translate-y-1 hover:bg-white hover:shadow-ambient"
                >
                    <div
                        class="aspect-[16/10] w-full overflow-hidden rounded-[16px] bg-white"
                    >
                        <img
                            v-if="mediaUrl(project.thumbnail)"
                            :src="mediaUrl(project.thumbnail)"
                            :alt="project.title"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-brand-navy p-6 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"
                        >
                            Project Teknologi
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col px-3 pb-3 pt-5">
                        <p class="text-xs font-medium text-brand-blue">
                            {{
                                formatStatus(project.development_status) ||
                                "Teknologi"
                            }}
                            <span
                                v-if="project.location"
                                class="text-slate-400"
                            >
                                &middot; {{ project.location }}
                            </span>
                        </p>
                        <h3
                            class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-brand-navy group-hover:text-brand-blue"
                        >
                            {{ project.title }}
                        </h3>
                        <p
                            v-if="project.excerpt"
                            class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-ink-muted"
                        >
                            {{ project.excerpt }}
                        </p>
                        <div
                            v-if="
                                Array.isArray(project.technologies) &&
                                project.technologies.length
                            "
                            class="mt-4 flex flex-wrap gap-1.5"
                        >
                            <span
                                v-for="tech in project.technologies.slice(0, 3)"
                                :key="tech"
                                class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-medium text-brand-navy ring-1 ring-slate-200/80"
                            >
                                {{ tech }}
                            </span>
                        </div>
                    </div>
                </Link>
            </template>

            <div
                v-else
                class="w-[82vw] max-w-[480px] rounded-[24px] border border-slate-200 bg-surface px-6 py-12 text-center text-sm text-ink-muted"
            >
                Belum ada project teknologi yang ditayangkan.
            </div>
        </HorizontalCarousel>

        <!-- ===================================================== -->
        <!-- SECTION 6: PROJECT IT (PINNED HORIZONTAL SCROLL)      -->
        <!-- ===================================================== -->
        <HorizontalCarousel
            eyebrow="Sistem Digital"
            title="Portofolio"
            title-italic="Project IT"
            subtitle="Gulir ke bawah untuk menelusuri platform web, sistem informasi, dan dashboard analitik BATANI."
            view-all-href="/project-it"
            bg-class="bg-surface"
        >
            <template v-if="latestProjects.length">
                <Link
                    v-for="project in latestProjects"
                    :key="project.id"
                    :href="`/project-it/${project.slug}`"
                    class="group flex w-[82vw] max-w-[370px] shrink-0 flex-col overflow-hidden rounded-[24px] border border-slate-200/70 bg-white p-3 shadow-ambient transition duration-300 hover:-translate-y-1"
                >
                    <div
                        class="aspect-[16/10] w-full overflow-hidden rounded-[16px] bg-brand-mist"
                    >
                        <img
                            v-if="mediaUrl(project.thumbnail)"
                            :src="mediaUrl(project.thumbnail)"
                            :alt="project.title"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-brand-navy p-6 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"
                        >
                            Project IT
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col px-3 pb-3 pt-5">
                        <p class="text-xs font-medium text-slate-400">
                            {{ project.client || "Portofolio IT" }}
                        </p>
                        <h3
                            class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-brand-navy group-hover:text-brand-blue"
                        >
                            {{ project.title }}
                        </h3>
                        <p
                            v-if="project.excerpt"
                            class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-ink-muted"
                        >
                            {{ project.excerpt }}
                        </p>
                        <div
                            v-if="
                                Array.isArray(project.technologies) &&
                                project.technologies.length
                            "
                            class="mt-4 flex flex-wrap gap-1.5"
                        >
                            <span
                                v-for="tech in project.technologies.slice(0, 3)"
                                :key="tech"
                                class="rounded-full bg-brand-ice px-2.5 py-0.5 text-[11px] font-medium text-brand-blue"
                            >
                                {{ tech }}
                            </span>
                        </div>
                    </div>
                </Link>
            </template>

            <div
                v-else
                class="w-[82vw] max-w-[480px] rounded-[24px] border border-slate-200 bg-white px-6 py-12 text-center text-sm text-ink-muted"
            >
                Belum ada portofolio project IT yang ditayangkan.
            </div>
        </HorizontalCarousel>

        <!-- ===================================================== -->
        <!-- SECTION 7: BERITA (PINNED HORIZONTAL SCROLL)          -->
        <!-- ===================================================== -->
        <HorizontalCarousel
            eyebrow="Kabar Terbaru"
            title="Berita &"
            title-italic="Kegiatan"
            subtitle="Gulir ke bawah untuk menelusuri dokumentasi kegiatan, kemitraan, dan perkembangan riset terbaru."
            view-all-href="/berita"
            bg-class="bg-white"
        >
            <template v-if="latestNews.length">
                <Link
                    v-for="item in latestNews"
                    :key="item.id"
                    :href="`/berita/${item.slug}`"
                    class="group flex w-[82vw] max-w-[370px] shrink-0 flex-col overflow-hidden rounded-[24px] border border-slate-200/70 bg-brand-mist p-3 transition duration-300 hover:-translate-y-1 hover:bg-white hover:shadow-ambient"
                >
                    <div
                        class="aspect-[16/10] w-full overflow-hidden rounded-[16px] bg-white"
                    >
                        <img
                            v-if="mediaUrl(item.featured_image)"
                            :src="mediaUrl(item.featured_image)"
                            :alt="item.title"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-brand-navy p-6 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"
                        >
                            Berita
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col px-3 pb-3 pt-5">
                        <p class="text-xs font-medium text-brand-blue">
                            {{ formatDate(item.published_at) }}
                        </p>
                        <h3
                            class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-brand-navy group-hover:text-brand-blue"
                        >
                            {{ item.title }}
                        </h3>
                        <p
                            v-if="item.excerpt"
                            class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-ink-muted"
                        >
                            {{ item.excerpt }}
                        </p>
                        <span
                            class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy group-hover:text-brand-blue"
                        >
                            <span>Baca Berita</span>
                            <span>→</span>
                        </span>
                    </div>
                </Link>
            </template>

            <div
                v-else
                class="w-[82vw] max-w-[480px] rounded-[24px] border border-slate-200 bg-surface px-6 py-12 text-center text-sm text-ink-muted"
            >
                Belum ada berita yang ditayangkan.
            </div>
        </HorizontalCarousel>

        <!-- ===================================================== -->
        <!-- SECTION 8: MICRO-GRID STAGGERED FOCUS / IMPACT BAND   -->
        <!-- ===================================================== -->
        <section
            ref="impactRef"
            class="bg-micro-grid relative z-20 overflow-hidden bg-gradient-to-b from-white via-brand-mist/70 to-brand-ice py-24"
        >
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="mx-auto max-w-2xl text-center">
                    <p class="text-xs font-medium text-brand-blue">
                        Pendekatan Kami
                    </p>
                    <h2
                        class="mt-2 text-3xl font-bold tracking-[-0.025em] text-brand-navy sm:text-4xl"
                    >
                        <span
                            class="font-editorial-italic text-[1.12em] text-brand-blue"
                            >Lebih Dari</span
                        >
                        Sekadar Riset di Atas Kertas
                    </h2>
                </div>

                <!-- 4 Staggered Ascending Cards khas Opteam (dengan Parallax Halus) -->
                <div
                    class="mt-14 grid grid-cols-1 items-end gap-5 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        class="rounded-[24px] border border-slate-200/80 bg-white p-6 shadow-ambient lg:min-h-[240px]"
                    >
                        <p
                            class="font-display text-3xl font-extrabold text-brand-navy"
                        >
                            01
                        </p>
                        <h3 class="mt-4 text-base font-bold text-brand-navy">
                            Riset Lapangan
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                            Pengumpulan data empiris langsung di lokasi uji
                            bersama mitra.
                        </p>
                    </div>

                    <div
                        class="rounded-[24px] border border-slate-200/80 bg-white p-6 shadow-ambient lg:min-h-[205px]"
                    >
                        <p
                            class="font-display text-3xl font-extrabold text-brand-navy"
                        >
                            02
                        </p>
                        <h3 class="mt-4 text-base font-bold text-brand-navy">
                            Prototipe &amp; Uji
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                            Validasi perangkat sensor, telemetri, dan sistem
                            secara terukur.
                        </p>
                    </div>

                    <!-- Focal Tall Card (Brand Blue Gradient khas Opteam) -->
                    <div
                        class="relative overflow-hidden rounded-[24px] bg-gradient-to-b from-brand-navy via-brand-blue to-brand-cobalt p-7 text-white shadow-xl shadow-brand-blue/25 will-change-transform lg:min-h-[300px]"
                        :style="{
                            transform: `translate3d(0, ${-impactParallax * 0.2}px, 0)`,
                        }"
                    >
                        <p class="font-display text-4xl font-extrabold">03</p>
                        <h3 class="mt-4 text-lg font-bold">
                            Implementasi Terpadu
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-brand-ice">
                            Menghubungkan perangkat keras lapangan, dashboard
                            analitik, dan publikasi ilmiah dalam satu ekosistem.
                        </p>
                    </div>

                    <div
                        class="rounded-[24px] border border-slate-200/80 bg-white p-6 shadow-ambient lg:min-h-[255px]"
                    >
                        <p
                            class="font-display text-3xl font-extrabold text-brand-navy"
                        >
                            04
                        </p>
                        <h3 class="mt-4 text-base font-bold text-brand-navy">
                            Diseminasi Ilmiah
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                            Publikasi terbuka dan transfer pengetahuan bagi
                            komunitas luas.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
