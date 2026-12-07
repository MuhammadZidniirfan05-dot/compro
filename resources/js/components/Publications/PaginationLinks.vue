<script setup>
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps({
    links: {
        type: Array,
        default: () => [],
    },
    paginator: {
        type: Object,
        default: null,
    },
});

const numericLinks = computed(() => {
    const rawLinks = props.paginator?.links || props.links || [];
    return rawLinks
        .map((link) => ({
            ...link,
            pageNumber: Number.parseInt(String(link.label).trim(), 10),
        }))
        .filter((link) => !Number.isNaN(link.pageNumber));
});

const visiblePages = computed(() => {
    const pages = numericLinks.value;
    if (!pages.length) return [];

    const total = pages.length;
    const activeIndex = Math.max(
        0,
        pages.findIndex((p) => p.active),
    );

    if (total <= 3) {
        return pages;
    }

    const start = Math.max(0, Math.min(activeIndex - 1, total - 3));
    return pages.slice(start, start + 3);
});
</script>

<template>
    <nav
        v-if="visiblePages.length"
        aria-label="Navigasi halaman"
        class="mt-10 flex items-center justify-center gap-2"
    >
        <template v-for="page in visiblePages" :key="page.pageNumber">
            <span
                v-if="page.active || !page.url"
                class="inline-flex h-9 w-9 items-center justify-center rounded-full text-xs transition"
                :class="
                    page.active
                        ? 'bg-brand-navy font-bold text-white shadow-sm'
                        : 'border border-slate-200/80 bg-white font-light text-slate-400'
                "
            >
                {{ page.pageNumber }}
            </span>
            <Link
                v-else
                :href="page.url"
                preserve-scroll
                class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200/80 bg-white text-xs font-light text-slate-400 transition hover:border-brand-blue/40 hover:text-brand-blue"
            >
                {{ page.pageNumber }}
            </Link>
        </template>
    </nav>
</template>
