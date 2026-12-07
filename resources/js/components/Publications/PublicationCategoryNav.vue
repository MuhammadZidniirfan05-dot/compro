<script setup>
import { router } from "@inertiajs/vue3";
import { ref, watch } from "vue";

const props = defineProps({
    activeChannel: {
        type: String,
        required: true, // 'publikasi' | 'berita' | 'project-it' | 'project-teknologi'
    },
    title: {
        type: String,
        required: true,
    },
    accentWord: {
        type: String,
        default: "",
    },
    eyebrow: {
        type: String,
        default: "Publikasi BATANI",
    },
    subtitle: {
        type: String,
        default: "",
    },
    searchPlaceholder: {
        type: String,
        default: "Cari...",
    },
    initialSearch: {
        type: String,
        default: "",
    },
    availableYears: {
        type: Array,
        default: () => [],
    },
    initialYear: {
        type: [Number, String],
        default: null,
    },
    totalCount: {
        type: Number,
        default: null,
    },
    searchEndpoint: {
        type: String,
        required: true,
    },
});

const search = ref(props.initialSearch || "");
const selectedYear = ref(props.initialYear ? String(props.initialYear) : "");

watch(
    () => props.initialSearch,
    (val) => {
        search.value = val || "";
    },
);

watch(
    () => props.initialYear,
    (val) => {
        selectedYear.value = val ? String(val) : "";
    },
);

function buildParams(nextSearch = search.value, nextYear = selectedYear.value) {
    const params = {};
    const q = (nextSearch || "").trim();
    const y = (nextYear || "").trim();

    if (q) params.search = q;
    if (y) params.year = y;

    return params;
}

function submitSearch() {
    router.get(props.searchEndpoint, buildParams(), {
        preserveState: true,
        preserveScroll: true,
    });
}

function clearSearch() {
    search.value = "";
    router.get(props.searchEndpoint, buildParams("", selectedYear.value), {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <section
        class="border-b border-slate-200/80 bg-gradient-to-b from-[#F2F7FD] to-white pb-6 pt-7 sm:pb-7 sm:pt-9"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <!-- Header & Pencarian -->
            <div
                class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between"
            >
                <div class="max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-blue"
                        >
                            {{ eyebrow }}
                        </p>
                        <span
                            v-if="totalCount !== null"
                            class="rounded-full border border-brand-blue/20 bg-white px-2.5 py-0.5 font-display text-[10px] font-bold tracking-[0.14em] text-brand-blue"
                        >
                            {{ totalCount }} ITEM
                        </span>
                    </div>
                    <h1
                        class="mt-1.5 text-3xl font-extrabold tracking-[-0.03em] text-brand-navy sm:text-4xl lg:text-[44px]"
                    >
                        <template v-if="accentWord">
                            {{ title.replace(accentWord, "").trim() }}
                            <span
                                class="font-editorial-italic font-normal text-brand-blue"
                                >{{ accentWord }}</span
                            >
                        </template>
                        <template v-else>{{ title }}</template>
                    </h1>
                    <p
                        v-if="subtitle"
                        class="mt-2 text-sm leading-relaxed text-ink-muted"
                    >
                        {{ subtitle }}
                    </p>
                </div>

                <form
                    @submit.prevent="submitSearch"
                    class="flex w-full max-w-md items-center gap-2"
                >
                    <div class="relative flex-1">
                        <input
                            v-model="search"
                            type="search"
                            :placeholder="searchPlaceholder"
                            class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-4 pr-9 text-sm text-brand-navy shadow-2xs outline-none transition placeholder:text-slate-400 focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
                        />
                        <button
                            v-if="search"
                            type="button"
                            @click="clearSearch"
                            aria-label="Hapus pencarian"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400 hover:text-brand-navy"
                        >
                            ✕
                        </button>
                    </div>
                    <button
                        type="submit"
                        class="btn-pill-navy shrink-0 rounded-full px-5 py-2.5 text-xs font-semibold text-white transition active:translate-y-px"
                    >
                        Cari
                    </button>
                </form>
            </div>
        </div>
    </section>
</template>
