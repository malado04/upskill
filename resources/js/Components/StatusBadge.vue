<script setup>
defineProps({ status: { type: String, required: true } });

const styles = {
    published: ['Publié', 'bg-brand-50 text-brand-700'],
    pending: ['À valider', 'bg-amber-100 text-amber-700'],
    draft: ['Brouillon', 'bg-sand-200 text-muted'],
};
</script>

<template>
    <span class="rounded-full px-2.5 py-1 text-xs font-semibold whitespace-nowrap" :class="(styles[status] ?? styles.draft)[1]">{{ (styles[status] ?? styles.draft)[0] }}</span>
</template>
