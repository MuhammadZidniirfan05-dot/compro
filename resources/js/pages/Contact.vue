<script setup>
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";

import PublicLayout from "../layouts/PublicLayout.vue";

defineProps({
    title: { type: String, default: "Kontak" },
    seo: { type: Object, default: () => ({}) },
});

const page = usePage();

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
        <section class="mx-auto max-w-3xl px-5 py-12 sm:px-8">
            <p class="text-xs font-medium text-slate-500">
                <Link href="/" class="hover:text-brand-blue">Beranda</Link> /
                {{ title }}
            </p>
            <h1 class="mt-2 text-3xl font-bold text-brand-navy">{{ title }}</h1>

            <div
                v-if="page.props.flash?.success"
                class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
            >
                {{ page.props.flash.success }}
            </div>

            <form @submit.prevent="submit" class="mt-6 space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700"
                        >Nama Lengkap</label
                    >
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">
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
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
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
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700"
                        >Subjek</label
                    >
                    <input
                        v-model="form.subject"
                        type="text"
                        required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
                    />
                    <p
                        v-if="form.errors.subject"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ form.errors.subject }}
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700"
                        >Pesan</label
                    >
                    <textarea
                        v-model="form.message"
                        rows="5"
                        required
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm"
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
                    class="rounded-lg bg-brand-navy px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-60"
                >
                    Kirim Pesan
                </button>
            </form>
        </section>
    </PublicLayout>
</template>
