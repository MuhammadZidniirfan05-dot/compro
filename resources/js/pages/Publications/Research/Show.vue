<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";

defineProps({
    title: { type: String, default: "Detail Publikasi Riset" },
    publication: { type: Object, required: true },
    relatedPublications: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <article class="mx-auto max-w-4xl px-5 py-12 sm:px-8">
            <p class="text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                <Link href="/publikasi" class="hover:text-brand-blue"
                    >Publikasi Riset</Link
                >
                / {{ publication.title }}
            </p>
            <h1 class="mt-3 text-3xl font-bold text-brand-navy">
                {{ publication.title }}
            </h1>
            <p v-if="publication.authors" class="mt-2 text-sm text-slate-500">
                Penulis: {{ publication.authors }}
            </p>
            <p
                v-if="publication.abstract"
                class="mt-6 rounded-xl bg-slate-50 p-4 text-sm leading-relaxed text-slate-700"
            >
                {{ publication.abstract }}
            </p>
            <div
                v-if="publication.content"
                class="mt-6 space-y-4 text-sm leading-relaxed text-slate-700"
                v-html="publication.content"
            />
            <div v-if="publication.document_path" class="mt-6">
                <a
                    :href="`/publikasi/${publication.slug}/unduh`"
                    class="inline-flex rounded-lg bg-brand-navy px-4 py-2 text-sm font-semibold text-white"
                >
                    Unduh Dokumen
                </a>
            </div>
        </article>
    </PublicLayout>
</template>
