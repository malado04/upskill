<script setup>
import Pagination from '@/Components/Pagination.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Newspaper } from 'lucide-vue-next';

defineProps({ news: Object });
</script>

<template>
    <Head title="Actualités" />
    <PublicLayout>
        <section class="mx-auto flex max-w-[1240px] flex-col gap-6 px-6 py-14">
            <div>
                <h1 class="text-[32px] font-extrabold sm:text-4xl">Actualités</h1>
                <p class="text-lg text-ink-soft">Les nouvelles de la plateforme et du centre multimédia de la Mairie de Pikine Nord.</p>
            </div>
            <p v-if="!news.data.length" class="card px-6 py-12 text-center text-muted">Aucune actualité pour l’instant.</p>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-6">
                <Link v-for="n in news.data" :key="n.slug" :href="`/actualites/${n.slug}`" class="card flex flex-col overflow-hidden !rounded-[20px] hover:-translate-y-0.5 transition">
                    <img v-if="n.cover_url" :src="n.cover_url" alt="" class="aspect-[16/9] w-full object-cover" loading="lazy" />
                    <span v-else class="flex aspect-[16/9] w-full items-center justify-center bg-brand-50"><Newspaper class="size-10 text-brand-500" aria-hidden="true" /></span>
                    <span class="flex flex-col gap-2 p-5">
                        <span class="text-sm text-muted">{{ n.date }}</span>
                        <b class="text-lg leading-snug font-bold">{{ n.title }}</b>
                        <span class="text-[15px] text-ink-soft">{{ n.summary }}</span>
                    </span>
                </Link>
            </div>
            <Pagination v-if="news.links.length > 3" :links="news.links" />
        </section>
    </PublicLayout>
</template>
