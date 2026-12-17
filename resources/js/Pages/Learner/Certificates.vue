<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Award } from 'lucide-vue-next';

defineProps({ certificates: Array });
</script>

<template>
    <Head title="Certificats" />
    <LearnerLayout>
        <div class="flex flex-col gap-6">
            <h1 class="text-[28px] font-extrabold sm:text-3xl">Certificats</h1>
            <div v-if="!certificates.length" class="card flex flex-col items-center gap-3 px-6 py-14 text-center">
                <Award class="size-10 text-amber-500" aria-hidden="true" />
                <p class="text-lg font-semibold">Pas encore de certificat</p>
                <p class="text-muted">Terminez toutes les leçons d’un cours pour obtenir votre certificat.</p>
                <Link href="/espace/cours" class="btn-primary mt-2">Voir mes cours</Link>
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-5">
                <div v-for="c in certificates" :key="c.code" class="flex flex-col gap-4 rounded-[20px] border border-[#F0D9AE] bg-[#FFFBF2] p-6">
                    <Award class="size-9 text-[#A8650B]" aria-hidden="true" />
                    <div>
                        <h2 class="text-lg font-bold">{{ c.course }}</h2>
                        <p class="text-sm text-muted">Obtenu le {{ c.issued_at }} · N° {{ c.code }}</p>
                    </div>
                    <a :href="route('certificates.show', c.code)" class="btn-secondary self-start">Voir et imprimer</a>
                </div>
            </div>
        </div>
    </LearnerLayout>
</template>
