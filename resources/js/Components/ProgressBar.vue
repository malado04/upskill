<script setup>
defineProps({
    value: { type: Number, required: true },
    track: { type: String, default: 'bg-sand-200' },
    fill: { type: String, default: 'bg-brand-600' },
    label: { type: String, default: 'Progression' },
});
</script>

<template>
    <div class="h-2 w-full rounded-full" :class="track" role="progressbar" :aria-valuenow="value" aria-valuemin="0" aria-valuemax="100" :aria-label="label">
        <div class="h-2 rounded-full transition-all" :class="fill" :style="{ width: `${value}%` }" />
    </div>
</template>
