import { onMounted, onUnmounted, ref } from "vue";

/**
 * Composable parallax berbasis requestAnimationFrame.
 * Menghasilkan pergerakan kedalaman yang jelas namun tetap halus (60fps).
 */
export function useParallax(speed = 0.42, maxOffset = 220) {
    const targetRef = ref(null);
    const offset = ref(0);

    let rafId = null;
    let reducedMotion = false;

    function update() {
        rafId = null;

        if (reducedMotion || !targetRef.value || typeof window === "undefined") {
            offset.value = 0;
            return;
        }

        const rect = targetRef.value.getBoundingClientRect();
        const viewportHeight = window.innerHeight || 800;

        if (rect.bottom < -200 || rect.top > viewportHeight + 200) {
            return;
        }

        const raw = -rect.top * speed;
        offset.value = Math.max(-maxOffset, Math.min(maxOffset, raw));
    }

    function onScroll() {
        if (rafId !== null) return;
        rafId = window.requestAnimationFrame(update);
    }

    onMounted(() => {
        if (typeof window === "undefined") return;

        reducedMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        ).matches;

        if (!reducedMotion) {
            update();
            window.addEventListener("scroll", onScroll, { passive: true });
            window.addEventListener("resize", onScroll, { passive: true });
        }
    });

    onUnmounted(() => {
        if (typeof window === "undefined") return;
        window.removeEventListener("scroll", onScroll);
        window.removeEventListener("resize", onScroll);
        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
        }
    });

    return {
        targetRef,
        offset,
    };
}
