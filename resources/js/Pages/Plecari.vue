<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Dosar from '../Components/Dosar.vue';
import Panou from '../Components/Panou.vue';
import Stare from '../Components/Stare.vue';
import { data, lei, plusLuna, plusZile, zile } from '../lib/format';

const props = defineProps({ poatePleca: Array, dosare: Array });
const page = usePage();

const form = useForm({ angajat_id: props.poatePleca[0]?.id ?? null, data_cerere: page.props.azi });
const ales = computed(() => props.poatePleca.find((a) => a.id === form.angajat_id));
// Подсказка до отправки; окончательную дату считает сервер.
const ultimaZi = computed(() => (ales.value && form.data_cerere ? (ales.value.conducere ? plusLuna(form.data_cerere) : plusZile(form.data_cerere, 14)) : null));
const confirma = ref(false);
// После оформления человек пропадает из списка: выбираем первого оставшегося.
watch(
    () => props.poatePleca,
    (lista) => {
        if (!lista.some((a) => a.id === form.angajat_id)) form.angajat_id = lista[0]?.id ?? null;
    },
);

function inregistreaza() {
    form.post('/plecari', { preserveScroll: true, onFinish: () => (confirma.value = false) });
}
const retrage = (p) => router.post(`/plecari/${p.id}/retragere`, {}, { preserveScroll: true });
</script>

<template>
    <Head title="Plecări" />
    <h1 class="mb-1 text-2xl font-semibold">Plecări</h1>
    <p class="mb-6 text-stone-600">Demisie la cererea salariatului. Aplicația calculează termenele, pregătește actele și urmărește predarea.</p>

    <div class="grid gap-6 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-2">
            <Panou v-if="poatePleca.length" titlu="Cerere de demisie">
                <form class="space-y-3" @submit.prevent="confirma = true">
                    <div v-if="poatePleca.length > 1">
                        <label class="label" for="cine">Salariatul</label>
                        <select id="cine" v-model="form.angajat_id" class="input" @change="confirma = false">
                            <option v-for="a in poatePleca" :key="a.id" :value="a.id">{{ a.nume }} · {{ a.functie }}</option>
                        </select>
                    </div>
                    <p v-else class="text-sm">{{ poatePleca[0].nume }}, {{ poatePleca[0].functie }}</p>
                    <div>
                        <label class="label" for="data">Data cererii</label>
                        <input id="data" v-model="form.data_cerere" type="date" class="input" :max="page.props.azi" required @change="confirma = false" />
                        <p v-if="form.errors.data_cerere" class="eroare">{{ form.errors.data_cerere }}</p>
                    </div>
                    <p v-if="ultimaZi" class="text-sm text-stone-700">
                        Ultima zi de muncă va fi <strong>{{ data(ultimaZi) }}</strong>
                        ({{ ales.conducere ? 'o lună: funcție de conducere' : '14 zile calendaristice' }}, art. 85).
                    </p>
                    <button v-if="!confirma" class="btn-primar w-full">Înregistrează cererea</button>
                    <div v-else class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm">
                        <p class="mb-2 text-amber-950">Confirmi demisia lui {{ ales.nume }}? Se pregătesc actele și sarcinile pentru echipă.</p>
                        <div class="flex gap-2">
                            <button type="button" class="btn-pericol btn-mic" :disabled="form.processing" @click="inregistreaza">Da, înregistrează</button>
                            <button type="button" class="btn-secundar btn-mic" @click="confirma = false">Nu</button>
                        </div>
                    </div>
                </form>
            </Panou>
            <div class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-stone-700">
                <strong>Concedierea la inițiativa firmei nu este automatizată.</strong>
                Riscul juridic este prea mare: pentru ea consultați un jurist.
            </div>
        </div>

        <div class="space-y-4 lg:col-span-3">
            <p v-if="!dosare.length" class="card px-5 py-10 text-center text-stone-500">Nicio plecare.</p>
            <Panou v-for="p in dosare" :key="p.id" :titlu="p.nume" :descriere="p.functie">
                <template #actiuni><Stare :stare="p.stare" /></template>
                <dl class="mb-4 grid grid-cols-2 gap-x-6 gap-y-2 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-stone-500">Cererea</dt>
                        <dd>{{ data(p.data_cerere) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-stone-500">Ultima zi de muncă</dt>
                        <dd class="font-semibold">{{ data(p.ultima_zi) }}</dd>
                    </div>
                    <div v-if="p.stare === 'in_curs'">
                        <dt class="text-xs text-stone-500">Se poate retrage până la</dt>
                        <dd>{{ data(p.retragere_pana) }}</dd>
                    </div>
                    <template v-if="p.compensatie !== null && p.stare !== 'retrasa'">
                        <div>
                            <dt class="text-xs text-stone-500">Concediu nefolosit</dt>
                            <dd>{{ zile(p.zile_nefolosite) }}</dd>
                            <dd class="text-xs text-stone-500">{{ p.calcul }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="text-xs text-stone-500">Compensație {{ p.suma_confirmata ? '(confirmată de contabil)' : '(estimare, o confirmă contabilul)' }}</dt>
                            <dd>{{ lei(p.compensatie) }}</dd>
                        </div>
                    </template>
                </dl>
                <Dosar :sarcini="p.sarcini" :documente="p.documente" />
                <div v-if="p.poateRetrage" class="mt-4 border-t border-stone-100 pt-4">
                    <button class="btn-secundar btn-mic" @click="retrage(p)">Retrage cererea</button>
                </div>
            </Panou>
        </div>
    </div>
</template>
