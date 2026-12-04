<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";
import PublicationCategoryNav from "../../../components/Publications/PublicationCategoryNav.vue";
import PaginationLinks from "../../../components/Publications/PaginationLinks.vue";
import { mediaUrl } from "../../../utils/media";

defineProps({
    title: { type: String, default: "Project IT" },
    projects: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    filters: { type: Object, default: () => ({ search: "" }) },
});

function formatDate(dateString) {
    if (!dateString) return "";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return "";
    return new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    }).format(date);
}

function techList(technologies) {
    if (!Array.isArray(technologies)) return [];
    return technologies.slice(0, 3);
}
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <PublicationCategoryNav
            active-channel="project-it"
            title="Project IT"
            accent-word="IT"
            eyebrow="Sistem Informasi & Perangkat Lunak"
            subtitle="Portofolio pengembangan platform digital, aplikasi web, sistem analitik data, dan integrasi API."
            search-placeholder="Cari proyek, klien, atau teknologi..."
            :initial-search="filters?.search || ''"
            :total-count="projects.total ?? projects.data?.length ?? 0"
            search-endpoint="/project-it"
        />

        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
            <div
                v-if="projects.data?.length"
                class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6"
            >
                <Link
                    v-for="item in projects.data"
                    :key="item.id"
                    :href="`/project-it/${item.slug}`"
                    class="group flex flex-col overflow-hidden rounded-[22px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-ambient"
                >
                    <div
                        class="relative aspect-[16/10] overflow-hidden rounded-[16px] bg-brand-mist"
                    >
                        <img
                            v-if="mediaUrl(item.thumbnail)"
                            :src="mediaUrl(item.thumbnail)"
                            :alt="item.title"
                            loading="lazy"
                            class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-navy to-brand-blue p-5 text-xs font-bold uppercase tracking-[0.16em] text-sky-200"
                        >
                            Project IT
                        </div>

                        <span
                            v-if="
                                formatDate(
                                    item.completed_at ||
                                        item.published_at ||
                                        item.started_at,
                                )
                            "
                            class="absolute left-3 top-3 rounded-full bg-brand-navy/85 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm"
                        >
                            {{
                                formatDate(
                                    item.completed_at ||
                                        item.published_at ||
                                        item.started_at,
                                )
                            }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col px-2 pb-2 pt-3.5">
                        <p
                            v-if="item.client"
                            class="line-clamp-1 text-center text-[11px] font-semibold text-brand-blue"
                        >
                            Mitra: {{ item.client }}
                        </p>
                        <h2
                            class="mt-1 line-clamp-2 text-[16px] font-bold leading-snug tracking-[-0.01em] text-brand-navy transition group-hover:text-brand-blue"
                        >
                            {{ item.title }}
                        </h2>
                        <p
                            v-if="item.excerpt"
                            class="mt-2 line-clamp-2 flex-1 text-[13px] leading-relaxed text-ink-muted"
                        >
                            {{ item.excerpt }}
                        </p>

                        <div
                            v-if="techList(item.technologies).length"
                            class="mt-3.5 flex flex-wrap justify-center gap-1.5 border-t border-slate-100 pt-3"
                        >
                            <span
                                v-for="tech in techList(item.technologies)"
                                :key="tech"
                                class="rounded-full bg-brand-ice px-2.5 py-0.5 text-[10px] font-semibold text-brand-blue"
                            >
                                {{ tech }}
                            </span>
                            <span
                                v-if="item.technologies?.length > 3"
                                class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500"
                            >
                                +{{ item.technologies.length - 3 }}
                            </span>
                        </div>
                    </div>
                </Link>
            </div>

            <div
                v-else
                class="mx-auto max-w-lg rounded-[24px] border border-slate-200/80 bg-surface p-8 text-center"
            >
                <p class="font-display text-base font-bold text-brand-navy">
                    Project IT tidak ditemukan
                </p>
                <p class="mt-1.5 text-sm text-ink-muted">
                    <template v-if="filters?.search">
                        Tidak ada project IT yang cocok dengan kata kunci "{{
                            filters.search
                        }}".
                    </template>
                    <template v-else>
                        Belum ada project IT yang ditayangkan saat ini.
                    </template>
                </p>
                <Link
                    v-if="filters?.search"
                    href="/project-it"
                    class="btn-pill-navy mt-5 inline-flex rounded-full px-5 py-2 text-xs font-semibold text-white"
                >
                    Reset Pencarian
                </Link>
            </div>

            <PaginationLinks :links="projects.links" />
        </section>
    </PublicLayout>
</template>
