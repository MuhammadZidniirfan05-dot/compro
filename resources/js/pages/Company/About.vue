<script setup>
import { Head, Link } from "@inertiajs/vue3";

import PublicLayout from "../../layouts/PublicLayout.vue";
import { useSiteSettings } from "../../composables/useSiteSettings";
import { mediaUrl } from "../../utils/media";

const props = defineProps({
    title: {
        type: String,
        default: "Tentang Kami",
    },
    page: {
        type: Object,
        default: null,
    },
});

const { companyName, companyDescription } = useSiteSettings();

const profileLinks = [
    { label: "Visi & Misi", href: "/visi-misi" },
    { label: "Direktur Eksekutif", href: "/direktur-eksekutif" },
    { label: "Tim Ahli", href: "/tim-ahli" },
    { label: "Struktur Organisasi", href: "/struktur-organisasi" },
    { label: "Tujuan Perusahaan", href: "/tujuan-perusahaan" },
    { label: "Nilai Perusahaan", href: "/nilai-perusahaan" },
    { label: "Pencapaian", href: "/pencapaian" },
];

const pillars = [
    {
        number: "01",
        title: "Riset Terapan & Kajian Ilmiah",
        description:
            "Menghasilkan penelitian metodologis, evaluasi kebijakan, dan rekomendasi berbasis data empiris di lapangan.",
    },
    {
        number: "02",
        title: "Rekayasa Teknologi & IoT",
        description:
            "Merancang sensor, sistem telemetri mandiri, dan perangkat keras tepat guna untuk sektor pertanian dan lingkungan.",
    },
    {
        number: "03",
        title: "Pengembangan Sistem Digital",
        description:
            "Membangun platform web, sistem informasi, dan dashboard analitik terpadu untuk mendukung pengambilan keputusan.",
    },
];
</script>

<template>
    <Head
        :title="
            page?.seo_title ||
            `${title} — ${companyName} Innovation Research`
        "
    >
        <meta
            v-if="page?.seo_description || page?.excerpt"
            name="description"
            :content="page?.seo_description || page?.excerpt"
        />
    </Head>

    <PublicLayout>
        <!-- HEADER EDITORIAL -->
        <section
            class="bg-micro-grid relative overflow-hidden border-b border-slate-200/70 bg-gradient-to-b from-brand-mist via-brand-ice/45 to-white py-12 sm:py-16 lg:py-20"
        >
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <nav
                    class="flex items-center gap-2 text-xs font-medium text-ink-muted"
                    aria-label="Breadcrumb"
                >
                    <Link href="/" class="transition hover:text-brand-blue"
                        >Beranda</Link
                    >
                    <span>/</span>
                    <span class="font-semibold text-brand-navy">{{
                        title
                    }}</span>
                </nav>

                <div
                    class="mt-6 grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12"
                >
                    <div class="lg:col-span-7">
                        <p
                            class="inline-flex items-center gap-2 rounded-full border border-brand-blue/20 bg-white/90 px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.15em] text-brand-blue shadow-2xs"
                        >
                            <span
                                class="h-1.5 w-1.5 rounded-full bg-brand-blue"
                            />
                            <span>Profil Perusahaan</span>
                        </p>

                        <h1
                            class="mt-4 text-3xl font-extrabold leading-[1.12] tracking-[-0.03em] text-brand-navy sm:text-4xl lg:text-[46px]"
                        >
                            Tentang
                            <span
                                class="font-editorial-italic font-normal text-brand-blue"
                            >
                                {{ companyName }}
                            </span>
                        </h1>

                        <p
                            class="mt-4 max-w-2xl text-base leading-relaxed text-ink-muted sm:text-[17px]"
                        >
                            {{
                                page?.excerpt ||
                                companyDescription ||
                                `${companyName} Innovation Research hadir menjembatani riset ilmiah, rekayasa perangkat teknologi lapangan, dan sistem informasi digital agar memberi dampak nyata dan berkelanjutan.`
                            }}
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <Link
                                href="/visi-misi"
                                class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-semibold text-white transition active:translate-y-px"
                            >
                                <span>Lihat Visi &amp; Misi</span>
                                <span>→</span>
                            </Link>
                            <Link
                                href="/kontak"
                                class="inline-flex items-center rounded-full border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-brand-navy shadow-2xs transition hover:border-brand-blue hover:text-brand-blue"
                            >
                                Hubungi Kami
                            </Link>
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <div
                            class="overflow-hidden rounded-[24px] border border-white bg-white p-2.5 shadow-ambient"
                        >
                            <div
                                class="aspect-[4/3] overflow-hidden rounded-[18px] bg-brand-mist"
                            >
                                <img
                                    v-if="mediaUrl(page?.featured_image)"
                                    :src="mediaUrl(page.featured_image)"
                                    :alt="page?.title || title"
                                    class="h-full w-full object-cover"
                                />
                                <img
                                    v-else
                                    :src="'/images/hero-research-lab.jpg'"
                                    :alt="title"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- KONTEN UTAMA + SIDEBAR NAVIGASI PROFIL -->
        <section class="bg-white py-12 sm:py-16">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div
                    class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12"
                >
                    <!-- Konten Narasi -->
                    <div class="lg:col-span-8">
                        <div
                            class="rounded-[24px] border border-slate-200/80 bg-white p-6 shadow-ambient sm:p-8 lg:p-10"
                        >
                            <p
                                class="text-xs font-bold uppercase tracking-[0.15em] text-brand-blue"
                            >
                                Mengenal Lebih Dekat
                            </p>
                            <h2
                                class="mt-2 text-2xl font-bold tracking-[-0.02em] text-brand-navy sm:text-3xl"
                            >
                                {{
                                    page?.title ||
                                    `Profil ${companyName} Innovation Research`
                                }}
                            </h2>

                            <div
                                v-if="page?.content"
                                class="mt-6 space-y-4 text-[15px] leading-relaxed text-slate-700 [&>h2]:mt-7 [&>h2]:text-xl [&>h2]:font-bold [&>h2]:text-brand-navy [&>h3]:mt-5 [&>h3]:text-lg [&>h3]:font-bold [&>h3]:text-brand-navy [&>ol]:list-decimal [&>ol]:space-y-2 [&>ol]:pl-5 [&>ul]:list-disc [&>ul]:space-y-2 [&>ul]:pl-5"
                                v-html="page.content"
                            />

                            <div
                                v-else
                                class="mt-6 space-y-4 text-[15px] leading-relaxed text-slate-700"
                            >
                                <p>
                                    <strong>{{ companyName }} Innovation Research</strong>
                                    merupakan lembaga riset dan pengembangan
                                    teknologi yang berfokus pada integrasi
                                    kajian ilmiah, rekayasa perangkat IoT
                                    pertanian presisi, serta sistem digital
                                    terpadu.
                                </p>
                                <p>
                                    Kami bekerja bersama mitra akademisi,
                                    instansi pemerintah, dan pelaku industri
                                    untuk menerjemahkan temuan riset menjadi
                                    solusi praktis yang terukur di lapangan.
                                </p>
                            </div>
                        </div>

                        <!-- 3 Pilar Kerja -->
                        <div
                            class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-3"
                        >
                            <div
                                v-for="pillar in pillars"
                                :key="pillar.number"
                                class="rounded-[22px] border border-slate-200/80 bg-brand-mist p-5"
                            >
                                <p
                                    class="font-display text-2xl font-extrabold text-brand-blue"
                                >
                                    {{ pillar.number }}
                                </p>
                                <h3
                                    class="mt-3 text-base font-bold text-brand-navy"
                                >
                                    {{ pillar.title }}
                                </h3>
                                <p
                                    class="mt-2 text-xs leading-relaxed text-ink-muted sm:text-sm"
                                >
                                    {{ pillar.description }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Navigasi Profil -->
                    <aside class="space-y-6 lg:col-span-4">
                        <div
                            class="rounded-[24px] border border-slate-200/80 bg-surface p-6"
                        >
                            <p
                                class="text-xs font-bold uppercase tracking-[0.14em] text-brand-blue"
                            >
                                Halaman Profil Lainnya
                            </p>
                            <ul class="mt-4 space-y-2">
                                <li
                                    v-for="item in profileLinks"
                                    :key="item.href"
                                >
                                    <Link
                                        :href="item.href"
                                        class="flex items-center justify-between rounded-xl border border-slate-200/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-navy transition hover:border-brand-blue/40 hover:text-brand-blue"
                                    >
                                        <span>{{ item.label }}</span>
                                        <span>→</span>
                                    </Link>
                                </li>
                            </ul>
                        </div>

                        <div
                            class="rounded-[24px] bg-gradient-to-br from-brand-navy to-brand-blue p-6 text-white shadow-lg"
                        >
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.15em] text-sky-200"
                            >
                                Kemitraan Riset
                            </p>
                            <h3 class="mt-2 text-xl font-bold leading-snug">
                                Ingin berkolaborasi dengan tim {{ companyName }}?
                            </h3>
                            <p
                                class="mt-2 text-sm leading-relaxed text-slate-200"
                            >
                                Sampaikan kebutuhan penelitian, teknologi
                                lapangan, atau sistem digital Anda.
                            </p>
                            <Link
                                href="/kontak"
                                class="mt-5 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-xs font-semibold text-brand-navy transition hover:bg-brand-ice"
                            >
                                <span>Mulai Diskusi</span>
                                <span>→</span>
                            </Link>
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
