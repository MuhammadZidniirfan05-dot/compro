<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { computed, ref } from "vue";

import PublicLayout from "../layouts/PublicLayout.vue";
import { useSiteSettings } from "../composables/useSiteSettings";
import { mediaUrl } from "../utils/media";

const props = defineProps({
    title: { type: String, default: "Layanan Perusahaan" },
    divisions: { type: Array, default: () => [] },
});

const { companyName } = useSiteSettings();

const activeDivisionFilter = ref("all");
const serviceQuery = ref("");

const fallbackDivisions = [
    {
        id: "ti-keamanan-digital",
        code: "01",
        shortLabel: "TI & Keamanan",
        name: "Divisi Teknologi Informasi & Keamanan Digital",
        summary:
            "Penguatan infrastruktur teknologi informasi, keamanan siber, tata kelola sistem, dan otentikasi digital.",
        cardBg: "bg-brand-blue",
        icon: "shield",
        services: [
            {
                icon: "shield",
                title: "Keamanan Informasi & Siber",
                description:
                    "Audit infrastruktur TI, uji penetrasi sistem, dan pendampingan kepatuhan standar keamanan data (seperti ISO 27001).",
            },
            {
                icon: "network",
                title: "Tata Kelola & Masterplan TI",
                description:
                    "Perencanaan cetak biru teknologi perusahaan, manajemen fasilitas komputer, dan pendampingan transformasi digital.",
            },
            {
                icon: "certificate",
                title: "Layanan Sertifikat Elektronik",
                description:
                    "Penyediaan infrastruktur dan dukungan operasional untuk otentikasi identitas digital dan tanda tangan elektronik yang aman dan sah.",
            },
        ],
    },
    {
        id: "manajemen-sdm",
        code: "02",
        shortLabel: "Manajemen & SDM",
        name: "Divisi Konsultasi Manajemen & Pengembangan SDM",
        summary:
            "Perumusan strategi bisnis, penyusunan SOP, pelatihan eksekutif, hingga penyaluran tenaga kerja global.",
        cardBg: "bg-sky-500",
        icon: "strategy",
        services: [
            {
                icon: "strategy",
                title: "Konsultasi Manajemen & Operasional",
                description:
                    "Pendampingan perumusan strategi bisnis, penyusunan SOP, dan optimalisasi tata kelola organisasi.",
            },
            {
                icon: "training",
                title: "Pelatihan Bisnis & Eksekutif (Training Center)",
                description:
                    "Penyelenggaraan in-house training, upgrading, dan lokakarya untuk peningkatan kapasitas SDM dan manajemen.",
            },
            {
                icon: "globe",
                title: "Seleksi & Penempatan Tenaga Kerja Global",
                description:
                    "Layanan asesmen, rekrutmen, dan penyaluran tenaga kerja profesional untuk memenuhi kebutuhan pasar luar negeri.",
            },
        ],
    },
    {
        id: "arsitektur-teknik-transportasi",
        code: "03",
        shortLabel: "Arsitektur & Teknik",
        name: "Divisi Arsitektur, Keinsinyuran & Transportasi",
        summary:
            "Perancangan desain arsitektur, studi kelayakan keinsinyuran, dan perencanaan sistem transportasi terpadu.",
        cardBg: "bg-[#1e40af]",
        icon: "compass",
        services: [
            {
                icon: "compass",
                title: "Desain Arsitektur",
                description:
                    "Perencanaan, perancangan ruang, dan desain visual bangunan yang fungsional serta estetis untuk berbagai kebutuhan proyek.",
            },
            {
                icon: "helmet",
                title: "Keinsinyuran & Konsultasi Teknis (Engineering)",
                description:
                    "Studi kelayakan teknis, manajemen proyek, dan pengawasan konstruksi infrastruktur.",
            },
            {
                icon: "route",
                title: "Konsultasi Sistem Transportasi",
                description:
                    "Analisis efisiensi rute, perencanaan sistem transportasi terpadu, dan optimasi logistik operasional.",
            },
        ],
    },
    {
        id: "manajemen-acara",
        code: "04",
        shortLabel: "Event (MICE)",
        name: "Divisi Manajemen Acara (Event Management)",
        summary:
            "Pengelolaan agenda korporasi, rapat kerja, konferensi, pameran, dan perjalanan insentif secara profesional.",
        cardBg: "bg-brand-navy",
        icon: "mic",
        services: [
            {
                icon: "mic",
                title: "Penyelenggaraan MICE",
                description:
                    "Manajemen profesional dan event organizing menyeluruh untuk Rapat Kerja (Raker), konferensi, pameran, hingga perjalanan insentif perusahaan.",
            },
        ],
    },
];

const divisions = computed(() =>
    props.divisions?.length ? props.divisions : fallbackDivisions,
);

const visibleDivisions = computed(() => {
    const list = divisions.value;
    const q = serviceQuery.value.trim().toLowerCase();
    const base =
        activeDivisionFilter.value === "all" || q
            ? list
            : list.filter(
                  (d) => (d.slug || d.id) === activeDivisionFilter.value,
              );

    if (!q) return base;

    return base
        .map((div) => {
            const divMatches =
                div.name.toLowerCase().includes(q) ||
                (div.summary || "").toLowerCase().includes(q);
            const matchedServices = (div.services || []).filter(
                (s) =>
                    s.title.toLowerCase().includes(q) ||
                    (s.description || "").toLowerCase().includes(q),
            );
            if (divMatches) return div;
            if (matchedServices.length) {
                return { ...div, services: matchedServices };
            }
            return null;
        })
        .filter(Boolean);
});

const divisionImages = {
    "ti-keamanan-digital": "/images/hero/hero-2.jpg",
    "manajemen-sdm": "/images/hero/hero-3.jpg",
    "arsitektur-teknik-transportasi": "/images/tujuan-ilustrasi.jpg",
    "manajemen-acara": "/images/nilai-ilustrasi.jpg",
};

function divisionKey(division) {
    return division.slug || division.id;
}

function divisionImage(division) {
    return (
        mediaUrl(division.image) ||
        divisionImages[divisionKey(division)] ||
        "/images/hero/hero-2.jpg"
    );
}

function divisionLayout(division, index) {
    if (division.layout_variant) return division.layout_variant;
    const key = divisionKey(division);
    if (key === "ti-keamanan-digital") return "overlap-right";
    if (key === "manajemen-sdm") return "bento-top";
    if (key === "arsitektur-teknik-transportasi") return "navy-glass";
    if (key === "manajemen-acara") return "showcase-center";
    return ["overlap-right", "bento-top", "navy-glass", "showcase-center"][
        index % 4
    ];
}

function submitServiceSearch() {
    if (typeof document !== "undefined") {
        const firstId = visibleDivisions.value[0]?.id || "ti-keamanan-digital";
        const el = document.getElementById(firstId);
        if (el) {
            el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
}

function selectDivisionFromHero(id) {
    serviceQuery.value = "";
    activeDivisionFilter.value = "all";
    if (typeof document !== "undefined") {
        const el = document.getElementById(id);
        if (el) {
            el.scrollIntoView({ behavior: "smooth", block: "start" });
        }
    }
}
</script>

<template>
    <Head :title="`${title} — ${companyName} Innovation Research`">
        <meta
            name="description"
            :content="`Layanan profesional PT. ${companyName} Innovation Research mencakup Teknologi Informasi & Keamanan Digital, Konsultasi Manajemen & SDM, Arsitektur & Keinsinyuran, serta Manajemen Acara (MICE).`"
        />
    </Head>

    <PublicLayout>
        <!-- ========================================================= -->
        <!-- 1+. SATU DIVISI LAYANAN PER SECTION (DESAIN BERVARIASI)   -->
        <!-- ========================================================= -->
        <template v-if="visibleDivisions.length">
            <section
                v-for="(division, dIdx) in visibleDivisions"
                :key="divisionKey(division)"
                :id="divisionKey(division)"
                class="scroll-mt-24 border-t border-slate-100 py-14 sm:py-20"
                :class="{
                    'bg-white':
                        divisionLayout(division, dIdx) === 'overlap-right' ||
                        divisionLayout(division, dIdx) === 'showcase-center',
                    'bg-[#F4F8FE]': divisionLayout(division, dIdx) === 'bento-top',
                    'bg-gradient-to-br from-brand-navy via-[#0b2a66] to-[#123d8f] text-white border-brand-navy':
                        divisionLayout(division, dIdx) === 'navy-glass',
                }"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <!-- LAYOUT 1: KARTU PUTIH OVERLAP KIRI + FOTO TINGGI KANAN -->
                    <div
                        v-if="divisionLayout(division, dIdx) === 'overlap-right'"
                        class="grid grid-cols-1 items-stretch gap-8 lg:grid-cols-12 lg:gap-8"
                    >
                        <div
                            class="relative z-10 flex flex-col justify-center lg:col-span-7"
                        >
                            <h2
                                class="max-w-2xl text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-[#010203] sm:text-3xl lg:text-[34px]"
                            >
                                {{ division.name }}
                            </h2>

                            <p
                                class="mt-3 max-w-xl text-sm leading-relaxed text-slate-600 sm:text-[15px]"
                            >
                                {{ division.summary }}
                            </p>

                            <div class="mt-7 grid grid-cols-1 gap-4 lg:-mr-16">
                                <article
                                    v-for="service in division.services"
                                    :key="service.title"
                                    class="group flex items-start gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-[0_12px_32px_rgba(15,23,42,0.06)] transition duration-300 hover:-translate-y-0.5 hover:border-brand-blue/35 hover:shadow-[0_18px_40px_rgba(12,45,107,0.1)] sm:p-6"
                                >
                                    <span
                                        class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-ice text-brand-blue transition group-hover:bg-brand-blue group-hover:text-white"
                                    >
                                        <svg
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            class="h-4 w-4"
                                        >
                                            <polyline points="20 6 9 17 4 12" />
                                        </svg>
                                    </span>

                                    <div class="min-w-0">
                                        <h3
                                            class="text-base font-bold leading-snug text-[#010203] sm:text-[17px]"
                                        >
                                            {{ service.title }}
                                        </h3>
                                        <p
                                            class="mt-1.5 text-sm leading-relaxed text-slate-600"
                                        >
                                            {{ service.description }}
                                        </p>
                                    </div>
                                </article>
                            </div>
                        </div>

                        <div class="lg:col-span-5">
                            <div
                                class="h-full min-h-[300px] overflow-hidden rounded-[24px] bg-brand-mist shadow-ambient sm:min-h-[380px] lg:min-h-[460px]"
                            >
                                <img
                                    :src="divisionImage(division)"
                                    :alt="division.name"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- LAYOUT 2: FOTO KIRI + HEADER KANAN, DI BAWAH 3 KARTU HORIZONTAL -->
                    <div v-else-if="divisionLayout(division, dIdx) === 'bento-top'">
                        <div
                            class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-10"
                        >
                            <div class="lg:col-span-5">
                                <div
                                    class="aspect-[16/10] overflow-hidden rounded-[24px] bg-brand-mist shadow-ambient"
                                >
                                    <img
                                        :src="divisionImage(division)"
                                        :alt="division.name"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                            </div>

                            <div class="lg:col-span-7">
                                <h2
                                    class="text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-[#010203] sm:text-3xl lg:text-[34px]"
                                >
                                    {{ division.name }}
                                </h2>
                                <p
                                    class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-[15px]"
                                >
                                    {{ division.summary }}
                                </p>
                                <div
                                    v-if="(division.highlights || []).length"
                                    class="mt-5 flex flex-wrap gap-2"
                                >
                                    <span
                                        v-for="tag in division.highlights"
                                        :key="tag"
                                        class="rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs ring-1 ring-slate-200/70"
                                    >
                                        {{ tag }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="mt-9 grid grid-cols-1 gap-5 md:grid-cols-3"
                        >
                            <article
                                v-for="(service, sIdx) in division.services"
                                :key="service.title"
                                class="flex flex-col justify-between rounded-[22px] border border-slate-200/80 border-t-4 border-t-brand-blue bg-white p-6 shadow-2xs transition duration-300 hover:-translate-y-0.5 hover:shadow-ambient"
                            >
                                <div>
                                    <span
                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-brand-ice font-display text-xs font-extrabold text-brand-blue"
                                    >
                                        0{{ sIdx + 1 }}
                                    </span>
                                    <h3
                                        class="mt-4 text-base font-bold leading-snug text-[#010203] sm:text-[17px]"
                                    >
                                        {{ service.title }}
                                    </h3>
                                    <p
                                        class="mt-2 text-sm leading-relaxed text-slate-600"
                                    >
                                        {{ service.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>

                    <!-- LAYOUT 3: LATAR NAVY ELEGAN + KARTU KACA TRANSPARAN -->
                    <div
                        v-else-if="divisionLayout(division, dIdx) === 'navy-glass'"
                        class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-10"
                    >
                        <div class="lg:col-span-5">
                            <h2
                                class="text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-white sm:text-3xl lg:text-[34px]"
                            >
                                {{ division.name }}
                            </h2>
                            <p
                                class="mt-3 text-sm leading-relaxed text-sky-100/85 sm:text-[15px]"
                            >
                                {{ division.summary }}
                            </p>

                            <div
                                class="mt-6 aspect-[16/10] overflow-hidden rounded-[22px] border border-white/15 bg-brand-navy/40 shadow-2xl"
                            >
                                <img
                                    :src="divisionImage(division)"
                                    :alt="division.name"
                                    loading="lazy"
                                    class="h-full w-full object-cover"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 lg:col-span-7">
                            <article
                                v-for="(service, sIdx) in division.services"
                                :key="service.title"
                                class="flex items-start gap-4 rounded-2xl border border-white/15 bg-white/10 p-5 backdrop-blur-md transition duration-300 hover:border-sky-300/40 hover:bg-white/15 sm:p-6"
                            >
                                <span
                                    class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-400/20 font-display text-xs font-extrabold text-sky-200 ring-1 ring-sky-300/30"
                                >
                                    0{{ sIdx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <h3
                                        class="text-base font-bold leading-snug text-white sm:text-[17px]"
                                    >
                                        {{ service.title }}
                                    </h3>
                                    <p
                                        class="mt-1.5 text-sm leading-relaxed text-sky-100/85"
                                    >
                                        {{ service.description }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>

                    <!-- LAYOUT 4: SHOWCASE FEATURE CARD TERPUSAT -->
                    <div v-else>
                        <div class="mx-auto max-w-2xl text-center">
                            <h2
                                class="text-2xl font-extrabold leading-[1.2] tracking-[-0.025em] text-[#010203] sm:text-3xl lg:text-[34px]"
                            >
                                {{ division.name }}
                            </h2>
                            <p
                                class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-[15px]"
                            >
                                {{ division.summary }}
                            </p>
                        </div>

                        <div
                            class="mt-8 grid grid-cols-1 items-center gap-6 overflow-hidden rounded-[28px] border border-slate-200/80 bg-gradient-to-br from-[#F7FAFF] via-white to-[#EDF4FD] p-5 shadow-ambient md:grid-cols-12 md:gap-8 md:p-8"
                        >
                            <div class="md:col-span-6">
                                <div
                                    class="aspect-[16/10] overflow-hidden rounded-[20px] bg-brand-mist"
                                >
                                    <img
                                        :src="divisionImage(division)"
                                        :alt="division.name"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                            </div>

                            <div class="space-y-4 md:col-span-6">
                                <article
                                    v-for="service in division.services"
                                    :key="service.title"
                                    class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-2xs sm:p-6"
                                >
                                    <h3
                                        class="text-lg font-bold leading-snug text-[#010203]"
                                    >
                                        {{ service.title }}
                                    </h3>
                                    <p
                                        class="mt-2 text-sm leading-relaxed text-slate-600"
                                    >
                                        {{ service.description }}
                                    </p>
                                    <div
                                        v-if="(division.highlights || []).length"
                                        class="mt-4 flex flex-wrap gap-2"
                                    >
                                        <span
                                            v-for="tag in division.highlights"
                                            :key="tag"
                                            class="rounded-full bg-brand-ice px-3 py-1 text-[11px] font-semibold text-brand-blue"
                                        >
                                            {{ tag }}
                                        </span>
                                    </div>
                                </article>

                                <Link
                                    href="/kontak"
                                    class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-6 py-2.5 text-xs font-semibold text-white transition"
                                >
                                    <span>Konsultasikan Agenda Acara</span>
                                    <span>→</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </template>

        <section
            v-else
            class="border-t border-slate-100 bg-white py-16"
        >
            <div class="mx-auto max-w-lg px-4">
                <div
                    class="rounded-[24px] border border-slate-200/80 bg-[#F9FBFE] p-8 text-center"
                >
                    <p class="font-display text-base font-bold text-brand-navy">
                        Layanan tidak ditemukan
                    </p>
                    <p class="mt-1.5 text-sm text-slate-500">
                        Tidak ada layanan yang cocok dengan kata kunci "{{
                            serviceQuery
                        }}".
                    </p>
                    <button
                        type="button"
                        @click="
                            serviceQuery = '';
                            activeDivisionFilter = 'all';
                        "
                        class="btn-pill-navy mt-5 inline-flex rounded-full px-5 py-2 text-xs font-semibold text-white"
                    >
                        Reset Pencarian
                    </button>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
