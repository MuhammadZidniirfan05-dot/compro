<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../../layouts/PublicLayout.vue";
import SafeHtml from "../../../components/SafeHtml.vue";
import ShareButtons from "../../../components/Publications/ShareButtons.vue";
import { mediaUrl } from "../../../utils/media";

const props = defineProps({
    title: { type: String, default: "Detail Publikasi Riset" },
    publication: { type: Object, required: true },
    relatedPublications: { type: Array, default: () => [] },
    hasDocument: { type: Boolean, default: false },
    downloadUrl: { type: String, default: null },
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
        <!-- Header Editorial -->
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
                    <Link
                        href="/publikasi"
                        class="transition hover:text-brand-blue"
                        >Publikasi Riset</Link
                    >
                    <span>/</span>
                    <span class="line-clamp-1 font-semibold text-brand-navy">{{
                        publication.title
                    }}</span>
                </nav>

                <div class="mt-5 flex flex-wrap items-center gap-2.5">
                    <span
                        v-if="publication.publisher"
                        class="rounded-full bg-brand-ice px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                    >
                        {{ publication.publisher }}
                    </span>
                    <span
                        v-if="
                            publication.publication_date ||
                            publication.published_at
                        "
                        class="rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-semibold text-slate-600"
                    >
                        {{
                            formatDate(
                                publication.publication_date ||
                                    publication.published_at,
                            )
                        }}
                    </span>
                </div>

                <h1
                    class="mt-3 text-2xl font-extrabold leading-tight tracking-[-0.03em] text-brand-navy sm:text-4xl"
                >
                    {{ publication.title }}
                </h1>

                <div
                    class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-500 sm:text-sm"
                >
                    <span v-if="publication.authors">
                        <strong class="font-semibold text-brand-navy"
                            >Penulis:</strong
                        >
                        {{ publication.authors }}
                    </span>
                    <span>{{ publication.views_count || 0 }} dibaca</span>
                    <span v-if="publication.downloads_count">
                        {{ publication.downloads_count }} unduhan
                    </span>
                </div>
            </div>
        </section>

        <!-- Isi Artikel Riset -->
        <article class="mx-auto max-w-4xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            <div
                v-if="mediaUrl(publication.cover_image)"
                class="mb-8 overflow-hidden rounded-[22px] border border-slate-200/80 bg-brand-mist p-2 shadow-ambient"
            >
                <div class="flex justify-center overflow-hidden rounded-[16px] bg-white/80">
                    <img
                        :src="mediaUrl(publication.cover_image)"
                        :alt="publication.title"
                        class="max-h-[720px] w-full object-contain"
                    />
                </div>
            </div>

            <div
                v-if="publication.abstract"
                class="rounded-[20px] border border-brand-blue/15 border-l-4 border-l-brand-blue bg-brand-mist/50 p-5 sm:p-6"
            >
                <p
                    class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand-blue"
                >
                    Abstrak
                </p>
                <p
                    class="mt-2 text-justify text-sm leading-relaxed text-slate-700 sm:text-[15px]"
                >
                    {{ publication.abstract }}
                </p>
            </div>

            <SafeHtml
                v-if="publication.content"
                :content="publication.content"
                class="mt-8 space-y-4 text-[15px] leading-relaxed text-slate-700 [&>blockquote]:border-l-4 [&>blockquote]:border-brand-blue/40 [&>blockquote]:pl-4 [&>blockquote]:italic [&>h2]:mt-7 [&>h2]:text-xl [&>h2]:font-bold [&>h2]:text-brand-navy [&>h3]:mt-5 [&>h3]:text-lg [&>h3]:font-bold [&>h3]:text-brand-navy [&>ol]:list-decimal [&>ol]:space-y-2 [&>ol]:pl-5 [&>ul]:list-disc [&>ul]:space-y-2 [&>ul]:pl-5"
            />

            <!-- CTA Unduh Dokumen -->
            <div
                v-if="hasDocument && downloadUrl"
                class="mt-10 flex flex-col items-start justify-between gap-4 rounded-[22px] border border-brand-blue/20 bg-gradient-to-r from-brand-navy to-[#0c2d6b] p-6 text-white shadow-ambient sm:flex-row sm:items-center"
            >
                <div>
                    <p
                        class="text-[10px] font-bold uppercase tracking-[0.16em] text-sky-200"
                    >
                        Dokumen Lengkap (PDF)
                    </p>
                    <p class="mt-1 font-display text-base font-bold sm:text-lg">
                        Unduh Naskah Publikasi Riset
                    </p>
                </div>
                <a
                    :href="downloadUrl"
                    class="inline-flex shrink-0 items-center gap-2 rounded-full bg-white px-5 py-2.5 text-xs font-bold text-brand-navy shadow-sm transition hover:bg-brand-ice active:translate-y-px"
                >
                    <span>Unduh Dokumen</span>
                    <span>↓</span>
                </a>
            </div>

            <div class="mt-8 flex flex-col gap-4 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    href="/publikasi"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-brand-blue transition hover:text-brand-navy"
                >
                    <span>←</span>
                    <span>Kembali ke Daftar Publikasi Riset</span>
                </Link>

                <ShareButtons :title="publication.title" />
            </div>
        </article>

        <!-- Publikasi Terkait -->
        <section
            v-if="relatedPublications.length"
            class="border-t border-slate-100 bg-surface/60 py-10 sm:py-12"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 class="text-xl font-bold text-brand-navy sm:text-2xl">
                    Publikasi Riset Lainnya
                </h2>
                <div
                    class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <Link
                        v-for="item in relatedPublications"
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
                                {{ formatDate(item.publication_date || item.published_at) }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col px-2 pb-1.5 pt-3.5">
                            <h3
                                class="line-clamp-2 text-[16px] font-bold leading-snug tracking-[-0.01em] text-brand-navy transition group-hover:text-brand-blue"
                            >
                                {{ item.title }}
                            </h3>
                            <p
                                v-if="item.abstract"
                                class="mt-2.5 line-clamp-2 flex-1 text-[13px] leading-relaxed text-ink-muted"
                            >
                                {{ item.abstract }}
                            </p>
                            <span
                                class="mt-3 text-xs font-semibold text-brand-blue"
                            >
                                Baca Riset →
                            </span>
                        </div>
                    </Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
