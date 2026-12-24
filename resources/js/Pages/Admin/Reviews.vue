<script setup>
import Pagination from '@/Components/Pagination.vue';
import ReviewSummary from '@/Components/ReviewSummary.vue';
import StarRating from '@/Components/StarRating.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';

defineProps({ reviews: Object, filter: String, summary: Object, hiddenCount: Number });
const filters = [
    [null, 'Tous'],
    ['plateforme', 'Sur la plateforme'],
    ['cours', 'Sur les cours'],
    ['faibles', '1 ou 2 étoiles'],
    ['masques', 'Masqués'],
];
const toggle = (r) => router.put(route('admin.reviews.toggle', r.id), {}, { preserveScroll: true });
</script>

<template>
    <Head title="Avis" />
    <AdminLayout title="Avis" breadcrumb="Gestion">
        <div class="card !rounded-[18px] p-6"><ReviewSummary :summary="summary" /></div>
        <p class="text-ink-soft">Un avis masqué n’apparaît plus sur le site et ne compte plus dans la note du cours. Son auteur peut le modifier. {{ hiddenCount }} avis masqué(s).</p>
        <nav class="flex flex-wrap gap-2" aria-label="Filtrer les avis">
            <Link v-for="[key, label] in filters" :key="label" :href="key ? `/admin/avis?filtre=${key}` : '/admin/avis'" class="rounded-full px-3.5 py-1.5 text-sm font-semibold" :class="filter === key || (!filter && !key) ? 'bg-brand-600 text-white' : 'border border-sand-300 bg-white text-ink-soft'">{{ label }}</Link>
        </nav>
        <p v-if="!reviews.data.length" class="card px-6 py-12 text-center text-muted">Aucun avis.</p>
        <article v-for="r in reviews.data" :key="r.id" class="card flex flex-wrap items-start gap-4 !rounded-[18px] p-5" :class="r.is_hidden ? 'opacity-60' : ''">
            <div class="flex min-w-[260px] flex-1 flex-col gap-1.5">
                <span class="flex flex-wrap items-center gap-2"><StarRating :model-value="r.rating" /><b class="font-semibold">{{ r.full_name }}</b><span class="text-sm text-muted">{{ r.email }} · {{ r.date }}</span></span>
                <span class="text-sm font-semibold text-brand-700">
                    <a v-if="r.course" :href="`/cours/${r.course.slug}#avis`" target="_blank">Cours : {{ r.course.title }}</a>
                    <template v-else>Avis sur la plateforme</template>
                </span>
                <p v-if="r.body" class="text-[15px] whitespace-pre-line">{{ r.body }}</p>
                <p v-else class="text-sm text-muted italic">Note sans commentaire.</p>
            </div>
            <span v-if="r.is_hidden" class="rounded-full bg-sand-200 px-2.5 py-0.5 text-xs font-semibold text-muted">Masqué</span>
            <button type="button" class="btn-secondary" @click="toggle(r)">
                <component :is="r.is_hidden ? Eye : EyeOff" class="size-4" aria-hidden="true" /> {{ r.is_hidden ? 'Réafficher' : 'Masquer' }}
            </button>
        </article>
        <Pagination v-if="reviews.links.length > 3" :links="reviews.links" />
    </AdminLayout>
</template>
