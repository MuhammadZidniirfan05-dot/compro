<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed } from "vue";

import PublicLayout from "../../../layouts/PublicLayout.vue";
import PublicationCategoryNav from "../../../components/Publications/PublicationCategoryNav.vue";
import PaginationLinks from "../../../components/Publications/PaginationLinks.vue";
import YearFilterDropdown from "../../../components/Publications/YearFilterDropdown.vue";
import { mediaUrl } from "../../../utils/media";

const props = defineProps({
    title: { type: String, default: "Berita" },
    news: { type: Object, default: () => ({ data: [], links: [], total: 0 }) },
    filters: { type: Object, default: () => ({ search: "", year: null }) },
    availableYears: { type: Array, default: () => [] },
});

const showFeatured = computed(() => {
    const items = props.news?.data || [];
    const currentPage = props.news?.current_page || 1;
    return !props.filters?.search && !props.filters?.year && currentPage === 1 && items.length > 1;
});

const featuredItem = computed(() =>
    showFeatured.value ? props.news.data[0] : null,
);

const gridItems = computed(() => {
    const items = props.news?.data || [];
    return showFeatured.value ? items.slice(1) : items;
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
            active-channel="berita"
            title="Berita & Kabar"
            accent-word="Kabar"
            eyebrow="Informasi & Agenda Terbaru"
            subtitle="Liputan kegiatan riset, kolaborasi mitra, implementasi lapangan, dan pembaruan resmi BATANI."
            search-placeholder="Cari judul atau topik berita..."
            :initial-search="filters?.search || ''"
            :available-years="availableYears"
            :initial-year="filters?.year || null"
            :total-count="news.total ?? news.data?.length ?? 0"
            search-endpoint="/berita"
        />

        <section class="mx-auto max-w-7xl px-4 pb-10 pt-6 sm:px-6 sm:pb-12 sm:pt-7 lg:px-8">
            <YearFilterDropdown
                :available-years="availableYears"
                :initial-year="filters?.year || null"
                :search="filters?.search || ''"
                endpoint="/berita"
            />
            <template v-if="news.data?.length">
                <!-- Berita Utama (Halaman 1 tanpa filter pencarian) -->
                <Link
                    v-if="featuredItem"
                    :href="`/berita/${featuredItem.slug}`"
                    class="group mb-8 grid grid-cols-1 items-center gap-6 overflow-hidden rounded-[26px] border border-brand-blue/15 bg-gradient-to-br from-white via-brand-mist/40 to-brand-ice/50 p-4 shadow-ambient transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 md:grid-cols-12 md:gap-8 md:p-5 lg:p-6"
                >
                    <div
                        class="relative aspect-[16/10] overflow-hidden rounded-[18px] bg-brand-navy md:col-span-7"
                    >
                        <img
                            v-if="mediaUrl(featuredItem.featured_image)"
                            :src="mediaUrl(featuredItem.featured_image)"
                            :alt="featuredItem.title"
                            class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-navy to-brand-blue p-6 text-xs font-bold uppercase tracking-[0.18em] text-sky-200"
                        >
                            Berita Utama BATANI
                        </div>
                        <span
                            class="absolute left-3.5 top-3.5 rounded-full bg-brand-navy/85 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-sm"
                        >
                            Sorotan Terbaru
                        </span>
                    </div>

                    <div class="px-1 md:col-span-5 md:pr-2">
                        <div
                            class="flex items-center gap-2 text-xs font-semibold text-brand-blue"
                        >
                            <span>{{
                                formatDate(
                                    featuredItem.published_at ||
                                        featuredItem.created_at,
                                )
                            }}</span>
                            <span>·</span>
                            <span>{{ featuredItem.views_count || 0 }} dibaca</span>
                        </div>
                        <h2
                            class="mt-2.5 text-2xl font-extrabold leading-snug tracking-[-0.02em] text-brand-navy transition group-hover:text-brand-blue lg:text-[28px]"
                        >
                            {{ featuredItem.title }}
                        </h2>
                        <p
                            v-if="featuredItem.excerpt"
                            class="mt-3 line-clamp-4 text-sm leading-relaxed text-ink-muted"
                        >
                            {{ featuredItem.excerpt }}
                        </p>
                        <span
                            class="btn-pill-navy mt-6 inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold text-white transition"
                        >
                            <span>Baca Selengkapnya</span>
                            <span>→</span>
                        </span>
                    </div>
                </Link>

                <!-- Grid Kartu Berita -->
                <div
                    class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 lg:gap-6"
                >
                    <Link
                        v-for="item in gridItems"
                        :key="item.id"
                        :href="`/berita/${item.slug}`"
                        class="group flex flex-col overflow-hidden rounded-[22px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-ambient"
                    >
                        <div
                            class="relative aspect-[16/10] overflow-hidden rounded-[16px] bg-brand-mist"
                        >
                            <img
                                v-if="mediaUrl(item.featured_image)"
                                :src="mediaUrl(item.featured_image)"
                                :alt="item.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.03]"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-brand-navy to-brand-blue p-5 text-xs font-bold uppercase tracking-[0.16em] text-sky-200"
                            >
                                Berita BATANI
                            </div>
                            <span
                                v-if="item.published_at || item.created_at"
                                class="absolute left-3 top-3 rounded-full bg-brand-navy/85 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm"
                            >
                                {{
                                    formatDate(
                                        item.published_at || item.created_at,
                                    )
                                }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col px-2 pb-1.5 pt-3.5">
                            <h2
                                class="line-clamp-2 text-[16px] font-bold leading-snug tracking-[-0.01em] text-brand-navy transition group-hover:text-brand-blue"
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
                                class="mt-4 flex items-center justify-center border-t border-slate-100 pt-3 text-xs text-slate-400"
                            >
                                <span>
                                    {{ item.views_count || 0 }} dibaca
                                </span>
                            </div>
                        </div>
                    </Link>
                </div>
            </template>

            <div
                v-else
                class="mx-auto max-w-lg rounded-[24px] border border-slate-200/80 bg-surface p-8 text-center"
            >
                <p class="font-display text-base font-bold text-brand-navy">
                    Berita tidak ditemukan
                </p>
                <p class="mt-1.5 text-sm text-ink-muted">
                    <template v-if="filters?.search || filters?.year">
                        Tidak ada berita yang cocok dengan filter saat ini.
                    </template>
                    <template v-else>
                        Belum ada berita yang ditayangkan saat ini.
                    </template>
                </p>
                <Link
                    v-if="filters?.search || filters?.year"
                    href="/berita"
                    class="btn-pill-navy mt-5 inline-flex rounded-full px-5 py-2 text-xs font-semibold text-white"
                >
                    Reset Filter
                </Link>
            </div>

            <PaginationLinks :paginator="news" :links="news.links" />
        </section>
    </PublicLayout>
</template>
