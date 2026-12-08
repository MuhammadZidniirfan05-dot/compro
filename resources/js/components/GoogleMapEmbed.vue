<script setup>
import { computed } from "vue";

import { useSiteSettings } from "../composables/useSiteSettings";

const props = defineProps({
    heightClass: {
        type: String,
        default: "aspect-[16/10]",
    },
    zoom: {
        type: Number,
        default: 17,
    },
    title: {
        type: String,
        default: "Lokasi Kantor BATANI Innovation Research",
    },
});

const { companyAddress, companyMapCoordinates, googleMapsApiKey } =
    useSiteSettings();

const mapTarget = computed(() => {
    const coords = (companyMapCoordinates.value || "").trim();
    if (coords) return coords;

    return (
        (companyAddress.value || "").trim() ||
        "Jl. Bukit Unggul Raya No.26, Bendan Ngisor, Kec. Gajahmungkur, Kota Semarang, Jawa Tengah 50233"
    );
});

const embedUrl = computed(() => {
    const q = encodeURIComponent(mapTarget.value);
    const apiKey = (googleMapsApiKey.value || "").trim();

    if (apiKey) {
        return `https://www.google.com/maps/embed/v1/place?key=${encodeURIComponent(apiKey)}&q=${q}&zoom=${props.zoom}&language=id`;
    }

    return `https://maps.google.com/maps?q=${q}&t=&z=${props.zoom}&ie=UTF8&iwloc=&output=embed`;
});
</script>

<template>
    <div class="w-full overflow-hidden bg-brand-mist" :class="heightClass">
        <iframe
            :src="embedUrl"
            :title="title"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen
            class="h-full w-full border-0"
        />
    </div>
</template>
