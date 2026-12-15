<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed } from "vue";

import PublicLayout from "../../layouts/PublicLayout.vue";
import { useSiteSettings } from "../../composables/useSiteSettings";
import { mediaUrl, safeHttpUrl } from "../../utils/media";

const props = defineProps({
    title: { type: String, default: "Curriculum Vitae" },
    expert: { type: Object, required: true },
});

const { companyName } = useSiteSettings();

const cv = computed(() => props.expert?.cv_data || {});

const cvPdfUrl = computed(() => mediaUrl(cv.value?.cv_pdf));

const cvFileExt = computed(() => {
    const raw = String(cv.value?.cv_pdf || "");
    const match = raw.match(/\.([a-z0-9]+)(?:$|\?)/i);
    return match ? match[1].toUpperCase() : "PDF";
});

const expertiseTags = computed(() => {
    const raw = (props.expert?.expertise || "").replace(/<[^>]*>/g, " ");
    return raw
        .split(/[·,|•]/)
        .map((s) => s.trim())
        .filter(Boolean);
});

const skills = computed(() => {
    const list = cv.value?.skills;
    if (Array.isArray(list) && list.length) return list;
    return expertiseTags.value;
});

const educationList = computed(() =>
    Array.isArray(cv.value?.education) ? cv.value.education : [],
);

const experienceList = computed(() =>
    Array.isArray(cv.value?.experience) ? cv.value.experience : [],
);

const researchList = computed(() =>
    Array.isArray(cv.value?.researches) ? cv.value.researches : [],
);

const coreCapabilitiesList = computed(() =>
    Array.isArray(cv.value?.core_capabilities)
        ? cv.value.core_capabilities
        : [],
);

const publicationMetricsList = computed(() =>
    Array.isArray(cv.value?.publication_metrics)
        ? cv.value.publication_metrics
        : [],
);

const publicationList = computed(() =>
    Array.isArray(cv.value?.publications) ? cv.value.publications : [],
);

const profileLinks = computed(() =>
    [
        { label: "LinkedIn", url: safeHttpUrl(props.expert?.linkedin_url) },
        {
            label: "Google Scholar",
            url: safeHttpUrl(cv.value?.google_scholar_url),
        },
        { label: "SINTA", url: safeHttpUrl(cv.value?.sinta_url) },
        { label: "PDDIKTI", url: safeHttpUrl(cv.value?.pddikti_url) },
        { label: "ORCID", url: safeHttpUrl(cv.value?.orcid_url) },
    ].filter((item) => Boolean(item.url)),
);

function cleanBio(value) {
    if (!value) return "";
    return String(value)
        .replace(/<\/p>/gi, "\n\n")
        .replace(/<br\s*\/?>/gi, "\n")
        .replace(/<[^>]+>/g, " ")
        .replace(/&nbsp;/gi, " ")
        .replace(/[ \t]+/g, " ")
        .replace(/\n{3,}/g, "\n\n")
        .trim();
}

function printCv() {
    if (typeof window !== "undefined") {
        window.print();
    }
}
</script>

<template>
    <Head :title="`${expert.name} — CV Tim Ahli ${companyName}`" />

    <PublicLayout>
        <section
            class="bg-gradient-to-b from-[#EFF5FD] via-[#F6F9FE] to-white py-8 sm:py-12 print:bg-white print:py-0"
        >
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
                <!-- Baris Aksi Atas -->
                <div
                    class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden"
                >
                    <Link
                        href="/tim-ahli"
                        class="inline-flex items-center gap-2 rounded-full border border-slate-200/90 bg-white px-4 py-2 text-xs font-semibold text-brand-navy shadow-2xs transition hover:border-brand-blue/40 hover:text-brand-blue"
                    >
                        <span>←</span>
                        <span>Kembali ke Tim Ahli</span>
                    </Link>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <a
                            v-if="cvPdfUrl"
                            :href="cvPdfUrl"
                            download
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-full border border-brand-blue/30 bg-white px-4 py-2 text-xs font-semibold text-brand-blue shadow-2xs transition hover:border-brand-blue hover:bg-brand-ice"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                                class="h-4 w-4"
                            >
                                <path
                                    d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z"
                                />
                                <path
                                    d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"
                                />
                            </svg>
                            <span>Selengkapnya · Unduh CV ({{ cvFileExt }})</span>
                        </a>

                        <button
                            type="button"
                            @click="printCv"
                            class="inline-flex items-center gap-2 rounded-full bg-brand-navy px-4 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-brand-blue"
                        >
                            <svg
                                xmlns="http://www.w3.org/2000/svg"
                                viewBox="0 0 20 20"
                                fill="currentColor"
                                class="h-4 w-4"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M5 2.75C5 1.784 5.784 1 6.75 1h6.5c.966 0 1.75.784 1.75 1.75v3.552c.377.046.752.097 1.126.153A2.212 2.212 0 0 1 18 8.653v4.097A2.25 2.25 0 0 1 15.75 15h-.241l.305 1.984A1.75 1.75 0 0 1 14.084 19H5.915a1.75 1.75 0 0 1-1.73-2.016L4.492 15H4.25A2.25 2.25 0 0 1 2 12.75V8.653c0-1.082.775-2.034 1.874-2.198.374-.056.75-.107 1.126-.153V2.75Zm1.5 0v3.379a49.716 49.716 0 0 1 7 0V2.75a.25.25 0 0 0-.25-.25h-6.5a.25.25 0 0 0-.25.25Zm-1.74 10.671a.75.75 0 0 1 .74-.621h9a.75.75 0 0 1 .741.621l.405 2.634a.25.25 0 0 1-.247.289H4.601a.25.25 0 0 1-.247-.289l.405-2.634Z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <span>Cetak / Simpan PDF</span>
                        </button>
                    </div>
                </div>

                <!-- Dokumen Kertas CV -->
                <article
                    class="overflow-hidden rounded-[24px] border border-slate-200/90 bg-white shadow-[0_20px_50px_-24px_rgba(10,36,99,0.18)] print:rounded-none print:border-0 print:shadow-none"
                >
                    <!-- HEADER RESMI CV -->
                    <header
                        class="relative overflow-hidden bg-gradient-to-br from-[#071D4E] via-[#0B2A6B] to-[#174BA8] px-6 py-8 text-white sm:px-10 sm:py-10"
                    >
                        <div
                            class="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/5 blur-2xl"
                        />
                        <div
                            class="relative flex flex-col items-center gap-6 sm:flex-row sm:items-start"
                        >
                            <!-- Foto Potret -->
                            <div
                                class="h-36 w-32 shrink-0 overflow-hidden rounded-2xl border-2 border-white/30 bg-white/10 shadow-lg sm:h-40 sm:w-32"
                            >
                                <img
                                    v-if="mediaUrl(expert.photo)"
                                    :src="mediaUrl(expert.photo)"
                                    :alt="expert.name"
                                    class="h-full w-full object-cover object-top"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center bg-white/10 font-display text-4xl font-extrabold text-white"
                                >
                                    {{
                                        expert.name?.charAt(0)?.toUpperCase() ||
                                        "B"
                                    }}
                                </div>
                            </div>

                            <!-- Nama, Jabatan, Afiliasi -->
                            <div class="min-w-0 flex-1 text-center sm:text-left">
                                <div
                                    class="flex flex-wrap items-center justify-center gap-2 sm:justify-start"
                                >
                                    <span
                                        class="text-xs font-bold uppercase tracking-[0.2em] text-sky-200"
                                    >
                                        Daftar Riwayat Hidup · Curriculum Vitae
                                    </span>
                                    <span
                                        v-if="cv.nidn"
                                        class="rounded-full border border-white/25 bg-white/10 px-3 py-0.5 text-xs font-medium text-sky-100"
                                    >
                                        {{ cv.nidn }}
                                    </span>
                                </div>

                                <h1
                                    class="mt-2 font-display text-3xl font-extrabold tracking-[-0.02em] text-white sm:text-4xl lg:text-[38px]"
                                >
                                    {{ expert.name }}
                                </h1>

                                <p
                                    v-if="expert.position"
                                    class="mt-2 text-base font-medium text-sky-100 sm:text-lg"
                                >
                                    {{ expert.position }}
                                </p>

                                <p
                                    v-if="expert.expertise"
                                    class="mt-2 text-sm leading-relaxed text-sky-200/95"
                                >
                                    {{ expert.expertise }}
                                </p>

                                <div
                                    v-if="
                                        expert.email ||
                                        cv.phone ||
                                        cv.institution
                                    "
                                    class="mt-4 flex flex-wrap items-center justify-center gap-x-5 gap-y-2 border-t border-white/15 pt-3.5 text-sm text-sky-100/95 sm:justify-start"
                                >
                                    <a
                                        v-if="expert.email"
                                        :href="`mailto:${expert.email}`"
                                        class="inline-flex items-center gap-1.5 hover:text-white hover:underline"
                                    >
                                        <span class="text-sky-300">Email:</span>
                                        <span>{{ expert.email }}</span>
                                    </a>
                                    <span
                                        v-if="cv.phone"
                                        class="inline-flex items-center gap-1.5"
                                    >
                                        <span class="text-sky-300">Telp:</span>
                                        <span>{{ cv.phone }}</span>
                                    </span>
                                    <span
                                        v-if="cv.institution"
                                        class="inline-flex items-center gap-1.5"
                                    >
                                        <span class="text-sky-300">Afiliasi:</span>
                                        <span>{{ cv.institution }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </header>

                    <!-- BODY CV 2 KOLOM -->
                    <div class="grid grid-cols-1 lg:grid-cols-12">
                        <!-- SIDEBAR KIRI -->
                        <aside
                            class="border-b border-slate-200/80 bg-[#F8FAFD] p-6 sm:p-8 lg:col-span-4 lg:border-b-0 lg:border-r"
                        >
                            <!-- Identitas & Kontak -->
                            <div>
                                <h2
                                    class="border-b border-slate-200 pb-2 text-xs font-extrabold uppercase tracking-[0.16em] text-brand-navy sm:text-[13px]"
                                >
                                    Identitas &amp; Korespondensi
                                </h2>
                                <dl class="mt-4 space-y-4 text-sm">
                                    <div v-if="cv.institution">
                                        <dt
                                            class="text-[11px] font-bold uppercase tracking-[0.12em] text-brand-blue"
                                        >
                                            Institusi / Afiliasi
                                        </dt>
                                        <dd
                                            class="mt-0.5 leading-relaxed text-slate-700"
                                        >
                                            {{ cv.institution }}
                                        </dd>
                                    </div>
                                    <div v-if="expert.email">
                                        <dt
                                            class="text-[11px] font-bold uppercase tracking-[0.12em] text-brand-blue"
                                        >
                                            Email Resmi
                                        </dt>
                                        <dd class="mt-0.5 break-all">
                                            <a
                                                :href="`mailto:${expert.email}`"
                                                class="font-medium text-brand-navy hover:text-brand-blue hover:underline"
                                            >
                                                {{ expert.email }}
                                            </a>
                                        </dd>
                                    </div>
                                    <div v-if="cv.phone">
                                        <dt
                                            class="text-[11px] font-bold uppercase tracking-[0.12em] text-brand-blue"
                                        >
                                            Telepon / Mobile
                                        </dt>
                                        <dd
                                            class="mt-0.5 font-medium text-slate-700"
                                        >
                                            {{ cv.phone }}
                                        </dd>
                                    </div>
                                    <div v-if="cv.office_address">
                                        <dt
                                            class="text-[11px] font-bold uppercase tracking-[0.12em] text-brand-blue"
                                        >
                                            Alamat Kantor
                                        </dt>
                                        <dd
                                            class="mt-0.5 leading-relaxed text-slate-600"
                                        >
                                            {{ cv.office_address }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <!-- Bidang Kepakaran -->
                            <div v-if="skills.length" class="mt-7">
                                <h2
                                    class="border-b border-slate-200 pb-2 text-xs font-extrabold uppercase tracking-[0.16em] text-brand-navy sm:text-[13px]"
                                >
                                    Bidang Kepakaran
                                </h2>
                                <div class="mt-3.5 flex flex-wrap gap-2">
                                    <span
                                        v-for="skill in skills"
                                        :key="skill"
                                        class="rounded-lg border border-brand-blue/15 bg-white px-3 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs sm:text-[13px]"
                                    >
                                        {{ skill }}
                                    </span>
                                </div>
                            </div>

                            <!-- Tautan Profil Akademik -->
                            <div
                                v-if="profileLinks.length"
                                class="mt-7 print:hidden"
                            >
                                <h2
                                    class="border-b border-slate-200 pb-2 text-xs font-extrabold uppercase tracking-[0.16em] text-brand-navy sm:text-[13px]"
                                >
                                    Tautan Profil Akademik
                                </h2>
                                <div class="mt-3.5 space-y-2.5">
                                    <a
                                        v-for="link in profileLinks"
                                        :key="link.label"
                                        :href="link.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-brand-navy transition hover:border-brand-blue/40 hover:bg-brand-ice/40 hover:text-brand-blue"
                                    >
                                        <span>{{ link.label }}</span>
                                        <span class="text-brand-blue">↗</span>
                                    </a>
                                </div>
                            </div>
                        </aside>

                        <!-- KONTEN UTAMA CV -->
                        <div class="space-y-8 p-6 sm:p-9 lg:col-span-8">
                            <!-- Ringkasan Kualifikasi & Profil -->
                            <section v-if="cv.summary || expert.biography">
                                <h2
                                    class="flex items-center gap-2.5 border-b-2 border-brand-navy/15 pb-2 text-sm font-extrabold uppercase tracking-[0.14em] text-brand-navy sm:text-[15px]"
                                >
                                    <span
                                        class="h-4 w-1 rounded-full bg-brand-blue"
                                    />
                                    <span>Ringkasan Kualifikasi &amp; Profil</span>
                                </h2>
                                <p
                                    class="mt-3.5 whitespace-pre-line text-[15px] leading-[1.75] text-slate-700 sm:text-base"
                                >
                                    {{ cv.summary || cleanBio(expert.biography) }}
                                </p>
                            </section>

                            <!-- Kompetensi Inti & Bidang Kepakaran -->
                            <section v-if="coreCapabilitiesList.length">
                                <h2
                                    class="flex items-center gap-2.5 border-b-2 border-brand-navy/15 pb-2 text-sm font-extrabold uppercase tracking-[0.14em] text-brand-navy sm:text-[15px]"
                                >
                                    <span
                                        class="h-4 w-1 rounded-full bg-brand-blue"
                                    />
                                    <span>Kompetensi Inti &amp; Kepakaran Utama</span>
                                </h2>
                                <div
                                    class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2"
                                >
                                    <div
                                        v-for="(
                                            cap, idx
                                        ) in coreCapabilitiesList"
                                        :key="idx"
                                        class="rounded-xl border border-slate-200/90 bg-[#FAFCFF] p-4"
                                    >
                                        <h3
                                            class="text-sm font-bold text-brand-navy sm:text-[15px]"
                                        >
                                            ▸ {{ cap.title }}
                                        </h3>
                                        <p
                                            v-if="cap.description"
                                            class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-600"
                                        >
                                            {{ cap.description }}
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <!-- Riwayat Pendidikan Tinggi -->
                            <section v-if="educationList.length">
                                <h2
                                    class="flex items-center gap-2.5 border-b-2 border-brand-navy/15 pb-2 text-sm font-extrabold uppercase tracking-[0.14em] text-brand-navy sm:text-[15px]"
                                >
                                    <span
                                        class="h-4 w-1 rounded-full bg-brand-blue"
                                    />
                                    <span>Riwayat Pendidikan Tinggi</span>
                                </h2>
                                <div
                                    class="mt-4 space-y-3.5 border-l-2 border-brand-ice pl-4"
                                >
                                    <div
                                        v-for="(edu, idx) in educationList"
                                        :key="idx"
                                        class="relative rounded-xl border border-slate-100 bg-[#FAFCFF] p-4"
                                    >
                                        <span
                                            class="absolute -left-[23px] top-5 h-2.5 w-2.5 rounded-full border-2 border-brand-blue bg-white"
                                        />
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-2"
                                        >
                                            <h3
                                                class="text-sm font-bold text-brand-navy sm:text-[15px]"
                                            >
                                                {{ edu.degree }} —
                                                {{ edu.institution }}
                                            </h3>
                                            <span
                                                v-if="edu.period"
                                                class="rounded-full bg-brand-ice px-3 py-0.5 text-xs font-semibold text-brand-blue"
                                            >
                                                {{ edu.period }}
                                            </span>
                                        </div>
                                        <p
                                            v-if="edu.field"
                                            class="mt-1.5 text-sm leading-relaxed text-slate-600"
                                        >
                                            {{ edu.field }}
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <!-- Pengalaman Akademik & Profesional -->
                            <section v-if="experienceList.length">
                                <h2
                                    class="flex items-center gap-2.5 border-b-2 border-brand-navy/15 pb-2 text-sm font-extrabold uppercase tracking-[0.14em] text-brand-navy sm:text-[15px]"
                                >
                                    <span
                                        class="h-4 w-1 rounded-full bg-brand-blue"
                                    />
                                    <span>Pengalaman Akademik &amp; Profesional</span>
                                </h2>
                                <div class="mt-4 space-y-3.5">
                                    <div
                                        v-for="(exp, idx) in experienceList"
                                        :key="idx"
                                        class="rounded-xl border border-slate-200/80 bg-[#FAFCFF] p-4"
                                    >
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-2"
                                        >
                                            <h3
                                                class="text-sm font-bold text-brand-navy sm:text-[15px]"
                                            >
                                                {{ exp.role }}
                                            </h3>
                                            <span
                                                v-if="exp.period"
                                                class="rounded-full bg-white px-3 py-0.5 text-xs font-semibold text-brand-blue ring-1 ring-slate-200/80"
                                            >
                                                {{ exp.period }}
                                            </span>
                                        </div>
                                        <p
                                            v-if="exp.organization"
                                            class="mt-1 text-sm font-medium text-slate-500"
                                        >
                                            {{ exp.organization }}
                                        </p>
                                        <p
                                            v-if="exp.description"
                                            class="mt-2.5 whitespace-pre-line text-sm leading-relaxed text-slate-600"
                                        >
                                            {{ exp.description }}
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <!-- Pengalaman Penelitian & Kajian Terapan -->
                            <section v-if="researchList.length">
                                <h2
                                    class="flex items-center gap-2.5 border-b-2 border-brand-navy/15 pb-2 text-sm font-extrabold uppercase tracking-[0.14em] text-brand-navy sm:text-[15px]"
                                >
                                    <span
                                        class="h-4 w-1 rounded-full bg-brand-blue"
                                    />
                                    <span>Pengalaman Penelitian &amp; Kajian Terapan</span>
                                </h2>

                                <div
                                    class="mt-4 overflow-x-auto rounded-xl border border-slate-200/90"
                                >
                                    <table
                                        class="min-w-full divide-y divide-slate-200 text-left text-sm"
                                    >
                                        <thead
                                            class="bg-brand-navy text-white"
                                        >
                                            <tr>
                                                <th class="px-4 py-3 font-semibold">
                                                    Tahun
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    Judul Penelitian / Kajian
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    Peran
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    Skema / Institusi
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-slate-100 bg-white"
                                        >
                                            <tr
                                                v-for="(
                                                    res, idx
                                                ) in researchList"
                                                :key="idx"
                                                class="even:bg-[#FAFCFF]"
                                            >
                                                <td
                                                    class="whitespace-nowrap px-4 py-3 align-top font-bold text-brand-navy"
                                                >
                                                    {{ res.year || "—" }}
                                                </td>
                                                <td
                                                    class="px-4 py-3 align-top font-medium leading-relaxed text-slate-800"
                                                >
                                                    {{ res.title }}
                                                </td>
                                                <td
                                                    class="whitespace-nowrap px-4 py-3 align-top font-semibold text-brand-blue"
                                                >
                                                    {{ res.role || "—" }}
                                                </td>
                                                <td
                                                    class="px-4 py-3 align-top text-slate-600"
                                                >
                                                    {{ res.institution || "—" }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </section>

                            <!-- Indikator Kinerja Ilmiah & Publikasi Terpilih -->
                            <section
                                v-if="
                                    publicationMetricsList.length ||
                                    publicationList.length
                                "
                            >
                                <h2
                                    class="flex items-center gap-2.5 border-b-2 border-brand-navy/15 pb-2 text-sm font-extrabold uppercase tracking-[0.14em] text-brand-navy sm:text-[15px]"
                                >
                                    <span
                                        class="h-4 w-1 rounded-full bg-brand-blue"
                                    />
                                    <span>Indikator Kinerja Ilmiah &amp; Publikasi Terpilih</span>
                                </h2>

                                <div
                                    v-if="publicationMetricsList.length"
                                    class="mt-4 overflow-x-auto rounded-xl border border-slate-200/90"
                                >
                                    <table
                                        class="min-w-full divide-y divide-slate-200 text-left text-sm"
                                    >
                                        <thead
                                            class="bg-brand-navy text-white"
                                        >
                                            <tr>
                                                <th class="px-4 py-3 font-semibold">
                                                    Basis Data
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    Dokumen
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    Sitasi
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    H-Index
                                                </th>
                                                <th class="px-4 py-3 font-semibold">
                                                    Keterangan
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody
                                            class="divide-y divide-slate-100 bg-white"
                                        >
                                            <tr
                                                v-for="(
                                                    metric, idx
                                                ) in publicationMetricsList"
                                                :key="idx"
                                                class="even:bg-[#FAFCFF]"
                                            >
                                                <td
                                                    class="px-4 py-3 font-bold text-brand-navy"
                                                >
                                                    {{ metric.source }}
                                                </td>
                                                <td
                                                    class="px-4 py-3 text-slate-700"
                                                >
                                                    {{ metric.documents || "—" }}
                                                </td>
                                                <td
                                                    class="px-4 py-3 text-slate-700"
                                                >
                                                    {{ metric.citations || "—" }}
                                                </td>
                                                <td
                                                    class="px-4 py-3 text-slate-700"
                                                >
                                                    {{ metric.h_index || "—" }}
                                                </td>
                                                <td
                                                    class="px-4 py-3 text-slate-600"
                                                >
                                                    {{ metric.notes || "—" }}
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <ol
                                    v-if="publicationList.length"
                                    class="mt-4 list-decimal space-y-3 pl-5 text-sm leading-relaxed text-slate-700"
                                >
                                    <li
                                        v-for="(pub, idx) in publicationList"
                                        :key="idx"
                                        class="pl-1"
                                    >
                                        {{ pub.citation || pub }}
                                    </li>
                                </ol>
                            </section>

                            <section
                                v-if="cvPdfUrl"
                                class="rounded-[20px] border border-brand-blue/20 bg-gradient-to-r from-brand-navy to-[#0c2d6b] p-5 text-white shadow-ambient sm:p-6 print:hidden"
                            >
                                <div
                                    class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center"
                                >
                                    <div>
                                        <p
                                            class="text-[10px] font-bold uppercase tracking-[0.16em] text-sky-200"
                                        >
                                            Curriculum Vitae Lengkap (PDF)
                                        </p>
                                        <p
                                            class="mt-1 font-display text-base font-bold sm:text-lg"
                                        >
                                            Lihat seluruh riwayat pelatihan, penelitian, dan pengalaman lengkap
                                        </p>
                                    </div>
                                    <a
                                        :href="cvPdfUrl"
                                        download
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex shrink-0 items-center gap-2 rounded-full bg-white px-5 py-2.5 text-xs font-bold text-brand-navy shadow-sm transition hover:bg-brand-ice active:translate-y-px"
                                    >
                                        <span>Selengkapnya (Unduh {{ cvFileExt }})</span>
                                        <span>↓</span>
                                    </a>
                                </div>
                            </section>
                        </div>
                    </div>
                </article>
            </div>
        </section>
    </PublicLayout>
</template>
