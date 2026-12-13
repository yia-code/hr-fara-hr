<script setup>
import { computed } from 'vue';
import { data } from '../lib/format';

// Документы и задачи одного дела: кто что должен сделать и что уже сделано.
const props = defineProps({ sarcini: Array, documente: Array });
const facute = computed(() => props.sarcini.filter((s) => s.facuta).length);
</script>

<template>
    <div class="grid gap-5 md:grid-cols-5">
        <div v-if="sarcini.length" class="md:col-span-3">
            <div class="mb-2 flex items-center justify-between text-xs font-medium text-stone-600">
                <span>Sarcini pentru oameni</span>
                <span>{{ facute }} din {{ sarcini.length }}</span>
            </div>
            <div class="mb-3 h-1.5 overflow-hidden rounded-full bg-stone-100">
                <div class="h-full rounded-full bg-teal-600 transition-all" :style="{ width: `${(100 * facute) / sarcini.length}%` }" />
            </div>
            <ul class="space-y-1.5 text-sm">
                <li v-for="s in sarcini" :key="s.id" class="flex items-start gap-2">
                    <span
                        class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full border text-[10px]"
                        :class="s.facuta ? 'border-teal-600 bg-teal-600 text-white' : s.intarziata ? 'border-rose-500' : 'border-stone-300'"
                        >{{ s.facuta ? '✓' : '' }}</span
                    >
                    <span class="min-w-0 flex-1" :class="s.facuta ? 'text-stone-500 line-through decoration-stone-300' : ''">
                        {{ s.titlu }}
                        <span class="block text-xs text-stone-500 no-underline">
                            {{ s.responsabil }} · până la {{ data(s.termen) }}
                            <span v-if="s.intarziata" class="font-medium text-rose-700">· întârziat</span>
                        </span>
                    </span>
                </li>
            </ul>
        </div>
        <div v-if="documente.length" :class="sarcini.length ? 'md:col-span-2' : 'md:col-span-5'">
            <div class="mb-2 text-xs font-medium text-stone-600">Documente pregătite automat</div>
            <ul class="space-y-1.5 text-sm">
                <li v-for="d in documente" :key="d.id" class="flex items-center gap-2">
                    <a :href="`/documente/${d.id}`" target="_blank" class="link" :class="d.anulat ? 'text-stone-400 line-through' : ''">{{ d.titlu }}</a>
                    <span v-if="d.semnat" class="text-xs text-teal-800">semnat</span>
                    <span v-else-if="d.anulat" class="text-xs text-stone-500">anulat</span>
                </li>
            </ul>
        </div>
    </div>
</template>
