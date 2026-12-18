<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";
import SafeHtml from "../../../components/SafeHtml.vue";
import ShareButtons from "../../../components/Publications/ShareButtons.vue";
import { mediaUrl, safeHttpUrl } from "../../../utils/media";

const props = defineProps({
    title: { type: String, default: "Detail Project Teknologi" },
    project: { type: Object, required: true },
    relatedProjects: { type: Array, default: () => [] },
    developmentStatuses: { type: Object, default: () => ({}) },
});

function statusLabel(status) {
    if (!status) return "";
    return props.developmentStatuses?.[status] || status;
}
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <section
            class="border-b border-slate-200/80 bg-gradient-to-b from-[#F2F7FD] to-white pb-8 pt-7 sm:pb-10 sm:pt-9"
        >
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <nav
                    class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500"
                    aria-label="Breadcrumb"
                >
                    <Link href="/" class="transition hover:text-brand-blue"
                        >Beranda</Link
                    >
                    <span>/</span>
                    <Link
                        href="/project-teknologi"
                        class="transition hover:text-brand-blue"
                        >Project Teknologi</Link
                    >
                    <span>/</span>
                    <span class="line-clamp-1 font-semibold text-brand-navy">{{
                        project.title
                    }}</span>
                </nav>

                <div class="mt-5 flex flex-wrap items-center gap-2.5">
                    <span
                        v-if="statusLabel(project.development_status)"
                        class="rounded-full bg-brand-ice px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                    >
                        {{ statusLabel(project.development_status) }}
                    </span>
                    <span
                        v-if="project.location"
                        class="rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600"
                    >
                        Lokasi: {{ project.location }}
                    </span>
                    <span
                        v-if="project.client"
                        class="rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600"
                    >
                        Mitra: {{ project.client }}
                    </span>
                </div>

                <h1
                    class="mt-3 text-2xl font-extrabold leading-tight tracking-[-0.03em] text-brand-navy sm:text-4xl"
                >
                    {{ project.title }}
                </h1>

                <p
                    v-if="project.excerpt"
                    class="mt-3 max-w-3xl text-sm leading-relaxed text-ink-muted sm:text-base"
                >
                    {{ project.excerpt }}
                </p>

                <div
                    v-if="
                        safeHttpUrl(project.video_url) ||
                        safeHttpUrl(project.project_url)
                    "
                    class="mt-5 flex flex-wrap gap-3"
                >
                    <a
                        v-if="safeHttpUrl(project.video_url)"
                        :href="safeHttpUrl(project.video_url)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white"
                    >
                        <span>Tonton Video Dokumentasi</span>
                        <span>↗</span>
                    </a>
                    <a
                        v-if="safeHttpUrl(project.project_url)"
                        :href="safeHttpUrl(project.project_url)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-5 py-2.5 text-xs font-semibold text-brand-navy transition hover:border-brand-blue hover:text-brand-blue"
                    >
                        <span>Tautan Proyek</span>
                        <span>↗</span>
                    </a>
                </div>
            </div>
        </section>

        <article class="mx-auto max-w-5xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <div
                v-if="mediaUrl(project.thumbnail)"
                class="mb-8 overflow-hidden rounded-[22px] border border-slate-200/80 bg-brand-mist p-2 shadow-ambient"
            >
                <div class="aspect-[16/9] overflow-hidden rounded-[16px]">
                    <img
                        :src="mediaUrl(project.thumbnail)"
                        :alt="project.title"
                        class="h-full w-full object-cover"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div class="lg:col-span-8">
                    <h2 class="text-lg font-bold text-brand-navy sm:text-xl">
                        Deskripsi &amp; Implementasi Lapangan
                    </h2>
                    <SafeHtml
                        v-if="project.description"
                        :content="project.description"
                        class="mt-4 space-y-4 text-[15px] leading-relaxed text-slate-700 [&>h2]:mt-6 [&>h2]:text-lg [&>h2]:font-bold [&>h2]:text-brand-navy [&>ol]:list-decimal [&>ol]:space-y-2 [&>ol]:pl-5 [&>ul]:list-disc [&>ul]:space-y-2 [&>ul]:pl-5"
                    />

                    <div
                        v-if="project.specifications"
                        class="mt-7 rounded-[20px] border border-brand-blue/15 bg-brand-mist/50 p-5 sm:p-6"
                    >
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand-blue"
                        >
                            Spesifikasi Teknis
                        </p>
                        <SafeHtml
                            :content="project.specifications"
                            class="mt-2.5 space-y-2 text-sm leading-relaxed text-slate-700 [&>ul]:list-disc [&>ul]:pl-5"
                        />
                    </div>
                </div>

                <aside class="space-y-4 lg:col-span-4">
                    <div
                        v-if="
                            Array.isArray(project.technologies) &&
                            project.technologies.length
                        "
                        class="rounded-[20px] border border-slate-200/80 bg-surface p-5"
                    >
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand-blue"
                        >
                            Komponen &amp; Teknologi
                        </p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span
                                v-for="tech in project.technologies"
                                :key="tech"
                                class="rounded-full border border-brand-blue/15 bg-white px-3 py-1 text-xs font-semibold text-brand-navy"
                            >
                                {{ tech }}
                            </span>
                        </div>
                    </div>
                </aside>
            </div>

            <div
                v-if="Array.isArray(project.gallery) && project.gallery.length"
                class="mt-10"
            >
                <h2 class="text-lg font-bold text-brand-navy">
                    Galeri Dokumentasi
                </h2>
                <div
                    class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <div
                        v-for="(img, idx) in project.gallery"
                        :key="idx"
                        class="aspect-[16/10] overflow-hidden rounded-[16px] border border-slate-200/80 bg-brand-mist"
                    >
                        <img
                            :src="mediaUrl(img)"
                            :alt="`${project.title} ${idx + 1}`"
                            loading="lazy"
                            class="h-full w-full object-cover"
                        />
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-4 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    href="/project-teknologi"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-brand-blue transition hover:text-brand-navy"
                >
                    <span>←</span>
                    <span>Kembali ke Daftar Project Teknologi</span>
                </Link>

                <ShareButtons :title="project.title" />
            </div>
        </article>

        <section
            v-if="relatedProjects.length"
            class="border-t border-slate-100 bg-surface/60 py-10 sm:py-12"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-xl font-bold text-brand-navy sm:text-2xl">
                    Project Teknologi Lainnya
                </h2>
                <div
                    class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="item in relatedProjects"
                        :key="item.id"
                        :href="`/project-teknologi/${item.slug}`"
                        class="group flex flex-col overflow-hidden rounded-[20px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-ambient"
                    >
                        <div
                            v-if="mediaUrl(item.thumbnail)"
                            class="mb-3 aspect-[16/10] overflow-hidden rounded-[14px] bg-brand-mist"
                        >
                            <img
                                :src="mediaUrl(item.thumbnail)"
                                :alt="item.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]"
                            />
                        </div>
                        <h3
                            class="line-clamp-2 text-base font-bold text-brand-navy group-hover:text-brand-blue"
                        >
                            {{ item.title }}
                        </h3>
                        <p
                            v-if="item.excerpt"
                            class="mt-1.5 line-clamp-2 flex-1 text-xs leading-relaxed text-ink-muted"
                        >
                            {{ item.excerpt }}
                        </p>
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
