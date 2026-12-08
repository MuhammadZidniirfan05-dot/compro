<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { computed } from "vue";

import PublicLayout from "../layouts/PublicLayout.vue";
import GoogleMapEmbed from "../components/GoogleMapEmbed.vue";
import { useSiteSettings } from "../composables/useSiteSettings";

defineProps({
    title: { type: String, default: "Kontak" },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();
const { companyAddress, companyEmail, companyPhone, companyMapCoordinates } =
    useSiteSettings();

const resolvedAddress = computed(
    () =>
        companyAddress.value ||
        "Jl. Bukit Unggul Raya No.26, Bendan Ngisor, Kec. Gajahmungkur, Kota Semarang, Jawa Tengah 50233",
);

const resolvedEmail = computed(
    () => companyEmail.value || "researchbataniinnovation@gmail.com",
);

const resolvedPhone = computed(
    () => companyPhone.value || "+62 812-0000-0000",
);

const directMapsUrl = computed(() => {
    const coords = (companyMapCoordinates.value || "").trim();
    if (!coords || coords === "-7.0125275, 110.3982596") {
        return "https://maps.app.goo.gl/sacRjnEoJGMfxkcF9";
    }
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(coords)}`;
});

const form = useForm({
    name: "",
    email: "",
    phone: "",
    subject: "",
    message: "",
});

function submit() {
    form.post("/kontak", {
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head :title="seo?.title || title" />

    <PublicLayout>
        <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-medium text-slate-500">
                    <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                    {{ title }}
                </p>
                <h1
                    class="mt-2 text-3xl font-extrabold tracking-[-0.025em] text-brand-navy sm:text-4xl"
                >
                    {{ title }} &amp;
                    <span class="font-editorial-italic font-normal text-brand-blue"
                        >Lokasi</span
                    >
                </h1>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    Hubungi tim BATANI Innovation Research untuk konsultasi riset,
                    kolaborasi program, maupun pengembangan teknologi.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12 lg:gap-10">
                <!-- KOLOM KIRI: FORM KONTAK -->
                <div class="lg:col-span-6">
                    <div
                        class="rounded-[24px] border border-slate-200/80 bg-white p-6 shadow-ambient sm:p-8"
                    >
                        <h2 class="text-lg font-bold text-brand-navy">
                            Kirim Pesan
                        </h2>

                        <div
                            v-if="page.props.flash?.success"
                            class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
                        >
                            {{ page.props.flash.success }}
                        </div>

                        <form @submit.prevent="submit" class="mt-5 space-y-4">
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700"
                                    >Nama Lengkap</label
                                >
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
                                />
                                <p
                                    v-if="form.errors.name"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-slate-700"
                                        >Email</label
                                    >
                                    <input
                                        v-model="form.email"
                                        type="email"
                                        required
                                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
                                    />
                                    <p
                                        v-if="form.errors.email"
                                        class="mt-1 text-xs text-red-600"
                                    >
                                        {{ form.errors.email }}
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="block text-xs font-semibold text-slate-700"
                                        >Telepon (Opsional)</label
                                    >
                                    <input
                                        v-model="form.phone"
                                        type="text"
                                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
                                    />
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700"
                                    >Subjek</label
                                >
                                <input
                                    v-model="form.subject"
                                    type="text"
                                    required
                                    class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
                                />
                                <p
                                    v-if="form.errors.subject"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.subject }}
                                </p>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700"
                                    >Pesan</label
                                >
                                <textarea
                                    v-model="form.message"
                                    rows="5"
                                    required
                                    class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none transition focus:border-brand-blue focus:ring-2 focus:ring-brand-blue/15"
                                />
                                <p
                                    v-if="form.errors.message"
                                    class="mt-1 text-xs text-red-600"
                                >
                                    {{ form.errors.message }}
                                </p>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="btn-pill-navy inline-flex items-center justify-center rounded-full px-6 py-2.5 text-xs font-semibold text-white transition disabled:opacity-60"
                            >
                                Kirim Pesan
                            </button>
                        </form>
                    </div>
                </div>

                <!-- KOLOM KANAN: INFORMASI LOKASI & GOOGLE MAPS -->
                <div class="space-y-5 lg:col-span-6">
                    <div
                        class="overflow-hidden rounded-[24px] border border-slate-200/80 bg-white p-3 shadow-ambient"
                    >
                        <GoogleMapEmbed
                            height-class="aspect-[16/10] rounded-[18px]"
                            :zoom="17"
                        />

                        <div
                            class="flex flex-wrap items-center justify-between gap-3 px-2 pb-1 pt-3.5"
                        >
                            <div>
                                <p
                                    class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                                >
                                    Peta Lokasi Kantor
                                </p>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    {{ resolvedAddress }}
                                </p>
                            </div>

                            <a
                                :href="directMapsUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-brand-blue/25 bg-brand-ice px-4 py-1.5 text-xs font-semibold text-brand-blue transition hover:bg-brand-blue hover:text-white"
                            >
                                <span>Buka di Google Maps</span>
                                <span>↗</span>
                            </a>
                        </div>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-4 rounded-[24px] border border-slate-200/80 bg-[#F7FAFF] p-6 sm:grid-cols-2"
                    >
                        <div>
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                            >
                                Email Resmi
                            </p>
                            <a
                                :href="`mailto:${resolvedEmail}`"
                                class="mt-1 block break-all text-sm font-semibold text-brand-navy hover:text-brand-blue"
                            >
                                {{ resolvedEmail }}
                            </a>
                        </div>

                        <div>
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.14em] text-brand-blue"
                            >
                                Telepon &amp; Jam Kerja
                            </p>
                            <p class="mt-1 text-sm font-semibold text-brand-navy">
                                {{ resolvedPhone }}
                            </p>
                            <p class="text-xs text-slate-500">
                                Senin – Jumat · 08.00 – 17.00 WIB
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
