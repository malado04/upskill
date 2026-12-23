<script setup>
import CommentThread from '@/Components/CommentThread.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ assignments: Array });

const opened = ref(null);
const form = useForm({ answer: '' });
const open = (a) => {
    opened.value = opened.value === a.id ? null : a.id;
    form.answer = a.answer ?? '';
    form.clearErrors();
};
const submit = (a) => form.post(route('learner.assignments.submit', a.id), { preserveScroll: true, onSuccess: () => (opened.value = null) });

const badges = {
    todo: ['À rendre', 'bg-amber-100 text-amber-700'],
    late: ['En retard', 'bg-[#FBE1D9] text-[#A33A1C]'],
    submitted: ['Envoyé', 'bg-brand-50 text-brand-700'],
    graded: ['Corrigé', 'bg-brand-600 text-white'],
};
</script>

<template>
    <Head title="Devoirs" />
    <LearnerLayout>
        <div class="flex flex-col gap-6">
            <h1 class="text-[28px] font-extrabold sm:text-3xl">Devoirs</h1>
            <p v-if="!assignments.length" class="card px-6 py-12 text-center text-muted">Aucun devoir pour vos cours.</p>
            <div v-for="a in assignments" :id="`devoir-${a.id}`" :key="a.id" class="card scroll-mt-24 p-5">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <h2 class="text-[17px] font-bold"><span v-if="a.kind" class="mr-2 rounded-md bg-sand-200 px-2 py-0.5 align-middle text-xs font-bold text-ink-soft">{{ a.kind }}</span>{{ a.title }}</h2>
                        <p class="text-sm text-muted">{{ a.course }}<template v-if="a.due"> · date limite : {{ a.due }}</template></p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold" :class="badges[a.status][1]">{{ badges[a.status][0] }}</span>
                    <span v-if="a.grade !== null" class="font-display text-xl font-extrabold text-brand-600">{{ a.grade }} %</span>
                </div>
                <p v-if="a.instructions" class="mt-3 text-[15px] text-ink-soft">{{ a.instructions }}</p>
                <button v-if="a.status !== 'graded'" type="button" class="btn-secondary mt-4" :aria-expanded="opened === a.id" @click="open(a)">
                    {{ a.answer ? 'Modifier ma réponse' : 'Rendre le devoir' }}
                </button>
                <form v-if="opened === a.id" class="mt-4 flex flex-col gap-3" @submit.prevent="submit(a)">
                    <label :for="`answer-${a.id}`" class="field-label">Votre réponse</label>
                    <textarea :id="`answer-${a.id}`" v-model="form.answer" rows="6" class="field" required />
                    <p v-if="form.errors.answer" class="field-error">{{ form.errors.answer }}</p>
                    <button type="submit" class="btn-primary self-start" :disabled="form.processing">Envoyer</button>
                </form>
                <div v-if="a.submission_id" class="mt-4 flex flex-col gap-2 border-t border-sand-200 pt-4">
                    <p v-if="a.answer" class="text-sm text-muted">Ma réponse : <span class="whitespace-pre-line text-ink-soft">{{ a.answer }}</span></p>
                    <h3 class="text-sm font-bold">Échanges avec le maître</h3>
                    <CommentThread :submission-id="a.submission_id" :comments="a.comments" placeholder="Poser une question au maître sur ce devoir…" />
                </div>
            </div>
        </div>
    </LearnerLayout>
</template>
