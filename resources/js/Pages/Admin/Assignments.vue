<script setup>
import CommentThread from '@/Components/CommentThread.vue';
import SubmissionFiles from '@/Components/SubmissionFiles.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({ assignments: Array });

const grades = reactive(Object.fromEntries(props.assignments.flatMap((a) => a.submissions.map((s) => [s.id, s.grade ?? '']))));
const notes = reactive({});
const saveGrade = (s) => router.put(`/admin/rendus/${s.id}`, { grade: grades[s.id], comment: notes[s.id] ?? '' }, { preserveScroll: true, onSuccess: () => (notes[s.id] = '') });
</script>

<template>
    <Head title="Devoirs et quiz" />
    <AdminLayout title="Devoirs et quiz" breadcrumb="Formation">
        <p v-if="!assignments.length" class="card px-6 py-12 text-center text-muted">Aucun devoir pour l’instant.</p>
        <section v-for="a in assignments" :key="a.id" class="card overflow-hidden !rounded-[18px]">
            <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-4">
                <div>
                    <h2 class="text-lg font-bold">{{ a.title }}</h2>
                    <p class="text-sm text-muted">{{ a.course }}<template v-if="a.due"> · à rendre le {{ a.due }}</template></p>
                </div>
                <span class="chip">{{ a.submissions.filter((s) => s.grade === null).length }} à corriger · {{ a.submissions.length }} rendu{{ a.submissions.length > 1 ? 's' : '' }}</span>
            </div>
            <div v-for="s in a.submissions" :id="`rendu-${s.id}`" :key="s.id" class="flex flex-col gap-3 border-t border-sand-200 px-5 py-4 text-sm">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="flex min-w-[200px] flex-1 flex-col gap-1">
                        <b class="font-semibold">{{ s.student }} <span class="font-normal text-muted">· envoyé {{ s.sent }}</span></b>
                        <p v-if="s.answer" class="whitespace-pre-line rounded-xl bg-sand-50 px-3 py-2 text-[15px]">{{ s.answer }}</p>
                        <SubmissionFiles :files="s.files" />
                    </div>
                    <form class="flex min-w-[260px] flex-[0_1_340px] flex-col gap-2" @submit.prevent="saveGrade(s)">
                        <div class="flex items-center gap-2">
                            <label :for="`g-${s.id}`" class="text-muted">Note</label>
                            <input :id="`g-${s.id}`" v-model.number="grades[s.id]" type="number" min="0" max="100" class="field !w-20 !py-2" required />
                            <span class="text-muted">%</span>
                        </div>
                        <label :for="`n-${s.id}`" class="sr-only">Commentaire de correction</label>
                        <textarea :id="`n-${s.id}`" v-model="notes[s.id]" rows="2" maxlength="3000" class="field !py-2" placeholder="Commentaire de correction (facultatif) : ce qui est réussi, ce qu’il faut revoir" />
                        <button type="submit" class="btn-secondary self-start !min-h-10 !px-4">{{ s.grade === null ? 'Noter et commenter' : 'Modifier la note' }}</button>
                    </form>
                </div>
                <CommentThread :submission-id="s.id" :comments="s.comments" placeholder="Répondre à l’élève…" />
            </div>
        </section>
    </AdminLayout>
</template>
