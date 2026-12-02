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
const scrollProgress = ref(0);

let lastScrollY = 0;
let rafId = null;
let resizeObserver = null;

function syncProgress() {
    if (!viewportRef.value) return;
    const el = viewportRef.value;
    const max = el.scrollWidth - el.clientWidth;
    scrollProgress.value =
        max > 1 ? Math.min(100, Math.max(0, (el.scrollLeft / max) * 100)) : 0;
}

function applyVerticalDrift() {
    rafId = null;

    if (
        typeof window === "undefined" ||
        !sectionRef.value ||
        !viewportRef.value
    ) {
        return;
    }

    const currentScrollY = window.scrollY;
    const deltaY = currentScrollY - lastScrollY;
    lastScrollY = currentScrollY;

    if (
        deltaY === 0 ||
        window.matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
        return;
    }

    const rect = sectionRef.value.getBoundingClientRect();
    const isVisible = rect.bottom > 84 && rect.top < window.innerHeight;
    if (!isVisible) return;

    const el = viewportRef.value;
    const max = el.scrollWidth - el.clientWidth;
    if (max <= 1) return;

    // Geser horizontal secara pelan mengikuti arah scroll vertikal halaman
    // tanpa menahan scroll ke bawah/atas.
    el.scrollLeft = Math.min(max, Math.max(0, el.scrollLeft + deltaY * 0.22));
    syncProgress();
}

function onWindowScroll() {
    if (rafId !== null) return;
    rafId = window.requestAnimationFrame(applyVerticalDrift);
}

function stepHorizontal(direction) {
    if (!viewportRef.value) return;
    viewportRef.value.scrollBy({
        left: direction * 320,
        behavior: "smooth",
    });
}

onMounted(async () => {
    await nextTick();
    lastScrollY = typeof window !== "undefined" ? window.scrollY : 0;
    syncProgress();

    if (typeof ResizeObserver !== "undefined" && trackRef.value) {
        resizeObserver = new ResizeObserver(syncProgress);
        resizeObserver.observe(trackRef.value);
    }

    window.addEventListener("scroll", onWindowScroll, { passive: true });
    window.addEventListener("resize", syncProgress, { passive: true });
});

onUnmounted(() => {
    resizeObserver?.disconnect();
    window.removeEventListener("scroll", onWindowScroll);
    window.removeEventListener("resize", syncProgress);
    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
    }
});
</script>

<template>
    <section
        ref="sectionRef"
        class="relative z-20 py-8 sm:py-10 lg:py-12"
        :class="bgClass"
    >
        <div class="mx-auto w-full max-w-7xl px-5 sm:px-8">
            <!-- Editorial Header (Eyebrow + Mixed Sans & Italic Serif) -->
            <div
                class="mb-9 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"
            >
                <div class="max-w-2xl">
                    <p
                        v-if="eyebrow"
                        class="inline-flex items-center gap-2.5 text-[11px] font-bold uppercase tracking-[0.16em] text-brand-blue"
                    >
                        <span
                            class="h-[2px] w-5 rounded-full bg-brand-blue/60"
                        />
                        <span>{{ eyebrow }}</span>
                    </p>
                    <h2
                        class="mt-2.5 text-3xl font-extrabold tracking-[-0.025em] text-brand-navy sm:text-[38px] sm:leading-[1.12]"
                    >
                        {{ title }}
                        <span
                            v-if="titleItalic"
                            class="font-editorial-italic text-[1.06em] font-normal tracking-normal text-brand-blue"
                        >
                            {{ titleItalic }}
                        </span>
                    </h2>
                    <p
                        v-if="subtitle"
                        class="mt-3 max-w-xl text-[15px] leading-relaxed text-ink-muted"
                    >
                        {{ subtitle }}
                    </p>
                </div>

                <div
                    class="flex shrink-0 items-center gap-3 self-start sm:self-end"
                >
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

            <!-- Viewport Horizontal (Bisa digulir ke samping langsung + ikut bergulir pelan saat scroll vertikal) -->
            <div
                ref="viewportRef"
                @scroll.passive="syncProgress"
                class="no-scrollbar overflow-x-auto pb-4"
            >
                <div ref="trackRef" class="flex w-max gap-6">
                    <slot />
                </div>
            </div>

            <!-- Slim Progress Bar -->
            <div class="mt-4">
                <div
                    class="h-1 w-full overflow-hidden rounded-full bg-slate-200/80"
                >
                    <div
                        class="h-full rounded-full bg-brand-blue transition-all duration-150"
                        :style="{
                            width: `${Math.max(12, scrollProgress)}%`,
                        }"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
