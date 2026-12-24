<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ links: { type: Array, required: true } });

const label = (text) => text.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/Previous|Précédent/, '').replace(/Next|Suivant/, '').trim();
</script>

<template>
    <nav v-if="links.length > 3" aria-label="Pagination" class="flex flex-wrap justify-center gap-2">
        <template v-for="(link, i) in links" :key="i">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="flex h-11 min-w-11 items-center justify-center rounded-[10px] px-3 font-semibold"
                :class="link.active ? 'bg-brand-600 text-white' : 'border border-sand-400 bg-white text-ink hover:bg-sand-50'"
                :aria-current="link.active ? 'page' : undefined"
                :aria-label="i === 0 ? 'Page précédente' : i === links.length - 1 ? 'Page suivante' : undefined"
            >
                {{ label(link.label) }}
            </Link>
            <span v-else class="flex h-11 min-w-11 items-center justify-center rounded-[10px] border border-sand-300 px-3 text-muted/50">{{ label(link.label) }}</span>
        </template>
    </nav>
</template>
