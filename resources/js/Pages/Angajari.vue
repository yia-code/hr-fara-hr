<script setup>
import { Head, useForm, useHttp } from '@inertiajs/vue3';
import { ref } from 'vue';
import Dosar from '../Components/Dosar.vue';
import Panou from '../Components/Panou.vue';
import Stare from '../Components/Stare.vue';
import { data, leiIntregi } from '../lib/format';

defineProps({ dosare: Array, departamente: Array });

const ETAPE = [
    ['ancheta', 'Ancheta candidatului'],
    ['semnare', 'Semnarea contractului'],
    ['semnat', 'Pregătire prima zi'],
    ['activ', 'Activ'],
];
const etapa = (stare) => ETAPE.findIndex(([cheie]) => cheie === stare);

const text = ref('');
const citire = useHttp({ text: '' });
const citit = ref(null);
const form = useForm({
    prenume: '', nume: '', functie: '', departament_id: null, email: '', salariu: null,
    data_angajare: '', proba_luni: 3, necalificat: false, text_original: null, sursa_analiza: 'formular',
});

async function citeste() {
    citire.text = text.value;
    try {
        citit.value = await citire.post('/angajari/citeste');
    } catch {
        return;
    }
    for (const [cheie, valoare] of Object.entries(citit.value.date)) {
        if (valoare !== null) form[cheie] = valoare;
    }
    form.text_original = text.value;
    form.sursa_analiza = citit.value.sursa;
}

const NUME_CAMPURI = { prenume: 'prenumele', nume: 'numele', functie: 'funcția', salariu: 'salariul', data_angajare: 'data angajării' };

function trimite() {
    form.post('/angajari', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            text.value = '';
            citit.value = null;
        },
    });
}
</script>

<template>
    <Head title="Angajări" />
    <h1 class="mb-1 text-2xl font-semibold">Angajări</h1>
    <p class="mb-6 text-stone-600">Directorul scrie cum vrea. Aplicația completează formularul, trimite ancheta și pregătește actele.</p>

    <div class="grid gap-6 lg:grid-cols-5">
        <Panou class="lg:col-span-2" titlu="Angajare nouă">
            <label class="label" for="text">Scrie liber</label>
            <textarea id="text" v-model="text" rows="3" class="input" placeholder="Angajăm pe Ana Sandu, programator, 18 000 lei, din 11 ianuarie, probă 3 luni" />
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <button class="btn-secundar" :disabled="!text.trim() || citire.processing" @click="citeste">
                    {{ citire.processing ? 'Citesc…' : 'Completează din text' }}
                </button>
                <span v-if="citit" class="text-xs text-stone-600">
                    Citit de <strong>{{ citit.sursa === 'claude' ? 'Claude' : 'analizorul local' }}</strong>. Verifică înainte de a confirma.
                </span>
            </div>
            <p v-if="citit?.lipsesc.length" class="mt-2 text-xs text-amber-800">Nu am găsit: {{ citit.lipsesc.map((c) => NUME_CAMPURI[c]).join(', ') }}.</p>

            <form class="mt-5 grid grid-cols-2 gap-3 border-t border-stone-100 pt-5" @submit.prevent="trimite">
                <div>
                    <label class="label" for="prenume">Prenume</label>
                    <input id="prenume" v-model="form.prenume" class="input" required />
                    <p v-if="form.errors.prenume" class="eroare">{{ form.errors.prenume }}</p>
                </div>
                <div>
                    <label class="label" for="nume">Nume</label>
                    <input id="nume" v-model="form.nume" class="input" required />
                    <p v-if="form.errors.nume" class="eroare">{{ form.errors.nume }}</p>
                </div>
                <div class="col-span-2">
                    <label class="label" for="functie">Funcția</label>
                    <input id="functie" v-model="form.functie" class="input" required />
                    <p v-if="form.errors.functie" class="eroare">{{ form.errors.functie }}</p>
                </div>
                <div>
                    <label class="label" for="departament">Departament</label>
                    <select id="departament" v-model="form.departament_id" class="input">
                        <option :value="null">—</option>
                        <option v-for="d in departamente" :key="d.id" :value="d.id">{{ d.nume }}</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="email">E-mail</label>
                    <input id="email" v-model="form.email" type="email" class="input" />
                    <p v-if="form.errors.email" class="eroare">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label class="label" for="salariu">Salariu, lei pe lună</label>
                    <input id="salariu" v-model.number="form.salariu" type="number" min="1" class="input" required />
                    <p v-if="form.errors.salariu" class="eroare">{{ form.errors.salariu }}</p>
                </div>
                <div>
                    <label class="label" for="data">Prima zi de muncă</label>
                    <input id="data" v-model="form.data_angajare" type="date" class="input" required />
                    <p v-if="form.errors.data_angajare" class="eroare">{{ form.errors.data_angajare }}</p>
                </div>
                <div>
                    <label class="label" for="proba">Probă, luni (0 = fără)</label>
                    <input id="proba" v-model.number="form.proba_luni" type="number" min="0" max="6" class="input" />
                    <p v-if="form.errors.proba_luni" class="eroare">{{ form.errors.proba_luni }}</p>
                </div>
                <label class="flex items-end gap-2 pb-2 text-sm">
                    <input v-model="form.necalificat" type="checkbox" class="size-4 accent-teal-700" />
                    Muncitor necalificat (probă max. 30 zile)
                </label>
                <div class="col-span-2 pt-2">
                    <button class="btn-primar w-full" :disabled="form.processing">Confirm și creez dosarul</button>
                </div>
            </form>
        </Panou>

        <div class="space-y-4 lg:col-span-3">
            <p v-if="!dosare.length" class="card px-5 py-10 text-center text-stone-500">Nicio angajare încă.</p>
            <Panou v-for="d in dosare" :key="d.id" :titlu="d.nume" :descriere="[d.functie, d.departament, leiIntregi(d.salariu)].filter(Boolean).join(' · ')">
                <template #actiuni><Stare :stare="d.stare" /></template>
                <ol class="mb-4 grid grid-cols-4 gap-1 text-xs">
                    <li v-for="([cheie, nume], i) in ETAPE" :key="cheie">
                        <div class="mb-1 h-1.5 rounded-full" :class="i <= etapa(d.stare) ? 'bg-teal-600' : 'bg-stone-200'" />
                        <span :class="i === etapa(d.stare) ? 'font-semibold text-stone-900' : 'text-stone-500'">{{ nume }}</span>
                    </li>
                </ol>
                <p class="mb-4 text-sm text-stone-700">
                    Prima zi: <strong>{{ data(d.data_angajare) }}</strong>
                    <span v-if="d.sfarsit_proba"> · Proba până la <strong>{{ data(d.sfarsit_proba) }}</strong></span>
                    <span class="text-stone-500"> · Date citite de {{ { claude: 'Claude', local: 'analizorul local', formular: 'formular' }[d.sursa] }}</span>
                </p>
                <p v-if="d.link" class="mb-4 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-950">
                    Candidatul a primit linkul către anchetă. În demo îl poți deschide aici:
                    <a :href="d.link" target="_blank" class="link">ancheta candidatului</a>
                </p>
                <Dosar :sarcini="d.sarcini" :documente="d.documente" />
            </Panou>
        </div>
    </div>
</template>
