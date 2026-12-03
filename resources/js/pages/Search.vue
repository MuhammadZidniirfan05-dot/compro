<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";

import PublicLayout from "../layouts/PublicLayout.vue";

const props = defineProps({
    title: { type: String, default: "Pencarian" },
    keyword: { type: String, default: "" },
    results: { type: Array, default: () => [] },
    totalShown: { type: Number, default: 0 },
});

const query = ref(props.keyword || "");

function submitSearch() {
    router.get(
        "/search",
        query.value.trim() ? { q: query.value.trim() } : {},
        { preserveState: true },
    );
}
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <section class="mx-auto max-w-5xl px-5 py-12 sm:px-8">
            <p class="text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                {{ title }}
            </p>
            <h1 class="mt-2 text-3xl font-bold text-brand-navy">{{ title }}</h1>

            <form @submit.prevent="submitSearch" class="mt-4 flex max-w-lg gap-2">
                <input
                    v-model="query"
                    type="search"
                    placeholder="Cari publikasi, berita, project IT, atau teknologi..."
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
                />
                <button
                    type="submit"
                    class="rounded-lg bg-brand-navy px-4 py-2 text-sm font-semibold text-white"
                >
                    Cari
                </button>
            </form>

            <div v-if="results.length" class="mt-8 space-y-3">
                <Link
                    v-for="(item, idx) in results"
                    :key="idx"
                    :href="item.url || '#'"
                    class="block rounded-xl border border-slate-200 bg-white p-4 transition hover:border-brand-blue"
                >
                    <p class="text-xs font-semibold text-brand-blue">
                        {{ item.type || "Konten" }}
                    </p>
                    <h2 class="mt-1 text-base font-bold text-brand-navy">
                        {{ item.title }}
                    </h2>
                    <p
                        v-if="item.excerpt"
                        class="mt-1 line-clamp-2 text-sm text-slate-600"
                    >
                        {{ item.excerpt }}
                    </p>
                </Link>
            </div>
            <p v-else class="mt-8 text-sm text-slate-500">
                {{
                    keyword
                        ? `Tidak ada hasil ditemukan untuk "${keyword}".`
                        : "Masukkan kata kunci untuk mencari konten."
                }}
            </p>
        </section>
    </PublicLayout>
</template>
