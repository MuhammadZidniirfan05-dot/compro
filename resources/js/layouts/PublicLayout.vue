<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { useSiteSettings } from "../composables/useSiteSettings";
import GoogleMapEmbed from "../components/GoogleMapEmbed.vue";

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
    { label: "Visi & Misi", href: "/visi-misi" },
    { label: "Tujuan Perusahaan", href: "/tujuan-perusahaan" },
    { label: "Nilai Perusahaan", href: "/nilai-perusahaan" },
    { label: "Direktur", href: "/direktur-eksekutif" },
    { label: "Tim Ahli", href: "/tim-ahli" },
    { label: "Struktur Organisasi", href: "/struktur-organisasi" },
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
                        class="h-8 w-auto object-contain sm:h-9"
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
                        href="/layanan"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/layanan')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Layanan
                    </Link>

                    <Link
                        href="/publikasi"
                        class="rounded-full px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition"
                        :class="
                            isActive('/publikasi')
                                ? 'bg-white font-semibold text-brand-navy shadow-xs'
                                : 'text-slate-600 hover:text-brand-navy'
                        "
                    >
                        Publikasi Riset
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
                        Project IT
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
                        Project Teknologi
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
                        href="/layanan"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Layanan
                    </Link>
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
                        Project IT
                    </Link>
                    <Link
                        href="/project-teknologi"
                        @click="closeAllMenus"
                        class="block rounded-xl px-3.5 py-2.5 text-sm font-semibold text-brand-navy hover:bg-brand-mist"
                    >
                        Project Teknologi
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
                    placeholder="Cari publikasi, berita, project IT, atau teknologi..."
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

        <!-- FOOTER LENGKAP PERUSAHAAN -->
        <footer
            class="relative z-20 border-t border-brand-navy/10 bg-gradient-to-b from-brand-ice/90 via-[#DCEBFA] to-[#CBE1F8] pt-10 pb-6 text-brand-navy sm:pt-14 sm:pb-8"
        >
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div
                    class="grid grid-cols-2 gap-x-6 gap-y-7 pb-8 sm:pb-10 lg:grid-cols-12 lg:gap-8 lg:pb-12"
                >
                    <!-- Kolom 1: Identitas Perusahaan & Media Sosial -->
                    <div
                        class="col-span-2 border-b border-brand-navy/10 pb-7 lg:col-span-4 lg:border-b-0 lg:pb-0"
                    >
                        <Link
                            href="/"
                            class="inline-flex items-center rounded-2xl bg-white/80 px-4 py-2.5 shadow-2xs ring-1 ring-white/90"
                        >
                            <div class="leading-tight">
                                <span
                                    class="block font-display text-base font-extrabold tracking-[0.04em] text-brand-navy"
                                >
                                    {{ companyName }}
                                </span>
                                <span
                                    class="block text-[9px] font-semibold uppercase tracking-[0.16em] text-brand-blue"
                                >
                                    Innovation Research
                                </span>
                            </div>
                        </Link>

                        <p
                            class="mt-4 max-w-sm text-sm leading-relaxed text-slate-600"
                        >
                            PT. Batani Innovation Research adalah perusahaan
                            konsultan yang berfokus pada riset sosial dan
                            teknologi informasi untuk mendukung pengambilan
                            keputusan strategis berbasis data dan bukti.
                        </p>

                        <div class="mt-5">
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                            >
                                Ikuti Kami
                            </p>
                            <div
                                v-if="socialLinks.length"
                                class="mt-2.5 flex flex-wrap items-center gap-2"
                            >
                                <a
                                    v-for="link in socialLinks"
                                    :key="link.id"
                                    :href="link.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-white/80 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs backdrop-blur-sm transition hover:bg-white hover:text-brand-blue"
                                >
                                    <svg
                                        v-if="(link.icon || link.platform) === 'facebook'"
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                                    </svg>
                                    <svg
                                        v-else-if="(link.icon || link.platform) === 'instagram'"
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                                        <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                        <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
                                    </svg>
                                    <svg
                                        v-else-if="(link.icon || link.platform) === 'youtube'"
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z" />
                                        <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" />
                                    </svg>
                                    <svg
                                        v-else-if="(link.icon || link.platform) === 'linkedin'"
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" />
                                        <rect x="2" y="9" width="4" height="12" />
                                        <circle cx="4" cy="4" r="2" />
                                    </svg>
                                    <svg
                                        v-else-if="(link.icon || link.platform) === 'x'"
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path d="M4 4l11.733 16h4.267l-11.733 -16z" />
                                        <path d="M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772" />
                                    </svg>
                                    <svg
                                        v-else-if="(link.icon || link.platform) === 'tiktok'"
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
                                    </svg>
                                    <svg
                                        v-else
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <circle cx="12" cy="12" r="10" />
                                        <line x1="2" y1="12" x2="22" y2="12" />
                                        <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                                    </svg>
                                    <span>{{
                                        link.label || link.platform
                                    }}</span>
                                </a>
                            </div>
                            <div
                                v-else
                                class="mt-2.5 flex flex-wrap items-center gap-2"
                            >
                                <a
                                    href="https://www.instagram.com/batani.research/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="Instagram BATANI"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-white/80 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs backdrop-blur-sm transition hover:bg-white hover:text-brand-blue"
                                >
                                    <svg
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <rect
                                            x="2"
                                            y="2"
                                            width="20"
                                            height="20"
                                            rx="5"
                                            ry="5"
                                        />
                                        <path
                                            d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"
                                        />
                                        <line
                                            x1="17.5"
                                            y1="6.5"
                                            x2="17.51"
                                            y2="6.5"
                                        />
                                    </svg>
                                    <span>Instagram</span>
                                </a>
                                <a
                                    href="https://www.facebook.com/share/1CWZuzMPf9/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="Facebook BATANI"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-white/80 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs backdrop-blur-sm transition hover:bg-white hover:text-brand-blue"
                                >
                                    <svg
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"
                                        />
                                    </svg>
                                    <span>Facebook</span>
                                </a>
                                <a
                                    href="https://www.youtube.com/"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="YouTube BATANI"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-white/80 bg-white/80 px-3.5 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs backdrop-blur-sm transition hover:bg-white hover:text-brand-blue"
                                >
                                    <svg
                                        class="h-3.5 w-3.5"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"
                                        />
                                        <polygon
                                            points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"
                                        />
                                    </svg>
                                    <span>YouTube</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Kolom 2: Profil Perusahaan -->
                    <div class="col-span-1 lg:col-span-2">
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue sm:text-xs"
                        >
                            Perusahaan
                        </p>
                        <ul
                            class="mt-3.5 space-y-2 text-[13px] text-slate-700 sm:mt-4 sm:space-y-2.5 sm:text-sm"
                        >
                            <li>
                                <Link
                                    href="/visi-misi"
                                    class="transition hover:text-brand-blue"
                                    >Visi &amp; Misi</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/tim-ahli"
                                    class="transition hover:text-brand-blue"
                                    >Tim Ahli</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/struktur-organisasi"
                                    class="transition hover:text-brand-blue"
                                    >Struktur Organisasi</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/nilai-perusahaan"
                                    class="transition hover:text-brand-blue"
                                    >Nilai Perusahaan</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/pencapaian"
                                    class="transition hover:text-brand-blue"
                                    >Pencapaian</Link
                                >
                            </li>
                        </ul>
                    </div>

                    <!-- Kolom 3: Publikasi & Solusi -->
                    <div class="col-span-1 lg:col-span-3">
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue sm:text-xs"
                        >
                            Publikasi &amp; Solusi
                        </p>
                        <ul
                            class="mt-3.5 space-y-2 text-[13px] text-slate-700 sm:mt-4 sm:space-y-2.5 sm:text-sm"
                        >
                            <li>
                                <Link
                                    href="/publikasi"
                                    class="transition hover:text-brand-blue"
                                    >Publikasi Riset</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/berita"
                                    class="transition hover:text-brand-blue"
                                    >Berita Terkini</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/project-it"
                                    class="transition hover:text-brand-blue"
                                    >Project IT</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/project-teknologi"
                                    class="transition hover:text-brand-blue"
                                    >Project Teknologi</Link
                                >
                            </li>
                            <li>
                                <Link
                                    href="/search"
                                    class="transition hover:text-brand-blue"
                                    >Pencarian Konten</Link
                                >
                            </li>
                        </ul>
                    </div>

                    <!-- Kolom 4: Kontak & Alamat -->
                    <div
                        class="col-span-2 border-t border-brand-navy/10 pt-7 lg:col-span-3 lg:border-t-0 lg:pt-0"
                    >
                        <p
                            class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue sm:text-xs"
                        >
                            Kontak &amp; Lokasi
                        </p>
                        <ul
                            class="mt-3.5 grid grid-cols-1 gap-3 text-[13px] text-slate-700 sm:mt-4 sm:grid-cols-2 sm:text-sm lg:grid-cols-1"
                        >
                            <li class="break-words leading-relaxed">
                                <span
                                    class="block text-xs font-semibold text-brand-navy"
                                    >Alamat Kantor</span
                                >
                                {{
                                    companyAddress ||
                                    "Jl. Bukit Unggul Raya No.26, Bendan Ngisor, Kec. Gajahmungkur, Kota Semarang, Jawa Tengah 50233"
                                }}
                            </li>
                            <li class="break-all sm:break-words">
                                <span
                                    class="block text-xs font-semibold text-brand-navy"
                                    >Email</span
                                >
                                <a
                                    :href="`mailto:${companyEmail || 'researchbataniinnovation@gmail.com'}`"
                                    class="transition hover:text-brand-blue"
                                    >{{
                                        companyEmail ||
                                        "researchbataniinnovation@gmail.com"
                                    }}</a
                                >
                            </li>
                            <li>
                                <span
                                    class="block text-xs font-semibold text-brand-navy"
                                    >Telepon</span
                                >
                                <a
                                    :href="`tel:${companyPhone || '+6281200000000'}`"
                                    class="transition hover:text-brand-blue"
                                    >{{ companyPhone || "+62 812-0000-0000" }}</a
                                >
                            </li>
                            <li>
                                <span
                                    class="block text-xs font-semibold text-brand-navy"
                                    >Jam Operasional</span
                                >
                                Senin – Jumat · 08.00 – 17.00 WIB
                            </li>
                        </ul>

                        <div
                            class="mt-4 overflow-hidden rounded-2xl border border-white/80 bg-white/80 p-1.5 shadow-2xs backdrop-blur-sm"
                        >
                            <GoogleMapEmbed
                                height-class="h-32 sm:h-36 rounded-xl"
                                :zoom="17"
                            />
                        </div>

                        <Link
                            href="/kontak"
                            class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-brand-blue transition hover:text-brand-navy"
                        >
                            <span>Kirim Pesan atau Kerja Sama</span>
                            <span>→</span>
                        </Link>
                    </div>
                </div>

                <!-- Floating Frosted Capsule Bottom Bar -->
                <div
                    class="flex items-center justify-center rounded-2xl border border-white/75 bg-white/75 px-4 py-3 text-center backdrop-blur-md sm:rounded-full sm:px-6 sm:py-3.5"
                >
                    <p
                        class="text-[11px] font-medium leading-relaxed text-slate-600 sm:text-xs"
                    >
                        &copy; {{ new Date().getFullYear() }} {{ companyName }}
                        Innovation Research. All Rights Reserved.
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>
