<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import Eticheta from '../Components/Eticheta.vue';
import Panou from '../Components/Panou.vue';
import { data, lei, moment } from '../lib/format';

defineProps({ sarcini: Array, altele: Array, jurnal: Array, rezumat: Object });
const page = usePage();
const sume = reactive({});
const lucru = reactive({});

const BUTOANE = { semneaza_contract: 'Semnat de ambele părți', semneaza_document: 'Semnat', confirma_suma: 'Confirm suma', achita: 'Achitat' };

function gata(s) {
    const date = s.actiune === 'confirma_suma' ? { suma: sume[s.id] ?? s.suma } : {};
    router.post(`/sarcini/${s.id}/gata`, date, {
        preserveScroll: true,
        onStart: () => (lucru[s.id] = true),
        onFinish: () => (lucru[s.id] = false),
    });
}

function termen(s) {
    if (s.intarziata) return ['Întârziat: ' + data(s.termen), 'bg-rose-100 text-rose-900'];
    if (s.termen === page.props.azi) return ['Azi', 'bg-amber-100 text-amber-900'];
    return ['Până la ' + data(s.termen), 'bg-stone-100 text-stone-700'];
}
</script>

<template>
    <Head title="Azi" />
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Bună, {{ page.props.actor.nume.split(' ')[0] }}</h1>
        <p class="text-stone-600">{{ page.props.actor.rol_nume }}. Aici e ce ai de făcut azi și ce a făcut aplicația singură.</p>
    </div>

    <div v-if="rezumat" class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-4">
        <div v-for="[cheie, text, url] in [['intarziate', 'Sarcini întârziate', '/azi'], ['concedii', 'Cereri de concediu', '/concedii'], ['angajari', 'Angajări în curs', '/angajari'], ['plecari', 'Plecări în curs', '/plecari']]" :key="cheie">
            <Link :href="url" class="card block px-4 py-3 hover:border-teal-300">
                <div class="text-2xl font-semibold tabular-nums" :class="cheie === 'intarziate' && rezumat[cheie] ? 'text-rose-700' : ''">{{ rezumat[cheie] }}</div>
                <div class="text-sm text-stone-600">{{ text }}</div>
            </Link>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-6 lg:col-span-3">
            <Panou titlu="De făcut de mine" descriere="Decizii și semnături: aplicația nu le face în locul oamenilor.">
                <p v-if="!sarcini.length" class="py-6 text-center text-stone-500">Nimic de făcut. Aplicația se ocupă de rest.</p>
                <ul class="divide-y divide-stone-100">
                    <li v-for="s in sarcini" :key="s.id" class="flex flex-wrap items-center gap-3 py-3 first:pt-0 last:pb-0">
                        <Eticheta executant="OM" />
                        <div class="min-w-0 flex-1">
                            <div class="font-medium">{{ s.titlu }}</div>
                            <div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded px-1.5 py-0.5 font-medium" :class="termen(s)[1]">{{ termen(s)[0] }}</span>
                                <span v-if="s.temei" class="text-stone-500">Temei: {{ s.temei }}</span>
                                <a v-if="s.document_id" :href="`/documente/${s.document_id}`" target="_blank" class="link">Vezi documentul</a>
                            </div>
                        </div>
                        <Link v-if="s.actiune === 'decide_concediu'" href="/concedii" class="btn-primar btn-mic">Decide</Link>
                        <div v-else class="flex items-center gap-2">
                            <label v-if="s.actiune === 'confirma_suma'" class="flex items-center gap-1 text-xs text-stone-600">
                                <input v-model.number="sume[s.id]" type="number" step="0.01" min="0" class="input w-28 py-1" :placeholder="String(s.suma)" />
                                lei
                            </label>
                            <button class="btn-primar btn-mic" :disabled="lucru[s.id]" @click="gata(s)">{{ BUTOANE[s.actiune] ?? 'Gata' }}</button>
                        </div>
                        <p v-if="s.actiune === 'confirma_suma'" class="w-full pl-16 text-xs text-stone-500">Estimare: {{ lei(s.suma) }}. Corectează dacă ai calculat altfel.</p>
                    </li>
                </ul>
            </Panou>

            <Panou v-if="altele.length" titlu="Așteaptă de la alții" descriere="Sarcinile deschise ale echipei. Directorul le poate închide și el.">
                <ul class="divide-y divide-stone-100 text-sm">
                    <li v-for="s in altele" :key="s.id" class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2 first:pt-0 last:pb-0">
                        <span class="min-w-0 flex-1">{{ s.titlu }}</span>
                        <span class="text-stone-600">{{ s.responsabil }}</span>
                        <span class="w-28 text-right text-xs tabular-nums" :class="s.intarziata ? 'font-medium text-rose-700' : 'text-stone-500'">{{ data(s.termen) }}</span>
                    </li>
                </ul>
            </Panou>
        </div>

        <Panou class="lg:col-span-2" titlu="Ce s-a întâmplat" descriere="Ultimele acțiuni: ale aplicației și ale oamenilor.">
            <p v-if="!jurnal.length" class="py-6 text-center text-stone-500">Încă nimic.</p>
            <ol class="space-y-3">
                <li v-for="j in jurnal" :key="j.id" class="flex gap-2.5 text-sm">
                    <Eticheta :executant="j.executant" class="mt-0.5" />
                    <div class="min-w-0">
                        <div>{{ j.descriere }}</div>
                        <div class="text-xs text-stone-500">
                            <span v-if="j.actor">{{ j.actor }} · </span>{{ j.despre }} · {{ moment(j.cand) }}
                        </div>
                    </div>
                </li>
            </ol>
        </Panou>
    </div>
</template>
