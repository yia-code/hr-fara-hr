<script setup>
import { Head, router, useForm, useHttp, usePage } from '@inertiajs/vue3';
import { reactive, ref, watch } from 'vue';
import AnalizaConcediu from '../Components/AnalizaConcediu.vue';
import Panou from '../Components/Panou.vue';
import Stare from '../Components/Stare.vue';
import { data, TIPURI, zile } from '../lib/format';

const props = defineProps({ sold: Number, proprii: Array, deDecis: Array, calendar: Object });
const page = usePage();

// Заявка: свободный текст -> поля -> расчёт сервером -> отправка.
const text = ref('');
const citire = useHttp({ text: '' });
const sursa = ref(null);
const form = useForm({ tip: 'anual', inceput: '', sfarsit: '', text_original: null, sursa_analiza: 'formular' });
const calcul = useHttp({ tip: 'anual', inceput: '', sfarsit: '' });
const rezultat = ref(null);

async function citeste() {
    citire.text = text.value;
    try {
        const r = await citire.post('/concedii/citeste');
        sursa.value = r.sursa;
        Object.assign(form, { tip: r.date.tip, inceput: r.date.inceput ?? '', sfarsit: r.date.sfarsit ?? '', text_original: text.value, sursa_analiza: r.sursa });
    } catch {
        // ошибка видна в citire.errors
    }
}

watch(
    () => [form.tip, form.inceput, form.sfarsit],
    async ([tip, inceput, sfarsit]) => {
        rezultat.value = null;
        calcul.clearErrors();
        if (!inceput || !sfarsit) return;
        Object.assign(calcul, { tip, inceput, sfarsit });
        try {
            rezultat.value = await calcul.post('/concedii/calculeaza');
        } catch {
            // ошибка видна в calcul.errors
        }
    },
);

function trimite() {
    form.post('/concedii', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            text.value = '';
            sursa.value = null;
            rezultat.value = null;
        },
    });
}

// Решение руководителя.
const http = useHttp({});
const analize = reactive({});
const motive = reactive({});
async function analizeaza(c) {
    try {
        analize[c.id] = await http.get(`/concedii/${c.id}/analiza`);
    } catch {
        analize[c.id] = null;
    }
}
const decide = (c, aprobat) => router.post(`/concedii/${c.id}/decizie`, { aprobat, motiv: motive[c.id] ?? null }, { preserveScroll: true });
watch(() => props.deDecis, (lista) => lista.forEach((c) => analize[c.id] === undefined && analizeaza(c)), { immediate: true });

// Календарь команды.
const CULORI = { anual: 'bg-teal-500', medical: 'bg-rose-400', neplatit: 'bg-stone-400' };
const LUNI = ['ian', 'feb', 'mar', 'apr', 'mai', 'iun', 'iul', 'aug', 'sep', 'oct', 'noi', 'dec'];
const concediuIn = (rand, zi) => rand.concedii.find((c) => c.inceput <= zi.data && zi.data <= c.sfarsit);
</script>

<template>
    <Head title="Concedii" />
    <h1 class="mb-1 text-2xl font-semibold">Concedii</h1>
    <p class="mb-6 text-stone-600">
        Ai <strong>{{ zile(sold) }}</strong> de concediu anual disponibile, inclusiv pentru anul de muncă în curs. Sărbătorile nu se scad din concediu.
    </p>

    <div class="grid gap-6 lg:grid-cols-5">
        <Panou class="lg:col-span-3" titlu="Cere concediu">
            <label class="label" for="text">Scrie liber</label>
            <div class="flex gap-2">
                <input id="text" v-model="text" class="input" placeholder="Vreau concediu 21-30 decembrie" @keydown.enter.prevent="text.trim() && citeste()" />
                <button class="btn-secundar shrink-0" :disabled="!text.trim() || citire.processing" @click="citeste">
                    {{ citire.processing ? 'Citesc…' : 'Completează' }}
                </button>
            </div>
            <p v-if="sursa" class="mt-1.5 text-xs text-stone-600">
                Citit de <strong>{{ sursa === 'claude' ? 'Claude' : 'analizorul local' }}</strong>. Zilele și termenele le calculează aplicația, nu inteligența artificială.
            </p>

            <form class="mt-4 grid gap-3 sm:grid-cols-3" @submit.prevent="trimite">
                <div>
                    <label class="label" for="tip">Tip</label>
                    <select id="tip" v-model="form.tip" class="input">
                        <option v-for="(nume, cheie) in TIPURI" :key="cheie" :value="cheie">{{ nume }}</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="inceput">Prima zi</label>
                    <input id="inceput" v-model="form.inceput" type="date" class="input" required />
                </div>
                <div>
                    <label class="label" for="sfarsit">Ultima zi</label>
                    <input id="sfarsit" v-model="form.sfarsit" type="date" class="input" required />
                    <p v-if="calcul.errors.sfarsit" class="eroare">{{ calcul.errors.sfarsit }}</p>
                </div>
                <div class="sm:col-span-3">
                    <p v-if="calcul.processing" class="text-sm text-stone-500">Calculez…</p>
                    <AnalizaConcediu v-if="rezultat" :r="rezultat" poate-auto @alege="(a) => Object.assign(form, { inceput: a.inceput, sfarsit: a.sfarsit })" />
                </div>
                <div class="sm:col-span-3">
                    <button class="btn-primar" :disabled="form.processing || !rezultat || rezultat.erori.length > 0">
                        {{ form.tip === 'medical' ? 'Înregistrează concediul medical' : 'Trimite cererea' }}
                    </button>
                </div>
            </form>
        </Panou>

        <Panou class="lg:col-span-2" titlu="Cererile mele">
            <p v-if="!proprii.length" class="py-4 text-center text-stone-500">Nicio cerere.</p>
            <ul class="divide-y divide-stone-100 text-sm">
                <li v-for="c in proprii" :key="c.id" class="flex items-center gap-3 py-2 first:pt-0 last:pb-0">
                    <div class="min-w-0 flex-1">
                        <div class="font-medium tabular-nums">{{ data(c.inceput) }} – {{ data(c.sfarsit) }}</div>
                        <div class="text-xs text-stone-500">
                            {{ TIPURI[c.tip] }} · {{ zile(c.zile) }}<span v-if="c.auto && c.tip !== 'medical'"> · aprobat automat</span><span v-if="c.motiv"> · {{ c.motiv }}</span>
                        </div>
                    </div>
                    <Stare :stare="c.stare" />
                </li>
            </ul>
        </Panou>
    </div>

    <Panou v-if="deDecis.length" class="mt-6" titlu="De decis" descriere="Aplicația a pregătit concluzia. Decizia este a ta.">
        <ul class="space-y-5">
            <li v-for="c in deDecis" :key="c.id" class="grid gap-4 md:grid-cols-5">
                <div class="md:col-span-2">
                    <div class="font-medium">{{ c.nume }}</div>
                    <div class="text-sm text-stone-600">{{ TIPURI[c.tip] }} · {{ data(c.inceput) }} – {{ data(c.sfarsit) }} · {{ zile(c.zile) }}</div>
                    <p v-if="c.text" class="mt-1 text-sm text-stone-500 italic">„{{ c.text }}”</p>
                    <p v-if="c.escaladat" class="mt-1 text-xs font-medium text-amber-800">Trimisă directorului: șeful nu a răspuns sau este în concediu.</p>
                    <div class="mt-3 flex flex-wrap items-start gap-2">
                        <button class="btn-primar btn-mic" @click="decide(c, true)">Aprob</button>
                        <input v-model="motive[c.id]" class="input w-48 py-1 text-xs" placeholder="Motivul refuzului" />
                        <button class="btn-secundar btn-mic" @click="decide(c, false)">Refuz</button>
                    </div>
                    <p v-if="page.props.errors.motiv" class="eroare">{{ page.props.errors.motiv }}</p>
                </div>
                <div class="md:col-span-3">
                    <AnalizaConcediu v-if="analize[c.id]" :r="analize[c.id]" />
                    <p v-else class="text-sm text-stone-500">Analizez…</p>
                </div>
            </li>
        </ul>
    </Panou>

    <Panou class="mt-6" titlu="Calendarul echipei" descriere="Următoarele 6 săptămâni. Zilele libere și sărbătorile sunt hașurate.">
        <div class="overflow-x-auto">
            <table class="w-full border-separate border-spacing-0 text-xs">
                <thead>
                    <tr>
                        <th class="sticky left-0 bg-white pr-3 text-left font-medium text-stone-500"></th>
                        <th v-for="(z, i) in calendar.zile" :key="z.data" class="min-w-6 px-px pb-1 text-center font-normal" :class="z.libera ? 'text-stone-400' : 'text-stone-600'" :title="z.sarbatoare ?? ''">
                            <div class="h-4 text-[10px] text-stone-500">{{ i === 0 || z.zi === 1 ? LUNI[z.luna - 1] : '' }}</div>
                            <span :class="z.sarbatoare ? 'font-bold text-rose-700' : ''">{{ z.zi }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="rand in calendar.randuri" :key="rand.id">
                        <th class="sticky left-0 bg-white py-1 pr-3 text-left font-medium whitespace-nowrap">{{ rand.nume }}</th>
                        <td v-for="z in calendar.zile" :key="z.data" class="h-7 px-px" :class="z.libera ? 'bg-[repeating-linear-gradient(135deg,#f5f5f4_0_3px,#fff_3px_6px)]' : ''">
                            <div
                                v-if="concediuIn(rand, z)"
                                class="h-5 rounded-sm"
                                :class="[CULORI[concediuIn(rand, z).tip], concediuIn(rand, z).stare === 'in_asteptare' ? 'opacity-40' : '']"
                                :title="`${TIPURI[concediuIn(rand, z).tip]} ${data(concediuIn(rand, z).inceput)}–${data(concediuIn(rand, z).sfarsit)}${concediuIn(rand, z).stare === 'in_asteptare' ? ' (cerere)' : ''}`"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="mt-3 flex flex-wrap gap-4 text-xs text-stone-600">
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-teal-500" />Anual</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-rose-400" />Medical</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-stone-400" />Neplătit</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-teal-500 opacity-40" />Cerere în așteptare</span>
            <span class="flex items-center gap-1.5"><span class="font-bold text-rose-700">25</span>Sărbătoare</span>
        </div>
    </Panou>
</template>
