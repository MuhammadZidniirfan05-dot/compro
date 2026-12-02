<script setup>
import { nextTick, onMounted, onUnmounted, ref } from "vue";
import { Link } from "@inertiajs/vue3";

defineProps({
    eyebrow: {
        type: String,
        default: "",
    },
    title: {
        type: String,
        required: true,
    },
    titleItalic: {
        type: String,
        default: "",
    },
    subtitle: {
        type: String,
        default: "",
    },
    viewAllHref: {
        type: String,
        default: "",
    },
    viewAllLabel: {
        type: String,
        default: "Lihat Semua",
    },
    bgClass: {
        type: String,
        default: "bg-white",
    },
});

const sectionRef = ref(null);
const viewportRef = ref(null);
const trackRef = ref(null);

const isDesktop = ref(false);
const maxTranslateX = ref(0);
const translateX = ref(0);
const sectionHeightPx = ref(null);
const scrollProgress = ref(0);

let rafId = null;
let resizeObserver = null;

function measure() {
    if (typeof window === "undefined") return;

    const desktop =
        window.innerWidth >= 1024 &&
        !window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    isDesktop.value = desktop;

    if (!desktop || !viewportRef.value || !trackRef.value) {
        maxTranslateX.value = 0;
        translateX.value = 0;
        sectionHeightPx.value = null;
        return;
    }

    const viewportWidth = viewportRef.value.clientWidth;
    const trackWidth = trackRef.value.scrollWidth;
    const distance = Math.max(0, trackWidth - viewportWidth);

    maxTranslateX.value = distance;

    if (distance > 16) {
        const stageHeight = Math.max(480, window.innerHeight - 84);
        sectionHeightPx.value = Math.round(stageHeight + distance);
    } else {
        sectionHeightPx.value = null;
    }

    updateScrollPosition();
}

function updateScrollPosition() {
    rafId = null;

    if (!isDesktop.value || !sectionRef.value || maxTranslateX.value <= 0) {
        translateX.value = 0;
        scrollProgress.value = 0;
        return;
    }

    const navOffset = 84;
    const rect = sectionRef.value.getBoundingClientRect();
    const stageHeight = Math.max(480, window.innerHeight - navOffset);
    const scrollableDistance = sectionRef.value.offsetHeight - stageHeight;

    if (scrollableDistance <= 0) {
        translateX.value = 0;
        scrollProgress.value = 0;
        return;
    }

    const scrolled = Math.min(
        scrollableDistance,
        Math.max(0, navOffset - rect.top),
    );
    const ratio = scrolled / scrollableDistance;

    scrollProgress.value = ratio * 100;
    translateX.value = ratio * maxTranslateX.value;
}

function onWindowScroll() {
    if (rafId !== null) return;
    rafId = window.requestAnimationFrame(updateScrollPosition);
}

function stepHorizontal(direction) {
    if (isDesktop.value && sectionRef.value && maxTranslateX.value > 0) {
        window.scrollBy({
            top: direction * 390,
            behavior: "smooth",
        });
        return;
    }

    if (viewportRef.value) {
        viewportRef.value.scrollBy({
            left: direction * 340,
            behavior: "smooth",
        });
    }
}

function onMobileScroll() {
    if (isDesktop.value || !viewportRef.value) return;
    const el = viewportRef.value;
    const max = el.scrollWidth - el.clientWidth;
    scrollProgress.value = max > 0 ? (el.scrollLeft / max) * 100 : 0;
}

onMounted(async () => {
    await nextTick();
    measure();

    if (typeof ResizeObserver !== "undefined" && trackRef.value) {
        resizeObserver = new ResizeObserver(measure);
        resizeObserver.observe(trackRef.value);
    }

    window.addEventListener("scroll", onWindowScroll, { passive: true });
    window.addEventListener("resize", measure, { passive: true });
});

onUnmounted(() => {
    resizeObserver?.disconnect();
    window.removeEventListener("scroll", onWindowScroll);
    window.removeEventListener("resize", measure);
    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
    }
});
</script>

<template>
    <section
        ref="sectionRef"
        class="relative z-20"
        :class="bgClass"
        :style="
            isDesktop && sectionHeightPx
                ? { height: `${sectionHeightPx}px` }
                : {}
        "
    >
        <!-- Sticky Stage tepat di bawah Navbar 84px -->
        <div
            class="flex flex-col justify-center overflow-x-clip py-14 sm:py-16 lg:sticky lg:top-[84px] lg:h-[calc(100vh-84px)] lg:py-0"
        >
            <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
                <!-- Editorial Header (Mixed Sans + Italic Serif) -->
                <div
                    class="mb-9 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"
                >
                    <div class="max-w-2xl">
                        <p
                            v-if="eyebrow"
                            class="text-xs font-medium text-brand-blue"
                        >
                            {{ eyebrow }}
                        </p>
                        <h2
                            class="mt-2 text-3xl font-bold tracking-[-0.025em] text-brand-navy sm:text-4xl"
                        >
                            {{ title }}
                            <span
                                v-if="titleItalic"
                                class="font-editorial-italic text-[1.12em] text-brand-blue"
                            >
                                {{ titleItalic }}
                            </span>
                        </h2>
                        <p
                            v-if="subtitle"
                            class="mt-2.5 text-[15px] leading-relaxed text-ink-muted"
                        >
                            {{ subtitle }}
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-3 self-start sm:self-end">
                        <Link
                            v-if="viewAllHref"
                            :href="viewAllHref"
                            class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-navy shadow-2xs transition hover:border-brand-blue hover:text-brand-blue"
                        >
                            <span>{{ viewAllLabel }}</span>
                            <span>→</span>
                        </Link>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                aria-label="Geser ke kiri"
                                @click="stepHorizontal(-1)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-brand-navy shadow-2xs transition hover:border-brand-navy hover:bg-brand-navy hover:text-white active:translate-y-px"
                            >
                                <svg
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 19l-7-7 7-7"
                                    />
                                </svg>
                            </button>
                            <button
                                type="button"
                                aria-label="Geser ke kanan"
                                @click="stepHorizontal(1)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-brand-navy shadow-2xs transition hover:border-brand-navy hover:bg-brand-navy hover:text-white active:translate-y-px"
                            >
                                <svg
                                    class="h-4 w-4"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 5l7 7-7 7"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Viewport Horizontal -->
                <div
                    ref="viewportRef"
                    @scroll.passive="onMobileScroll"
                    class="no-scrollbar overflow-x-auto pb-4 lg:overflow-hidden"
                >
                    <div
                        ref="trackRef"
                        class="flex w-max gap-6 will-change-transform"
                        :style="
                            isDesktop
                                ? {
                                      transform: `translate3d(${-translateX}px, 0, 0)`,
                                  }
                                : {}
                        "
                    >
                        <slot />
                    </div>
                </div>

                <!-- Slim Progress Bar -->
                <div class="mt-4 flex items-center gap-4">
                    <div
                        class="h-1 flex-1 overflow-hidden rounded-full bg-slate-200/80"
                    >
                        <div
                            class="h-full rounded-full bg-brand-blue transition-all duration-100"
                            :style="{
                                width: `${Math.max(12, scrollProgress)}%`,
                            }"
                        />
                    </div>
                    <span class="shrink-0 text-xs font-medium text-slate-400">
                        {{ Math.round(scrollProgress) }}%
                    </span>
                </div>
            </div>
        </div>
    </section>
</template>
