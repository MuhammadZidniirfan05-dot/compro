<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({
    links: {
        type: Array,
        default: () => [],
    },
});

function formatLabel(label) {
    if (!label) return "";
    return label
        .replace(/&laquo;\s*Previous/i, "← Sebelumnya")
        .replace(/Next\s*&raquo;/i, "Berikutnya →")
        .replace(/&laquo;/g, "←")
        .replace(/&raquo;/g, "→");
}
</script>

<template>
    <nav
        v-if="links && links.length > 3"
        aria-label="Navigasi halaman"
        class="mt-10 flex flex-wrap items-center justify-center gap-1.5"
    >
        <template v-for="(link, idx) in links" :key="idx">
            <span
                v-if="!link.url"
                class="inline-flex min-w-[36px] items-center justify-center rounded-full border border-slate-200/70 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-400"
                v-html="formatLabel(link.label)"
            />
            <Link
                v-else
                :href="link.url"
                preserve-scroll
                class="inline-flex min-w-[36px] items-center justify-center rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                :class="
                    link.active
                        ? 'bg-brand-navy text-white shadow-sm'
                        : 'border border-slate-200 bg-white text-slate-600 hover:border-brand-blue/40 hover:text-brand-blue'
                "
                v-html="formatLabel(link.label)"
            />
        </template>
    </nav>
</template>
