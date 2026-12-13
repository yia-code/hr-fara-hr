<script setup>
import { Head } from '@inertiajs/vue3';
import { moment } from '../lib/format';

defineProps({ mesaje: Array, toate: Boolean });
</script>

<template>
    <Head title="Mesaje" />
    <h1 class="mb-1 text-2xl font-semibold">Mesaje</h1>
    <p class="mb-6 text-stone-600">
        {{ toate ? 'Toate mesajele trimise de aplicație.' : 'Mesajele primite de la aplicație.' }}
        În demo nu pleacă nicăieri: aici se vede ce ar fi primit oamenii.
    </p>

    <p v-if="!mesaje.length" class="card px-5 py-10 text-center text-stone-500">Niciun mesaj.</p>
    <ul class="card divide-y divide-stone-100">
        <li v-for="m in mesaje" :key="m.id" class="grid gap-1 px-5 py-3 md:grid-cols-[12rem_1fr_6rem] md:gap-4">
            <div class="truncate text-sm text-stone-600" :title="m.catre">{{ m.catre }}</div>
            <div class="min-w-0">
                <div class="font-medium">{{ m.subiect }}</div>
                <div class="text-sm break-words text-stone-600">{{ m.corp }}</div>
            </div>
            <div class="text-xs text-stone-500 tabular-nums md:text-right">{{ moment(m.cand) }}</div>
        </li>
    </ul>
</template>
