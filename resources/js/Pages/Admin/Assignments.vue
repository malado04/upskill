<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({ assignments: Array });

const grades = reactive(Object.fromEntries(props.assignments.flatMap((a) => a.submissions.map((s) => [s.id, s.grade ?? '']))));
const saveGrade = (s) => router.put(`/admin/rendus/${s.id}`, { grade: grades[s.id] }, { preserveScroll: true });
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
            <div v-for="s in a.submissions" :key="s.id" class="flex flex-wrap items-center gap-4 border-t border-sand-200 px-5 py-3 text-sm">
                <div class="flex min-w-[200px] flex-1 flex-col">
                    <b class="font-semibold">{{ s.student }}</b>
                    <span class="text-muted">Envoyé {{ s.sent }} · {{ s.answer }}</span>
                </div>
                <form class="flex items-center gap-2" @submit.prevent="saveGrade(s)">
                    <label :for="`g-${s.id}`" class="text-muted">Note</label>
                    <input :id="`g-${s.id}`" v-model.number="grades[s.id]" type="number" min="0" max="100" class="field !w-20 !py-2" required />
                    <span class="text-muted">%</span>
                    <button type="submit" class="btn-secondary !min-h-10 !px-4">{{ s.grade === null ? 'Noter' : 'Modifier' }}</button>
                </form>
            </div>
        </section>
    </AdminLayout>
</template>
