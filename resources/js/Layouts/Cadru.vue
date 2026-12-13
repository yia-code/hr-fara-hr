<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { data } from '../lib/format';

const page = usePage();
const actor = computed(() => page.props.actor);
const ecrane = computed(() =>
    [
        ['/azi', 'Azi'],
        actor.value?.rol === 'director' && ['/angajari', 'Angajări'],
        ['/concedii', 'Concedii'],
        ['/plecari', 'Plecări'],
        ['/oameni', 'Oameni'],
        ['/mesaje', 'Mesaje'],
        ['/reguli', 'Reguli'],
    ].filter(Boolean),
);
const activ = (url) => page.url === url || page.url.startsWith(`${url}?`) || page.url.startsWith(`${url}/`);

const schimba = (e) => router.post('/rol', { angajat_id: e.target.value }, { preserveScroll: true });
const seMuta = ref(false);
const ziuaUrmatoare = () =>
    router.post('/ziua-urmatoare', {}, { preserveScroll: true, onStart: () => (seMuta.value = true), onFinish: () => (seMuta.value = false) });

// Сообщение об успехе висит несколько секунд, ошибка правил до следующего действия.
const succes = ref(null);
let ceas;
watch(
    () => page.flash?.succes,
    (text) => {
        if (!text) return;
        succes.value = text;
        clearTimeout(ceas);
        ceas = setTimeout(() => (succes.value = null), 6000);
    },
    { immediate: true },
);
</script>

<template>
    <div class="min-h-screen">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
                <Link href="/azi" class="leading-tight">
                    <span class="block text-sm font-bold text-teal-800">HR fără HR</span>
                    <span class="block text-xs text-stone-500">{{ page.props.firma }}</span>
                </Link>
                <nav class="flex flex-wrap gap-1 text-sm">
                    <Link
                        v-for="[url, nume] in ecrane"
                        :key="url"
                        :href="url"
                        class="rounded-md px-3 py-1.5 font-medium"
                        :class="activ(url) ? 'bg-teal-50 text-teal-900' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900'"
                    >
                        {{ nume }}
                        <span
                            v-if="url === '/azi' && actor?.sarcini"
                            class="ml-1 rounded-full bg-amber-500 px-1.5 py-px text-[11px] font-bold text-white"
                            >{{ actor.sarcini }}</span
                        >
                    </Link>
                </nav>
                <div class="ml-auto flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2 rounded-md bg-stone-100 py-1 pr-1 pl-3 text-sm">
                        <span class="text-stone-600">Azi</span>
                        <strong class="tabular-nums">{{ data(page.props.azi) }}</strong>
                        <button v-if="page.props.demo" class="btn-secundar btn-mic" :disabled="seMuta" title="Demo: mută data și rulează automatizările zilei" @click="ziuaUrmatoare">
                            Ziua următoare →
                        </button>
                    </div>
                    <label v-if="actor" class="flex items-center gap-2 text-sm">
                        <span class="text-stone-600">Sunt</span>
                        <select class="input w-auto py-1.5" :value="actor.id" @change="schimba">
                            <option v-for="p in page.props.persoane" :key="p.id" :value="p.id">{{ p.nume }} · {{ p.rol }}</option>
                        </select>
                    </label>
                </div>
            </div>
        </header>

        <div class="mx-auto max-w-6xl px-4">
            <Transition enter-from-class="opacity-0 -translate-y-1" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
                <div v-if="succes" class="mt-4 flex items-start justify-between gap-4 rounded-lg border border-teal-200 bg-teal-50 px-4 py-3 text-sm text-teal-950" role="status">
                    {{ succes }}
                    <button class="text-teal-800" aria-label="Închide" @click="succes = null">✕</button>
                </div>
            </Transition>
            <div v-if="page.props.errors?.regula" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
                {{ page.props.errors.regula }}
            </div>
        </div>

        <main class="mx-auto max-w-6xl px-4 pt-6 pb-16">
            <slot />
        </main>

        <footer class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-1 border-t border-stone-200 px-4 py-4 text-xs text-stone-600">
            <span class="flex items-center gap-1.5"><span class="rounded bg-teal-100 px-1.5 py-0.5 font-bold text-teal-900">AUTOMAT</span> face aplicația</span>
            <span class="flex items-center gap-1.5"><span class="rounded bg-amber-100 px-1.5 py-0.5 font-bold text-amber-900">OM</span> decide și semnează un om</span>
            <span class="ml-auto">Demo cu date fictive. Mesajele nu pleacă nicăieri.</span>
        </footer>
    </div>
</template>
