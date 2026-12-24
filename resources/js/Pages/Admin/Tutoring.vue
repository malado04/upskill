<script setup>
import Pagination from '@/Components/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { MessageCircle } from 'lucide-vue-next';
import { computed, reactive } from 'vue';

const props = defineProps({ requests: Object, counts: Object, statuses: Object, status: String, tutors: Array });
const isAdmin = computed(() => usePage().props.auth.user?.is_admin);
const total = computed(() => Object.values(props.counts).reduce((a, b) => a + b, 0));

const forms = reactive({});
const formFor = (r) => (forms[r.id] ??= useForm({ status: r.status, tutor_id: r.tutor_id, notes: r.notes ?? '' }));
const save = (r) => formFor(r).put(route('admin.tutoring.update', r.id), { preserveScroll: true });
const statusClass = { nouvelle: 'bg-amber-100 text-amber-700', evaluation: 'bg-[#DCEBFA] text-[#245C8A]', en_cours: 'bg-brand-50 text-brand-700', terminee: 'bg-sand-200 text-muted', annulee: 'bg-sand-200 text-muted' };
</script>

<template>
    <Head title="Soutien scolaire" />
    <AdminLayout title="Soutien scolaire" breadcrumb="Personnes">
        <p class="text-ink-soft">{{ isAdmin ? 'Demandes reçues depuis la page « Soutien scolaire ». Attribuez un maître, puis suivez l’élève.' : 'Les élèves qui vous sont confiés pour le soutien scolaire.' }}</p>
        <nav class="flex flex-wrap gap-2" aria-label="Filtrer par statut">
            <Link href="/admin/soutien" class="rounded-full px-3.5 py-1.5 text-sm font-semibold" :class="!status ? 'bg-brand-600 text-white' : 'bg-white text-ink-soft border border-sand-300'">Toutes ({{ total }})</Link>
            <Link v-for="(label, key) in statuses" :key="key" :href="`/admin/soutien?statut=${key}`" class="rounded-full px-3.5 py-1.5 text-sm font-semibold" :class="status === key ? 'bg-brand-600 text-white' : 'bg-white text-ink-soft border border-sand-300'">{{ label }} ({{ counts[key] ?? 0 }})</Link>
        </nav>
        <p v-if="!requests.data.length" class="card px-6 py-12 text-center text-muted">Aucune demande.</p>
        <article v-for="r in requests.data" :key="r.id" class="card flex flex-col gap-4 !rounded-[18px] p-5">
            <header class="flex flex-wrap items-start gap-3">
                <span class="flex min-w-[240px] flex-1 flex-col gap-0.5">
                    <b class="text-lg">{{ r.child_name }} · {{ r.school_class }}<template v-if="r.school"> · {{ r.school }}</template></b>
                    <span class="text-sm text-muted">{{ r.reference }} · reçue le {{ r.date }}<template v-if="r.has_account"> · parent inscrit sur la plateforme</template></span>
                </span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusClass[r.status]">{{ r.status_label }}</span>
            </header>
            <dl class="grid gap-x-6 gap-y-2 text-[15px] sm:grid-cols-2">
                <div><dt class="inline font-semibold">Formule : </dt><dd class="inline">{{ r.offer }}</dd></div>
                <div><dt class="inline font-semibold">Où : </dt><dd class="inline">{{ r.format }}</dd></div>
                <div><dt class="inline font-semibold">Matières : </dt><dd class="inline">{{ r.subjects.join(', ') }}</dd></div>
                <div v-if="r.availability"><dt class="inline font-semibold">Disponibilités : </dt><dd class="inline">{{ r.availability }}</dd></div>
                <div><dt class="inline font-semibold">Contact : </dt><dd class="inline">{{ r.contact_name }} · {{ r.phone }}<template v-if="r.email"> · {{ r.email }}</template></dd></div>
            </dl>
            <p v-if="r.message" class="rounded-xl bg-sand-100 p-3 text-[15px] whitespace-pre-line">{{ r.message }}</p>
            <form class="flex flex-wrap items-end gap-3 border-t border-sand-200 pt-4" @submit.prevent="save(r)">
                <div class="min-w-[180px]"><label :for="`st-${r.id}`" class="field-label">Statut</label><select :id="`st-${r.id}`" v-model="formFor(r).status" class="field"><option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option></select></div>
                <div v-if="isAdmin" class="min-w-[200px]"><label :for="`tu-${r.id}`" class="field-label">Maître</label>
                    <select :id="`tu-${r.id}`" v-model="formFor(r).tutor_id" class="field"><option :value="null">À attribuer</option><option v-for="t in tutors" :key="t.id" :value="t.id">{{ t.name }}</option></select>
                </div>
                <div v-else-if="r.tutor" class="text-sm text-muted">Maître : {{ r.tutor }}</div>
                <div class="min-w-[240px] flex-1"><label :for="`no-${r.id}`" class="field-label">Notes internes</label><input :id="`no-${r.id}`" v-model="formFor(r).notes" class="field" placeholder="Résultat de l’évaluation, jours retenus…" /></div>
                <button type="submit" class="btn-primary" :disabled="formFor(r).processing">Enregistrer</button>
                <a v-if="r.whatsapp" :href="r.whatsapp" target="_blank" rel="noopener" class="flex min-h-11 items-center gap-1.5 rounded-xl bg-[#25D366] px-4 font-semibold text-[#0B3D22]"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
            </form>
        </article>
        <Pagination v-if="requests.links.length > 3" :links="requests.links" />
    </AdminLayout>
</template>
