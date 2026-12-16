<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from "vue";
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../layouts/PublicLayout.vue";
import { useSiteSettings } from "../../composables/useSiteSettings";
import { mediaUrl, safeHttpUrl } from "../../utils/media";

const props = defineProps({
    title: { type: String, default: "Profil Perusahaan" },
    initialSection: { type: String, default: "visi-misi" },
    visionMissionPage: { type: Object, default: null },
    companyGoalsPage: { type: Object, default: null },
    companyValues: { type: Array, default: () => [] },
    companyValuesImage: { type: String, default: null },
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
        label: "Direktur",
        caption: "Arah kebijakan, tata kelola, dan kepemimpinan perusahaan.",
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

const expandedExperts = ref({});

function isExpertExpanded(id) {
    return Boolean(expandedExperts.value[id]);
}

function toggleExpertBio(id) {
    expandedExperts.value = {
        ...expandedExperts.value,
        [id]: !expandedExperts.value[id],
    };
}

function hasLongBio(bio) {
    return cleanHtmlText(bio).length > 140;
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

function cleanHtmlText(value, separator = "\n") {
    if (!value) return "";
    return String(value)
        .replace(/<\/(p|h[1-6]|div|li)>/gi, separator)
        .replace(/<br\s*\/?>/gi, separator)
        .replace(/<[^>]+>/g, "")
        .replace(/&nbsp;/gi, " ")
        .replace(/&amp;/gi, "&")
        .replace(/\n{3,}/g, "\n\n")
        .replace(new RegExp(`(?:\\s*${separator.replace(/[.*+?^${}()|[\]\\]/g, "\\$&")}\\s*)+$`), "")
        .trim();
}

function parseStructuredJson(raw) {
    if (!raw) return null;
    const normalized =
        raw.startsWith("{&#34;") || raw.startsWith("{&quot;")
            ? raw.replaceAll("&#34;", '"').replaceAll("&quot;", '"')
            : raw;
    if (!normalized.startsWith("{")) return null;
    try {
        return JSON.parse(normalized);
    } catch {
        return null;
    }
}

const visionMissionData = computed(() => {
    const raw = (props.visionMissionPage?.content || "").trim();
    if (!raw) {
        return { vision: "", missions: [] };
    }

    // Format JSON terstruktur dari Form Visi & Misi di Admin
    const parsed = parseStructuredJson(raw);
    if (parsed) {
        const vision = (parsed?.vision || "").trim();
        const missions = Array.isArray(parsed?.missions)
            ? parsed.missions
                  .filter((m) => m && (m.title || m.description))
                  .map((m, idx) => ({
                      code: String(idx + 1).padStart(2, "0"),
                      icon: m.icon || ["experts", "infra", "data"][idx % 3],
                      title: m.title || `Misi ${idx + 1}`,
                      description: m.description || "",
                  }))
            : [];
        return {
            vision,
            missions,
        };
    }

    // Fallback parser jika database masih menyimpan format HTML lama
    let vision = "";
    const pMatch = raw.match(/<p[^>]*>([\s\S]*?)<\/p>/i);
    if (pMatch && cleanHtmlText(pMatch[1])) {
        vision = cleanHtmlText(pMatch[1]);
    }

    const liMatches = [...raw.matchAll(/<li[^>]*>([\s\S]*?)<\/li>/gi)];
    const icons = ["experts", "infra", "data"];
    const missions = liMatches
        .map((match, idx) => {
            const inner = match[1];
            const strongMatch = inner.match(
                /<strong[^>]*>([\s\S]*?)<\/strong>\s*:?\s*([\s\S]*)/i,
            );
            if (strongMatch) {
                return {
                    code: String(idx + 1).padStart(2, "0"),
                    icon: icons[idx % icons.length],
                    title: cleanHtmlText(strongMatch[1]).replace(/:$/, ""),
                    description: cleanHtmlText(strongMatch[2]),
                };
            }
            return {
                code: String(idx + 1).padStart(2, "0"),
                icon: icons[idx % icons.length],
                title: `Misi ${idx + 1}`,
                description: cleanHtmlText(inner),
            };
        })
        .filter((m) => m.description || m.title);

    return {
        vision,
        missions,
    };
});

const companyGoalsData = computed(() => {
    const raw = (props.companyGoalsPage?.content || "").trim();
    if (!raw) return [];

    const parsed = parseStructuredJson(raw);
    if (parsed) {
        if (Array.isArray(parsed?.goals) && parsed.goals.length) {
            return parsed.goals
                .filter((g) => g && (g.title || g.description))
                .map((g, idx) => ({
                    code: String(idx + 1),
                    tag: g.tag || `Sasaran ${idx + 1}`,
                    title: g.title || `Tujuan ${idx + 1}`,
                    description: g.description || "",
                }));
        }
        return [];
    }

    const liMatches = [...raw.matchAll(/<li[^>]*>([\s\S]*?)<\/li>/gi)];
    if (liMatches.length) {
        return liMatches.map((match, idx) => {
            const inner = match[1];
            const strongMatch = inner.match(
                /<strong[^>]*>([\s\S]*?)<\/strong>\s*:?\s*([\s\S]*)/i,
            );
            if (strongMatch) {
                return {
                    code: String(idx + 1),
                    tag: `Sasaran ${idx + 1}`,
                    title: cleanHtmlText(strongMatch[1]).replace(/:$/, ""),
                    description: cleanHtmlText(strongMatch[2]),
                };
            }
            return {
                code: String(idx + 1),
                tag: `Sasaran ${idx + 1}`,
                title: `Tujuan ${idx + 1}`,
                description: cleanHtmlText(inner),
            };
        });
    }

    return [];
});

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

let sectionFadeObserver = null;

function initFadeSections() {
    if (typeof window === "undefined") return;

    if (sectionFadeObserver) {
        sectionFadeObserver.disconnect();
        sectionFadeObserver = null;
    }

    const elements = Array.from(
        document.querySelectorAll("[data-fade-section]"),
    );

    if (!elements.length) return;

    if (reducedMotion.value || typeof IntersectionObserver === "undefined") {
        elements.forEach((el) => el.classList.add("fade-section-visible"));
        return;
    }

    elements.forEach((el) => {
        el.classList.add("fade-section", "fade-section-hidden");
        const children = Array.from(el.querySelectorAll("article"));
        children.forEach((child, idx) => {
            child.classList.add("stagger-item");
            child.style.setProperty(
                "--stagger-delay",
                `${Math.min(idx, 6) * 85}ms`,
            );
        });
    });

    sectionFadeObserver = new IntersectionObserver(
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
            threshold: 0.08,
            rootMargin: "-4% 0px -4% 0px",
        },
    );

    elements.forEach((el) => sectionFadeObserver.observe(el));
}

onMounted(async () => {
    if (typeof window === "undefined") return;
    reducedMotion.value = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;

    await nextTick();
    updateFloatingLogoPosition();
    initFadeSections();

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
    sectionFadeObserver?.disconnect();
    sectionFadeObserver = null;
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
                class="scroll-mt-24 overflow-x-hidden border-b border-brand-blue/10 bg-gradient-to-b from-[#E6F0FD] via-[#F4F8FF] to-white pb-9 pt-4 sm:pb-12 sm:pt-6 lg:pb-16 lg:pt-8"
            >
                <div
                    data-fade-section="up"
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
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
                                Arah &amp; Komitmen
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

                    <div class="mt-8 space-y-10 sm:mt-10 sm:space-y-12">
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
                                                :src="
                                                    mediaUrl(
                                                        visionMissionPage?.featured_image,
                                                    ) ||
                                                    '/images/visi-ilustrasi.webp'
                                                "
                                                :alt="`Visi ${companyName}`"
                                                class="h-full w-full object-cover"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Kartu Visi Bergaris Tipis (Gaya Referensi) -->
                                <div class="md:col-span-7">
                                    <div
                                        class="flex flex-col items-center rounded-xl border border-brand-blue/25 border-t-4 border-t-brand-blue bg-gradient-to-br from-white via-[#F7FAFF] to-[#EBF3FC] px-6 py-7 text-center shadow-ambient transition duration-300 hover:border-brand-blue sm:px-8 sm:py-9"
                                    >
                                        <div
                                            class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-ice text-brand-blue"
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
                                            v-if="visionMissionData.vision"
                                            class="mt-3 text-sm font-medium leading-relaxed text-slate-700 sm:text-base"
                                        >
                                            {{ visionMissionData.vision }}
                                        </p>
                                        <p
                                            v-else
                                            class="mt-3 text-sm text-ink-muted"
                                        >
                                            Data Visi Perusahaan belum tersedia saat ini.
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
                                v-if="visionMissionData.missions.length"
                                class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3 sm:gap-5"
                            >
                                <li
                                    v-for="(mission, mIdx) in visionMissionData.missions"
                                    :key="mission.code"
                                    class="flex flex-col items-center rounded-xl border border-brand-blue/25 border-t-4 bg-white px-5 py-6 text-center shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue hover:shadow-ambient sm:px-6 sm:py-7"
                                    :class="
                                        mIdx === 0
                                            ? 'border-t-brand-blue'
                                            : mIdx === 1
                                              ? 'border-t-sky-500'
                                              : 'border-t-brand-navy'
                                    "
                                >
                                    <!-- Ikon Line-Art di Tengah Atas -->
                                    <div
                                        class="flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-ice text-brand-blue"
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
                            <p
                                v-else
                                class="mx-auto mt-6 max-w-xl rounded-2xl border border-slate-200 bg-surface p-6 text-center text-sm text-ink-muted"
                            >
                                Data Misi Perusahaan belum tersedia saat ini.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 02. TUJUAN PERUSAHAAN (DOCK POTRAIT DI KANAN HEADER)  -->
            <!-- ===================================================== -->
            <section
                id="tujuan-perusahaan"
                class="scroll-mt-24 overflow-x-hidden border-b border-brand-blue/10 bg-gradient-to-br from-[#EDF4FD] via-[#F6FAFF] to-[#E6F0FD] py-9 sm:py-12 lg:py-16"
            >
                <div
                    data-fade-section="left"
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
                    <div
                        class="flex flex-row items-center justify-between gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                Sasaran Strategis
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
                                    :src="
                                        mediaUrl(
                                            companyGoalsPage?.featured_image,
                                        ) || '/images/tujuan-ilustrasi.webp'
                                    "
                                    :alt="`Ilustrasi Tujuan ${companyName}`"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                        </div>

                        <!-- Kartu Sasaran Strategis (Mobile 2 kolom, Tablet & Desktop 2x2) -->
                        <div
                            v-if="companyGoalsData.length"
                            class="grid grid-cols-2 gap-3 sm:gap-4 md:col-span-7 md:gap-3.5 lg:gap-5"
                        >
                            <article
                                v-for="goal in companyGoalsData"
                                :key="goal.code"
                                class="flex flex-col justify-between rounded-[18px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/30 hover:shadow-ambient sm:rounded-[22px] sm:p-4 lg:p-6"
                            >
                                <div>
                                    <div
                                        class="flex items-center gap-2.5 sm:gap-3"
                                    >
                                        <span
                                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-ice font-display text-xs font-extrabold text-brand-blue sm:h-8 sm:w-8 sm:rounded-xl lg:h-9 lg:w-9 lg:text-sm"
                                        >
                                            0{{ goal.code }}
                                        </span>
                                        <h3
                                            class="text-xs font-bold leading-snug text-brand-navy sm:text-sm lg:text-base"
                                        >
                                            {{ goal.title }}
                                        </h3>
                                    </div>
                                    <p
                                        class="mt-2.5 text-[11px] leading-relaxed text-ink-muted sm:mt-3 sm:text-xs lg:text-sm"
                                    >
                                        {{ goal.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                        <div
                            v-else
                            class="flex items-center justify-center md:col-span-7"
                        >
                            <p
                                class="w-full rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-ink-muted"
                            >
                                Data Tujuan Perusahaan belum tersedia saat ini.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 03. NILAI PERUSAHAAN (OFFSET ACCENT CARD GRID)        -->
            <!-- ===================================================== -->
            <section
                id="nilai-perusahaan"
                class="scroll-mt-24 overflow-x-hidden border-b border-brand-blue/10 bg-gradient-to-b from-white via-[#F1F7FE] to-[#E6F0FC] py-9 sm:py-12 lg:py-16"
            >
                <div
                    data-fade-section="right"
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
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
                            Budaya &amp; Etika Kerja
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
                                :src="
                                    mediaUrl(companyValuesImage) ||
                                    '/images/nilai-ilustrasi.webp'
                                "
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
                                    class="flex items-center gap-2.5 sm:gap-3"
                                >
                                    <span
                                        class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-ice font-display text-xs font-extrabold text-brand-blue sm:h-8 sm:w-8 sm:rounded-xl lg:h-9 lg:w-9 lg:text-sm"
                                    >
                                        {{ String(index + 1).padStart(2, "0") }}
                                    </span>
                                    <h3
                                        class="text-xs font-bold leading-snug text-brand-navy sm:text-sm lg:text-base"
                                    >
                                        {{ value.title }}
                                    </h3>
                                </div>

                                <p
                                    v-if="value.description"
                                    class="mt-2.5 text-[11px] leading-relaxed text-ink-muted sm:mt-3 sm:text-xs lg:text-sm"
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
                class="scroll-mt-24 overflow-x-hidden border-b border-brand-blue/15 bg-gradient-to-br from-[#DCEAFD] via-[#EBF3FC] to-[#F5F9FF] py-9 sm:py-12 lg:py-16"
            >
                <div
                    data-fade-section="down"
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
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
                                Kepemimpinan
                            </p>
                            <h2
                                class="mt-1.5 text-2xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-3xl lg:text-5xl"
                            >
                                Direktur
                            </h2>
                            <p class="mt-1.5 max-w-2xl text-xs text-ink-muted sm:text-sm">
                                Arah kebijakan, tata kelola, dan kepemimpinan
                                {{ companyName }}.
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
                                            '/images/director-portrait.webp'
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
                                    {{ cleanHtmlText(director.expertise, " · ") }}
                                </p>
                                <p
                                    v-if="director.biography"
                                    class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 sm:text-[15px]"
                                >
                                    {{ cleanHtmlText(director.biography) }}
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
                        Data Direktur belum tersedia saat ini.
                    </p>
                </div>
            </section>

            <!-- ===================================================== -->
            <!-- 05. TIM AHLI (DOCK POTRAIT DI KANAN HEADER)           -->
            <!-- ===================================================== -->
            <section
                id="tim-ahli"
                class="scroll-mt-24 overflow-x-hidden border-b border-brand-blue/10 bg-gradient-to-b from-white via-[#F5F9FF] to-[#E9F2FD] py-9 sm:py-12 lg:py-16"
            >
                <div
                    data-fade-section="left"
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
                    <div
                        class="flex flex-row items-center justify-between gap-3 sm:gap-5 md:gap-6 lg:gap-8"
                    >
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                            >
                                Peneliti &amp; Praktisi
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
                        class="mt-6 flex flex-col gap-4 sm:mt-8 md:flex-row md:flex-wrap md:items-stretch md:justify-center md:gap-5 lg:gap-6"
                    >
                        <article
                            v-for="expert in experts"
                            :key="expert.id"
                            class="flex flex-col overflow-hidden rounded-[18px] border border-slate-200/80 bg-white p-3.5 shadow-ambient sm:rounded-[22px] sm:p-4 md:w-[calc((100%-1.25rem)/2)] lg:w-[calc((100%-3rem)/3)]"
                        >
                            <div
                                class="flex flex-row items-center gap-3.5 md:flex-col md:items-stretch md:gap-0"
                            >
                                <div
                                    class="shrink-0 md:flex md:items-center md:justify-center md:rounded-[16px] md:bg-brand-mist/60 md:p-4"
                                >
                                    <div
                                        class="h-24 w-20 overflow-hidden rounded-xl bg-brand-mist/50 shadow-2xs sm:h-28 sm:w-24 md:h-52 md:w-44 md:bg-white"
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
                                                expert.name
                                                    ?.charAt(0)
                                                    ?.toUpperCase() || "B"
                                            }}
                                        </div>
                                    </div>
                                </div>
                                <div class="min-w-0 flex-1 md:px-2 md:pt-4">
                                    <p
                                        v-if="expert.position"
                                        class="text-[10px] font-bold uppercase tracking-[0.11em] text-brand-blue sm:tracking-[0.13em]"
                                    >
                                        {{ expert.position }}
                                    </p>
                                    <h3
                                        class="mt-1 text-[15px] font-bold leading-snug text-brand-navy sm:text-base md:text-[17px] lg:text-lg"
                                    >
                                        {{ expert.name }}
                                    </h3>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col pt-3 md:px-2 md:pb-1 md:pt-2.5">
                                <div
                                    v-if="expert.expertise"
                                    class="flex items-center justify-center rounded-xl bg-brand-ice/80 px-3 py-1.5 text-center text-[11px] font-semibold leading-snug text-brand-blue"
                                >
                                    {{ cleanHtmlText(expert.expertise, " · ") }}
                                </div>
                                <p
                                    v-if="expert.biography"
                                    class="mt-2.5 line-clamp-3 text-xs leading-relaxed text-ink-muted sm:text-[13px] lg:text-sm"
                                >
                                    {{ cleanHtmlText(expert.biography) }}
                                </p>
                                <div class="mt-auto pt-3">
                                    <Link
                                        v-if="expert.slug"
                                        :href="`/tim-ahli/${expert.slug}`"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-brand-blue transition hover:text-brand-navy"
                                    >
                                        <span>Selengkapnya</span>
                                        <span>→</span>
                                    </Link>
                                </div>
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
                class="scroll-mt-24 overflow-x-hidden border-b border-brand-blue/10 bg-gradient-to-br from-[#E5EFFD] via-[#F2F7FE] to-white py-9 sm:py-12 lg:py-16"
            >
                <div
                    data-fade-section="up"
                    class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8"
                >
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
                            Tata Kelola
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

                    <!-- Bagan Struktur Organisasi Perusahaan -->
                    <div
                        class="relative mx-auto mt-8 max-w-4xl overflow-hidden rounded-[28px] border border-brand-blue/20 bg-gradient-to-br from-[#071D4E] via-[#0B2A6B] to-[#134094] p-6 text-white shadow-[0_24px_60px_-20px_rgba(10,36,99,0.4)] sm:p-10 lg:p-12"
                    >
                        <!-- Latar Pola Titik Halus -->
                        <div
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-0 opacity-15"
                            style="
                                background-image: radial-gradient(
                                    #93c5fd 1px,
                                    transparent 1px
                                );
                                background-size: 20px 20px;
                            "
                        />

                        <div class="relative mx-auto max-w-2xl">
                            <!-- 1. Direktur Utama (Puncak) -->
                            <div class="flex justify-center">
                                <div
                                    class="group relative min-w-[210px] rounded-2xl border border-sky-200/80 bg-white px-8 py-3.5 text-center text-brand-navy shadow-lg transition duration-300 hover:-translate-y-0.5 sm:min-w-[250px]"
                                >
                                    <p
                                        class="text-[10px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                                    >
                                        Pimpinan Tertinggi
                                    </p>
                                    <p
                                        class="mt-0.5 font-display text-base font-extrabold tracking-wide sm:text-lg"
                                    >
                                        Direktur Utama
                                    </p>
                                </div>
                            </div>

                            <!-- Poros Tengah & Cabang -->
                            <div class="relative mx-auto pt-2">
                                <!-- Garis Poros Vertikal Tengah -->
                                <div
                                    aria-hidden="true"
                                    class="pointer-events-none absolute bottom-0 left-1/2 top-0 w-[2px] -translate-x-1/2 bg-sky-300/80"
                                >
                                    <span
                                        class="absolute -top-1 left-1/2 h-2.5 w-2.5 -translate-x-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                    />
                                    <span
                                        class="absolute -bottom-1 left-1/2 h-2.5 w-2.5 -translate-x-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                    />
                                </div>

                                <!-- Baris 1: Cabang Kanan -> Direktur -->
                                <div class="grid grid-cols-2 items-center pt-6 sm:pt-7">
                                    <div />
                                    <div class="flex items-center">
                                        <div
                                            aria-hidden="true"
                                            class="relative h-[2px] w-6 shrink-0 bg-sky-300/80 sm:w-12"
                                        >
                                            <span
                                                class="absolute -left-1 top-1/2 h-2.5 w-2.5 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                            <span
                                                class="absolute -right-1 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                        </div>
                                        <div
                                            class="ml-1.5 w-full max-w-[205px] rounded-xl border border-sky-200/70 bg-[#EEF5FF] px-4 py-2.5 text-center shadow-md transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:px-5 sm:py-3"
                                        >
                                            <p
                                                class="text-[9px] font-bold uppercase tracking-[0.14em] text-brand-blue sm:text-[10px]"
                                            >
                                                Manajemen Eksekutif
                                            </p>
                                            <p
                                                class="mt-0.5 font-display text-xs font-extrabold text-brand-navy sm:text-sm"
                                            >
                                                Direktur
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Baris 2: Cabang Kiri -> Admin, Teknis, Keuangan -->
                                <div class="grid grid-cols-2 items-start pt-5 sm:pt-6">
                                    <div class="flex items-start justify-end">
                                        <!-- Kartu Bertingkat Rapi -->
                                        <div
                                            class="mr-1.5 flex w-full max-w-[205px] flex-col items-center"
                                        >
                                            <div
                                                class="w-full rounded-xl border border-sky-200/70 bg-[#EEF5FF] px-3.5 py-2.5 text-center shadow-md transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:px-5"
                                            >
                                                <p
                                                    class="font-display text-xs font-bold text-brand-navy sm:text-sm"
                                                >
                                                    Admin
                                                </p>
                                                <p
                                                    class="text-[10px] text-slate-600"
                                                >
                                                    Administrasi &amp; Umum
                                                </p>
                                            </div>

                                            <div
                                                aria-hidden="true"
                                                class="relative h-5 w-[2px] bg-sky-300/80"
                                            >
                                                <span
                                                    class="absolute -bottom-1 left-1/2 h-2 w-2 -translate-x-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                                />
                                            </div>

                                            <div
                                                class="w-full rounded-xl border border-sky-200/70 bg-[#EEF5FF] px-3.5 py-2.5 text-center shadow-md transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:px-5"
                                            >
                                                <p
                                                    class="font-display text-xs font-bold text-brand-navy sm:text-sm"
                                                >
                                                    Teknis
                                                </p>
                                                <p
                                                    class="text-[10px] text-slate-600"
                                                >
                                                    Operasional &amp; Perangkat
                                                </p>
                                            </div>

                                            <div
                                                aria-hidden="true"
                                                class="relative h-5 w-[2px] bg-sky-300/80"
                                            >
                                                <span
                                                    class="absolute -bottom-1 left-1/2 h-2 w-2 -translate-x-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                                />
                                            </div>

                                            <div
                                                class="w-full rounded-xl border border-sky-200/70 bg-[#EEF5FF] px-3.5 py-2.5 text-center shadow-md transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:px-5"
                                            >
                                                <p
                                                    class="font-display text-xs font-bold text-brand-navy sm:text-sm"
                                                >
                                                    Keuangan
                                                </p>
                                                <p
                                                    class="text-[10px] text-slate-600"
                                                >
                                                    Akuntansi &amp; Anggaran
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Lengan Penghubung ke Poros Tengah -->
                                        <div
                                            aria-hidden="true"
                                            class="relative mt-6 h-[2px] w-6 shrink-0 bg-sky-300/80 sm:w-12"
                                        >
                                            <span
                                                class="absolute -left-1 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                            <span
                                                class="absolute -right-1 top-1/2 h-2.5 w-2.5 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                        </div>
                                    </div>
                                    <div />
                                </div>

                                <!-- Baris 3: Cabang Simetris -> PJ Soshum & PJ Teknik -->
                                <div
                                    class="grid grid-cols-2 items-center pb-8 pt-6 sm:pb-10 sm:pt-8"
                                >
                                    <div class="flex items-center justify-end">
                                        <div
                                            class="mr-1.5 w-full max-w-[205px] rounded-xl border border-sky-200/70 bg-[#EEF5FF] px-3 py-2.5 text-center shadow-md transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:px-5"
                                        >
                                            <p
                                                class="font-display text-xs font-extrabold uppercase tracking-wide text-brand-navy sm:text-sm"
                                            >
                                                PJ Soshum
                                            </p>
                                            <p
                                                class="mt-0.5 text-[10px] text-slate-600"
                                            >
                                                Riset Sosial &amp; Humaniora
                                            </p>
                                        </div>
                                        <div
                                            aria-hidden="true"
                                            class="relative h-[2px] w-6 shrink-0 bg-sky-300/80 sm:w-12"
                                        >
                                            <span
                                                class="absolute -left-1 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                            <span
                                                class="absolute -right-1 top-1/2 h-2.5 w-2.5 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-start">
                                        <div
                                            aria-hidden="true"
                                            class="relative h-[2px] w-6 shrink-0 bg-sky-300/80 sm:w-12"
                                        >
                                            <span
                                                class="absolute -right-1 top-1/2 h-2 w-2 -translate-y-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                            />
                                        </div>
                                        <div
                                            class="ml-1.5 w-full max-w-[205px] rounded-xl border border-sky-200/70 bg-[#EEF5FF] px-3 py-2.5 text-center shadow-md transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:px-5"
                                        >
                                            <p
                                                class="font-display text-xs font-extrabold uppercase tracking-wide text-brand-navy sm:text-sm"
                                            >
                                                PJ Teknik
                                            </p>
                                            <p
                                                class="mt-0.5 text-[10px] text-slate-600"
                                            >
                                                Rekayasa &amp; Teknologi
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. Tenaga Ahli (Tengah Bawah) -->
                            <div class="flex justify-center pt-1.5">
                                <div
                                    class="min-w-[210px] rounded-2xl border border-sky-200/80 bg-white px-8 py-3 text-center shadow-lg transition duration-300 hover:-translate-y-0.5 sm:min-w-[240px]"
                                >
                                    <p
                                        class="font-display text-xs font-extrabold uppercase tracking-wider text-brand-navy sm:text-sm"
                                    >
                                        Tenaga Ahli
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-600">
                                        Peneliti, Akademisi &amp; Konsultan
                                    </p>
                                </div>
                            </div>

                            <!-- Konektor Vertikal Tenaga Ahli -> Tim Pendukung -->
                            <div class="flex justify-center">
                                <div
                                    aria-hidden="true"
                                    class="relative h-7 w-[2px] bg-sky-300/80 sm:h-8"
                                >
                                    <span
                                        class="absolute -top-1 left-1/2 h-2 w-2 -translate-x-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                    />
                                    <span
                                        class="absolute -bottom-1 left-1/2 h-2 w-2 -translate-x-1/2 rounded-full border-2 border-sky-300 bg-[#0B2A6B]"
                                    />
                                </div>
                            </div>

                            <!-- 3. Tim Pendukung (Paling Bawah) -->
                            <div class="flex justify-center pt-1">
                                <div
                                    class="min-w-[210px] rounded-2xl border border-sky-200/70 bg-[#EEF5FF] px-8 py-3 text-center shadow-lg transition duration-300 hover:-translate-y-0.5 hover:bg-white sm:min-w-[240px]"
                                >
                                    <p
                                        class="font-display text-xs font-extrabold uppercase tracking-wider text-brand-navy sm:text-sm"
                                    >
                                        Tim Pendukung
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-600">
                                        Dukungan Riset &amp; Pelaksanaan Proyek
                                    </p>
                                </div>
                            </div>
                        </div>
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
                </div>
            </section>
        </div>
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
