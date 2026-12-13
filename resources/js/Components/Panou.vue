<script setup>
defineProps({ titlu: String, descriere: String });
</script>

<template>
    <section class="card">
        <header v-if="titlu || $slots.actiuni" class="flex items-start justify-between gap-4 border-b border-stone-100 px-5 py-3.5">
            <div>
                <h2 class="font-semibold">{{ titlu }}</h2>
                <p v-if="descriere" class="mt-0.5 text-sm text-stone-600">{{ descriere }}</p>
            </div>
            <slot name="actiuni" />
        </header>
        <div class="p-5">
            <slot />
        </div>
    </section>
</template>
