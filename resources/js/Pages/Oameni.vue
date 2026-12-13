<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import Stare from '../Components/Stare.vue';
import { data, leiIntregi, TIPURI, zile } from '../lib/format';

defineProps({ oameni: Array });
const deschis = ref(null);
</script>

<template>
    <Head title="Oameni" />
    <h1 class="mb-1 text-2xl font-semibold">Oameni</h1>
    <p class="mb-6 text-stone-600">Datele personale le văd doar directorul, contabilul și salariatul însuși.</p>

    <div class="card overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 text-xs text-stone-500">
                <tr>
                    <th class="px-4 py-2.5 font-medium">Nume</th>
                    <th class="px-4 py-2.5 font-medium">Departament</th>
                    <th class="px-4 py-2.5 font-medium">Angajat din</th>
                    <th class="px-4 py-2.5 text-right font-medium">Concediu disponibil</th>
                    <th class="px-4 py-2.5 font-medium">Stare</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="o in oameni" :key="o.id">
                    <tr class="cursor-pointer border-t border-stone-100 hover:bg-stone-50" :aria-expanded="deschis === o.id" @click="deschis = deschis === o.id ? null : o.id">
                        <td class="px-4 py-2.5">
                            <div class="font-medium">{{ o.nume }}</div>
                            <div class="text-xs text-stone-500">{{ o.functie }}</div>
                        </td>
                        <td class="px-4 py-2.5">{{ o.departament ?? '—' }}</td>
                        <td class="px-4 py-2.5 tabular-nums">{{ data(o.data_angajare) }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ o.sold === null ? '—' : zile(o.sold) }}</td>
                        <td class="px-4 py-2.5"><Stare :stare="o.stare" /></td>
                    </tr>
                    <tr v-if="deschis === o.id" class="bg-stone-50">
                        <td colspan="5" class="px-4 pt-2 pb-5">
                            <div class="grid gap-6 md:grid-cols-3">
                                <div>
                                    <h3 class="mb-2 text-xs font-semibold text-stone-500">Date</h3>
                                    <dl class="space-y-1">
                                        <div><dt class="inline text-stone-500">Rol: </dt><dd class="inline">{{ o.rol }}</dd></div>
                                        <div v-if="o.sfarsit_proba"><dt class="inline text-stone-500">Probă până la: </dt><dd class="inline">{{ data(o.sfarsit_proba) }}</dd></div>
                                        <div v-if="o.data_incetare"><dt class="inline text-stone-500">Ultima zi: </dt><dd class="inline">{{ data(o.data_incetare) }}</dd></div>
                                        <template v-if="o.personal">
                                            <div><dt class="inline text-stone-500">IDNP: </dt><dd class="inline tabular-nums">{{ o.personal.idnp ?? '—' }}</dd></div>
                                            <div><dt class="inline text-stone-500">IBAN: </dt><dd class="inline tabular-nums">{{ o.personal.iban ?? '—' }}</dd></div>
                                            <div><dt class="inline text-stone-500">Salariu: </dt><dd class="inline">{{ leiIntregi(o.personal.salariu) }}</dd></div>
                                            <div><dt class="inline text-stone-500">Telefon: </dt><dd class="inline">{{ o.personal.telefon ?? '—' }}</dd></div>
                                            <div><dt class="inline text-stone-500">E-mail: </dt><dd class="inline">{{ o.personal.email ?? '—' }}</dd></div>
                                        </template>
                                    </dl>
                                </div>
                                <div>
                                    <h3 class="mb-2 text-xs font-semibold text-stone-500">Echipament</h3>
                                    <p v-if="!o.echipamente.length" class="text-stone-500">—</p>
                                    <ul class="space-y-1">
                                        <li v-for="(e, i) in o.echipamente" :key="i">
                                            {{ e.denumire }} <span class="text-stone-500">{{ e.serie }}</span>
                                            <span class="text-xs text-stone-500">· {{ e.returnat_la ? `returnat ${data(e.returnat_la)}` : e.predat_la ? `predat ${data(e.predat_la)}` : 'de pregătit' }}</span>
                                        </li>
                                    </ul>
                                    <h3 class="mt-4 mb-2 text-xs font-semibold text-stone-500">Concedii recente</h3>
                                    <p v-if="!o.concedii.length" class="text-stone-500">—</p>
                                    <ul class="space-y-1">
                                        <li v-for="c in o.concedii" :key="c.id" class="flex items-center gap-2">
                                            {{ data(c.inceput) }} – {{ data(c.sfarsit) }} <span class="text-xs text-stone-500">{{ TIPURI[c.tip] }}, {{ zile(c.zile) }}</span>
                                            <Stare :stare="c.stare" />
                                        </li>
                                    </ul>
                                </div>
                                <div>
                                    <h3 class="mb-2 text-xs font-semibold text-stone-500">Documente</h3>
                                    <p v-if="!o.documente.length" class="text-stone-500">{{ o.personal ? '—' : 'Vizibile doar pentru director și contabil.' }}</p>
                                    <ul class="space-y-1">
                                        <li v-for="d in o.documente" :key="d.id">
                                            <a :href="`/documente/${d.id}`" target="_blank" class="link" @click.stop>{{ d.titlu }}</a>
                                            <span v-if="d.semnat" class="text-xs text-teal-800"> semnat</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>
