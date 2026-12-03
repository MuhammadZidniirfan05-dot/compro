<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";

defineProps({
    title: { type: String, default: "Detail Project Teknologi" },
    project: { type: Object, required: true },
    relatedProjects: { type: Array, default: () => [] },
});
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <article class="mx-auto max-w-4xl px-5 py-12 sm:px-8">
            <p class="text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                <Link href="/project-teknologi" class="hover:text-brand-blue"
                    >Project Teknologi</Link
                >
                / {{ project.title }}
            </p>
            <h1 class="mt-3 text-3xl font-bold text-brand-navy">
                {{ project.title }}
            </h1>
            <p v-if="project.location" class="mt-2 text-sm text-slate-500">
                Lokasi: {{ project.location }}
            </p>
            <p v-if="project.excerpt" class="mt-4 text-base text-slate-600">
                {{ project.excerpt }}
            </p>
            <div
                v-if="project.content"
                class="mt-6 space-y-4 text-sm leading-relaxed text-slate-700"
                v-html="project.content"
            />
        </article>
    </PublicLayout>
</template>
