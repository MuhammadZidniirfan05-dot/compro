<script setup>
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";

import PublicLayout from "../../../layouts/PublicLayout.vue";

const props = defineProps({
    title: { type: String, default: "Project Teknologi" },
    projects: { type: Object, default: () => ({ data: [], links: [] }) },
    filters: { type: Object, default: () => ({ search: "" }) },
});

const search = ref(props.filters?.search || "");

function submitSearch() {
    router.get(
        "/project-teknologi",
        search.value.trim() ? { search: search.value.trim() } : {},
        { preserveState: true },
    );
}
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <section class="mx-auto max-w-6xl px-5 py-12 sm:px-8">
            <div class="border-b border-slate-200 pb-6">
                <p class="text-xs font-medium text-slate-500">
                    <Link href="/" class="hover:text-brand-blue">Beranda</Link>
                    / {{ title }}
                </p>
                <h1 class="mt-2 text-3xl font-bold text-brand-navy">
                    {{ title }}
                </h1>
                <form @submit.prevent="submitSearch" class="mt-4 flex max-w-md gap-2">
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari project teknologi..."
                        class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
                    />
                    <button
                        type="submit"
                        class="rounded-lg bg-brand-navy px-4 py-2 text-sm font-semibold text-white"
                    >
                        Cari
                    </button>
                </form>
            </div>

            <div
                v-if="projects.data?.length"
                class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
            >
                <Link
                    v-for="item in projects.data"
                    :key="item.id"
                    :href="`/project-teknologi/${item.slug}`"
                    class="rounded-xl border border-slate-200 bg-white p-5 transition hover:border-brand-blue"
                >
                    <h2 class="text-base font-bold text-brand-navy">
                        {{ item.title }}
                    </h2>
                    <p
                        v-if="item.excerpt"
                        class="mt-2 line-clamp-3 text-sm text-slate-600"
                    >
                        {{ item.excerpt }}
                    </p>
                </Link>
            </div>
            <p v-else class="mt-8 text-sm text-slate-500">
                Belum ada project teknologi yang ditayangkan.
            </p>
        </section>
    </PublicLayout>
</template>
