<script setup>
// Главная метка приложения: что сделала программа и что решил человек.
defineProps({ executant: { type: String, required: true } });
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center self-start rounded px-1.5 py-0.5 text-[10px] font-bold tracking-wider"
        :class="executant === 'AUTOMAT' ? 'bg-teal-100 text-teal-900' : 'bg-amber-100 text-amber-900'"
        :title="executant === 'AUTOMAT' ? 'Făcut de aplicație' : 'Făcut sau decis de un om'"
        >{{ executant }}</span
    >
</template>
