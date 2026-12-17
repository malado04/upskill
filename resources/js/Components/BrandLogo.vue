<script setup>
defineProps({
    dark: { type: Boolean, default: false },
    subtitle: { type: String, default: null },
});
</script>

<template>
    <span class="flex items-center gap-2.5">
        <span class="font-display flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-base font-extrabold text-white">PN</span>
        <span class="flex flex-col leading-tight">
            <span class="font-display text-[17px] font-extrabold" :class="dark ? 'text-white' : 'text-ink'">LMS Pikine Nord</span>
            <span v-if="subtitle" class="text-xs" :class="dark ? 'text-[#93A59C]' : 'text-muted'">{{ subtitle }}</span>
        </span>
    </span>
</template>
