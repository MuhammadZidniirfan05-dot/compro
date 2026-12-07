<script setup>
import { router } from "@inertiajs/vue3";

const props = defineProps({
    availableYears: {
        type: Array,
        default: () => [],
    },
    initialYear: {
        type: [Number, String],
        default: null,
    },
    search: {
        type: String,
        default: "",
    },
    endpoint: {
        type: String,
        required: true,
    },
});

function onChange(event) {
    const year = (event.target.value || "").trim();
    const q = (props.search || "").trim();
    const params = {};

    if (q) params.search = q;
    if (year) params.year = year;

    router.get(props.endpoint, params, {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <div
        v-if="availableYears && availableYears.length"
        class="mb-6 flex items-center justify-center"
    >
        <div class="inline-flex items-center gap-2">
            <label
                for="filter-year"
                class="text-xs font-medium text-slate-500"
            >
                Tahun
            </label>
            <select
                id="filter-year"
                :value="initialYear ? String(initialYear) : ''"
                @change="onChange"
                class="rounded-full border border-slate-200 bg-white px-4 py-1.5 text-xs font-semibold text-brand-navy shadow-2xs outline-none transition focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
            >
                <option value="">Semua Tahun</option>
                <option
                    v-for="year in availableYears"
                    :key="year"
                    :value="String(year)"
                >
                    {{ year }}
                </option>
            </select>
        </div>
    </div>
</template>
