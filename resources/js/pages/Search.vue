<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";

import PublicLayout from "../layouts/PublicLayout.vue";

const props = defineProps({
    title: { type: String, default: "Pencarian" },
    keyword: { type: String, default: "" },
    results: { type: Array, default: () => [] },
    totalShown: { type: Number, default: 0 },
});

const query = ref(props.keyword || "");
const selectedCategory = ref("all");

watch(
    () => props.keyword,
    (newVal) => {
        query.value = newVal || "";
        selectedCategory.value = "all";
    },
);

const categories = computed(() => {
    const map = new Map();
    for (const item of props.results) {
        const key = item.type || "other";
        const label = item.typeLabel || item.type || "Konten";
        if (!map.has(key)) {
            map.set(key, { key, label, count: 0 });
        }
        map.get(key).count += 1;
    }
    return Array.from(map.values());
});

const filteredResults = computed(() => {
    if (selectedCategory.value === "all") {
        return props.results;
    }
    return props.results.filter(
        (item) => (item.type || "other") === selectedCategory.value,
    );
});

const isTooShort = computed(
    () =>
        props.keyword.trim().length > 0 && props.keyword.trim().length < 2,
);

function submitSearch() {
    const trimmed = query.value.trim();
    router.get(
        "/search",
        trimmed ? { q: trimmed } : {},
        { preserveState: true },
    );
}
</script>

<template>
    <Head :title="keyword ? `Pencarian: ${keyword}` : title" />

    <PublicLayout>
        <section class="mx-auto max-w-5xl px-5 py-12 sm:px-8">
            <p class="text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                {{ title }}
            </p>
            <h1 class="mt-2 font-display text-3xl font-extrabold text-brand-navy">
                {{ title }}
            </h1>
            <p class="mt-1.5 text-sm text-slate-600">
                Cari berita, publikasi riset, project IT, teknologi, tim ahli, hingga profil perusahaan.
            </p>

            <form
                @submit.prevent="submitSearch"
                class="mt-6 flex max-w-2xl gap-2"
            >
                <input
                    v-model="query"
                    type="search"
                    maxlength="100"
                    placeholder="Ketik kata kunci (min. 2 karakter)..."
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-brand-navy placeholder:text-slate-400 focus:border-brand-blue focus:outline-none focus:ring-2 focus:ring-brand-blue/15"
                />
                <button
                    type="submit"
                    class="shrink-0 rounded-xl bg-brand-navy px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-blue"
                >
                    Cari
                </button>
            </form>

            <!-- Ringkasan & Filter Kategori -->
            <div v-if="results.length" class="mt-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-slate-600">
                        Ditemukan
                        <span class="font-bold text-brand-navy">{{
                            results.length
                        }}</span>
                        hasil untuk
                        <span class="font-semibold text-brand-blue"
                            >"{{ keyword }}"</span
                        >
                    </p>
                </div>

                <div
                    v-if="categories.length > 1"
                    class="flex flex-wrap gap-2"
                >
                    <button
                        type="button"
                        @click="selectedCategory = 'all'"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                        :class="
                            selectedCategory === 'all'
                                ? 'bg-brand-navy text-white'
                                : 'border border-slate-200 bg-white text-slate-600 hover:border-brand-blue/40 hover:text-brand-navy'
                        "
                    >
                        Semua ({{ results.length }})
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.key"
                        type="button"
                        @click="selectedCategory = cat.key"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                        :class="
                            selectedCategory === cat.key
                                ? 'bg-brand-navy text-white'
                                : 'border border-slate-200 bg-white text-slate-600 hover:border-brand-blue/40 hover:text-brand-navy'
                        "
                    >
                        {{ cat.label }} ({{ cat.count }})
                    </button>
                </div>

                <div class="space-y-3 pt-1">
                    <Link
                        v-for="(item, idx) in filteredResults"
                        :key="`${item.type}-${idx}`"
                        :href="item.url || '#'"
                        class="group flex items-start justify-between gap-4 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-blue/40 hover:shadow-ambient"
                    >
                        <div class="min-w-0 flex-1">
                            <span
                                class="inline-block rounded-full bg-brand-ice px-2.5 py-0.5 text-[11px] font-bold text-brand-blue"
                            >
                                {{ item.typeLabel || item.type || "Konten" }}
                            </span>
                            <h2
                                class="mt-2 text-base font-bold text-brand-navy transition group-hover:text-brand-blue sm:text-lg"
                            >
                                {{ item.title }}
                            </h2>
                            <p
                                v-if="item.description || item.excerpt"
                                class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-slate-600"
                            >
                                {{ item.description || item.excerpt }}
                            </p>
                        </div>
                        <span
                            class="mt-1 shrink-0 text-sm font-semibold text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-brand-blue"
                        >
                            →
                        </span>
                    </Link>
                </div>
            </div>

            <div
                v-else
                class="mt-8 rounded-2xl border border-slate-200/80 bg-[#F8FAFD] p-6 text-sm text-slate-600"
            >
                <template v-if="isTooShort">
                    Masukkan minimal <strong>2 karakter</strong> untuk memulai pencarian.
                </template>
                <template v-else-if="keyword">
                    Tidak ada hasil ditemukan untuk
                    <strong class="text-brand-navy">"{{ keyword }}"</strong>. Coba gunakan kata kunci lain yang lebih umum.
                </template>
                <template v-else>
                    Masukkan kata kunci pada kolom di atas untuk mencari konten di seluruh website.
                </template>
            </div>
        </section>
    </PublicLayout>
</template>
