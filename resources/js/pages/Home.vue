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
    executiveDirector: {
        type: Object,
        default: null,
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
        image: "/images/hero/hero-1.webp",
        label: "Smart Farming & Sensor IoT",
        alt: "Lahan pertanian presisi berbasis sensor IoT BATANI",
    },
    {
        image: "/images/hero/hero-2.webp",
        label: "Riset & Analisis Laboratorium",
        alt: "Tim peneliti BATANI menganalisis data bioteknologi dan tanah",
    },
    {
        image: "/images/hero/hero-3.webp",
        label: "Drone & Telemetri Mandiri",
        alt: "Wahana drone pertanian dan stasiun telemetri surya BATANI",
    },
];

const activeSlide = ref(0);
const scrollProgress = ref(0);
let slideTimer = null;
let sectionObserver = null;

function handleScrollProgress() {
    if (typeof window === "undefined") return;
    const doc = document.documentElement;
    const maxScroll = doc.scrollHeight - window.innerHeight;
    scrollProgress.value =
        maxScroll > 0 ? Math.min(100, Math.max(0, (window.scrollY / maxScroll) * 100)) : 0;
}

function initFadeSections() {
    if (typeof window === "undefined") return;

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
        el.classList.add("fade-section", "fade-section-hidden");
        const children = Array.from(
            el.querySelectorAll("article, .grid > a.group, blockquote"),
        );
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
            threshold: 0.05,
            rootMargin: "0px 0px -40px 0px",
        },
    );

    elements.forEach((el) => sectionObserver.observe(el));
}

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
    initFadeSections();
    handleScrollProgress();
    window.addEventListener("scroll", handleScrollProgress, { passive: true });
});

onUnmounted(() => {
    stopTimer();
    window.removeEventListener("scroll", handleScrollProgress);
    if (sectionObserver) {
        sectionObserver.disconnect();
        sectionObserver = null;
    }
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
        iconImage: "/images/icons/publikasi.webp",
        href: "/publikasi",
    },
    {
        key: "berita",
        label: "Berita",
        caption: "Kabar & kegiatan terbaru",
        iconImage: "/images/icons/berita.webp",
        href: "/berita",
    },
    {
        key: "project-it",
        label: "Project IT",
        caption: "Sistem & aplikasi digital",
        iconImage: "/images/icons/project-it.webp",
        href: "/project-it",
    },
    {
        key: "project-teknologi",
        label: "Project Teknologi",
        caption: "IoT & rekayasa lapangan",
        iconImage: "/images/icons/project-teknologi.webp",
        href: "/project-teknologi",
    },
];

const aboutSummary = computed(
    () =>
        props.about?.excerpt ||
        companyDescription.value ||
        "PT. Batani Innovation Research adalah perusahaan konsultan yang berfokus pada riset sosial dan teknologi informasi untuk menghadirkan solusi inovatif, analisis mendalam, dan rekomendasi berbasis bukti dalam pengambilan keputusan strategis.",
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
        title="Perusahaan Riset, Kajian Strategis & Teknologi di Semarang"
        :description="
            companyTagline ||
            companyDescription ||
            'PT BATANI Innovation Research adalah perusahaan riset, konsultan kajian strategis, pengembangan sistem IT, dan inovasi teknologi berbasis data di Semarang, Jawa Tengah.'
        "
    />

    <PublicLayout :transparent-header="true">
        <!-- Scroll Progress Indicator -->
        <div
            aria-hidden="true"
            class="pointer-events-none fixed left-0 top-0 z-50 h-[3px] bg-gradient-to-r from-brand-blue via-sky-400 to-brand-navy transition-[width] duration-150 ease-out"
            :style="{ width: `${scrollProgress}%` }"
        />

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
                    Menghadirkan layanan konsultan riset sosial, analisis
                    mendalam, dan teknologi informasi berbasis data yang valid
                    untuk mendukung keputusan strategis klien.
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
                        href="/visi-misi"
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
            data-fade-section="up"
            class="relative z-20 overflow-x-hidden bg-gradient-to-b from-white via-brand-mist/70 via-20% to-brand-mist pb-8 pt-2 sm:pb-10 sm:pt-3"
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
                                    href="/visi-misi"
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
                                :youtube-url="companyProfileVideoUrl || 'https://youtu.be/UNoaQNOHyO8'"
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
            title="Publikasi"
            title-italic="Riset"
            subtitle="Telusuri laporan penelitian, makalah ilmiah, dan dokumen kajian BATANI."
            view-all-href="/publikasi"
            bg-class="bg-surface"
        >
            <template v-if="latestPublications.length">
                <Link
                    v-for="item in latestPublications"
                    :key="item.id"
                    :href="`/publikasi/${item.slug}`"
                    class="group flex w-[58vw] max-w-[235px] shrink-0 flex-col sm:w-[250px] sm:max-w-none lg:w-[270px]"
                >
                    <div
                        class="aspect-[3/4] w-full overflow-hidden rounded-[14px] border border-slate-200/80 bg-white shadow-ambient transition duration-300 ease-out group-hover:-translate-y-1.5 group-hover:shadow-lg"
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
                            class="flex h-full w-full flex-col justify-between bg-brand-navy p-5 text-white"
                        >
                            <span
                                class="text-[10px] font-semibold uppercase tracking-[0.18em] text-slate-300"
                            >
                                Publikasi Riset
                            </span>
                            <p
                                class="line-clamp-4 font-display text-base font-bold leading-snug text-white"
                            >
                                {{ item.title }}
                            </p>
                            <span class="text-[11px] text-slate-300">
                                {{ formatDate(item.publication_date, "Terbaru") }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-3.5 px-1 text-center">
                        <p
                            v-if="item.publication_date"
                            class="text-xs font-medium text-brand-blue"
                        >
                            {{ formatDate(item.publication_date, "") }}
                        </p>
                        <h3
                            class="mt-1 line-clamp-3 text-[13px] font-semibold leading-snug text-brand-navy transition group-hover:text-brand-blue sm:text-sm"
                        >
                            {{ item.title }}
                        </h3>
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
        <!-- SECTION 5: SAMBUTAN & QUOTE DIREKTUR (VERTIKAL)       -->
        <!-- ===================================================== -->
        <section data-fade-section="left" class="relative z-20 overflow-x-hidden bg-white py-8 sm:py-10 lg:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div
                    class="relative overflow-hidden rounded-[24px] border border-brand-blue/15 bg-gradient-to-br from-brand-ice/80 via-brand-mist to-white p-5 shadow-ambient sm:rounded-[28px] sm:p-7 md:p-8 lg:p-12"
                >
                    <div
                        class="grid grid-cols-1 items-center gap-7 md:grid-cols-12 md:gap-7 lg:gap-12"
                    >
                        <!-- Kolom Kiri: Foto Potret Direktur + Floating Badge -->
                        <div class="md:col-span-5">
                            <div
                                class="relative mx-auto w-full max-w-[260px] pb-4 sm:max-w-[290px] md:max-w-none"
                            >
                                <div
                                    class="aspect-[4/5] overflow-hidden rounded-[20px] border border-white/90 bg-brand-ice shadow-lg lg:rounded-[22px]"
                                >
                                    <img
                                        :src="
                                            mediaUrl(executiveDirector?.photo) ||
                                            '/images/director-portrait.webp'
                                        "
                                        :alt="
                                            executiveDirector?.name ||
                                            `Direktur ${companyName} Innovation Research`
                                        "
                                        loading="lazy"
                                        class="h-full w-full object-cover object-top"
                                    />
                                </div>

                                <div
                                    class="absolute bottom-0 right-2 rounded-xl border border-white/90 bg-white/90 px-3.5 py-2.5 shadow-lg backdrop-blur-md sm:right-3 md:rounded-2xl md:px-3.5 md:py-2.5 lg:right-5 lg:px-4 lg:py-3"
                                >
                                    <p
                                        class="text-[9px] font-bold uppercase tracking-[0.14em] text-brand-blue lg:text-[10px]"
                                    >
                                        {{
                                            executiveDirector?.position ||
                                            "Direktur Utama"
                                        }}
                                    </p>
                                    <p
                                        class="mt-0.5 font-display text-xs font-bold text-brand-navy lg:text-sm"
                                    >
                                        {{
                                            executiveDirector?.name ||
                                            `${companyName} Innovation Research`
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Quote Direktur, CTA & Metrik -->
                        <div class="md:col-span-7">
                            <div class="text-center md:text-left">
                                <h2
                                    class="text-[28px] font-extrabold leading-[1.1] tracking-[-0.03em] text-brand-navy sm:text-3xl md:text-[32px] lg:text-[46px] lg:leading-[1.08]"
                                >
                                    Riset Terapan.
                                    <span
                                        class="block font-editorial-italic text-[1.06em] font-normal tracking-normal text-brand-blue"
                                    >
                                        Dampak Nyata.
                                    </span>
                                </h2>
                            </div>

                            <blockquote
                                class="mt-4 border-l-2 border-brand-blue/40 pl-3.5 text-sm leading-relaxed text-ink-muted md:text-[13.5px] lg:mt-5 lg:pl-4 lg:text-base"
                            >
                                &ldquo;Inovasi terbaik lahir ketika kajian
                                ilmiah bertemu langsung dengan kebutuhan nyata
                                di lapangan. Di {{ companyName }}, setiap riset,
                                sistem digital, dan perangkat IoT kami rancang
                                untuk menghadirkan solusi yang terukur dan
                                berkelanjutan.&rdquo;
                            </blockquote>

                            <div
                                class="mt-6 flex flex-wrap items-center justify-center gap-3 md:justify-start md:gap-3.5 lg:mt-7 lg:gap-4"
                            >
                                <Link
                                    href="/tim-ahli"
                                    class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white transition active:translate-y-px md:text-[13px] lg:px-6 lg:py-3 lg:text-sm"
                                >
                                    <span>Kenali Tim Kami</span>
                                    <span>→</span>
                                </Link>
                                <Link
                                    href="/kontak"
                                    class="text-xs font-semibold text-brand-blue transition hover:text-brand-navy md:text-[13px] lg:text-sm"
                                >
                                    Kolaborasi Riset →
                                </Link>
                            </div>

                            <div
                                class="mt-6 grid grid-cols-3 gap-3 border-t border-brand-blue/15 pt-5 text-center md:gap-4 md:text-left lg:mt-9 lg:gap-8 lg:pt-6"
                            >
                                <div>
                                    <p
                                        class="font-display text-xl font-extrabold tracking-tight text-brand-navy md:text-2xl lg:text-3xl"
                                    >
                                        15+
                                    </p>
                                    <p
                                        class="mt-1 text-[11px] font-medium text-ink-muted lg:text-xs"
                                    >
                                        Publikasi Riset
                                    </p>
                                </div>
                                <div>
                                    <p
                                        class="font-display text-xl font-extrabold tracking-tight text-brand-navy md:text-2xl lg:text-3xl"
                                    >
                                        10+
                                    </p>
                                    <p
                                        class="mt-1 text-[11px] font-medium text-ink-muted lg:text-xs"
                                    >
                                        Inovasi IoT &amp; IT
                                    </p>
                                </div>
                                <div>
                                    <p
                                        class="font-display text-xl font-extrabold tracking-tight text-brand-navy md:text-2xl lg:text-3xl"
                                    >
                                        30+
                                    </p>
                                    <p
                                        class="mt-1 text-[11px] font-medium text-ink-muted lg:text-xs"
                                    >
                                        Mitra Strategis
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 6: BERITA (EDITORIAL FEATURED + LIST)         -->
        <!-- ===================================================== -->
        <section data-fade-section="right" class="relative z-20 overflow-x-hidden bg-surface py-8 sm:py-10 lg:py-12">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <!-- Header Editorial -->
                <div
                    class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="max-w-2xl">
                        <h2
                            class="text-3xl font-extrabold tracking-[-0.025em] text-brand-navy sm:text-[40px] sm:leading-[1.1]"
                        >
                            Berita
                            <span
                                class="font-editorial-italic text-[1.06em] font-normal tracking-normal text-brand-blue"
                            >
                                Terkini
                            </span>
                        </h2>
                        <p
                            class="mt-2.5 text-[15px] leading-relaxed text-ink-muted"
                        >
                            Ikuti kisah kolaborasi, temuan lapangan, dan
                            langkah nyata tim BATANI bersama mitra dan
                            masyarakat.
                        </p>
                    </div>

                    <Link
                        href="/berita"
                        class="btn-pill-navy inline-flex shrink-0 items-center gap-2 self-start whitespace-nowrap rounded-full px-5 py-2.5 text-xs font-semibold text-white transition active:translate-y-px sm:self-end"
                    >
                        <span>Jelajahi Semua Berita</span>
                        <span>→</span>
                    </Link>
                </div>

                <!-- Layout Majalah: 1 Berita Utama (Kiri) + Daftar Berita Ringkas (Kanan) -->
                <div
                    v-if="latestNews.length"
                    class="grid grid-cols-1 gap-6 md:grid-cols-12 lg:gap-8"
                >
                    <!-- Berita Utama -->
                    <Link
                        :href="`/berita/${latestNews[0].slug}`"
                        class="group flex flex-col overflow-hidden rounded-[24px] border border-slate-200/80 bg-white p-3.5 shadow-ambient transition duration-300 hover:-translate-y-1 md:col-span-6 lg:col-span-7 lg:p-4"
                    >
                        <div
                            class="relative aspect-[16/10] w-full overflow-hidden rounded-[18px] bg-brand-mist"
                        >
                            <img
                                v-if="mediaUrl(latestNews[0].featured_image)"
                                :src="mediaUrl(latestNews[0].featured_image)"
                                :alt="latestNews[0].title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center bg-brand-navy p-6 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"
                            >
                                Berita Utama
                            </div>

                            <span
                                class="absolute left-3.5 top-3.5 rounded-full bg-brand-navy/85 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-sm"
                            >
                                Berita Utama
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col px-2 pb-2 pt-5">
                            <p class="text-xs font-semibold text-brand-blue">
                                {{ formatDate(latestNews[0].published_at) }}
                            </p>
                            <h3
                                class="mt-2 line-clamp-2 text-xl font-bold leading-snug text-brand-navy transition group-hover:text-brand-blue lg:text-2xl"
                            >
                                {{ latestNews[0].title }}
                            </h3>
                            <p
                                v-if="latestNews[0].excerpt"
                                class="mt-2.5 line-clamp-3 flex-1 text-sm leading-relaxed text-ink-muted"
                            >
                                {{ latestNews[0].excerpt }}
                            </p>
                            <span
                                class="mt-5 inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy group-hover:text-brand-blue"
                            >
                                <span>Baca Selengkapnya</span>
                                <span>→</span>
                            </span>
                        </div>
                    </Link>

                    <!-- Daftar Berita Lainnya -->
                    <div
                        class="flex flex-col gap-3.5 md:col-span-6 lg:col-span-5"
                    >
                        <Link
                            v-for="item in latestNews.slice(1, 5)"
                            :key="item.id"
                            :href="`/berita/${item.slug}`"
                            class="group flex items-center gap-4 rounded-[20px] border border-slate-200/80 bg-white p-3 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:border-brand-blue/30 hover:shadow-ambient"
                        >
                            <div
                                class="h-20 w-24 shrink-0 overflow-hidden rounded-[14px] bg-brand-mist sm:h-24 sm:w-28"
                            >
                                <img
                                    v-if="mediaUrl(item.featured_image)"
                                    :src="mediaUrl(item.featured_image)"
                                    :alt="item.title"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.05]"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center bg-brand-navy px-2 text-center text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-300"
                                >
                                    Berita
                                </div>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p
                                    class="text-[11px] font-semibold text-brand-blue"
                                >
                                    {{ formatDate(item.published_at) }}
                                </p>
                                <h3
                                    class="mt-1 line-clamp-2 text-sm font-bold leading-snug text-brand-navy transition group-hover:text-brand-blue sm:text-[15px]"
                                >
                                    {{ item.title }}
                                </h3>
                                <p
                                    v-if="item.excerpt"
                                    class="mt-1 line-clamp-1 text-xs text-ink-muted"
                                >
                                    {{ item.excerpt }}
                                </p>
                            </div>
                        </Link>

                        <div
                            v-if="latestNews.length === 1"
                            class="flex flex-1 items-center justify-center rounded-[20px] border border-dashed border-slate-200 bg-white/70 p-6 text-center text-xs text-ink-muted"
                        >
                            Berita lainnya akan tampil di sini setelah diterbitkan.
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="rounded-[24px] border border-slate-200 bg-white px-6 py-12 text-center text-sm text-ink-muted"
                >
                    Belum ada berita yang ditayangkan.
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 7: CTA SELINGAN (KEMITRAAN & SOLUSI RISET)    -->
        <!-- ===================================================== -->
        <section data-fade-section="down" class="relative z-20 overflow-x-hidden bg-white py-6 sm:py-8">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div
                    class="relative overflow-hidden rounded-[26px] bg-gradient-to-br from-brand-navy via-[#0a2558] to-brand-blue p-7 text-white shadow-xl shadow-brand-navy/15 sm:p-10 lg:px-12 lg:py-11"
                >
                    <div
                        class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-sky-400/15 blur-3xl"
                    />
                    <div
                        class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-brand-blue/30 blur-3xl"
                    />

                    <div
                        class="relative grid grid-cols-1 items-center gap-6 lg:grid-cols-12 lg:gap-10"
                    >
                        <div class="lg:col-span-7">
                            <h2
                                class="text-2xl font-extrabold leading-snug tracking-[-0.02em] text-white sm:text-3xl lg:text-[34px]"
                            >
                                Punya Tantangan Riset atau Kebutuhan
                                <span
                                    class="font-editorial-italic font-normal text-sky-200"
                                >
                                    Teknologi Lapangan?
                                </span>
                            </h2>
                            <p
                                class="mt-2.5 max-w-xl text-sm leading-relaxed text-slate-200/90 sm:text-[15px]"
                            >
                                Diskusikan ide riset terapan, pengembangan IoT,
                                atau sistem digital bersama tim ahli {{ companyName }}.
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-3 lg:col-span-5 lg:justify-end"
                        >
                            <Link
                                href="/kontak"
                                class="inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-brand-navy shadow-lg transition hover:bg-brand-ice active:translate-y-px"
                            >
                                <span>Konsultasi &amp; Kolaborasi</span>
                                <span>→</span>
                            </Link>
                            <Link
                                href="/visi-misi"
                                class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white backdrop-blur-sm transition hover:bg-white/20"
                            >
                                <span>Tentang Kami</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 8: PROJECT IT (SPOTLIGHT + GRID)              -->
        <!-- ===================================================== -->
        <section data-fade-section="left" class="relative z-20 overflow-x-hidden bg-surface py-8 sm:py-10 lg:py-12">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <!-- Header -->
                <div
                    class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="max-w-2xl">
                        <h2
                            class="text-3xl font-extrabold tracking-[-0.025em] text-brand-navy sm:text-[40px] sm:leading-[1.1]"
                        >
                            Portofolio
                            <span
                                class="font-editorial-italic text-[1.06em] font-normal tracking-normal text-brand-blue"
                            >
                                Project IT
                            </span>
                        </h2>
                        <p
                            class="mt-2.5 text-[15px] leading-relaxed text-ink-muted"
                        >
                            Arsitektur perangkat lunak, dashboard analitik, dan
                            sistem informasi yang dirancang untuk efisiensi
                            mitra.
                        </p>
                    </div>

                    <Link
                        href="/project-it"
                        class="inline-flex shrink-0 items-center gap-1.5 self-start whitespace-nowrap rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-navy shadow-2xs transition hover:border-brand-blue hover:text-brand-blue sm:self-end"
                    >
                        <span>Lihat Semua</span>
                        <span>→</span>
                    </Link>
                </div>

                <div v-if="latestProjects.length" class="space-y-5">
                    <!-- Sorotan Utama Project IT (Split 2 Kolom) -->
                    <Link
                        :href="`/project-it/${latestProjects[0].slug}`"
                        class="group grid grid-cols-1 items-center gap-6 overflow-hidden rounded-[26px] border border-brand-blue/15 bg-gradient-to-br from-white via-brand-mist/50 to-brand-ice/60 p-4 shadow-ambient transition duration-300 hover:-translate-y-0.5 md:grid-cols-12 md:gap-8 md:p-5 lg:p-6"
                    >
                        <div
                            class="relative aspect-[16/10] overflow-hidden rounded-[18px] bg-brand-navy md:col-span-6"
                        >
                            <img
                                v-if="mediaUrl(latestProjects[0].thumbnail)"
                                :src="mediaUrl(latestProjects[0].thumbnail)"
                                :alt="latestProjects[0].title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center p-6 text-xs font-semibold uppercase tracking-[0.18em] text-slate-300"
                            >
                                Project IT
                            </div>

                            <span
                                class="absolute left-3.5 top-3.5 rounded-full bg-brand-navy/85 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-sm"
                            >
                                {{
                                    latestProjects[0].client ||
                                    "Platform Unggulan"
                                }}
                            </span>
                        </div>

                        <div class="md:col-span-6 lg:pr-4">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                            >
                                Sorotan Sistem Digital
                            </p>
                            <h3
                                class="mt-2 text-2xl font-bold leading-snug text-brand-navy transition group-hover:text-brand-blue lg:text-[26px]"
                            >
                                {{ latestProjects[0].title }}
                            </h3>
                            <p
                                v-if="latestProjects[0].excerpt"
                                class="mt-3 line-clamp-3 text-sm leading-relaxed text-ink-muted sm:text-[15px]"
                            >
                                {{ latestProjects[0].excerpt }}
                            </p>

                            <div
                                v-if="
                                    Array.isArray(
                                        latestProjects[0].technologies,
                                    ) && latestProjects[0].technologies.length
                                "
                                class="mt-4 flex flex-wrap gap-1.5"
                            >
                                <span
                                    v-for="tech in latestProjects[0].technologies.slice(
                                        0,
                                        4,
                                    )"
                                    :key="tech"
                                    class="rounded-full bg-white px-3 py-1 text-[11px] font-semibold text-brand-navy ring-1 ring-slate-200/90"
                                >
                                    {{ tech }}
                                </span>
                            </div>

                            <span
                                class="btn-pill-navy mt-6 inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white transition"
                            >
                                <span>Lihat Detail Sistem</span>
                                <span>→</span>
                            </span>
                        </div>
                    </Link>

                    <!-- Grid 3 Kartu Project IT Lainnya -->
                    <div
                        v-if="latestProjects.length > 1"
                        class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <Link
                            v-for="project in latestProjects.slice(1, 4)"
                            :key="project.id"
                            :href="`/project-it/${project.slug}`"
                            class="group flex flex-col overflow-hidden rounded-[22px] border border-slate-200/80 bg-white p-3 shadow-2xs transition duration-300 hover:-translate-y-1 hover:shadow-ambient"
                        >
                            <div
                                class="relative aspect-[16/10] w-full overflow-hidden rounded-[15px] bg-brand-mist"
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

                            <div class="flex flex-1 flex-col px-2.5 pb-2.5 pt-4">
                                <p
                                    class="text-[11px] font-semibold text-brand-blue"
                                >
                                    {{ project.client || "Portofolio IT" }}
                                </p>
                                <h3
                                    class="mt-1.5 line-clamp-2 text-base font-bold leading-snug text-brand-navy group-hover:text-brand-blue"
                                >
                                    {{ project.title }}
                                </h3>
                                <p
                                    v-if="project.excerpt"
                                    class="mt-2 line-clamp-2 flex-1 text-xs leading-relaxed text-ink-muted sm:text-sm"
                                >
                                    {{ project.excerpt }}
                                </p>
                                <div
                                    v-if="
                                        Array.isArray(project.technologies) &&
                                        project.technologies.length
                                    "
                                    class="mt-3.5 flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="tech in project.technologies.slice(
                                            0,
                                            3,
                                        )"
                                        :key="tech"
                                        class="rounded-full bg-brand-ice px-2.5 py-0.5 text-[11px] font-medium text-brand-blue"
                                    >
                                        {{ tech }}
                                    </span>
                                </div>
                            </div>
                        </Link>
                    </div>
                </div>

                <div
                    v-else
                    class="rounded-[24px] border border-slate-200 bg-white px-6 py-12 text-center text-sm text-ink-muted"
                >
                    Belum ada portofolio project IT yang ditayangkan.
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 9: PROJECT TEKNOLOGI (WINDOW-FRAME GRID)      -->
        <!-- ===================================================== -->
        <section data-fade-section="right" class="relative z-20 overflow-x-hidden bg-white py-8 sm:py-10 lg:py-12">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <!-- Header -->
                <div
                    class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="max-w-2xl">
                        <h2
                            class="text-3xl font-extrabold tracking-[-0.025em] text-brand-navy sm:text-[40px] sm:leading-[1.1]"
                        >
                            Project
                            <span
                                class="font-editorial-italic text-[1.06em] font-normal tracking-normal text-brand-blue"
                            >
                                Teknologi
                            </span>
                        </h2>
                        <p
                            class="mt-2.5 text-[15px] leading-relaxed text-ink-muted"
                        >
                            Dari prototipe sensor hingga sistem telemetri
                            lapangan — inovasi perangkat keras yang teruji di
                            dunia nyata.
                        </p>
                    </div>

                    <Link
                        href="/project-teknologi"
                        class="inline-flex shrink-0 items-center gap-1.5 self-start whitespace-nowrap rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-navy shadow-2xs transition hover:border-brand-blue hover:text-brand-blue sm:self-end"
                    >
                        <span>Lihat Semua</span>
                        <span>→</span>
                    </Link>
                </div>

                <!-- Satu Baris Marquee Berjalan Otomatis ke Kiri -->
                <div
                    v-if="latestTechnologyProjects.length"
                    class="overflow-hidden py-2 [mask-image:linear-gradient(to_right,transparent,black_3%,black_97%,transparent)]"
                >
                    <div class="marquee-track-left flex w-max">
                        <div
                            v-for="copyIndex in 2"
                            :key="`tech-marquee-${copyIndex}`"
                            :aria-hidden="copyIndex === 2 ? 'true' : undefined"
                            class="flex shrink-0 gap-6 pr-6"
                        >
                            <Link
                                v-for="(
                                    project, index
                                ) in latestTechnologyProjects"
                                :key="`${copyIndex}-${project.id}`"
                                :href="`/project-teknologi/${project.slug}`"
                                :tabindex="copyIndex === 2 ? -1 : undefined"
                                class="group flex w-[78vw] max-w-[330px] shrink-0 flex-col overflow-hidden rounded-[22px] border border-slate-200/80 bg-white shadow-ambient transition duration-300 hover:-translate-y-1 hover:border-brand-blue/35 sm:w-[330px] lg:w-[350px]"
                            >
                                <div
                                    class="flex items-center justify-between border-b border-slate-100 bg-brand-mist/70 px-4 py-2.5"
                                >
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="h-2 w-2 rounded-full bg-brand-blue/40"
                                        />
                                        <span
                                            class="h-2 w-2 rounded-full bg-brand-blue/25"
                                        />
                                        <span
                                            class="h-2 w-2 rounded-full bg-brand-blue/15"
                                        />
                                    </div>
                                    <span
                                        class="max-w-[160px] truncate text-[11px] font-medium text-slate-500"
                                    >
                                        {{
                                            formatStatus(
                                                project.development_status,
                                            ) ||
                                            project.location ||
                                            "Teknologi Terapan"
                                        }}
                                    </span>
                                    <span
                                        class="font-display text-[11px] font-bold text-brand-blue"
                                    >
                                        {{ String(index + 1).padStart(2, "0") }}
                                    </span>
                                </div>

                                <div
                                    class="aspect-[16/10] w-full overflow-hidden bg-brand-mist"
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

                                <div class="flex flex-1 flex-col p-5">
                                    <p
                                        v-if="project.location"
                                        class="text-[11px] font-semibold text-brand-blue"
                                    >
                                        {{ project.location }}
                                    </p>
                                    <h3
                                        class="mt-1 line-clamp-2 text-lg font-bold leading-snug text-brand-navy transition group-hover:text-brand-blue"
                                    >
                                        {{ project.title }}
                                    </h3>
                                    <p
                                        v-if="project.excerpt"
                                        class="mt-2 line-clamp-2 flex-1 text-sm leading-relaxed text-ink-muted"
                                    >
                                        {{ project.excerpt }}
                                    </p>

                                    <div
                                        v-if="
                                            Array.isArray(
                                                project.technologies,
                                            ) && project.technologies.length
                                        "
                                        class="mt-4 flex flex-wrap gap-1.5"
                                    >
                                        <span
                                            v-for="tech in project.technologies.slice(
                                                0,
                                                3,
                                            )"
                                            :key="tech"
                                            class="rounded-full bg-brand-ice px-2.5 py-0.5 text-[11px] font-medium text-brand-blue"
                                        >
                                            {{ tech }}
                                        </span>
                                    </div>

                                    <span
                                        class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-brand-navy group-hover:text-brand-blue"
                                    >
                                        <span>Pelajari Detail Perangkat</span>
                                        <span>→</span>
                                    </span>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>

                <div
                    v-else
                    class="rounded-[24px] border border-slate-200 bg-surface px-6 py-12 text-center text-sm text-ink-muted"
                >
                    Belum ada project teknologi yang ditayangkan.
                </div>
            </div>
        </section>

        <!-- ===================================================== -->
        <!-- SECTION 10: CTA KECIL (PENUTUP SEBELUM FOOTER)        -->
        <!-- ===================================================== -->
        <section data-fade-section="up" class="relative z-20 overflow-x-hidden bg-white pb-12 pt-2 sm:pb-14">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div
                    class="flex flex-col items-start justify-between gap-5 rounded-[22px] border border-brand-blue/15 bg-gradient-to-r from-brand-mist via-brand-ice/70 to-white px-6 py-6 shadow-2xs sm:flex-row sm:items-center sm:px-8"
                >
                    <div class="max-w-2xl">
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.15em] text-brand-blue"
                        >
                            Siap Berkolaborasi?
                        </p>
                        <h3
                            class="mt-1 font-display text-lg font-bold text-brand-navy sm:text-xl"
                        >
                            Wujudkan solusi riset dan teknologi tepat guna
                            bersama {{ companyName }}.
                        </h3>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-3">
                        <Link
                            href="/kontak"
                            class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white transition active:translate-y-px sm:text-sm"
                        >
                            <span>Hubungi Kami</span>
                            <span>→</span>
                        </Link>
                        <Link
                            href="/tim-ahli"
                            class="inline-flex items-center rounded-full border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-brand-navy transition hover:border-brand-blue hover:text-brand-blue sm:text-sm"
                        >
                            Kenali Tim Ahli
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
.fade-section {
    transition:
        opacity 1100ms cubic-bezier(0.16, 1, 0.3, 1),
        transform 1100ms cubic-bezier(0.16, 1, 0.3, 1);
    will-change: opacity, transform;
    backface-visibility: hidden;
}

.fade-section-hidden {
    opacity: 0;
}

.fade-section-hidden[data-fade-section="up"] {
    transform: translate3d(0, 36px, 0);
}

.fade-section-hidden[data-fade-section="down"] {
    transform: translate3d(0, -32px, 0);
}

.fade-section-hidden[data-fade-section="left"] {
    transform: translate3d(-44px, 0, 0);
}

.fade-section-hidden[data-fade-section="right"] {
    transform: translate3d(44px, 0, 0);
}

.fade-section-visible {
    opacity: 1;
    transform: translate3d(0, 0, 0);
}

:deep(.stagger-item) {
    transition:
        opacity 900ms cubic-bezier(0.16, 1, 0.3, 1),
        transform 900ms cubic-bezier(0.16, 1, 0.3, 1);
    transition-delay: var(--stagger-delay, 0ms);
    will-change: opacity, transform;
    backface-visibility: hidden;
}

.fade-section-hidden :deep(.stagger-item) {
    opacity: 0;
    transform: translate3d(0, 20px, 0);
}

.fade-section-visible :deep(.stagger-item) {
    opacity: 1;
    transform: translate3d(0, 0, 0);
}

.fade-section-visible :deep(article:hover) {
    transform: translate3d(0, -4px, 0);
}
</style>
