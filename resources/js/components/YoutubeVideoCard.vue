<script setup>
import { computed, ref } from "vue";
import { useParallax } from "../composables/useParallax";
import { mediaUrl } from "../utils/media";

const props = defineProps({
    youtubeUrl: {
        type: String,
        default: "",
    },
    fallbackImage: {
        type: String,
        default: "",
    },
    title: {
        type: String,
        default: "Profil BATANI Innovation Research",
    },
});

const isPlaying = ref(false);
const { targetRef, offset } = useParallax(0.06, 20);

function extractYouTubeId(url) {
    if (!url || typeof url !== "string") return null;

    const match = url
        .trim()
        .match(
            /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([A-Za-z0-9_-]{11})/,
        );

    return match?.[1] || null;
}

const videoId = computed(() => extractYouTubeId(props.youtubeUrl));

const thumbnailUrl = computed(() => {
    if (videoId.value) {
        return `https://i.ytimg.com/vi/${videoId.value}/hqdefault.jpg`;
    }
    return mediaUrl(props.fallbackImage) || "/images/hero/hero-2.webp";
});

const embedUrl = computed(() => {
    if (!videoId.value) return null;
    return `https://www.youtube-nocookie.com/embed/${videoId.value}?autoplay=1&rel=0`;
});
</script>

<template>
    <div ref="targetRef" class="relative">
        <div
            class="group relative aspect-video w-full overflow-hidden rounded-[24px] border-4 border-white bg-brand-deep shadow-ambient"
        >
            <iframe
                v-if="isPlaying && embedUrl"
                :src="embedUrl"
                :title="title"
                class="h-full w-full border-0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
            />

            <template v-else>
                <div
                    class="h-[112%] w-full -translate-y-[6%] will-change-transform"
                    :style="{ transform: `translate3d(0, ${offset}px, 0)` }"
                >
                    <img
                        :src="thumbnailUrl"
                        :alt="title"
                        loading="lazy"
                        class="h-full w-full object-cover transition duration-500 ease-out group-hover:scale-[1.025]"
                    />
                </div>

                <div
                    class="pointer-events-none absolute inset-0 bg-brand-deep/30 transition duration-300 group-hover:bg-brand-deep/20"
                />

                <button
                    v-if="videoId"
                    type="button"
                    @click="isPlaying = true"
                    aria-label="Putar video profil BATANI"
                    class="absolute inset-0 flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-blue"
                >
                    <span
                        class="flex h-16 w-16 items-center justify-center rounded-full bg-brand-navy text-white shadow-lg transition duration-200 group-hover:scale-105 group-hover:bg-brand-blue active:scale-95"
                    >
                        <svg
                            class="ml-1 h-6 w-6"
                            viewBox="0 0 24 24"
                            fill="currentColor"
                        >
                            <path d="M8 5v14l11-7z" />
                        </svg>
                    </span>
                </button>
            </template>
        </div>
    </div>
</template>
