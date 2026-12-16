<script setup>
defineProps({ value: { type: Number, required: true } });
</script>

<template>
    <div
        class="flex size-28 shrink-0 items-center justify-center rounded-full"
        :style="{ background: `conic-gradient(#F2B544 0 ${value}%, #2C8A69 ${value}% 100%)` }"
        role="img"
        :aria-label="`${value} % terminé`"
    >
        <div class="font-display flex size-[84px] items-center justify-center rounded-full bg-brand-600 text-2xl font-extrabold text-white">{{ value }} %</div>
    </div>
</template>
