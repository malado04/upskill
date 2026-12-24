<script setup>
import CourseCard from '@/Components/CourseCard.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Check, Flag, PlayCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({ path: Object, following: Boolean });
const user = computed(() => usePage().props.auth.user);
const done = computed(() => props.path.steps.filter((s) => s.state === 'done').length);
const follow = () => router.post(`/parcours/${props.path.slug}/suivre`, {}, { preserveScroll: true });
const unfollow = () => router.delete(`/parcours/${props.path.slug}/suivre`, { preserveScroll: true });
const states = { done: 'Terminé', started: 'En cours', todo: 'À faire' };
</script>

<template>
    <Head :title="path.title" />
    <PublicLayout>
        <section class="text-white" :style="{ background: '#0E6B4D' }">
            <div class="mx-auto flex max-w-[1240px] flex-wrap items-end justify-between gap-6 px-6 pt-12 pb-12">
                <div class="flex max-w-[720px] flex-col gap-3">
                    <nav aria-label="Fil d’Ariane" class="text-sm text-brand-100"><Link href="/parcours" class="hover:text-white">Parcours</Link> / {{ path.title }}</nav>
                    <h1 class="text-[32px] font-extrabold tracking-[-0.02em] sm:text-[42px]">{{ path.title }}</h1>
                    <p class="text-lg leading-relaxed text-[#DDEFE5]">{{ path.description || path.summary }}</p>
                    <p class="text-[15px] text-brand-100">{{ path.steps.length }} étapes<template v-if="path.level"> · niveau de départ : {{ path.level }}</template><template v-if="user"> · {{ done }} terminée{{ done > 1 ? 's' : '' }}</template></p>
                </div>
                <div class="flex gap-3">
                    <template v-if="user">
                        <button v-if="!following" type="button" class="btn-accent px-6 py-3.5 text-base font-bold" @click="follow"><Flag class="size-4" aria-hidden="true" /> Suivre ce parcours</button>
                        <template v-else>
                            <Link href="/espace" class="btn-accent px-6 py-3.5 text-base font-bold">Continuer dans mon espace</Link>
                            <button type="button" class="btn border border-white/40 text-white hover:bg-white/10" @click="unfollow">Ne plus suivre</button>
                        </template>
                    </template>
                    <Link v-else href="/inscription" class="btn-accent px-6 py-3.5 text-base font-bold">Créer un compte pour suivre</Link>
                </div>
            </div>
        </section>
        <ol class="mx-auto flex max-w-[1240px] flex-col gap-5 px-6 pt-10 pb-18">
            <li v-for="(step, i) in path.steps" :key="step.course.slug" class="flex flex-wrap items-start gap-5">
                <div class="flex w-14 flex-col items-center gap-2 pt-2">
                    <span
                        class="font-display flex size-12 items-center justify-center rounded-full text-lg font-extrabold"
                        :class="step.state === 'done' ? 'bg-brand-600 text-white' : step.state === 'started' ? 'bg-amber-500 text-ink' : 'bg-sand-200 text-muted'"
                    >
                        <Check v-if="step.state === 'done'" class="size-5" aria-hidden="true" /><template v-else>{{ i + 1 }}</template>
                    </span>
                    <span v-if="user" class="text-center text-xs font-semibold text-muted">{{ states[step.state] }}</span>
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <p v-if="step.note" class="flex items-center gap-2 text-[15px] text-ink-soft"><PlayCircle class="size-4 text-brand-600" aria-hidden="true" /> {{ step.note }}</p>
                    <div class="max-w-[420px]"><CourseCard :course="step.course" /></div>
                </div>
            </li>
        </ol>
    </PublicLayout>
</template>
