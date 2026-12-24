<script setup>
import FlashMessage from '@/Components/FlashMessage.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Award, Check, ChevronLeft, CircleCheck, CircleX, Clock, ExternalLink, FileText, Film, Image, Link2, ListChecks, MessageCircle, Play, Sparkles } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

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

const hasQuiz = computed(() => !!props.quiz?.count);
const answers = ref({});
const resetAnswers = () => {
    answers.value = Object.fromEntries((props.quiz?.questions ?? []).map((q) => [q.id, q.type === 'open' ? '' : []]));
};
resetAnswers();
const choose = (q, optionId) => {
    if (q.type === 'single') answers.value[q.id] = [optionId];
    else {
        const list = answers.value[q.id];
        answers.value[q.id] = list.includes(optionId) ? list.filter((id) => id !== optionId) : [...list, optionId];
    }
};
const unanswered = computed(() => (props.quiz?.questions ?? []).filter((q) => !(q.type === 'open' ? answers.value[q.id]?.trim() : answers.value[q.id]?.length)).length);
const quizForm = useForm({ answers: {} });
const submitQuiz = () =>
    quizForm
        .transform(() => ({ answers: answers.value }))
        .post(route('lessons.quiz', props.lesson.id), { preserveScroll: true, onSuccess: resetAnswers });
const lastResult = (q) => (props.quiz?.last?.pending ? null : props.quiz?.last?.results?.[q.id]);
const isExam = computed(() => !!props.quiz?.is_exam);
const pending = computed(() => !!props.quiz?.last?.pending);
const startExam = () => router.post(route('lessons.exam.start', props.lesson.id), {}, { preserveScroll: true });

// Chrono de l'examen : la copie part automatiquement à la fin du temps.
const remaining = ref(props.quiz?.remaining ?? null);
let timer = null;
onMounted(() => {
    if (!isExam.value || remaining.value === null) return;
    timer = setInterval(() => {
        remaining.value = Math.max(0, remaining.value - 1);
        if (remaining.value === 0) {
            clearInterval(timer);
            submitQuiz();
        }
    }, 1000);
});
onBeforeUnmount(() => timer && clearInterval(timer));
const clock = computed(() => {
    const r = remaining.value ?? 0;
    return `${String(Math.floor(r / 60)).padStart(2, '0')}:${String(r % 60).padStart(2, '0')}`;
});
const docIcon = { pdf: FileText, video: Film, image: Image, link: Link2, file: FileText };
const kinds = { td: 'TD', tp: 'TP' };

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
            <Link :href="course.is_classroom ? route('classroom.show', course.slug) : route('courses.show', course.slug)" class="flex min-h-11 items-center gap-2 text-[15px] font-semibold hover:text-amber-300">
                <ChevronLeft class="size-[18px]" aria-hidden="true" /> {{ course.is_classroom ? 'Retour à la classe' : 'Retour au cours' }}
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
                <div v-if="embedUrl || lesson.type === 'video'" class="relative aspect-video max-h-[560px] w-full overflow-hidden rounded-[20px] bg-brand-700">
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
                        <h1 class="text-[26px] font-extrabold tracking-[-0.01em] sm:text-[30px]">
                            <span v-if="kinds[lesson.kind]" class="mr-2 rounded-lg bg-amber-100 px-2 py-0.5 align-middle text-base font-bold text-amber-700">{{ kinds[lesson.kind] }}</span>Leçon {{ lesson.number }} · {{ lesson.title }}
                        </h1>
                        <span v-if="lesson.due" class="self-start rounded-lg px-2.5 py-1 text-sm font-semibold" :class="lesson.late ? 'bg-[#FBE1D9] text-[#A33A1C]' : 'bg-amber-100 text-amber-700'">Date limite : {{ lesson.due }}</span>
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

                <section v-if="quiz && quiz.count" class="card flex flex-col gap-5 !rounded-[20px] p-5 sm:p-6" aria-labelledby="quiz-title">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 id="quiz-title" class="text-xl font-bold">{{ isExam ? 'Examen final' : 'Quiz noté automatiquement' }}</h2>
                            <p class="text-sm text-muted">
                                {{ quiz.count }} questions · note minimale {{ course.pass_mark }} %<template v-if="isExam"> · {{ quiz.duration }} min</template>
                            </p>
                        </div>
                        <div v-if="isExam && quiz.started && remaining !== null && !pending" class="flex items-center gap-2 rounded-2xl px-4 py-2.5 font-display text-2xl font-extrabold" :class="remaining < 120 ? 'bg-[#FBE1D9] text-[#8A2A12]' : 'bg-brand-50 text-brand-700'" role="timer" aria-live="off" :aria-label="`Temps restant ${clock}`">
                            <Clock class="size-5" aria-hidden="true" /> {{ clock }}
                        </div>
                        <div v-else-if="pending" class="rounded-2xl bg-amber-100 px-4 py-2.5 text-sm text-amber-700"><b>Copie en correction</b><br />envoyée {{ quiz.last.when }}</div>
                        <div v-else-if="quiz.last" class="flex items-center gap-3 rounded-2xl px-4 py-2.5" :class="quiz.last.passed ? 'bg-brand-50 text-brand-700' : 'bg-[#FBE1D9] text-[#8A2A12]'">
                            <span class="font-display text-2xl font-extrabold">{{ quiz.last.score }} %</span>
                            <span class="text-sm leading-tight">
                                <b>{{ quiz.last.passed ? 'Réussi' : 'Pas encore réussi' }}</b><br />
                                Dernier essai {{ quiz.last.when }} · meilleur {{ quiz.best }} %
                            </span>
                        </div>
                    </div>
                    <p v-if="quiz.last?.feedback && !pending" class="rounded-xl bg-sand-100 px-4 py-3 text-[15px]"><b>Commentaire du formateur :</b> {{ quiz.last.feedback }}</p>

                    <details v-if="quiz.last?.correction && !pending" class="group rounded-2xl border border-sand-300" :open="!quiz.last.passed">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 font-semibold">
                            <span class="flex items-center gap-2"><ListChecks class="size-5 text-brand-600" aria-hidden="true" /> Correction de mon dernier essai</span>
                            <span class="text-sm font-normal text-muted group-open:hidden">Afficher</span>
                            <span class="hidden text-sm font-normal text-muted group-open:inline">Masquer</span>
                        </summary>
                        <p v-if="!quiz.last.full_correction" class="mx-4 mb-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-700">
                            Pour un examen, les bonnes réponses et les explications s’affichent une fois l’examen réussi. Voici les questions à revoir.
                        </p>
                        <ol class="flex flex-col">
                            <li v-for="c in quiz.last.correction" :key="c.number" class="flex gap-3 border-t border-sand-200 px-4 py-3.5">
                                <component :is="c.correct ? CircleCheck : CircleX" class="mt-0.5 size-5 shrink-0" :class="c.correct ? 'text-brand-600' : 'text-[#B3261E]'" :aria-label="c.correct ? 'Bonne réponse' : 'Réponse à revoir'" />
                                <div class="flex min-w-0 flex-col gap-1 text-[15px]">
                                    <b class="font-semibold">{{ c.number }}. {{ c.question }}</b>
                                    <span v-if="c.type === 'open'" class="text-muted">Votre réponse : {{ c.given || '(vide)' }} · {{ c.points ?? 0 }}/{{ c.max }} pt</span>
                                    <span v-else class="text-muted">Votre réponse : {{ c.given.length ? c.given.join(', ') : 'aucune' }}</span>
                                    <span v-if="c.answer && !c.correct" class="font-semibold text-brand-700">Bonne réponse : {{ c.answer.join(', ') }}</span>
                                    <span v-if="c.explanation" class="rounded-lg bg-brand-50 px-3 py-2 text-brand-900">{{ c.explanation }}</span>
                                </div>
                            </li>
                        </ol>
                    </details>

                    <div v-if="pending" class="text-[15px] text-muted">Votre formateur corrige les questions ouvertes. Vous verrez votre note ici dès qu’elle est prête.</div>
                    <div v-else-if="!quiz.started" class="flex flex-col items-start gap-3 rounded-2xl bg-sand-100 p-5">
                        <p class="text-[15px]">Vous aurez <b>{{ quiz.duration }} minutes</b> pour répondre. La copie est envoyée automatiquement à la fin du temps. Les questions ouvertes sont corrigées par le formateur.</p>
                        <button type="button" class="btn-primary" @click="startExam"><Clock class="size-4" aria-hidden="true" /> Commencer l’examen</button>
                    </div>
                    <template v-else>
                        <fieldset v-for="(q, qi) in quiz.questions" :key="q.id" class="flex flex-col gap-2.5 rounded-2xl border border-sand-300 p-4">
                            <legend class="px-1 text-[16px] font-semibold">
                                {{ qi + 1 }}. {{ q.question }}
                                <span class="ml-1 text-sm font-normal text-muted">({{ q.type === 'open' ? 'réponse rédigée' : q.type === 'multiple' ? 'plusieurs réponses' : 'une réponse' }} · {{ q.points }} pt{{ q.points > 1 ? 's' : '' }})</span>
                            </legend>
                            <p v-if="lastResult(q) && q.type !== 'open'" class="text-sm font-semibold" :class="lastResult(q).correct ? 'text-brand-600' : 'text-[#B3261E]'">
                                Dernier essai : {{ lastResult(q).correct ? 'bonne réponse' : 'réponse incorrecte' }}
                            </p>
                            <textarea v-if="q.type === 'open'" v-model="answers[q.id]" rows="5" maxlength="5000" class="field" :aria-label="`Votre réponse à la question ${qi + 1}`" placeholder="Rédigez votre réponse…" />
                            <label
                                v-for="o in q.options"
                                v-else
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
                            <button type="button" class="btn-primary" :disabled="quizForm.processing || (!isExam && unanswered > 0)" @click="submitQuiz">
                                {{ isExam ? 'Envoyer ma copie' : quiz.attempts ? 'Réessayer le quiz' : 'Valider mes réponses' }}
                            </button>
                        </div>
                    </template>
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
                    <div v-if="lesson.summary || lesson.documents.length" class="flex flex-[1_1_260px] flex-col gap-4 self-start">
                        <div v-if="lesson.summary" class="rounded-2xl bg-amber-100 p-4.5">
                            <h2 class="mb-1.5 flex items-center gap-2 text-[15px] font-semibold text-[#5C3705]"><Sparkles class="size-4" aria-hidden="true" /> Résumé</h2>
                            <p class="text-sm leading-relaxed whitespace-pre-line text-[#5C3705]">{{ lesson.summary }}</p>
                        </div>
                        <div v-if="lesson.documents.length" class="card flex flex-col gap-3 !rounded-2xl p-4.5">
                            <h2 class="text-[15px] font-semibold">Documents de la leçon</h2>
                            <a
                                v-for="doc in lesson.documents"
                                :key="doc.id"
                                :href="doc.href"
                                target="_blank"
                                rel="noopener"
                                class="flex items-center gap-3 rounded-xl bg-sand-100 p-3 text-sm hover:bg-sand-200"
                            >
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-[10px] bg-[#FBE1D9] text-[#A33A1C]">
                                    <component :is="docIcon[doc.type] ?? FileText" class="size-4" aria-hidden="true" />
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col"><b class="truncate font-semibold">{{ doc.title }}</b><span class="text-muted">{{ doc.type_label }}<template v-if="doc.size"> · {{ doc.size }}</template></span></span>
                                <ExternalLink class="size-4 shrink-0 text-muted" aria-label="Ouvrir" />
                            </a>
                        </div>
                    </div>
                </div>
                <div v-else-if="tab === 'Quiz'" class="flex flex-col gap-3">
                    <p class="text-[15px] text-muted">Chaque module se termine par un quiz, et certains cours par un examen. Réussissez-les tous pour valider le cours.</p>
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
                        <span class="flex flex-1 flex-col"><b class="font-semibold">{{ q.type === 'exam' ? 'Examen · ' : '' }}{{ q.title }}</b><span class="text-sm text-muted">{{ q.module }} · {{ q.duration }}</span></span>
                        <span class="text-sm font-semibold" :class="q.done ? 'text-brand-600' : 'text-amber-700'">{{ q.done ? 'Réussi' : 'À faire' }}<template v-if="q.best !== null && q.best !== undefined"> · {{ q.best }} %</template></span>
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
                        <span class="flex-1" :class="item.current && 'font-semibold'">
                            <span v-if="kinds[item.kind]" class="mr-1 text-xs font-bold text-amber-700">{{ kinds[item.kind] }}</span>{{ item.title }}
                        </span>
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
