<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { Check, FileCheck, X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

const props = defineProps({ attempts: Array, pendingCount: Number });

const open = ref(props.attempts.find((a) => a.status === 'pending')?.id ?? null);
const drafts = reactive(
    Object.fromEntries(
        props.attempts.map((a) => [
            a.id,
            { points: Object.fromEntries(a.questions.filter((q) => q.type === 'open').map((q) => [q.id, q.awarded ?? 0])), feedback: a.feedback ?? '' },
        ]),
    ),
);
const processing = ref(false);
const grade = (a) => {
    processing.value = true;
    router.put(`/admin/examens/${a.id}`, drafts[a.id], { preserveScroll: true, onFinish: () => (processing.value = false) });
};
</script>

<template>
    <Head title="Examens à corriger" />
    <AdminLayout title="Examens à corriger" breadcrumb="Formation">
        <p class="-mt-2 text-[15px] text-muted">
            Les questions à choix sont corrigées automatiquement. Notez les questions ouvertes : la note finale et le certificat suivent.
            <b v-if="pendingCount">{{ pendingCount }} copie{{ pendingCount > 1 ? 's' : '' }} en attente.</b>
        </p>
        <p v-if="!attempts.length" class="card flex items-center gap-3 p-8 text-muted"><FileCheck class="size-6" aria-hidden="true" /> Aucune copie d’examen pour l’instant.</p>
        <article v-for="a in attempts" :key="a.id" class="card overflow-hidden !rounded-[18px]">
            <button type="button" class="flex w-full flex-wrap items-center gap-3 px-5 py-4 text-left hover:bg-sand-50" :aria-expanded="open === a.id" @click="open = open === a.id ? null : a.id">
                <span class="flex size-10 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-700">{{ a.initials }}</span>
                <span class="flex min-w-0 flex-1 flex-col">
                    <b class="font-semibold">{{ a.student }}</b>
                    <span class="truncate text-sm text-muted">{{ a.course }} · {{ a.exam }} · {{ a.when }}</span>
                </span>
                <span v-if="a.status === 'pending'" class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-700">À corriger</span>
                <span v-else class="rounded-full px-3 py-1 text-sm font-semibold" :class="a.passed ? 'bg-brand-50 text-brand-700' : 'bg-[#FBE1D9] text-[#8A2A12]'">{{ a.score }} % · {{ a.passed ? 'réussi' : 'non réussi' }}</span>
            </button>
            <form v-if="open === a.id" class="flex flex-col gap-3 border-t border-sand-200 px-5 py-4" @submit.prevent="grade(a)">
                <div v-for="(q, i) in a.questions" :key="q.id" class="flex flex-col gap-2 rounded-xl bg-sand-50 p-3.5">
                    <p class="font-semibold">{{ i + 1 }}. {{ q.question }} <span class="font-normal text-muted">({{ q.points }} pt{{ q.points > 1 ? 's' : '' }})</span></p>
                    <template v-if="q.type === 'open'">
                        <p class="rounded-lg bg-white p-3 text-[15px] whitespace-pre-line">{{ q.answer || '(pas de réponse)' }}</p>
                        <label class="flex items-center gap-2 text-sm">
                            Points accordés
                            <input v-model.number="drafts[a.id].points[q.id]" type="number" min="0" :max="q.points" class="field !w-20 !py-1.5" />
                            / {{ q.points }}
                        </label>
                    </template>
                    <p v-else class="flex items-center gap-2 text-sm">
                        <Check v-if="q.correct" class="size-4 text-brand-600" aria-label="Bonne réponse" />
                        <X v-else class="size-4 text-[#B3261E]" aria-label="Réponse incorrecte" />
                        {{ q.answer || '(pas de réponse)' }}
                    </p>
                </div>
                <div>
                    <label :for="`fb-${a.id}`" class="field-label">Commentaire pour l’élève <span class="font-normal text-muted">(facultatif)</span></label>
                    <textarea :id="`fb-${a.id}`" v-model="drafts[a.id].feedback" rows="2" maxlength="2000" class="field" />
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-muted">Note minimale pour réussir : {{ a.pass_mark }} %</span>
                    <button type="submit" class="btn-primary" :disabled="processing">{{ a.status === 'pending' ? 'Enregistrer la note' : 'Modifier la note' }}</button>
                </div>
            </form>
        </article>
    </AdminLayout>
</template>
