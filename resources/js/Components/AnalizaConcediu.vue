<script setup>
import Eticheta from './Eticheta.vue';
import { data, zile } from '../lib/format';

// Готовый вывод приложения: дни, остаток, конфликты и другие подходящие даты.
defineProps({ r: { type: Object, required: true }, poateAuto: Boolean });
defineEmits(['alege']);
</script>

<template>
    <div class="space-y-3 rounded-lg border border-stone-200 bg-stone-50 p-4 text-sm">
        <div class="flex items-start gap-2">
            <Eticheta executant="AUTOMAT" class="mt-0.5" />
            <div>
                <strong>{{ zile(r.zile) }}</strong> de concediu din {{ r.total }} calendaristice.
                <span v-if="Object.keys(r.sarbatori).length">
                    Nu se socotesc sărbătorile:
                    {{ Object.entries(r.sarbatori).map(([zi, nume]) => `${data(zi)} (${nume})`).join(', ') }}.
                </span>
                <span v-if="r.disponibil !== null"> Disponibile: {{ zile(r.disponibil) }}.</span>
            </div>
        </div>
        <ul v-if="r.erori.length" class="space-y-1 text-rose-800">
            <li v-for="e in r.erori" :key="e">✕ {{ e }}</li>
        </ul>
        <ul v-if="r.avertismente.length" class="space-y-1 text-amber-900">
            <li v-for="a in r.avertismente" :key="a">! {{ a }}</li>
        </ul>
        <div v-if="r.colegi.length" class="text-stone-700">
            Colegi în concediu în aceeași perioadă:
            <span v-for="(c, i) in r.colegi" :key="i">{{ i ? ', ' : '' }}{{ c.nume }} ({{ data(c.inceput) }}–{{ data(c.sfarsit) }}{{ c.stare === 'in_asteptare' ? ', cerere' : '' }})</span>.
        </div>
        <div v-if="r.alternative?.length">
            <div class="mb-1.5 text-stone-700">{{ poateAuto ? 'Aceeași durată, fără conflict. Apasă ca să alegi:' : 'Date fără conflict pe care le poți propune:' }}</div>
            <div class="flex flex-wrap gap-2">
                <template v-for="a in r.alternative" :key="a.inceput">
                    <button v-if="poateAuto" type="button" class="btn-secundar btn-mic" @click="$emit('alege', a)">
                        {{ data(a.inceput) }} – {{ data(a.sfarsit) }} · {{ zile(a.zile) }}
                    </button>
                    <span v-else class="rounded-md border border-dashed border-stone-300 px-2.5 py-1 text-xs">
                        {{ data(a.inceput) }} – {{ data(a.sfarsit) }} · {{ zile(a.zile) }}
                    </span>
                </template>
            </div>
        </div>
        <p class="font-medium" :class="r.erori.length ? 'text-rose-800' : r.conflict ? 'text-amber-900' : 'text-teal-900'">
            {{ poateAuto && r.auto ? 'Concediu scurt fără conflicte: se aprobă automat.' : r.recomandare }}
        </p>
    </div>
</template>
