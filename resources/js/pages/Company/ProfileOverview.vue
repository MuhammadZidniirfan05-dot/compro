<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import { Head } from "@inertiajs/vue3";

import PublicLayout from "../../layouts/PublicLayout.vue";
import { useSiteSettings } from "../../composables/useSiteSettings";
import { mediaUrl, safeHttpUrl } from "../../utils/media";

const props = defineProps({
    title: { type: String, default: "Profil Perusahaan" },
    initialSection: { type: String, default: "visi-misi" },
    visionMissionPage: { type: Object, default: null },
    companyGoalsPage: { type: Object, default: null },
    companyValues: { type: Array, default: () => [] },
    directors: { type: Array, default: () => [] },
    experts: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    achievements: { type: Array, default: () => [] },
});

const { companyName, companyLogo } = useSiteSettings();

const chapters = [
    {
        id: "visi-misi",
        code: "01",
        label: "Visi & Misi",
        caption: "Landasan strategis dan komitmen riset berkelanjutan.",
        rotate: 0,
        scale: 1,
    },
    {
        id: "tujuan-perusahaan",
        code: "02",
        label: "Tujuan Perusahaan",
        caption: "Hilirisasi hasil kajian dan akselerasi teknologi tepat guna.",
        rotate: 0,
        scale: 1,
    },
    {
        id: "nilai-perusahaan",
        code: "03",
        label: "Nilai Perusahaan",
        caption: "Integritas ilmiah, kolaborasi terbuka, dan dampak nyata.",
        rotate: 0,
        scale: 1,
    },
    {
        id: "direktur-eksekutif",
        code: "04",
        label: "Direktur Eksekutif",
        caption: "Arah kebijakan, tata kelola, dan kepemimpinan eksekutif.",
        rotate: 0,
        scale: 1,
    },
    {
        id: "tim-ahli",
        code: "05",
        label: "Tim Ahli",
        caption: "Sinergi peneliti, engineer IoT, dan pengembang sistem digital.",
        rotate: 0,
        scale: 1,
    },
    {
        id: "struktur-organisasi",
        code: "06",
        label: "Struktur Organisasi",
        caption: "Susunan unit kerja dan pembagian peran lintas divisi.",
        rotate: 0,
        scale: 1,
    },
    {
        id: "pencapaian",
        code: "07",
        label: "Pencapaian",
        caption: "Rekam jejak penghargaan, sertifikasi, dan kontribusi nyata.",
        rotate: 0,
        scale: 1,
    },
];

const stageContainerRef = ref(null);
const dockRefs = ref([]);
const activeChapterId = ref(props.initialSection || "visi-misi");
const selectedValueIndex = ref(0);
const reducedMotion = ref(false);
const logoFlight = ref({
    active: false,
    direction: "down",
});
const logoState = ref({
    ready: false,
    x: 0,
    y: 0,
    rotate: -6,
    scale: 1,
});

let rafId = null;
let resizeObserver = null;
let lastDockedIndex = -1;
let glideTimer = null;

function triggerLogoGlideEffect(direction) {
    if (reducedMotion.value) return;
    if (glideTimer) {
        clearTimeout(glideTimer);
        glideTimer = null;
    }
    logoFlight.value = {
        active: true,
        direction,
    };
    glideTimer = setTimeout(() => {
        logoFlight.value = {
            active: false,
            direction,
        };
        glideTimer = null;
    }, 320);
}

function setDockRef(index) {
    return (el) => {
        if (el) {
            dockRefs.value[index] = el;
        }
    };
}

const activeIndex = computed(() => {
    const idx = chapters.findIndex((c) => c.id === activeChapterId.value);
    return idx >= 0 ? idx : 0;
});
const activeChapter = computed(() => chapters[activeIndex.value]);
const prevChapter = computed(() =>
    activeIndex.value > 0 ? chapters[activeIndex.value - 1] : null,
);
const nextChapter = computed(() =>
    activeIndex.value < chapters.length - 1
        ? chapters[activeIndex.value + 1]
        : null,
);

const activeCompanyValue = computed(() => {
    if (!props.companyValues?.length) return null;
    return (
        props.companyValues[selectedValueIndex.value] ??
        props.companyValues[0]
    );
});

const rootUnits = computed(() => {
    const ids = new Set(props.units.map((u) => u.id));
    return props.units.filter((u) => !u.parent_id || !ids.has(u.parent_id));
});

function childrenOf(parentId) {
    return props.units.filter((u) => u.parent_id === parentId);
}

function formatDate(value) {
    if (!value) return "";
    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) return String(value);
    return new Intl.DateTimeFormat("id-ID", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(parsed);
}

const fallbackMissions = [
    {
        code: "01",
        icon: "experts",
        title: "Tenaga Ahli Kompeten",
        description:
            "Menyediakan tenaga ahli yang kompeten dan profesional untuk mendukung layanan jasa konsultan riset dan layanan jasa teknologi informasi yang inovatif.",
    },
    {
        code: "02",
        icon: "infra",
        title: "Infrastruktur Riset Handal",
        description:
            "Menyediakan infrastruktur riset untuk mendukung pelaksanaan riset yang handal.",
    },
    {
        code: "03",
        icon: "data",
        title: "Data Valid & Akurat",
        description:
            "Menyediakan data dan informasi yang valid dan akurat untuk mendukung bukti-bukti dalam pengambilan keputusan.",
    },
];

const fallbackGoals = [
    {
        code: "1",
        tag: "Hilirisasi",
        badgeClass: "bg-brand-blue shadow-brand-blue/30",
        title: "Hilirisasi Hasil Riset",
        description:
            "Memastikan setiap kajian ilmiah dapat diimplementasikan langsung oleh mitra dan masyarakat.",
    },
    {
        code: "2",
        tag: "Digitalisasi",
        badgeClass: "bg-[#1E3A6E] shadow-brand-navy/25",
        title: "Akselerasi Sistem Digital",
        description:
            "Menghadirkan sistem informasi dan platform analitik data yang akurat serta efisien.",
    },
    {
        code: "3",
        tag: "Teknologi",
        badgeClass: "bg-brand-cobalt shadow-brand-cobalt/30",
        title: "Inovasi IoT & Lapangan",
        description:
            "Mengembangkan perangkat sensor, IoT, dan telemetri lapangan yang andal dan adaptif.",
    },
    {
        code: "4",
        tag: "Kemitraan",
        badgeClass: "bg-brand-navy shadow-brand-navy/30",
        title: "Kemitraan Berkelanjutan",
        description:
            "Membangun kolaborasi jangka panjang bersama akademisi, pemerintah, dan industri.",
    },
];

function updateFloatingLogoPosition() {
    rafId = null;
    if (
        typeof window === "undefined" ||
        typeof document === "undefined" ||
        !stageContainerRef.value
    ) {
        return;
    }

    const docks = dockRefs.value;
    if (!docks.length) return;

    const stageRect = stageContainerRef.value.getBoundingClientRect();
    const vh = window.innerHeight;
    const triggerY = vh * 0.45;
    const visibleTop = 64;
    const visibleBottom = vh - 16;

    let targetIndex = 0;
    let foundVisibleDock = false;
    let minVisibleDiff = Infinity;

    // Prioritaskan dock yang sedang terlihat di layar agar logo tidak
    // tiba-tiba menghilang ke section lain saat dock-nya masih tampak.
    for (let i = 0; i < chapters.length; i += 1) {
        const dockEl = docks[i];
        if (!dockEl) continue;
        const dRect = dockEl.getBoundingClientRect();
        const isVisible =
            dRect.bottom > visibleTop && dRect.top < visibleBottom;
        if (!isVisible) continue;

        const dCenter = dRect.top + dRect.height / 2;
        const diff = Math.abs(dCenter - triggerY);
        if (diff < minVisibleDiff) {
            minVisibleDiff = diff;
            targetIndex = i;
            foundVisibleDock = true;
        }
    }

    if (!foundVisibleDock) {
        let foundSection = false;
        for (let i = 0; i < chapters.length; i += 1) {
            const sectionEl = document.getElementById(chapters[i].id);
            if (!sectionEl) continue;
            const sRect = sectionEl.getBoundingClientRect();
            if (sRect.top <= triggerY && sRect.bottom >= triggerY) {
                targetIndex = i;
                foundSection = true;
                break;
            }
        }

        if (!foundSection) {
            let minDiff = Infinity;
            for (let i = 0; i < chapters.length; i += 1) {
                const dockEl = docks[i];
                if (!dockEl) continue;
                const dRect = dockEl.getBoundingClientRect();
                const diff = Math.abs(dRect.top + dRect.height / 2 - triggerY);
                if (diff < minDiff) {
                    minDiff = diff;
                    targetIndex = i;
                }
            }
        }
    }

    const targetDock = docks[targetIndex];
    if (!targetDock) return;

    const rect = targetDock.getBoundingClientRect();
    activeChapterId.value = chapters[targetIndex].id;

    if (lastDockedIndex !== -1 && targetIndex !== lastDockedIndex) {
        triggerLogoGlideEffect(targetIndex > lastDockedIndex ? "down" : "up");
    }
    lastDockedIndex = targetIndex;

    logoState.value = {
        ready: true,
        x: rect.left - stageRect.left + rect.width / 2,
        y: rect.top - stageRect.top + rect.height / 2,
        rotate: 0,
        scale: 1,
    };
}

function scheduleLogoUpdate() {
    if (rafId !== null || typeof window === "undefined") return;
    rafId = window.requestAnimationFrame(updateFloatingLogoPosition);
}

function scrollToChapter(id, behavior = "smooth") {
    if (typeof document === "undefined") return;
    activeChapterId.value = id;
    const el = document.getElementById(id);
    if (el) {
        el.scrollIntoView({ behavior, block: "start" });
    }
}

watch(
    () => props.initialSection,
    async (newId) => {
        if (!newId) return;
        await nextTick();
        scrollToChapter(newId, "smooth");
    },
);

onMounted(async () => {
    if (typeof window === "undefined") return;
    reducedMotion.value = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    await nextTick();
    updateFloatingLogoPosition();

    if (typeof ResizeObserver !== "undefined" && stageContainerRef.value) {
        resizeObserver = new ResizeObserver(scheduleLogoUpdate);
        resizeObserver.observe(stageContainerRef.value);
    }

    window.addEventListener("scroll", scheduleLogoUpdate, { passive: true });
    window.addEventListener("resize", scheduleLogoUpdate, { passive: true });

    if (props.initialSection && props.initialSection !== "visi-misi") {
        setTimeout(() => scrollToChapter(props.initialSection, "smooth"), 90);
    }
});

onUnmounted(() => {
    resizeObserver?.disconnect();
    if (glideTimer) {
        clearTimeout(glideTimer);
        glideTimer = null;
    }
    if (typeof window !== "undefined") {
        window.removeEventListener("scroll", scheduleLogoUpdate);
        window.removeEventListener("resize", scheduleLogoUpdate);
        if (rafId !== null) window.cancelAnimationFrame(rafId);
    }
});
</script>

<template>
    <Head
        :title="`${activeChapter.label} — ${companyName} Innovation Research`"
    >
        <meta name="description" :content="activeChapter.caption" />
    </Head>

    <PublicLayout>
        <!-- PANGGUNG SCROLL: LOGO BATANI POLOS TANPA SHAPE, MENGALIR KE SLOT POTRAIT TIAP SECTION -->
        <div ref="stageContainerRef" class="relative overflow-x-clip bg-white">
            <!-- SATU LOGO BATANI MENGAMBANG (BERPINDAH SMOOTH ANTAR DOCK SAAT GANTI SECTION) -->
            <div
                v-show="logoState.ready"
                aria-hidden="true"
                class="pointer-events-none absolute left-0 top-0 z-10 will-change-transform"
                :class="
                    reducedMotion
                        ? ''
                        : 'transition-transform duration-700 ease-[cubic-bezier(0.22,1,0.36,1)]'
                "
                :style="{
                    transform: `translate3d(calc(${logoState.x}px - 50%), calc(${logoState.y}px - 50%), 0) rotate(${logoState.rotate}deg) scale(${logoState.scale})`,
                }"
            >
                <!-- Halo lembut saat logo berpindah antar section -->
                <div
                    class="pointer-events-none absolute inset-1 -z-10 rounded-full bg-brand-blue/15 blur-xl transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]"
                    :class="
                        logoFlight.active && !reducedMotion
                            ? 'scale-110 opacity-100'
                            : 'scale-95 opacity-0'
                    "
                />
                <img
                    :src="companyLogo"
                    :alt="`Logo ${companyName}`"
                    class="h-14 w-28 object-contain sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                    :class="[
                        reducedMotion
                            ? ''
                            : 'transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]',
                        logoFlight.active && !reducedMotion
                            ? logoFlight.direction === 'down'
                                ? '-translate-y-1 scale-[1.05] -rotate-[1.5deg] drop-shadow-[0_20px_32px_rgba(15,82,186,0.22)]'
                                : '-translate-y-1 scale-[1.05] rotate-[1.5deg] drop-shadow-[0_20px_32px_rgba(15,82,186,0.22)]'
                            : 'translate-y-0 scale-100 rotate-0 drop-shadow-[0_14px_26px_rgba(24,43,84,0.16)]',
                    ]"
                />
            </div>

            <!-- ===================================================== -->
            <!-- 01. VISI & MISI (DOCK LOGO DI KIRI HEADER)            -->
            <!-- ===================================================== -->
            <section
                id="visi-misi"
                class="scroll-mt-24 border-b border-slate-100 pb-9 pt-4 sm:pb-12 sm:pt-6 lg:pb-16 lg:pt-8"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-row items-center gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <!-- Dock 01: Kiri -->
                        <div
                            :ref="setDockRef(0)"
                            class="relative h-14 w-28 shrink-0 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'visi-misi'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                01 · Arah &amp; Komitmen
                            </p>
                            <h1
                                class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                            >
                                Visi &amp;
                                <span
                                    class="font-editorial-italic font-normal text-brand-blue"
                                    >Misi</span
                                >
                            </h1>
                            <p class="mt-1.5 max-w-2xl text-xs text-ink-muted sm:text-sm">
                                Landasan strategis PT. {{ companyName }}
                                Innovation Research dalam layanan konsultan
                                riset sosial dan teknologi informasi.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="visionMissionPage?.content"
                        class="mt-6 rounded-[22px] border border-slate-200/80 bg-surface p-5 sm:mt-8 sm:rounded-[24px] sm:p-6 lg:p-8"
                    >
                        <div
                            class="space-y-4 text-sm leading-relaxed text-slate-700 sm:text-[15px] [&>h2]:mt-5 [&>h2]:text-lg [&>h2]:font-bold [&>h2]:text-brand-navy sm:[&>h2]:text-xl [&>ol]:list-decimal [&>ol]:space-y-2 [&>ol]:pl-5 [&>ul]:list-disc [&>ul]:space-y-2 [&>ul]:pl-5"
                            v-html="visionMissionPage.content"
                        />
                    </div>

                    <div v-else class="mt-8 space-y-10 sm:mt-10 sm:space-y-12">
                        <!-- BLOK 1: VISI PERUSAHAAN (TERPISAH) -->
                        <div>
                            <h2
                                class="text-center text-lg font-extrabold uppercase tracking-[0.08em] text-brand-navy sm:text-2xl"
                            >
                                Visi
                                <span class="text-brand-blue"
                                    >Perusahaan</span
                                >
                            </h2>

                            <div
                                class="mt-6 grid grid-cols-1 items-center gap-6 md:grid-cols-12 md:gap-8"
                            >
                                <!-- Visual Pendukung Kiri -->
                                <div class="md:col-span-5">
                                    <div
                                        class="overflow-hidden rounded-xl border border-slate-200/80 bg-brand-mist p-2 shadow-2xs"
                                    >
                                        <div
                                            class="aspect-[16/10] overflow-hidden rounded-lg"
                                        >
                                            <img
                                                :src="'/images/nilai-ilustrasi.jpg'"
                                                :alt="`Visi ${companyName}`"
                                                class="h-full w-full object-cover"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Kartu Visi Bergaris Tipis (Gaya Referensi) -->
                                <div class="md:col-span-7">
                                    <div
                                        class="flex flex-col items-center rounded-xl border border-brand-blue/30 bg-white px-6 py-7 text-center shadow-2xs transition duration-300 hover:border-brand-blue hover:shadow-ambient sm:px-8 sm:py-9"
                                    >
                                        <div
                                            class="flex h-12 w-12 items-center justify-center text-brand-navy"
                                        >
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.6"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                class="h-10 w-10"
                                            >
                                                <circle cx="12" cy="12" r="9" />
                                                <circle cx="12" cy="12" r="5" />
                                                <circle cx="12" cy="12" r="1.5" />
                                            </svg>
                                        </div>
                                        <h3
                                            class="mt-3 text-xs font-extrabold uppercase tracking-[0.14em] text-brand-blue sm:text-sm"
                                        >
                                            Visi PT. {{ companyName }} Innovation Research
                                        </h3>
                                        <p
                                            class="mt-3 text-sm font-medium leading-relaxed text-slate-700 sm:text-base"
                                        >
                                            Menjadi perusahaan jasa konsultan
                                            riset sosial, sektor-sektor
                                            strategis, dan layanan jasa
                                            teknologi informasi yang inovatif
                                            dalam memberikan solusi dan
                                            rekomendasi yang tepat dan berdaya
                                            guna untuk mendukung pengambilan
                                            keputusan klien yang efektif dan
                                            efisien.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- BLOK 2: MISI PERUSAHAAN (TERPISAH) -->
                        <div class="border-t border-slate-100 pt-8 sm:pt-10">
                            <h2
                                class="text-center text-lg font-extrabold uppercase tracking-[0.08em] text-brand-navy sm:text-2xl"
                            >
                                Misi
                                <span class="text-brand-blue"
                                    >Perusahaan</span
                                >
                            </h2>

                            <ul
                                class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3 sm:gap-5"
                            >
                                <li
                                    v-for="mission in fallbackMissions"
                                    :key="mission.code"
                                    class="flex flex-col items-center rounded-xl border border-brand-blue/30 bg-white px-5 py-6 text-center shadow-2xs transition duration-300 hover:border-brand-blue hover:shadow-ambient sm:px-6 sm:py-7"
                                >
                                    <!-- Ikon Line-Art di Tengah Atas -->
                                    <div
                                        class="flex h-11 w-11 items-center justify-center text-brand-navy"
                                    >
                                        <svg
                                            v-if="mission.icon === 'experts'"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-9 w-9"
                                        >
                                            <path
                                                d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"
                                            />
                                            <circle cx="9" cy="7" r="4" />
                                            <path
                                                d="M23 21v-2a4 4 0 0 0-3-3.87"
                                            />
                                            <path
                                                d="M16 3.13a4 4 0 0 1 0 7.75"
                                            />
                                        </svg>
                                        <svg
                                            v-else-if="mission.icon === 'infra'"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-9 w-9"
                                        >
                                            <rect
                                                x="2"
                                                y="3"
                                                width="20"
                                                height="7"
                                                rx="2"
                                            />
                                            <rect
                                                x="2"
                                                y="14"
                                                width="20"
                                                height="7"
                                                rx="2"
                                            />
                                            <line
                                                x1="6"
                                                y1="6.5"
                                                x2="6.01"
                                                y2="6.5"
                                            />
                                            <line
                                                x1="6"
                                                y1="17.5"
                                                x2="6.01"
                                                y2="17.5"
                                            />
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
                                            <path d="M3 3v18h18" />
                                            <path
                                                d="m19 9-5 5-4-4-3 3"
                                            />
                                        </svg>
                                    </div>

                                    <h3
                                        class="mt-3 text-xs font-extrabold uppercase tracking-[0.08em] text-brand-navy sm:text-sm"
                                    >
                                        {{ mission.code }} · {{ mission.title }}
                                    </h3>

                                    <p
                                        class="mt-2.5 text-xs leading-relaxed text-slate-600 sm:text-[13px]"
                                    >
                                        {{ mission.description }}
                                    </p>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 02. TUJUAN PERUSAHAAN (DOCK POTRAIT DI KANAN HEADER)  -->
            <!-- ===================================================== -->
            <section
                id="tujuan-perusahaan"
                class="scroll-mt-24 border-b border-slate-100 bg-surface/60 py-9 sm:py-12 lg:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-row items-center justify-between gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                02 · Sasaran Strategis
                            </p>
                            <h2
                                class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                            >
                                Tujuan
                                <span
                                    class="font-editorial-italic font-normal text-brand-blue"
                                    >Perusahaan</span
                                >
                            </h2>
                            <p class="mt-1.5 max-w-2xl text-xs text-ink-muted sm:text-sm">
                                Target hilirisasi hasil kajian ilmiah dan
                                akselerasi teknologi tepat guna bersama mitra.
                            </p>
                        </div>

                        <!-- Dock 02: Kanan -->
                        <div
                            :ref="setDockRef(1)"
                            class="relative h-14 w-28 shrink-0 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'tujuan-perusahaan'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                    </div>

                    <div
                        v-if="companyGoalsPage?.content"
                        class="mt-6 rounded-[22px] border border-brand-blue/15 bg-white p-5 shadow-ambient sm:mt-8 sm:rounded-[26px] sm:p-6 lg:p-10"
                    >
                        <div
                            class="space-y-4 text-sm leading-relaxed text-slate-700 sm:text-[15px] [&>h2]:mt-5 [&>h2]:text-lg [&>h2]:font-bold [&>h2]:text-brand-navy sm:[&>h2]:text-xl [&>ol]:list-decimal [&>ol]:space-y-2 [&>ol]:pl-5 [&>ul]:list-disc [&>ul]:space-y-2 [&>ul]:pl-5"
                            v-html="companyGoalsPage.content"
                        />
                    </div>

                    <div
                        v-else
                        class="mt-7 grid grid-cols-1 items-stretch gap-5 sm:mt-9 md:grid-cols-12 md:gap-5 lg:gap-8"
                    >
                        <!-- Ilustrasi Visual Kiri (Clean tanpa overlay berat) -->
                        <div
                            class="overflow-hidden rounded-[20px] border border-slate-200/80 bg-white p-2 shadow-ambient sm:rounded-[24px] md:col-span-5 lg:p-2.5"
                        >
                            <div
                                class="h-full min-h-[200px] overflow-hidden rounded-[14px] bg-brand-mist sm:rounded-[18px] md:min-h-[220px] lg:min-h-[260px]"
                            >
                                <img
                                    :src="'/images/tujuan-ilustrasi.jpg'"
                                    :alt="`Ilustrasi Tujuan ${companyName}`"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                        </div>

                        <!-- 4 Kartu Sasaran Strategis (Mobile 2 kolom, Tablet & Desktop 2x2) -->
                        <div
                            class="grid grid-cols-2 gap-3 sm:gap-4 md:col-span-7 md:gap-3.5 lg:gap-5"
                        >
                            <article
                                v-for="goal in fallbackGoals"
                                :key="goal.code"
                                class="flex flex-col justify-between rounded-[18px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/30 hover:shadow-ambient sm:rounded-[22px] sm:p-4 lg:p-6"
                            >
                                <div>
                                    <div
                                        class="flex items-center justify-between gap-1.5"
                                    >
                                        <span
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-brand-ice font-display text-xs font-extrabold text-brand-blue sm:h-8 sm:w-8 sm:rounded-xl lg:h-9 lg:w-9 lg:text-sm"
                                        >
                                            0{{ goal.code }}
                                        </span>
                                        <span
                                            class="text-[9px] font-bold uppercase tracking-[0.1em] text-brand-blue sm:text-[10px] sm:tracking-[0.14em]"
                                        >
                                            {{ goal.tag }}
                                        </span>
                                    </div>

                                    <h3
                                        class="mt-2.5 text-xs font-bold leading-snug text-brand-navy sm:mt-3 sm:text-sm lg:mt-4 lg:text-base"
                                    >
                                        {{ goal.title }}
                                    </h3>
                                    <p
                                        class="mt-1.5 text-[11px] leading-relaxed text-ink-muted sm:text-xs lg:mt-2 lg:text-sm"
                                    >
                                        {{ goal.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 03. NILAI PERUSAHAAN (OFFSET ACCENT CARD GRID)        -->
            <!-- ===================================================== -->
            <section
                id="nilai-perusahaan"
                class="scroll-mt-24 border-b border-slate-100 py-9 sm:py-12 lg:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col items-center text-center">
                        <!-- Dock 03: Tengah -->
                        <div
                            :ref="setDockRef(2)"
                            class="relative h-14 w-28 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'nilai-perusahaan'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                        <p
                            class="mt-2.5 text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                        >
                            03 · Budaya &amp; Etika Kerja
                        </p>
                        <h2
                            class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                        >
                            Nilai
                            <span
                                class="font-editorial-italic font-normal text-brand-blue"
                                >Perusahaan</span
                            >
                        </h2>
                        <p class="mt-1.5 max-w-xl text-xs text-ink-muted sm:text-sm">
                            Prinsip inti yang menjaga kualitas riset, rekayasa
                            teknologi, dan kemitraan {{ companyName }}.
                        </p>
                    </div>

                    <!-- Banner Ilustrasi Kolaborasi Riset -->
                    <div
                        class="mt-7 grid grid-cols-1 items-center gap-5 overflow-hidden rounded-[20px] border border-slate-200/80 bg-brand-mist/50 p-2.5 shadow-ambient sm:mt-9 sm:rounded-[24px] sm:p-3 md:grid-cols-12 md:gap-5 md:p-3.5 lg:p-4"
                    >
                        <div
                            class="aspect-[16/9] overflow-hidden rounded-[14px] bg-brand-navy sm:rounded-[18px] md:col-span-7 md:aspect-[16/8]"
                        >
                            <img
                                :src="'/images/nilai-ilustrasi.jpg'"
                                :alt="`Ilustrasi Budaya Kerja ${companyName}`"
                                loading="lazy"
                                class="h-full w-full object-cover"
                            />
                        </div>
                        <div class="px-2 py-1.5 md:col-span-5 md:px-3 lg:px-4">
                            <p
                                class="text-[10px] font-bold uppercase tracking-[0.16em] text-brand-blue sm:text-[11px]"
                            >
                                Etos &amp; Kolaborasi
                            </p>
                            <h3
                                class="mt-1.5 text-lg font-bold leading-snug text-brand-navy sm:text-xl md:text-lg lg:text-2xl"
                            >
                                Integritas Ilmiah dalam Setiap Kolaborasi
                            </h3>
                            <p
                                class="mt-2 text-xs leading-relaxed text-ink-muted sm:text-sm md:text-xs lg:text-sm"
                            >
                                Setiap penelitian dan inovasi perangkat lunak
                                dijalankan dengan transparansi data, kerja tim
                                lintas disiplin, serta tanggung jawab terhadap
                                keberlanjutan.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="companyValues.length"
                        class="mt-6 grid grid-cols-2 gap-3 sm:mt-7 sm:gap-4 md:grid-cols-3 md:gap-4 lg:gap-5"
                    >
                        <article
                            v-for="(value, index) in companyValues"
                            :key="value.id"
                            class="group flex flex-col justify-between rounded-[18px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/30 hover:shadow-ambient sm:rounded-[22px] sm:p-5 md:p-4 lg:p-6"
                        >
                            <div>
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-brand-ice font-display text-[11px] font-extrabold text-brand-blue sm:h-8 sm:w-8 sm:rounded-xl sm:text-xs"
                                    >
                                        {{ String(index + 1).padStart(2, "0") }}
                                    </span>
                                    <span
                                        v-if="value.icon"
                                        class="truncate rounded-full bg-brand-mist px-2 py-0.5 text-[9px] font-semibold text-brand-navy sm:px-3 sm:py-1 sm:text-[11px]"
                                    >
                                        {{ value.icon }}
                                    </span>
                                </div>

                                <h3
                                    class="mt-3 text-sm font-bold leading-snug text-brand-navy sm:mt-4 sm:text-base lg:text-lg"
                                >
                                    {{ value.title }}
                                </h3>

                                <p
                                    v-if="value.description"
                                    class="mt-1.5 text-[11px] leading-relaxed text-ink-muted sm:mt-2 sm:text-xs lg:text-sm"
                                >
                                    {{ value.description }}
                                </p>
                            </div>
                        </article>
                    </div>
                    <p
                        v-else
                        class="mx-auto mt-8 max-w-xl rounded-2xl border border-slate-200 bg-surface p-6 text-center text-sm text-ink-muted"
                    >
                        Data Nilai Perusahaan belum tersedia saat ini.
                    </p>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 04. DIREKTUR EKSEKUTIF (DOCK POTRAIT DI KIRI HEADER)  -->
            <!-- ===================================================== -->
            <section
                id="direktur-eksekutif"
                class="scroll-mt-24 border-b border-slate-100 bg-surface/60 py-9 sm:py-12 lg:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-row items-center gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <!-- Dock 04: Kiri -->
                        <div
                            :ref="setDockRef(3)"
                            class="relative h-14 w-28 shrink-0 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'direktur-eksekutif'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                04 · Kepemimpinan
                            </p>
                            <h2
                                class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                            >
                                Direktur
                                <span
                                    class="font-editorial-italic font-normal text-brand-blue"
                                    >Eksekutif</span
                                >
                            </h2>
                            <p class="mt-1.5 max-w-2xl text-xs text-ink-muted sm:text-sm">
                                Arah kebijakan, tata kelola, dan kepemimpinan
                                eksekutif {{ companyName }}.
                            </p>
                        </div>
                    </div>

                    <div v-if="directors.length" class="mt-6 space-y-5 sm:mt-8 sm:space-y-6">
                        <article
                            v-for="director in directors"
                            :key="director.id"
                            class="grid grid-cols-1 items-center gap-5 rounded-[20px] border border-brand-blue/15 bg-white p-4 shadow-ambient sm:rounded-[24px] sm:p-5 md:grid-cols-12 md:gap-6 md:p-5 lg:gap-10 lg:p-7"
                        >
                            <div class="md:col-span-4 lg:col-span-3">
                                <div
                                    class="mx-auto aspect-[4/5] max-w-[240px] overflow-hidden rounded-[16px] bg-brand-ice sm:rounded-[18px] md:max-w-none"
                                >
                                    <img
                                        :src="
                                            mediaUrl(director.photo) ||
                                            '/images/director-portrait.jpg'
                                        "
                                        :alt="director.name"
                                        loading="lazy"
                                        class="h-full w-full object-cover object-top"
                                    />
                                </div>
                            </div>

                            <div class="md:col-span-8 lg:col-span-9">
                                <span
                                    v-if="director.position"
                                    class="inline-flex rounded-full bg-brand-ice px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                                >
                                    {{ director.position }}
                                </span>
                                <h3
                                    class="mt-3 text-2xl font-bold text-brand-navy sm:text-3xl"
                                >
                                    {{ director.name }}
                                </h3>
                                <p
                                    v-if="director.expertise"
                                    class="mt-1.5 text-sm font-semibold text-brand-blue"
                                >
                                    {{ director.expertise }}
                                </p>
                                <p
                                    v-if="director.biography"
                                    class="mt-3 text-sm leading-relaxed text-slate-700 sm:text-[15px]"
                                >
                                    {{ director.biography }}
                                </p>
                                <a
                                    v-if="safeHttpUrl(director.linkedin_url)"
                                    :href="safeHttpUrl(director.linkedin_url)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn-pill-navy mt-5 inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white"
                                >
                                    <span>LinkedIn</span>
                                    <span>↗</span>
                                </a>
                            </div>
                        </article>
                    </div>
                    <p
                        v-else
                        class="mt-8 rounded-2xl border border-slate-200 bg-white p-6 text-sm text-ink-muted"
                    >
                        Data Direktur Eksekutif belum tersedia saat ini.
                    </p>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 05. TIM AHLI (DOCK POTRAIT DI KANAN HEADER)           -->
            <!-- ===================================================== -->
            <section
                id="tim-ahli"
                class="scroll-mt-24 border-b border-slate-100 py-9 sm:py-12 lg:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-row items-center justify-between gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                05 · Peneliti &amp; Praktisi
                            </p>
                            <h2
                                class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                            >
                                Tim
                                <span
                                    class="font-editorial-italic font-normal text-brand-blue"
                                    >Ahli</span
                                >
                            </h2>
                            <p class="mt-1.5 max-w-2xl text-xs text-ink-muted sm:text-sm">
                                Sinergi peneliti, perekayasa perangkat IoT, dan
                                pengembang sistem digital.
                            </p>
                        </div>

                        <!-- Dock 05: Kanan -->
                        <div
                            :ref="setDockRef(4)"
                            class="relative h-14 w-28 shrink-0 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'tim-ahli'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                    </div>

                    <div
                        v-if="experts.length"
                        class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-4 md:grid-cols-3 md:gap-4 lg:gap-5"
                    >
                        <article
                            v-for="expert in experts"
                            :key="expert.id"
                            class="flex flex-col overflow-hidden rounded-[18px] border border-slate-200/80 bg-white p-2.5 shadow-ambient sm:rounded-[22px] sm:p-3.5"
                        >
                            <div
                                class="aspect-[4/3] overflow-hidden rounded-[12px] bg-brand-mist sm:rounded-[16px]"
                            >
                                <img
                                    v-if="mediaUrl(expert.photo)"
                                    :src="mediaUrl(expert.photo)"
                                    :alt="expert.name"
                                    loading="lazy"
                                    class="h-full w-full object-cover object-top"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-navy to-brand-blue font-display text-xl font-extrabold text-white sm:text-2xl"
                                >
                                    {{
                                        expert.name?.charAt(0)?.toUpperCase() ||
                                        "B"
                                    }}
                                </div>
                            </div>
                            <div class="flex flex-1 flex-col p-1.5 pt-2.5 sm:p-2.5 sm:pt-4">
                                <p
                                    v-if="expert.position"
                                    class="text-[9px] font-bold uppercase tracking-[0.12em] text-brand-blue sm:text-[10px] sm:tracking-[0.14em]"
                                >
                                    {{ expert.position }}
                                </p>
                                <h3
                                    class="mt-0.5 text-sm font-bold text-brand-navy sm:mt-1 sm:text-base lg:text-lg"
                                >
                                    {{ expert.name }}
                                </h3>
                                <span
                                    v-if="expert.expertise"
                                    class="mt-1.5 inline-block w-fit rounded-full bg-brand-ice px-2 py-0.5 text-[10px] font-semibold text-brand-blue sm:mt-2 sm:px-2.5 sm:text-[11px]"
                                >
                                    {{ expert.expertise }}
                                </span>
                                <p
                                    v-if="expert.biography"
                                    class="mt-2 line-clamp-3 flex-1 text-[11px] leading-relaxed text-ink-muted sm:mt-2.5 sm:text-xs lg:text-sm"
                                >
                                    {{ expert.biography }}
                                </p>
                            </div>
                        </article>
                    </div>
                    <p
                        v-else
                        class="mt-8 rounded-2xl border border-slate-200 bg-surface p-6 text-sm text-ink-muted"
                    >
                        Data Tim Ahli belum tersedia saat ini.
                    </p>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 06. STRUKTUR ORGANISASI (DOCK POTRAIT TENGAH ATAS)    -->
            <!-- ===================================================== -->
            <section
                id="struktur-organisasi"
                class="scroll-mt-24 border-b border-slate-100 bg-surface/60 py-9 sm:py-12 lg:py-16"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex flex-col items-center text-center">
                        <!-- Dock 06: Tengah -->
                        <div
                            :ref="setDockRef(5)"
                            class="relative h-14 w-28 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'struktur-organisasi'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                        <p
                            class="mt-2.5 text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                        >
                            06 · Tata Kelola
                        </p>
                        <h2
                            class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                        >
                            Struktur
                            <span
                                class="font-editorial-italic font-normal text-brand-blue"
                                >Organisasi</span
                            >
                        </h2>
                    </div>

                    <div v-if="rootUnits.length" class="mt-6 space-y-5 sm:mt-8 sm:space-y-6">
                        <div
                            v-for="root in rootUnits"
                            :key="root.id"
                            class="rounded-[20px] border border-slate-200/80 bg-white p-4 shadow-ambient sm:rounded-[24px] sm:p-5 lg:p-7"
                        >
                            <div
                                class="flex items-center gap-3.5 rounded-2xl border border-brand-blue/20 bg-brand-mist/60 p-3.5 sm:gap-4 sm:p-4"
                            >
                                <div
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-navy font-display text-sm font-extrabold text-white sm:h-12 sm:w-12 sm:text-base"
                                >
                                    {{
                                        (root.leader_name || root.name)
                                            ?.charAt(0)
                                            ?.toUpperCase() || "B"
                                    }}
                                </div>
                                <div class="min-w-0">
                                    <p
                                        v-if="root.position"
                                        class="text-[10px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                                    >
                                        {{ root.position }}
                                    </p>
                                    <h3
                                        class="text-base font-bold text-brand-navy sm:text-lg"
                                    >
                                        {{ root.name }}
                                    </h3>
                                    <p
                                        v-if="root.leader_name"
                                        class="text-xs font-semibold text-slate-500"
                                    >
                                        {{ root.leader_name }}
                                    </p>
                                </div>
                            </div>

                            <div
                                v-if="childrenOf(root.id).length"
                                class="mt-4 grid grid-cols-2 gap-2.5 border-l-2 border-brand-blue/25 pl-3 sm:gap-3 sm:pl-4 md:grid-cols-3"
                            >
                                <div
                                    v-for="child in childrenOf(root.id)"
                                    :key="child.id"
                                    class="rounded-xl border border-slate-200/80 bg-surface p-3 sm:rounded-2xl sm:p-4"
                                >
                                    <p
                                        v-if="child.position"
                                        class="text-[9px] font-bold uppercase tracking-[0.12em] text-brand-blue sm:text-[10px]"
                                    >
                                        {{ child.position }}
                                    </p>
                                    <h4
                                        class="mt-0.5 text-xs font-bold text-brand-navy sm:text-sm"
                                    >
                                        {{ child.name }}
                                    </h4>
                                    <p
                                        v-if="child.leader_name"
                                        class="text-[11px] text-slate-500 sm:text-xs"
                                    >
                                        {{ child.leader_name }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p
                        v-else
                        class="mx-auto mt-8 max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-ink-muted"
                    >
                        Data Struktur Organisasi belum tersedia saat ini.
                    </p>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 07. PENCAPAIAN (DOCK POTRAIT DI KIRI HEADER)          -->
            <!-- ===================================================== -->
            <section id="pencapaian" class="scroll-mt-24 py-9 sm:py-12 lg:py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div
                        class="flex flex-row items-center gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <!-- Dock 07: Kiri -->
                        <div
                            :ref="setDockRef(6)"
                            class="relative h-14 w-28 shrink-0 sm:h-24 sm:w-52 md:h-24 md:w-52 lg:h-32 lg:w-72"
                        >
                            <img
                                :src="companyLogo"
                                alt=""
                                aria-hidden="true"
                                class="pointer-events-none h-full w-full object-contain transition-opacity duration-500"
                                :class="
                                    activeChapterId === 'pencapaian'
                                        ? 'opacity-0'
                                        : 'opacity-20 grayscale-[35%]'
                                "
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                07 · Apresiasi &amp; Tonggak
                            </p>
                            <h2
                                class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                            >
                                Rekam Jejak &amp;
                                <span
                                    class="font-editorial-italic font-normal text-brand-blue"
                                    >Pencapaian</span
                                >
                            </h2>
                            <p class="mt-1.5 max-w-2xl text-xs text-ink-muted sm:text-sm">
                                Penghargaan, sertifikasi, dan kontribusi nyata
                                bersama para mitra strategis.
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="achievements.length"
                        class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:gap-4 md:grid-cols-3 md:gap-4 lg:gap-5"
                    >
                        <article
                            v-for="item in achievements"
                            :key="item.id"
                            class="flex flex-col overflow-hidden rounded-[18px] border border-slate-200/80 bg-white p-2.5 shadow-ambient sm:rounded-[22px] sm:p-3.5"
                        >
                            <div
                                class="relative aspect-[16/10] overflow-hidden rounded-[12px] bg-brand-mist sm:rounded-[16px]"
                            >
                                <img
                                    v-if="mediaUrl(item.image)"
                                    :src="mediaUrl(item.image)"
                                    :alt="item.title"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-navy to-brand-blue p-3 text-center text-[10px] font-semibold uppercase tracking-[0.14em] text-sky-100 sm:p-4 sm:text-xs sm:tracking-[0.16em]"
                                >
                                    Pencapaian {{ companyName }}
                                </div>
                                <span
                                    v-if="item.achieved_at"
                                    class="absolute left-2 top-2 rounded-full bg-brand-navy/85 px-2 py-0.5 text-[9px] font-semibold text-white backdrop-blur-sm sm:left-3 sm:top-3 sm:px-2.5 sm:text-[11px]"
                                >
                                    {{ formatDate(item.achieved_at) }}
                                </span>
                            </div>
                            <div class="p-1.5 pt-2.5 sm:p-2.5 sm:pt-4">
                                <p
                                    v-if="item.issuer"
                                    class="text-[9px] font-bold uppercase tracking-[0.12em] text-brand-blue sm:text-[10px]"
                                >
                                    {{ item.issuer }}
                                </p>
                                <h3
                                    class="mt-0.5 text-xs font-bold leading-snug text-brand-navy sm:mt-1 sm:text-sm lg:text-base"
                                >
                                    {{ item.title }}
                                </h3>
                                <p
                                    v-if="item.description"
                                    class="mt-2 text-xs leading-relaxed text-ink-muted sm:text-sm"
                                >
                                    {{ item.description }}
                                </p>
                            </div>
                        </article>
                    </div>
                    <p
                        v-else
                        class="mt-8 rounded-2xl border border-slate-200 bg-surface p-6 text-sm text-ink-muted"
                    >
                        Data Pencapaian belum tersedia saat ini.
                    </p>
                </div>
            </section>
        </div>

        <!-- FLOATING CHAPTER ACTION BAR -->
        <div
            class="fixed bottom-5 right-5 z-40 hidden items-center gap-1.5 rounded-full border border-slate-200/90 bg-white/95 p-1.5 shadow-xl shadow-brand-navy/15 backdrop-blur-md sm:flex"
        >
            <button
                type="button"
                :disabled="!prevChapter"
                @click="prevChapter && scrollToChapter(prevChapter.id)"
                aria-label="Bagian sebelumnya"
                class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold text-brand-navy transition hover:bg-brand-mist disabled:opacity-35"
            >
                ↑
            </button>
            <span class="px-2 font-display text-xs font-bold text-brand-navy">
                {{ activeChapter.code }}/07 · {{ activeChapter.label }}
            </span>
            <button
                type="button"
                :disabled="!nextChapter"
                @click="nextChapter && scrollToChapter(nextChapter.id)"
                aria-label="Bagian berikutnya"
                class="inline-flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold text-brand-navy transition hover:bg-brand-mist disabled:opacity-35"
            >
                ↓
            </button>
            <Link
                href="/kontak"
                class="btn-pill-navy ml-1 rounded-full px-4 py-2 text-xs font-semibold text-white transition"
            >
                Kolaborasi →
            </Link>
        </div>
    </PublicLayout>
</template>
