<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";

defineProps({
    title: { type: String, default: "Detail Berita" },
    news: { type: Object, required: true },
    relatedNews: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <article class="mx-auto max-w-4xl px-5 py-12 sm:px-8">
            <p class="text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                <Link href="/berita" class="hover:text-brand-blue">Berita</Link>
                / {{ news.title }}
            </p>
            <h1 class="mt-3 text-3xl font-bold text-brand-navy">
                {{ news.title }}
            </h1>
            <p v-if="news.excerpt" class="mt-4 text-base text-slate-600">
                {{ news.excerpt }}
            </p>
            <div
                v-if="news.content"
                class="mt-6 space-y-4 text-sm leading-relaxed text-slate-700"
                v-html="news.content"
            />
        </article>
    </PublicLayout>
</template>
