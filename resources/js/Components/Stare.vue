<script setup>
import { computed } from 'vue';

const props = defineProps({ stare: { type: String, required: true } });

const STARI = {
    in_asteptare: ['În așteptare', 'bg-amber-100 text-amber-900'],
    aprobat: ['Aprobat', 'bg-teal-100 text-teal-900'],
    respins: ['Respins', 'bg-rose-100 text-rose-900'],
    anulat: ['Anulat', 'bg-stone-200 text-stone-700'],
    ancheta: ['Așteaptă ancheta', 'bg-amber-100 text-amber-900'],
    semnare: ['La semnare', 'bg-amber-100 text-amber-900'],
    semnat: ['Semnat', 'bg-sky-100 text-sky-900'],
    activ: ['Activ', 'bg-teal-100 text-teal-900'],
    candidat: ['Candidat', 'bg-sky-100 text-sky-900'],
    plecat: ['Plecat', 'bg-stone-200 text-stone-700'],
    in_curs: ['În curs', 'bg-amber-100 text-amber-900'],
    retrasa: ['Retrasă', 'bg-stone-200 text-stone-700'],
    inchisa: ['Închis', 'bg-teal-100 text-teal-900'],
};
const info = computed(() => STARI[props.stare] ?? [props.stare, 'bg-stone-100 text-stone-700']);
</script>

<template>
    <span class="inline-flex shrink-0 items-center rounded-full px-2 py-0.5 text-xs font-medium" :class="info[1]">{{ info[0] }}</span>
</template>
