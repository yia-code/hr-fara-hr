<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Panou from '../Components/Panou.vue';
import { data } from '../lib/format';

const props = defineProps({ norme: Array, setari: Object, setariImplicite: Object, sarbatori: Array, an: Number, poateEdita: Boolean });

const form = useForm({
    norme: Object.fromEntries(props.norme.map((n) => [n.cheie, n.valoare])),
    firma: { ...props.setari },
});
const salveaza = () => form.post('/reguli', { preserveScroll: true });
const implicit = () => {
    form.norme = Object.fromEntries(props.norme.map((n) => [n.cheie, n.implicit]));
    form.firma = { ...props.setariImplicite };
};

const SETARI = [
    ['auto_aprobare_activa', 'Concediile scurte fără conflict se aprobă automat', 'bool'],
    ['auto_aprobare_zile_max', 'Concediu scurt înseamnă cel mult, zile', 'int'],
    ['escaladare_zile', 'Dacă șeful nu răspunde, cererea urcă la director după, zile', 'int'],
    ['proba_avertizare_zile', 'Amintire despre sfârșitul probei cu atâtea zile înainte', 'int'],
    ['ordin_angajare_folosit', 'Firma emite ordin de angajare (nu este obligatoriu)', 'bool'],
    ['hram', 'Hramul localității (ll-zz), zi liberă', 'text'],
    ['nume', 'Denumirea firmei', 'text'],
    ['idno', 'IDNO', 'text'],
    ['adresa', 'Adresa', 'text'],
];
</script>

<template>
    <Head title="Reguli" />
    <h1 class="mb-1 text-2xl font-semibold">Reguli</h1>
    <p class="mb-6 text-stone-600">
        Toate normele din Codul muncii al Republicii Moldova într-un singur loc. Dacă legea se schimbă, se schimbă aici, nu în cod.
    </p>

    <form class="space-y-6" @submit.prevent="salveaza">
        <Panou titlu="Norme" descriere="„neconfirmat” înseamnă că valoarea nu a fost verificată într-o sursă. Înainte de folosire reală le verifică un jurist.">
            <div class="-mx-5 -my-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-stone-50 text-xs text-stone-500">
                        <tr>
                            <th class="px-5 py-2 font-medium">Normă</th>
                            <th class="px-5 py-2 font-medium">Valoare</th>
                            <th class="px-5 py-2 font-medium">Temei</th>
                            <th class="px-5 py-2 font-medium">Verificat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="n in norme" :key="n.cheie" class="border-t border-stone-100">
                            <td class="px-5 py-2">{{ n.nume }}</td>
                            <td class="px-5 py-2 whitespace-nowrap">
                                <template v-if="poateEdita">
                                    <input v-model.number="form.norme[n.cheie]" type="number" step="any" min="0" class="input inline-block w-20 py-1" :aria-label="n.nume" />
                                    <span class="ml-2 text-stone-600">{{ n.unitate }}</span>
                                    <span v-if="form.norme[n.cheie] != n.implicit" class="ml-2 text-xs text-amber-800">implicit {{ n.implicit }}</span>
                                    <p v-if="form.errors[`norme.${n.cheie}`]" class="eroare">{{ form.errors[`norme.${n.cheie}`] }}</p>
                                </template>
                                <template v-else>{{ n.valoare }} {{ n.unitate }}</template>
                            </td>
                            <td class="px-5 py-2 whitespace-nowrap">{{ n.articol || '—' }}</td>
                            <td class="px-5 py-2 whitespace-nowrap">
                                <span v-if="n.verificat">{{ n.verificat }}</span>
                                <span v-else class="rounded bg-amber-100 px-2 py-0.5 text-amber-900">neconfirmat</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panou>

        <Panou titlu="Setările firmei">
            <div class="grid gap-x-8 gap-y-4 md:grid-cols-2">
                <div v-for="[cheie, nume, tip] in SETARI" :key="cheie">
                    <label v-if="tip === 'bool'" class="flex items-center gap-2 text-sm">
                        <input v-model="form.firma[cheie]" type="checkbox" class="size-4 accent-teal-700" :disabled="!poateEdita" />
                        {{ nume }}
                    </label>
                    <template v-else>
                        <label class="label" :for="cheie">{{ nume }}</label>
                        <input :id="cheie" v-model="form.firma[cheie]" :type="tip === 'int' ? 'number' : 'text'" class="input" :disabled="!poateEdita" />
                    </template>
                    <p v-if="form.errors[`firma.${cheie}`]" class="eroare">{{ form.errors[`firma.${cheie}`] }}</p>
                </div>
            </div>
        </Panou>

        <div v-if="poateEdita" class="flex gap-3">
            <button class="btn-primar" :disabled="form.processing || !form.isDirty">Salvează regulile</button>
            <button type="button" class="btn-secundar" @click="implicit">Valorile implicite</button>
        </div>
    </form>

    <Panou class="mt-6" :titlu="`Zile de sărbătoare ${an}`" descriere="Paștele și Paștele Blajinilor se calculează în fiecare an.">
        <ul class="grid gap-x-8 gap-y-1 text-sm sm:grid-cols-2">
            <li v-for="s in sarbatori" :key="s.data" class="flex gap-3">
                <span class="w-24 text-stone-600 tabular-nums">{{ data(s.data) }}</span>{{ s.nume }}
            </li>
        </ul>
    </Panou>
</template>
