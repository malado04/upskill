<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Route, Sparkles } from 'lucide-vue-next';

defineProps({ paths: Array, goal: String });
const goalLabels = { metier: 'Métier', formation: 'Formation à préparer' };
</script>

<template>
    <Head title="Parcours" />
    <PublicLayout>
        <section class="bg-brand-600 text-white">
            <div class="mx-auto flex max-w-[1240px] flex-col gap-4 px-6 pt-12 pb-14">
                <nav aria-label="Fil d’Ariane" class="text-sm text-brand-100"><Link href="/" class="hover:text-white">Accueil</Link> / Parcours</nav>
                <h1 class="text-[34px] font-extrabold tracking-[-0.02em] sm:text-[44px]">Parcours</h1>
                <p class="max-w-[640px] text-lg leading-relaxed text-[#DDEFE5]">
                    Choisissez un objectif : un métier, une licence, un examen. Le parcours enchaîne les cours, TD et TP dans le bon ordre et suit votre progression.
                </p>
                <p v-if="goal" class="flex items-center gap-2 self-start rounded-xl bg-white/15 px-3.5 py-2 text-[15px]"><Sparkles class="size-4" aria-hidden="true" /> Votre objectif : <b>{{ goal }}</b></p>
            </div>
        </section>
        <div class="mx-auto max-w-[1240px] px-6 pt-9 pb-18">
            <p v-if="!paths.length" class="card flex items-center gap-3 p-8 text-muted"><Route class="size-6" aria-hidden="true" /> Aucun parcours publié pour l’instant.</p>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-5">
                <Link v-for="p in paths" :key="p.slug" :href="`/parcours/${p.slug}`" class="card card-hover flex flex-col overflow-hidden !rounded-[18px] text-ink">
                    <div class="flex h-24 items-end p-4" :style="{ background: p.color }">
                        <span class="rounded-lg bg-white px-2.5 py-1 text-xs font-semibold">{{ goalLabels[p.goal_type] ?? 'Parcours' }}</span>
                        <span v-if="p.match" class="ml-2 rounded-lg bg-brand-900/85 px-2.5 py-1 text-xs font-semibold text-white">Pour votre objectif</span>
                    </div>
                    <div class="flex flex-1 flex-col gap-2 px-5 pt-4 pb-5">
                        <h2 class="text-[18px] leading-snug font-bold">{{ p.title }}</h2>
                        <p class="text-sm text-muted">{{ p.summary }}</p>
                        <p class="mt-auto pt-2 text-sm font-semibold text-brand-600">{{ p.steps }} étapes<template v-if="p.level"> · niveau de départ : {{ p.level }}</template></p>
                    </div>
                </Link>
            </div>
        </div>
    </PublicLayout>
</template>
