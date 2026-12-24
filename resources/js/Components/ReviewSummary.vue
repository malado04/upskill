<script setup>
import StarRating from '@/Components/StarRating.vue';

defineProps({ summary: Object });
</script>

<template>
    <div class="flex flex-wrap items-center gap-8">
        <div class="flex flex-col items-start gap-1">
            <span class="font-display text-5xl font-extrabold">{{ summary.average ? String(summary.average).replace('.', ',') : '–' }}</span>
            <StarRating :model-value="summary.average ?? 0" size="size-5" />
            <span class="text-sm text-muted">{{ summary.count }} avis</span>
        </div>
        <ul class="flex min-w-[220px] flex-1 flex-col gap-1.5">
            <li v-for="s in summary.stars" :key="s.stars" class="flex items-center gap-3 text-sm">
                <span class="w-[4.75rem] shrink-0 whitespace-nowrap text-ink-soft">{{ s.stars }} étoile{{ s.stars > 1 ? 's' : '' }}</span>
                <span class="h-2 flex-1 overflow-hidden rounded-full bg-sand-200"><span class="block h-full rounded-full bg-amber-400" :style="{ width: s.percent + '%' }" /></span>
                <span class="w-8 shrink-0 text-right text-muted">{{ s.count }}</span>
            </li>
        </ul>
    </div>
</template>
