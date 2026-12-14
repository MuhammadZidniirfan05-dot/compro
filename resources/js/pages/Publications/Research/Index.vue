<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";
import PublicationCategoryNav from "../../../components/Publications/PublicationCategoryNav.vue";
import PaginationLinks from "../../../components/Publications/PaginationLinks.vue";
import YearFilterDropdown from "../../../components/Publications/YearFilterDropdown.vue";
import { mediaUrl } from "../../../utils/media";

defineProps({
    title: { type: String, default: "Publikasi Riset" },
    publications: {
        type: Object,
        default: () => ({ data: [], links: [], total: 0 }),
    },
    filters: { type: Object, default: () => ({ search: "", year: null }) },
    availableYears: { type: Array, default: () => [] },
});

function formatDate(dateString) {
    if (!dateString) return "";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return dateString;
    return new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
    }).format(date);
}
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <PublicationCategoryNav
            active-channel="publikasi"
            title="Publikasi Riset"
            accent-word="Riset"
            eyebrow="Kajian & Jurnal Ilmiah"
            subtitle="Kumpulan makalah ilmiah, laporan kajian terapan, dan dokumentasi riset teknologi BATANI."
            search-placeholder="Cari judul, penulis, atau abstrak..."
            :initial-search="filters?.search || ''"
            :available-years="availableYears"
            :initial-year="filters?.year || null"
            :total-count="publications.total ?? publications.data?.length ?? 0"
            search-endpoint="/publikasi"
        />

        <section class="mx-auto max-w-7xl px-4 pb-10 pt-6 sm:px-6 sm:pb-12 sm:pt-7 lg:px-8">
            <YearFilterDropdown
                :available-years="availableYears"
                :initial-year="filters?.year || null"
                :search="filters?.search || ''"
                endpoint="/publikasi"
            />
            <div
                v-if="publications.data?.length"
                class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6"
            >
                <Link
                    v-for="item in publications.data"
                    :key="item.id"
                    :href="`/publikasi/${item.slug}`"
                    class="group flex flex-col overflow-hidden rounded-[22px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-ambient"
                >
                    <div
                        class="relative aspect-[3/4] overflow-hidden rounded-[16px] border border-slate-100 bg-slate-50/70"
                    >
                        <img
                            v-if="mediaUrl(item.cover_image)"
                            :src="mediaUrl(item.cover_image)"
                            :alt="item.title"
                            loading="lazy"
                            class="h-full w-full object-contain transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full flex-col items-start justify-between bg-gradient-to-br from-brand-navy via-[#0c2d6b] to-brand-blue p-5 text-white"
                        >
                            <span
                                class="rounded-full border border-white/20 bg-white/10 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-sky-200"
                            >
                                Jurnal &amp; Riset
                            </span>
                            <p
                                class="line-clamp-2 font-display text-sm font-bold leading-snug text-white/95"
                            >
                                {{ item.publisher || "BATANI Innovation Research" }}
                            </p>
                        </div>

                        <span
                            v-if="item.publication_date || item.published_at"
                            class="absolute left-3 top-3 rounded-full bg-brand-navy/85 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm"
                        >
                            {{
                                formatDate(
                                    item.publication_date || item.published_at,
                                )
                            }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col px-2 pb-1.5 pt-3.5">
                        <p
                            v-if="item.publisher"
                            class="line-clamp-1 text-center text-[11px] font-semibold text-brand-blue"
                        >
                            {{ item.publisher }}
                        </p>

                        <h2
                            class="mt-1.5 line-clamp-2 text-[16px] font-bold leading-snug tracking-[-0.01em] text-brand-navy transition group-hover:text-brand-blue"
                        >
                            {{ item.title }}
                        </h2>

                        <p
                            v-if="item.authors"
                            class="mt-1.5 line-clamp-1 text-center text-xs text-slate-500"
                        >
                            {{ item.authors }}
                        </p>

                        <p
                            v-if="item.abstract"
                            class="mt-2.5 line-clamp-2 flex-1 text-[13px] leading-relaxed text-ink-muted"
                        >
                            {{ item.abstract }}
                        </p>

                        <div
                            class="mt-4 flex items-center justify-center border-t border-slate-100 pt-3 text-xs text-slate-400"
                        >
                            <span>
                                {{ item.views_count || 0 }} dibaca
                                <template v-if="item.downloads_count">
                                    · {{ item.downloads_count }} unduhan
                                </template>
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
                    Publikasi riset tidak ditemukan
                </p>
                <p class="mt-1.5 text-sm text-ink-muted">
                    <template v-if="filters?.search || filters?.year">
                        Tidak ada publikasi yang cocok dengan filter saat ini.
                    </template>
                    <template v-else>
                        Belum ada publikasi riset yang ditayangkan saat ini.
                    </template>
                </p>
                <Link
                    v-if="filters?.search || filters?.year"
                    href="/publikasi"
                    class="btn-pill-navy mt-5 inline-flex rounded-full px-5 py-2 text-xs font-semibold text-white"
                >
                    Reset Filter
                </Link>
            </div>

            <PaginationLinks :paginator="publications" :links="publications.links" />
        </section>
    </PublicLayout>
</template>
