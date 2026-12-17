<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { MapPin, Trash2 } from 'lucide-vue-next';

defineProps({ events: Array });

const form = useForm({ title: '', kind: 'live', location: '', starts_at: '' });
const add = () => form.post('/admin/calendrier', { preserveScroll: true, onSuccess: () => form.reset() });
const remove = (e) => window.confirm(`Supprimer « ${e.title} » ?`) && router.delete(`/admin/calendrier/${e.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Calendrier" />
    <AdminLayout title="Calendrier" breadcrumb="Gestion">
        <form class="card grid gap-4 !rounded-[18px] p-5 md:grid-cols-[2fr_1fr_1.5fr_1.5fr_auto] md:items-end" @submit.prevent="add">
            <div>
                <label for="e-title" class="field-label">Titre</label>
                <input id="e-title" v-model="form.title" type="text" class="field" required />
                <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
            </div>
            <div>
                <label for="e-kind" class="field-label">Type</label>
                <select id="e-kind" v-model="form.kind" class="field">
                    <option value="live">Classe en direct</option>
                    <option value="workshop">Atelier au centre</option>
                </select>
            </div>
            <div>
                <label for="e-loc" class="field-label">Lieu</label>
                <input id="e-loc" v-model="form.location" type="text" class="field" placeholder="En ligne, centre multimédia…" />
            </div>
            <div>
                <label for="e-date" class="field-label">Date et heure</label>
                <input id="e-date" v-model="form.starts_at" type="datetime-local" class="field" required />
                <p v-if="form.errors.starts_at" class="field-error">{{ form.errors.starts_at }}</p>
            </div>
            <button type="submit" class="btn-primary" :disabled="form.processing">Ajouter</button>
        </form>
        <section class="card overflow-hidden !rounded-[18px]">
            <p v-if="!events.length" class="px-6 py-12 text-center text-muted">Aucun événement prévu.</p>
            <div v-for="e in events" :key="e.id" class="flex flex-wrap items-center gap-4 border-t border-sand-200 px-5 py-4 first:border-t-0" :class="e.past && 'opacity-60'">
                <span class="h-10 w-1.5 rounded" :class="e.kind === 'live' ? 'bg-brand-600' : 'bg-amber-500'" />
                <div class="flex min-w-0 flex-1 flex-col">
                    <b class="font-semibold">{{ e.title }}</b>
                    <span class="text-sm text-muted first-letter:uppercase">{{ e.when }}</span>
                </div>
                <span v-if="e.location" class="flex items-center gap-1.5 text-sm text-muted"><MapPin class="size-4" aria-hidden="true" />{{ e.location }}</span>
                <button type="button" class="flex size-11 items-center justify-center rounded-xl text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${e.title}`" @click="remove(e)">
                    <Trash2 class="size-4" />
                </button>
            </div>
        </section>
    </AdminLayout>
</template>
