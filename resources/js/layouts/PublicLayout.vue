<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { useSiteSettings } from "../composables/useSiteSettings";

const props = defineProps({
    transparentHeader: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const {
    companyName,
    companyLogo,
    companyEmail,
    companyPhone,
    companyAddress,
    socialLinks,
} = useSiteSettings();

const isScrolled = ref(false);
const mobileMenuOpen = ref(false);
const searchOpen = ref(false);
const searchQuery = ref("");
const activeDropdown = ref(null);
const mobileAccordion = ref(null);

const currentUrl = computed(() => page.url || "/");

const companyLinks = [
    { label: "Tentang Kami", href: "/tentang-kami" },
    { label: "Visi & Misi", href: "/visi-misi" },
    { label: "Tujuan Perusahaan", href: "/tujuan-perusahaan" },
    { label: "Nilai Perusahaan", href: "/nilai-perusahaan" },
    { label: "Direktur Eksekutif", href: "/direktur-eksekutif" },
    { label: "Tim Ahli", href: "/tim-ahli" },
    { label: "Struktur Organisasi", href: "/struktur-organisasi" },
    { label: "Pencapaian", href: "/pencapaian" },
];

function isActive(href) {
    if (href === "/") return currentUrl.value === "/";
    return currentUrl.value.startsWith(href);
}

function handleScroll() {
    isScrolled.value = window.scrollY > 24;
}

function submitSearch() {
    const q = searchQuery.value.trim();
    searchOpen.value = false;
    mobileMenuOpen.value = false;
    router.get("/search", q ? { q } : {});
}

function closeAllMenus() {
    activeDropdown.value = null;
    mobileMenuOpen.value = false;
    searchOpen.value = false;
}

onMounted(() => {
    handleScroll();
    window.addEventListener("scroll", handleScroll, { passive: true });
});

onUnmounted(() => {
    window.removeEventListener("scroll", handleScroll);
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-white text-ink">
        <!-- FLOATING PILL NAVBAR (TRANSPARAN DI HERO, DEEP NAVY BATANI SAAT DI-SCROLL) -->
        <header
            class="fixed inset-x-0 top-0 z-50 transition-all duration-300"
            :class="
                isScrolled || mobileMenuOpen || !props.transparentHeader
                    ? 'border-b border-white/10 bg-brand-navy/95 shadow-md shadow-brand-deep/20 backdrop-blur-md'
                    : 'bg-transparent'
            "
            @mouseleave="activeDropdown = null"
        >
            <div
                class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-4 px-5 sm:h-[84px] sm:px-8"
            >
                <!-- Kiri: Logo BIR -->
                <Link
                    href="/"
                    class="flex h-11 shrink-0 items-center overflow-hidden rounded-full bg-white/95 px-5 shadow-sm ring-1 ring-white/50 backdrop-blur-md transition focus:outline-none sm:h-12"
                    @click="closeAllMenus"
                >
                    <img
                        :src="companyLogo"
                        :alt="companyName"
                        class="h-12 w-auto -translate-y-1 object-contain sm:h-14"
                    />
                </Link>

                <!-- Tengah: Floating Frosted Translucent Pill (Persis Opteam) -->
                <nav
                    class="hidden items-center gap-0.5 rounded-full p-1.5 backdrop-blur-md transition lg:flex"
                    :class="
                        props.transparentHeader && !isScrolled
                            ? 'bg-white/65 shadow-sm ring-1 ring-white/50'
                            : 'border border-slate-200/80 bg-brand-mist/95'
                    "
                    aria-label="Navigasi Utama"
                >
                    <Link
                        href="/"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Beranda
                    </Link>

                    <!-- Dropdown Tentang Kami -->
                    <div
                        class="relative"
                        @mouseenter="activeDropdown = 'company'"
                    >
                        <button
                            type="button"
                            @click="
                                activeDropdown =
                                    activeDropdown === 'company'
                                        ? null
                                        : 'company'
                            "
                            class="inline-flex items-center gap-1 rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                            :class="
                                companyLinks.some((item) => isActive(item.href))
                                    ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                    : 'text-slate-600 hover:text-brand-navy'
                            "
                        >
                            <span>Tentang Kami</span>
                            <svg
                                class="h-3.5 w-3.5 transition-transform duration-150"
                                :class="
                                    activeDropdown === 'company'
                                        ? 'rotate-180'
                                        : ''
                                "
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </button>

                        <div
                            v-show="activeDropdown === 'company'"
                            class="absolute left-0 top-full w-60 pt-3"
                        >
                            <div
                                class="rounded-2xl border border-slate-200/90 bg-white p-2 shadow-ambient"
                            >
                                <Link
                                    v-for="item in companyLinks"
                                    :key="item.href"
                                    :href="item.href"
                                    @click="activeDropdown = null"
                                    class="block rounded-xl px-3.5 py-2 text-sm transition"
                                    :class="
                                        isActive(item.href)
                                            ? 'bg-brand-ice font-semibold text-brand-blue'
                                            : 'text-slate-600 hover:bg-brand-mist hover:text-brand-navy'
                                    "
                                >
                                    {{ item.label }}
                                </Link>
                            </div>
                        </div>
                    </div>

                    <Link
                        href="/publikasi"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/publikasi')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Publikasi
                    </Link>

                    <Link
                        href="/berita"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/berita')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Berita
                    </Link>

                    <Link
                        href="/project-it"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/project-it')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Proyek IT
                    </Link>

                    <Link
                        href="/project-teknologi"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/project-teknologi')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Proyek Teknologi
                    </Link>

                    <Link
                        href="/kontak"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/kontak')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Kontak
                    </Link>
                </nav>

                <!-- Right Actions: Search + Pill CTA + Mobile Hamburger -->
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="searchOpen = !searchOpen"
                        aria-label="Cari di website"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200/80 bg-brand-mist text-brand-navy shadow-xs transition hover:bg-brand-ice"
                    >
                        <svg
                            class="h-[17px] w-[17px]"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z"
                            />
                        </svg>
                    </button>

                    <Link
                        href="/kontak"
                        class="hidden rounded-full px-5 py-2.5 text-[13px] font-semibold transition active:translate-y-px lg:inline-flex"
                        :class="
                            isScrolled || !props.transparentHeader
                                ? 'bg-white text-brand-navy shadow-sm hover:bg-brand-ice'
                                : 'btn-pill-navy text-white'
                        "
                    >
                        Hubungi Kami
                    </Link>

                    <button
                        type="button"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                        aria-label="Buka menu navigasi"
                        :aria-expanded="mobileMenuOpen"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200/80 bg-brand-mist text-brand-navy shadow-xs transition hover:bg-brand-ice lg:hidden"
                    >
                        <svg
                            v-if="!mobileMenuOpen"
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M4 6h16M4 12h16M4 18h16"
                            />
                        </svg>
                        <svg
                            v-else
                            class="h-5 w-5"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Drawer -->
            <div
                v-show="mobileMenuOpen"
                class="max-h-[calc(100vh-5rem)] overflow-y-auto border-t border-slate-200 bg-white px-5 py-4 lg:hidden"
            >
                <div class="space-y-1">
                    <Link
                        href="/"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Beranda
                    </Link>

                    <div>
                        <button
                            type="button"
                            @click="
                                mobileAccordion =
                                    mobileAccordion === 'company'
                                        ? null
                                        : 'company'
                            "
                            class="flex w-full items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                        >
                            <span>Tentang Kami</span>
                            <svg
                                class="h-4 w-4 transition-transform"
                                :class="
                                    mobileAccordion === 'company'
                                        ? 'rotate-180'
                                        : ''
                                "
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M19 9l-7 7-7-7"
                                />
                            </svg>
                        </button>
                        <div
                            v-show="mobileAccordion === 'company'"
                            class="mt-1 space-y-0.5 pl-4"
                        >
                            <Link
                                v-for="item in companyLinks"
                                :key="item.href"
                                :href="item.href"
                                @click="closeAllMenus"
                                class="block rounded-xl px-3.5 py-2 text-sm text-slate-600 hover:bg-brand-mist hover:text-brand-blue"
                            >
                                {{ item.label }}
                            </Link>
                        </div>
                    </div>

                    <Link
                        href="/publikasi"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Publikasi Riset
                    </Link>
                    <Link
                        href="/berita"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Berita
                    </Link>
                    <Link
                        href="/project-it"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Proyek IT
                    </Link>
                    <Link
                        href="/project-teknologi"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Proyek Teknologi
                    </Link>
                    <Link
                        href="/kontak"
                        @click="closeAllMenus"
                        class="btn-pill-navy mt-3 block rounded-full px-5 py-2.5 text-center text-sm font-semibold text-white"
                    >
                        Hubungi Kami
                    </Link>
                </div>
            </div>
        </header>

        <!-- Quick Search Bar Melayang di Luar Header (Center & Ringkas) -->
        <div
            v-show="searchOpen"
            class="pointer-events-none fixed inset-x-0 top-20 z-40 px-5 py-2.5 sm:top-[84px]"
        >
            <form
                @submit.prevent="submitSearch"
                class="pointer-events-auto mx-auto flex w-full max-w-lg items-center rounded-full border border-slate-200 bg-white p-1 shadow-lg shadow-brand-deep/15"
            >
                <input
                    v-model="searchQuery"
                    type="search"
                    maxlength="100"
                    placeholder="Cari publikasi, berita, proyek IT, atau teknologi..."
                    class="w-full rounded-full bg-transparent px-4 py-1.5 text-sm text-ink placeholder:text-slate-400 focus:outline-none"
                />
                <button
                    type="submit"
                    class="btn-pill-navy shrink-0 rounded-full px-5 py-1.5 text-xs font-semibold text-white transition"
                >
                    Cari
                </button>
            </form>
        </div>

        <!-- MAIN CONTENT -->
        <main class="flex-1" :class="props.transparentHeader ? '' : 'pt-20 sm:pt-[84px]'">
            <slot />
        </main>

        <!-- CLOSING + FOOTER PASTEL ATMOSPHERIC WASH (OPTEAM x BIR) -->
        <footer
            class="relative z-20 overflow-hidden bg-gradient-to-b from-brand-ice via-[#DCEBFA] to-[#CBE1F8] pt-20 pb-10 text-brand-navy"
        >
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <!-- Editorial Closing Row -->
                <div
                    class="flex flex-col items-start justify-between gap-8 pb-16 lg:flex-row lg:items-end"
                >
                    <div class="max-w-2xl">
                        <p class="text-xs font-medium text-brand-blue">
                            Kerja Sama &amp; Kemitraan Riset
                        </p>
                        <h2
                            class="mt-3 text-4xl font-bold leading-[1.08] tracking-[-0.025em] text-brand-navy sm:text-5xl"
                        >
                            Berbasis Sains,<br />
                            <span
                                class="font-editorial-italic text-[1.12em] text-brand-blue"
                                >Didorong oleh Inovasi</span
                            >
                        </h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <Link
                            href="/kontak"
                            class="btn-pill-navy inline-flex items-center gap-2 rounded-full px-7 py-3.5 text-sm font-semibold text-white transition active:translate-y-px"
                        >
                            <span>Mulai Kolaborasi</span>
                            <span>→</span>
                        </Link>
                        <Link
                            href="/tim-ahli"
                            class="inline-flex items-center rounded-full border border-brand-navy/20 bg-white/75 px-6 py-3.5 text-sm font-semibold text-brand-navy backdrop-blur-sm transition hover:bg-white"
                        >
                            Kenali Tim Ahli
                        </Link>
                    </div>
                </div>

                <!-- Info Ringkas & Sosial Media -->
                <div
                    v-if="
                        companyEmail ||
                        companyPhone ||
                        companyAddress ||
                        socialLinks.length
                    "
                    class="mb-10 flex flex-wrap items-center justify-between gap-4 border-t border-brand-navy/10 pt-8 text-sm text-slate-700"
                >
                    <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                        <a
                            v-if="companyEmail"
                            :href="`mailto:${companyEmail}`"
                            class="font-medium hover:text-brand-blue"
                            >{{ companyEmail }}</a
                        >
                        <a
                            v-if="companyPhone"
                            :href="`tel:${companyPhone}`"
                            class="font-medium hover:text-brand-blue"
                            >{{ companyPhone }}</a
                        >
                        <span v-if="companyAddress">{{ companyAddress }}</span>
                    </div>

                    <div
                        v-if="socialLinks.length"
                        class="flex flex-wrap items-center gap-2"
                    >
                        <a
                            v-for="link in socialLinks"
                            :key="link.id"
                            :href="link.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="rounded-full bg-white/70 px-3.5 py-1.5 text-xs font-semibold text-brand-navy backdrop-blur-sm transition hover:bg-white hover:text-brand-blue"
                        >
                            {{ link.label || link.platform }}
                        </a>
                    </div>
                </div>

                <!-- Floating Frosted Capsule Footer Bar -->
                <div
                    class="flex flex-col items-center justify-between gap-4 rounded-3xl border border-white/70 bg-white/70 px-6 py-4 backdrop-blur-md sm:flex-row sm:rounded-full"
                >
                    <p class="text-xs font-medium text-slate-600">
                        &copy; {{ new Date().getFullYear() }} {{ companyName }}
                        Innovation Research. All Rights Reserved.
                    </p>

                    <nav
                        class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-medium text-slate-600"
                        aria-label="Navigasi Footer"
                    >
                        <Link href="/" class="hover:text-brand-navy"
                            >Beranda</Link
                        >
                        <Link
                            href="/tentang-kami"
                            class="hover:text-brand-navy"
                            >Tentang Kami</Link
                        >
                        <Link href="/publikasi" class="hover:text-brand-navy"
                            >Publikasi</Link
                        >
                        <Link href="/berita" class="hover:text-brand-navy"
                            >Berita</Link
                        >
                        <Link href="/project-it" class="hover:text-brand-navy"
                            >Proyek IT</Link
                        >
                        <Link
                            href="/project-teknologi"
                            class="hover:text-brand-navy"
                            >Proyek Teknologi</Link
                        >
                        <Link href="/kontak" class="hover:text-brand-navy"
                            >Kontak</Link
                        >
                    </nav>
                </div>
            </div>
        </footer>
    </div>
</template>
