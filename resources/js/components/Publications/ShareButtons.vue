<script setup>
import { computed, onBeforeUnmount, ref } from "vue";

const props = defineProps({
    title: { type: String, default: "" },
});

const copiedMessage = ref("");
let timer = null;

const currentUrl = computed(() => {
    if (typeof window === "undefined") return "";
    return window.location.href;
});

const whatsappHref = computed(() => {
    const text = props.title
        ? `${props.title}\n${currentUrl.value}`
        : currentUrl.value;
    return `https://wa.me/?text=${encodeURIComponent(text)}`;
});

const facebookHref = computed(() => {
    return `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(currentUrl.value)}`;
});

function showNotice(message) {
    copiedMessage.value = message;
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => {
        copiedMessage.value = "";
    }, 3200);
}

async function copyUrl() {
    if (typeof window === "undefined" || !currentUrl.value) return false;
    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(currentUrl.value);
            return true;
        }
    } catch {
        // Fallback below
    }

    try {
        const input = document.createElement("textarea");
        input.value = currentUrl.value;
        input.setAttribute("readonly", "");
        input.style.position = "absolute";
        input.style.left = "-9999px";
        document.body.appendChild(input);
        input.select();
        document.execCommand("copy");
        document.body.removeChild(input);
        return true;
    } catch {
        return false;
    }
}

async function shareInstagram() {
    const ok = await copyUrl();
    showNotice(
        ok
            ? "Tautan disalin! Tempelkan di Story/Bio/DM Instagram."
            : "Buka Instagram untuk membagikan halaman ini.",
    );
    if (typeof window !== "undefined") {
        window.open("https://www.instagram.com/", "_blank", "noopener,noreferrer");
    }
}

onBeforeUnmount(() => {
    if (timer) clearTimeout(timer);
});
</script>

<template>
    <div class="flex flex-col items-start gap-2 sm:items-end">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-slate-500">Bagikan:</span>

            <!-- WhatsApp -->
            <a
                :href="whatsappHref"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Bagikan ke WhatsApp"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/90 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-emerald-500/40 hover:bg-emerald-50 hover:text-emerald-700"
            >
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5 text-emerald-600">
                    <path
                        d="M12.04 2a9.93 9.93 0 0 0-8.46 15.16L2 22l4.98-1.52A9.93 9.93 0 1 0 12.04 2Zm5.8 14.08c-.24.68-1.4 1.3-1.94 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.26-4.8-4.18-4.94-4.38-.14-.2-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.77-.36h.56c.18 0 .42-.07.66.5.24.58.83 2.02.9 2.17.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.31.38-.44.51-.14.14-.3.3-.13.59.17.29.75 1.24 1.62 2.01 1.11.99 2.05 1.3 2.34 1.44.29.15.46.12.63-.07.17-.2.73-.85.92-1.14.2-.29.39-.24.66-.14.27.1 1.7.8 1.99.95.29.15.48.22.55.34.07.12.07.7-.17 1.38Z"
                    />
                </svg>
                <span>WhatsApp</span>
            </a>

            <!-- Facebook -->
            <a
                :href="facebookHref"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Bagikan ke Facebook"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/90 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-blue-600/40 hover:bg-blue-50 hover:text-blue-700"
            >
                <svg viewBox="0 0 24 24" fill="currentColor" class="h-3.5 w-3.5 text-blue-600">
                    <path
                        d="M13.5 22v-8.2h2.75l.41-3.2H13.5V8.55c0-.93.26-1.56 1.59-1.56h1.7V4.13c-.29-.04-1.3-.13-2.47-.13-2.45 0-4.12 1.49-4.12 4.24v2.36H7.43v3.2h2.77V22h3.3Z"
                    />
                </svg>
                <span>Facebook</span>
            </a>

            <!-- Instagram -->
            <button
                type="button"
                @click="shareInstagram"
                aria-label="Bagikan ke Instagram"
                class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/90 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-pink-500/40 hover:bg-pink-50 hover:text-pink-700"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3.5 w-3.5 text-pink-600">
                    <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                    <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
                </svg>
                <span>Instagram</span>
            </button>
        </div>

        <p v-if="copiedMessage" class="text-[11px] font-medium text-pink-600">
            {{ copiedMessage }}
        </p>
    </div>
</template>
