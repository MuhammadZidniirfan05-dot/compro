<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";
import SafeHtml from "../../../components/SafeHtml.vue";
import ShareButtons from "../../../components/Publications/ShareButtons.vue";
import { mediaUrl } from "../../../utils/media";

defineProps({
    title: { type: String, default: "Detail Berita" },
    news: { type: Object, required: true },
    relatedNews: { type: Array, default: () => [] },
});

function formatDate(dateString) {
    if (!dateString) return "";
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) return dateString;
    return new Intl.DateTimeFormat("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    }).format(date);
}
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <section
            class="border-b border-slate-200/80 bg-gradient-to-b from-[#F2F7FD] to-white pb-8 pt-7 sm:pb-10 sm:pt-9"
        >
            <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                <nav
                    class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500"
                    aria-label="Breadcrumb"
                >
                    <Link href="/" class="transition hover:text-brand-blue"
                        >Beranda</Link
                    >
                    <span>/</span>
                    <Link href="/berita" class="transition hover:text-brand-blue"
                        >Berita</Link
                    >
                    <span>/</span>
                    <span class="line-clamp-1 font-semibold text-brand-navy">{{
                        news.title
                    }}</span>
                </nav>

                <div class="mt-5 flex flex-wrap items-center gap-2.5">
                    <span
                        class="rounded-full bg-brand-ice px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                    >
                        Berita BATANI
                    </span>
                    <span
                        v-if="news.published_at || news.created_at"
                        class="rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600"
                    >
                        {{ formatDate(news.published_at || news.created_at) }}
                    </span>
                </div>

                <h1
                    class="mt-3 text-2xl font-extrabold leading-tight tracking-[-0.03em] text-brand-navy sm:text-4xl"
                >
                    {{ news.title }}
                </h1>

                <div
                    class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500 sm:text-sm"
                >
                    <span v-if="news.author?.name">
                        <strong class="font-semibold text-brand-navy"
                            >Penulis:</strong
                        >
                        {{ news.author.name }}
                    </span>
                    <span>{{ news.views_count || 0 }} dibaca</span>
                </div>
            </div>
        </section>

        <article class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <div
                v-if="mediaUrl(news.featured_image)"
                class="mb-8 overflow-hidden rounded-[22px] border border-slate-200/80 bg-brand-mist p-2 shadow-ambient"
            >
                <div class="aspect-[16/9] overflow-hidden rounded-[16px]">
                    <img
                        :src="mediaUrl(news.featured_image)"
                        :alt="news.title"
                        class="h-full w-full object-cover"
                    />
                </div>
            </div>

            <p
                v-if="news.excerpt"
                class="rounded-[20px] border border-slate-200/80 bg-surface p-5 text-base font-medium leading-relaxed text-brand-navy sm:p-6"
            >
                {{ news.excerpt }}
            </p>

            <SafeHtml
                v-if="news.content"
                :content="news.content"
                class="mt-7 space-y-4 text-[15px] leading-relaxed text-slate-700 [&>blockquote]:border-l-4 [&>blockquote]:border-brand-blue/40 [&>blockquote]:pl-4 [&>blockquote]:italic [&>h2]:mt-7 [&>h2]:text-xl [&>h2]:font-bold [&>h2]:text-brand-navy [&>h3]:mt-5 [&>h3]:text-lg [&>h3]:font-bold [&>h3]:text-brand-navy [&>ol]:list-decimal [&>ol]:space-y-2 [&>ol]:pl-5 [&>ul]:list-disc [&>ul]:space-y-2 [&>ul]:pl-5"
            />

            <div class="mt-8 flex flex-col gap-4 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    href="/berita"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-brand-blue transition hover:text-brand-navy"
                >
                    <span>←</span>
                    <span>Kembali ke Daftar Berita</span>
                </Link>

                <ShareButtons :title="news.title" />
            </div>
        </article>

        <section
            v-if="relatedNews.length"
            class="border-t border-slate-100 bg-surface/60 py-10 sm:py-12"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-xl font-bold text-brand-navy sm:text-2xl">
                    Berita Lainnya
                </h2>
                <div
                    class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="item in relatedNews"
                        :key="item.id"
                        :href="`/berita/${item.slug}`"
                        class="group flex flex-col overflow-hidden rounded-[20px] border border-slate-200/80 bg-white p-3.5 shadow-2xs transition hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-ambient"
                    >
                        <div
                            v-if="mediaUrl(item.featured_image)"
                            class="mb-3 aspect-[16/10] overflow-hidden rounded-[14px] bg-brand-mist"
                        >
                            <img
                                :src="mediaUrl(item.featured_image)"
                                :alt="item.title"
                                loading="lazy"
                                class="h-full w-full object-cover transition duration-500 group-hover:scale-[1.03]"
                            />
                        </div>
                        <p
                            v-if="item.published_at"
                            class="text-[11px] font-semibold text-brand-blue"
                        >
                            {{ formatDate(item.published_at) }}
                        </p>
                        <h3
                            class="mt-1 line-clamp-2 text-base font-bold text-brand-navy group-hover:text-brand-blue"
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
