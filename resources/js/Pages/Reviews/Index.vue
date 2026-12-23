<script setup>
import Pagination from '@/Components/Pagination.vue';
import ReviewCard from '@/Components/ReviewCard.vue';
import ReviewForm from '@/Components/ReviewForm.vue';
import ReviewSummary from '@/Components/ReviewSummary.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ summary: Object, reviews: Object, mine: Object });
</script>

<template>
    <Head title="Avis sur la plateforme" />
    <PublicLayout>
        <section class="mx-auto flex max-w-[1240px] flex-col gap-8 px-6 py-14">
            <div>
                <h1 class="text-[32px] font-extrabold sm:text-4xl">Ce qu’ils pensent de la plateforme</h1>
                <p class="text-lg text-ink-soft">Les avis des élèves, des parents et des apprenants de Pikine Nord.</p>
            </div>
            <div class="flex flex-wrap items-start gap-8">
                <div class="card flex-[1_1_380px] !rounded-[20px] p-6"><ReviewSummary :summary="summary" /></div>
                <div class="flex-[1_1_380px]">
                    <ReviewForm v-if="$page.props.auth.user" :action="route('reviews.site.store')" :mine="mine" placeholder="Qu’est-ce qui vous a aidé ? Que faudrait-il améliorer ?" />
                    <div v-else class="card flex flex-col items-start gap-3 !rounded-[18px] p-5">
                        <p class="text-ink-soft">Connectez-vous pour donner votre avis.</p>
                        <Link href="/connexion" class="btn-primary">Se connecter</Link>
                    </div>
                </div>
            </div>
            <p v-if="!reviews.data.length" class="card px-6 py-12 text-center text-muted">Aucun avis pour l’instant. Soyez le premier !</p>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-5">
                <ReviewCard v-for="r in reviews.data" :key="r.id" :review="r" />
            </div>
            <Pagination v-if="reviews.links.length > 3" :links="reviews.links" />
        </section>
    </PublicLayout>
</template>
