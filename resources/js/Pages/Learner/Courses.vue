<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ courses: Array, history: { type: Array, default: () => [] } });

const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
const query = ref(params.get('q') ?? '');
const filter = ref('all');

const visible = computed(() =>
    props.courses
        .filter((c) => (filter.value === 'all' ? true : filter.value === 'done' ? c.completed : !c.completed))
        .filter((c) => c.title.toLowerCase().includes(query.value.trim().toLowerCase())),
);
const filters = [
    ['all', 'Tous'],
    ['progress', 'En cours'],
    ['done', 'Terminés'],
];
</script>

<template>
    <Head title="Mes cours" />
    <LearnerLayout>
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h1 class="text-[28px] font-extrabold sm:text-3xl">Mes cours</h1>
                <Link href="/cours" class="btn-primary">Trouver un nouveau cours</Link>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex gap-1 rounded-xl border border-sand-300 bg-white p-1" role="group" aria-label="Filtrer">
                    <button
                        v-for="[key, label] in filters"
                        :key="key"
                        type="button"
                        class="min-h-10 rounded-lg px-4 text-sm font-semibold"
                        :class="filter === key ? 'bg-brand-600 text-white' : 'text-muted hover:text-ink'"
                        :aria-pressed="filter === key"
                        @click="filter = key"
                    >
                        {{ label }}
                    </button>
                </div>
                <label class="sr-only" for="q">Rechercher dans mes cours</label>
                <input id="q" v-model="query" type="search" placeholder="Rechercher dans mes cours" class="field max-w-xs !py-2.5" />
            </div>

            <div v-if="visible.length" class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-5">
                <div v-for="c in visible" :key="c.slug" class="card flex flex-col overflow-hidden">
                    <div class="relative h-32" :style="{ background: c.color }">
                        <img v-if="c.cover_url" :src="c.cover_url" alt="" class="absolute inset-0 size-full object-cover" />
                        <span class="absolute top-3 left-3 rounded-lg bg-white px-2.5 py-1 text-xs font-semibold">{{ c.category }}</span>
                    </div>
                    <div class="flex flex-1 flex-col gap-3 p-5">
                        <h2 class="text-[17px] font-bold">{{ c.title }}</h2>
                        <p class="text-sm text-muted">{{ c.meta }}<template v-if="c.instructor"> · {{ c.instructor }}</template></p>
                        <div class="flex items-center gap-2.5 text-sm text-muted">
                            <ProgressBar :value="c.percent" :label="`Progression : ${c.title}`" /> {{ c.percent }}%
                        </div>
                        <Link :href="route('learn', c.resume ? [c.slug, c.resume.id] : c.slug)" class="mt-auto" :class="c.completed ? 'btn-secondary' : 'btn-primary'">
                            {{ c.completed ? 'Revoir le cours' : c.percent ? 'Continuer' : 'Commencer' }}
                        </Link>
                    </div>
                </div>
            </div>
            <p v-else class="card px-6 py-12 text-center text-muted">Aucun cours ne correspond.</p>

            <section v-if="history.length" class="card flex flex-col gap-5 p-6">
                <div>
                    <h2 class="text-[19px] font-bold">Mon parcours scolaire et professionnel</h2>
                    <p class="text-sm text-muted">Les cours terminés, niveau par niveau, avec votre note moyenne aux évaluations.</p>
                </div>
                <ol class="flex flex-col gap-5 border-l-2 border-sand-200 pl-5">
                    <li v-for="g in history" :key="g.level" class="relative flex flex-col gap-2">
                        <span class="absolute top-1 -left-[27px] size-3 rounded-full ring-4 ring-white" :style="{ background: g.color }" aria-hidden="true" />
                        <h3 class="font-bold" :style="{ color: g.color }">{{ g.level }}</h3>
                        <div v-for="c in g.courses" :key="c.slug" class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-sand-100 px-4 py-2.5 text-[15px]">
                            <span><b class="font-semibold">{{ c.title }}</b> <span class="text-muted">· terminé en {{ c.date }}</span></span>
                            <span v-if="c.score !== null" class="font-display font-extrabold text-brand-600">{{ c.score }} %</span>
                        </div>
                    </li>
                </ol>
            </section>
        </div>
    </LearnerLayout>
</template>
