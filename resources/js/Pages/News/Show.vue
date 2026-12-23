<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';

defineProps({ item: Object, others: Array });
</script>

<template>
    <Head :title="item.title" />
    <PublicLayout>
        <article class="mx-auto flex max-w-[760px] flex-col gap-5 px-6 py-14">
            <Link href="/actualites" class="flex items-center gap-1.5 self-start text-sm font-semibold text-brand-600"><ArrowLeft class="size-4" aria-hidden="true" /> Toutes les actualités</Link>
            <span class="text-sm text-muted">{{ item.date }}</span>
            <h1 class="text-[32px] leading-tight font-extrabold sm:text-4xl">{{ item.title }}</h1>
            <img v-if="item.cover_url" :src="item.cover_url" alt="" class="w-full rounded-[20px] object-cover" />
            <div class="text-[17px] leading-relaxed whitespace-pre-line text-ink-soft">{{ item.body }}</div>
            <section v-if="others.length" class="mt-8 flex flex-col gap-3 border-t border-sand-300 pt-6">
                <h2 class="text-lg font-bold">À lire aussi</h2>
                <Link v-for="o in others" :key="o.slug" :href="`/actualites/${o.slug}`" class="flex flex-col rounded-xl p-3 hover:bg-sand-100">
                    <b class="font-semibold">{{ o.title }}</b><span class="text-sm text-muted">{{ o.date }}</span>
                </Link>
            </section>
        </article>
    </PublicLayout>
</template>
