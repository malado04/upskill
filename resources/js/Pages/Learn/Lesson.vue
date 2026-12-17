<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Award, Check, ChevronLeft, FileText, ListChecks, MessageCircle, Play } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    course: Object,
    lesson: Object,
    quiz: { type: Object, default: null },
    quizzes: Array,
    comments: Array,
    previousId: Number,
    nextId: Number,
});

const tabs = ['Aperçu', 'Quiz', 'Discussion', 'Mes notes'];
const tab = ref('Aperçu');
const showOutline = ref(false);
const notesKey = computed(() => `notes:${props.lesson.id}`);
const notes = ref(typeof localStorage !== 'undefined' ? (localStorage.getItem(notesKey.value) ?? '') : '');
const saveNotes = () => localStorage.setItem(notesKey.value, notes.value);

const form = useForm({});
const commentForm = useForm({ body: '' });
const postComment = () => commentForm.post(route('lessons.comment', props.lesson.id), { preserveScroll: true, onSuccess: () => commentForm.reset() });
const complete = () => form.post(route('lessons.complete', props.lesson.id), { preserveScroll: false });

const hasQuiz = computed(() => !!props.quiz?.questions?.length);
const answers = ref({});
const resetAnswers = () => {
    answers.value = Object.fromEntries((props.quiz?.questions ?? []).map((q) => [q.id, []]));
};
resetAnswers();
const choose = (q, optionId) => {
    if (q.type === 'single') answers.value[q.id] = [optionId];
    else {
        const list = answers.value[q.id];
        answers.value[q.id] = list.includes(optionId) ? list.filter((id) => id !== optionId) : [...list, optionId];
    }
};
const unanswered = computed(() => (props.quiz?.questions ?? []).filter((q) => !answers.value[q.id]?.length).length);
const quizForm = useForm({ answers: {} });
const submitQuiz = () =>
    quizForm
        .transform(() => ({ answers: answers.value }))
        .post(route('lessons.quiz', props.lesson.id), { preserveScroll: true, onSuccess: resetAnswers });
const lastResult = (q) => props.quiz?.last?.results?.[q.id];

const embedUrl = computed(() => {
    const url = props.lesson.video_url;
    if (!url) return null;
    const yt = url.match(/(?:youtu\.be\/|v=)([\w-]{11})/);
    return yt ? `https://www.youtube-nocookie.com/embed/${yt[1]}` : url;
});
</script>

<template>
    <Head :title="`${lesson.title} · ${course.title}`" />
    <div class="flex min-h-screen flex-col bg-sand-100">
        <header class="flex flex-wrap items-center gap-x-6 gap-y-3 bg-brand-900 px-6 py-3 text-white">
            <Link :href="route('courses.show', course.slug)" class="flex min-h-11 items-center gap-2 text-[15px] font-semibold hover:text-amber-300">
                <ChevronLeft class="size-[18px]" aria-hidden="true" /> Retour au cours
            </Link>
            <span class="hidden h-6 w-px bg-[#2E453B] sm:block" />
            <span class="font-display min-w-0 flex-[1_1_260px] text-[17px] font-bold">{{ course.title }}</span>
            <div class="flex items-center gap-3 text-sm text-[#C9D3CE]">
                <span>{{ course.done }} / {{ course.total }} leçons</span>
                <div class="h-2 w-40 rounded-full bg-[#2E453B]" role="progressbar" :aria-valuenow="course.percent" aria-valuemin="0" aria-valuemax="100" aria-label="Progression du cours">
                    <div class="h-2 rounded-full bg-amber-300" :style="{ width: `${course.percent}%` }" />
                </div>
                <span class="font-semibold text-white">{{ course.percent }} %</span>
            </div>
            <button type="button" class="flex min-h-11 items-center gap-2 rounded-xl border border-[#2E453B] px-3 text-sm font-semibold lg:hidden" :aria-expanded="showOutline" @click="showOutline = !showOutline">
                <ListChecks class="size-4" aria-hidden="true" /> Sommaire
            </button>
        </header>

        <div class="flex flex-1 flex-col lg:flex-row">
            <main class="flex min-w-0 flex-1 flex-col gap-5.5 px-5 pt-7 pb-12 lg:px-8">
                <div v-if="!hasQuiz || embedUrl" class="relative aspect-video max-h-[560px] w-full overflow-hidden rounded-[20px] bg-brand-700">
                    <iframe
                        v-if="embedUrl"
                        :src="embedUrl"
                        :title="lesson.title"
                        class="absolute inset-0 size-full"
                        allow="accelerometer; encrypted-media; picture-in-picture"
                        allowfullscreen
                    />
                    <template v-else>
                        <svg class="absolute inset-0 size-full" viewBox="0 0 800 450" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                            <g fill="none" stroke="#1D7A59" stroke-width="2"><circle cx="680" cy="80" r="80" /><circle cx="680" cy="80" r="140" /><circle cx="680" cy="80" r="200" /><circle cx="680" cy="80" r="260" /></g>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center gap-4 p-6 text-center text-white">
                            <span class="flex size-20 items-center justify-center rounded-full bg-white text-brand-600 shadow-[0_12px_30px_rgba(0,0,0,.25)]">
                                <ListChecks v-if="lesson.type === 'quiz'" class="size-8" aria-hidden="true" />
                                <Play v-else class="size-8 fill-current" aria-hidden="true" />
                            </span>
                            <p class="max-w-md text-[15px] text-brand-100">
                                {{ lesson.type === 'quiz' ? 'Quiz de validation' : 'La vidéo de cette leçon sera bientôt disponible.' }}
                            </p>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex flex-col gap-1.5">
                        <span class="text-sm text-muted">Module {{ lesson.module_number }} · {{ lesson.module }}</span>
                        <h1 class="text-[26px] font-extrabold tracking-[-0.01em] sm:text-[30px]">Leçon {{ lesson.number }} · {{ lesson.title }}</h1>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <Link v-if="previousId" :href="route('learn', [course.slug, previousId])" class="btn-secondary"><ArrowLeft class="size-4" aria-hidden="true" /> Précédente</Link>
                        <button v-if="!lesson.done && !hasQuiz" type="button" class="btn-primary" :disabled="form.processing" @click="complete">
                            {{ nextId ? 'Terminer et continuer' : 'Terminer le cours' }} <ArrowRight class="size-4" aria-hidden="true" />
                        </button>
                        <Link v-else-if="nextId" :href="route('learn', [course.slug, nextId])" class="btn-primary">Leçon suivante <ArrowRight class="size-4" aria-hidden="true" /></Link>
                        <span v-else-if="lesson.done" class="chip"><Check class="mr-1 size-4" aria-hidden="true" /> Leçon terminée</span>
                    </div>
                </div>

                <section v-if="hasQuiz" class="card flex flex-col gap-5 !rounded-[20px] p-5 sm:p-6" aria-labelledby="quiz-title">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="quiz-title" class="text-xl font-bold">Quiz noté automatiquement</h2>
                            <p class="text-sm text-muted">{{ quiz.questions.length }} questions · note minimale {{ course.pass_mark }} %</p>
                        </div>
                        <div v-if="quiz.last" class="flex items-center gap-3 rounded-2xl px-4 py-2.5" :class="quiz.last.passed ? 'bg-brand-50 text-brand-700' : 'bg-[#FBE1D9] text-[#8A2A12]'">
                            <span class="font-display text-2xl font-extrabold">{{ quiz.last.score }} %</span>
                            <span class="text-sm leading-tight">
                                <b>{{ quiz.last.passed ? 'Réussi' : 'Pas encore réussi' }}</b><br />
                                Dernier essai {{ quiz.last.when }} · meilleur {{ quiz.best }} %
                            </span>
                        </div>
                    </div>
                    <fieldset v-for="(q, qi) in quiz.questions" :key="q.id" class="flex flex-col gap-2.5 rounded-2xl border border-sand-300 p-4">
                        <legend class="px-1 text-[16px] font-semibold">
                            {{ qi + 1 }}. {{ q.question }}
                            <span class="ml-1 text-sm font-normal text-muted">({{ q.type === 'multiple' ? 'plusieurs réponses' : 'une réponse' }} · {{ q.points }} pt{{ q.points > 1 ? 's' : '' }})</span>
                        </legend>
                        <p v-if="lastResult(q)" class="text-sm font-semibold" :class="lastResult(q).correct ? 'text-brand-600' : 'text-[#B3261E]'">
                            Dernier essai : {{ lastResult(q).correct ? 'bonne réponse' : 'réponse incorrecte' }}
                        </p>
                        <label
                            v-for="o in q.options"
                            :key="o.id"
                            class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2.5 text-[15px]"
                            :class="answers[q.id]?.includes(o.id) ? 'border-brand-600 bg-brand-50' : 'border-sand-300 hover:bg-sand-50'"
                        >
                            <input
                                :type="q.type === 'multiple' ? 'checkbox' : 'radio'"
                                :name="`q-${q.id}`"
                                :checked="answers[q.id]?.includes(o.id)"
                                class="size-[18px] accent-brand-600"
                                @change="choose(q, o.id)"
                            />
                            {{ o.label }}
                        </label>
                    </fieldset>
                    <div class="flex flex-wrap items-center justify-end gap-3">
                        <span v-if="unanswered" class="text-sm text-muted">{{ unanswered }} question{{ unanswered > 1 ? 's' : '' }} sans réponse</span>
                        <button type="button" class="btn-primary" :disabled="quizForm.processing || unanswered > 0" @click="submitQuiz">
                            {{ quiz.attempts ? 'Réessayer le quiz' : 'Valider mes réponses' }}
                        </button>
                    </div>
                </section>

                <div class="flex gap-7 border-b border-sand-300" role="tablist">
                    <button
                        v-for="t in tabs"
                        :key="t"
                        type="button"
                        role="tab"
                        :aria-selected="tab === t"
                        class="-mb-px border-b-[3px] px-1 py-3.5 text-[15px] font-semibold"
                        :class="tab === t ? 'border-brand-600 text-brand-600' : 'border-transparent text-muted hover:text-ink'"
                        @click="tab = t"
                    >
                        {{ t }}
                    </button>
                </div>

                <div v-if="tab === 'Aperçu'" class="flex flex-wrap gap-6">
                    <div class="flex min-w-0 flex-[2_1_420px] flex-col gap-3.5 text-base leading-relaxed text-[#2E3F38]">
                        <p class="whitespace-pre-line">{{ lesson.content }}</p>
                        <template v-if="lesson.objectives.length">
                            <h2 class="text-lg font-bold text-ink">Ce que vous allez apprendre</h2>
                            <ul class="flex list-disc flex-col gap-1.5 pl-5">
                                <li v-for="item in lesson.objectives" :key="item">{{ item }}</li>
                            </ul>
                        </template>
                    </div>
                    <div v-if="lesson.resources.length" class="card flex flex-[1_1_240px] flex-col gap-3 self-start !rounded-2xl p-4.5">
                        <h2 class="text-[15px] font-semibold">Ressources de la leçon</h2>
                        <div v-for="res in lesson.resources" :key="res.name" class="flex items-center gap-3 rounded-xl bg-sand-100 p-3 text-sm">
                            <span class="flex size-9 items-center justify-center rounded-[10px] bg-[#FBE1D9] text-[11px] font-bold text-[#A33A1C]">
                                <FileText v-if="!res.type" class="size-4" aria-hidden="true" /><template v-else>{{ res.type }}</template>
                            </span>
                            <span class="flex flex-col"><b class="font-semibold">{{ res.name }}</b><span class="text-muted">{{ res.size }}</span></span>
                        </div>
                    </div>
                </div>
                <div v-else-if="tab === 'Quiz'" class="flex flex-col gap-3">
                    <p class="text-[15px] text-muted">Chaque module se termine par un quiz. Terminez-les tous pour valider le cours.</p>
                    <p v-if="!quizzes.length" class="card !rounded-2xl p-6 text-muted">Ce cours n’a pas encore de quiz.</p>
                    <Link
                        v-for="q in quizzes"
                        :key="q.id"
                        :href="route('learn', [course.slug, q.id])"
                        class="card flex items-center gap-4 !rounded-2xl p-4 text-ink hover:bg-sand-50"
                    >
                        <span class="flex size-10 items-center justify-center rounded-xl" :class="q.done ? 'bg-brand-600 text-white' : 'bg-amber-100 text-amber-700'">
                            <Check v-if="q.done" class="size-5" aria-hidden="true" /><ListChecks v-else class="size-5" aria-hidden="true" />
                        </span>
                        <span class="flex flex-1 flex-col"><b class="font-semibold">{{ q.title }}</b><span class="text-sm text-muted">{{ q.module }} · {{ q.duration }}</span></span>
                        <span class="text-sm font-semibold" :class="q.done ? 'text-brand-600' : 'text-amber-700'">{{ q.done ? 'Réussi' : 'À faire' }}<template v-if="q.best !== null"> · {{ q.best }} %</template></span>
                    </Link>
                </div>
                <div v-else-if="tab === 'Discussion'" class="flex flex-col gap-4">
                    <form class="card flex flex-col gap-3 !rounded-2xl p-4" @submit.prevent="postComment">
                        <label for="comment" class="field-label">Poser une question ou partager une astuce</label>
                        <textarea id="comment" v-model="commentForm.body" rows="3" maxlength="2000" class="field" required />
                        <p v-if="commentForm.errors.body" class="field-error">{{ commentForm.errors.body }}</p>
                        <button type="submit" class="btn-primary self-end" :disabled="commentForm.processing">Publier</button>
                    </form>
                    <p v-if="!comments.length" class="flex items-center gap-2 text-[15px] text-muted"><MessageCircle class="size-5" aria-hidden="true" /> Aucun message pour cette leçon.</p>
                    <div v-for="c in comments" :key="c.id" class="flex gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-bold" :class="c.is_staff ? 'bg-brand-600 text-white' : 'bg-amber-100 text-amber-700'">{{ c.initials }}</span>
                        <div class="card flex-1 !rounded-2xl px-4 py-3">
                            <div class="mb-1 flex flex-wrap items-center gap-2 text-sm">
                                <b class="font-semibold">{{ c.author }}</b>
                                <span v-if="c.is_staff" class="rounded-full bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">Formateur</span>
                                <span class="text-muted">{{ c.when }}</span>
                            </div>
                            <p class="text-[15px] whitespace-pre-line">{{ c.body }}</p>
                        </div>
                    </div>
                </div>
                <div v-else class="flex flex-col gap-2">
                    <label for="notes" class="field-label">Mes notes pour cette leçon</label>
                    <textarea id="notes" v-model="notes" rows="8" class="field" placeholder="Écrivez ici ce que vous voulez retenir…" @input="saveNotes" />
                    <p class="text-sm text-muted">Vos notes sont enregistrées sur cet appareil.</p>
                </div>
            </main>

            <aside
                class="flex-col gap-4.5 border-sand-300 bg-white p-6 lg:flex lg:w-[380px] lg:shrink-0 lg:border-l"
                :class="showOutline ? 'order-first flex border-b' : 'hidden'"
                aria-label="Sommaire du cours"
            >
                <h2 class="text-lg font-bold">Contenu du cours</h2>
                <div v-for="module in course.modules" :key="module.id" class="flex flex-col gap-1">
                    <div class="flex justify-between border-b border-sand-200 py-2 text-sm font-semibold">
                        <span>{{ module.title }}</span><span class="font-medium text-muted">{{ module.done }}/{{ module.count }}</span>
                    </div>
                    <Link
                        v-for="item in module.lessons"
                        :key="item.id"
                        :href="route('learn', [course.slug, item.id])"
                        class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm"
                        :class="item.current ? 'bg-brand-50' : 'hover:bg-sand-100'"
                        :aria-current="item.current ? 'page' : undefined"
                    >
                        <span v-if="item.done" class="flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white">
                            <Check class="size-3.5" stroke-width="3" aria-label="Terminée" />
                        </span>
                        <span v-else class="size-6 shrink-0 rounded-full border-2" :class="item.current ? 'border-brand-600' : 'border-[#C9C4B5]'" />
                        <span class="flex-1" :class="item.current && 'font-semibold'">{{ item.title }}</span>
                        <span class="text-[13px] text-muted">{{ item.duration }}</span>
                    </Link>
                </div>
                <div v-if="course.has_certificate" class="mt-1.5 flex items-center gap-3 rounded-2xl bg-amber-100 p-4">
                    <Award class="size-6 shrink-0 text-amber-700" aria-hidden="true" />
                    <span class="text-sm leading-snug text-[#5C3705]"><b>Certificat</b> délivré dès que toutes les leçons sont terminées.</span>
                </div>
            </aside>
        </div>
        <FlashMessage />
    </div>
</template>
