<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { data } from '../lib/format';

// Страница кандидата: без меню и без роли, только его личная ссылка.
defineOptions({ layout: null });
const props = defineProps({ token: String, trimisa: Boolean, prenume: String, functie: String, data_angajare: String, firma: String });

const form = useForm({ idnp: '', adresa: '', telefon: '', iban: '' });
const trimite = () => form.post(`/ancheta/${props.token}`);
</script>

<template>
    <Head title="Ancheta de angajare" />
    <main class="mx-auto max-w-lg px-4 py-12">
        <p class="text-sm font-semibold text-teal-800">{{ firma }}</p>
        <h1 class="mt-1 text-2xl font-semibold">Bună, {{ prenume }}!</h1>

        <div v-if="trimisa" class="card mt-6 p-6">
            <p class="font-medium">Mulțumim, datele au ajuns la noi.</p>
            <p class="mt-2 text-stone-600">Contractul este pregătit. Te așteptăm pe {{ data(data_angajare) }} pentru semnare și prima zi de muncă.</p>
        </div>

        <template v-else>
            <p class="mt-2 text-stone-600">Ai fost angajat(ă) ca {{ functie }} din {{ data(data_angajare) }}. Completează datele pentru contract. Durează un minut.</p>
            <form class="card mt-6 space-y-4 p-6" @submit.prevent="trimite">
                <div>
                    <label class="label" for="idnp">IDNP (13 cifre, din buletin)</label>
                    <input id="idnp" v-model="form.idnp" class="input tabular-nums" inputmode="numeric" autocomplete="off" required />
                    <p v-if="form.errors.idnp" class="eroare">{{ form.errors.idnp }}</p>
                </div>
                <div>
                    <label class="label" for="adresa">Adresa de domiciliu</label>
                    <input id="adresa" v-model="form.adresa" class="input" autocomplete="street-address" required />
                    <p v-if="form.errors.adresa" class="eroare">{{ form.errors.adresa }}</p>
                </div>
                <div>
                    <label class="label" for="telefon">Telefon</label>
                    <input id="telefon" v-model="form.telefon" type="tel" class="input" autocomplete="tel" placeholder="+373 ..." required />
                    <p v-if="form.errors.telefon" class="eroare">{{ form.errors.telefon }}</p>
                </div>
                <div>
                    <label class="label" for="iban">IBAN pentru salariu</label>
                    <input id="iban" v-model="form.iban" class="input uppercase tabular-nums" placeholder="MD.." autocomplete="off" required />
                    <p v-if="form.errors.iban" class="eroare">{{ form.errors.iban }}</p>
                </div>
                <p v-if="form.errors.regula" class="eroare">{{ form.errors.regula }}</p>
                <button class="btn-primar w-full" :disabled="form.processing">Trimite datele</button>
                <p class="text-xs text-stone-500">Verificăm IDNP și IBAN după cifrele de control, ca să nu apară greșeli în contract.</p>
            </form>
        </template>
    </main>
</template>
