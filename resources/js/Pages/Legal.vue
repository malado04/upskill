<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ title: String, body: { type: String, default: null } });
</script>

<template>
    <Head :title="title" />
    <PublicLayout>
        <article class="mx-auto max-w-[760px] px-6 py-16">
            <h1 class="mb-6 text-[32px] font-extrabold sm:text-4xl">{{ title }}</h1>
            <div class="card p-8 text-[17px] leading-relaxed text-ink-soft">
                <div v-if="body" class="whitespace-pre-line">{{ body }}</div>
                <p v-else>[Texte à fournir par la Mairie de Pikine Nord.]</p>
            </div>
        </article>
    </PublicLayout>
</template>
