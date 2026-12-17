<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps({ levels: Array });

const form = useForm({ name: '', ages: '', color: '#8FC7AE' });
const add = () => form.post('/admin/niveaux', { preserveScroll: true, onSuccess: () => form.reset() });

const drafts = reactive(Object.fromEntries(props.levels.map((l) => [l.id, { name: l.name, ages: l.ages ?? '', color: l.color }])));
const draft = (l) => (drafts[l.id] ??= { name: l.name, ages: l.ages ?? '', color: l.color });
const save = (l) => router.put(`/admin/niveaux/${l.id}`, draft(l), { preserveScroll: true });
const remove = (l) => window.confirm(`Supprimer le niveau « ${l.name} » ?`) && router.delete(`/admin/niveaux/${l.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Niveaux" />
    <AdminLayout title="Niveaux" breadcrumb="Formation">
        <p class="-mt-2 text-[15px] text-muted">Chaque cours et chaque élève a un niveau, du préscolaire à l’université. Il sert au catalogue et aux recommandations.</p>
        <form class="card flex flex-wrap items-end gap-3 !rounded-[18px] p-5" @submit.prevent="add">
            <div class="min-w-[200px] flex-1">
                <label for="new-name" class="field-label">Nouveau niveau</label>
                <input id="new-name" v-model="form.name" type="text" class="field" required />
                <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
            </div>
            <div class="w-44">
                <label for="new-ages" class="field-label">Âges <span class="font-normal text-muted">(facultatif)</span></label>
                <input id="new-ages" v-model="form.ages" type="text" class="field" placeholder="12 à 15 ans" />
            </div>
            <div>
                <label for="new-color" class="field-label">Couleur</label>
                <input id="new-color" v-model="form.color" type="color" class="h-[50px] w-20 cursor-pointer rounded-xl border border-sand-400 bg-white p-1" />
            </div>
            <button type="submit" class="btn-primary" :disabled="form.processing">Ajouter</button>
        </form>
        <section class="card overflow-hidden !rounded-[18px]">
            <div v-for="l in levels" :key="l.id" class="flex flex-wrap items-center gap-3 border-t border-sand-200 px-5 py-3 first:border-t-0">
                <label :for="`color-${l.id}`" class="sr-only">Couleur de {{ l.name }}</label>
                <input :id="`color-${l.id}`" v-model="draft(l).color" type="color" class="h-11 w-14 cursor-pointer rounded-xl border border-sand-300 bg-white p-1" />
                <label :for="`name-${l.id}`" class="sr-only">Nom</label>
                <input :id="`name-${l.id}`" v-model="draft(l).name" type="text" class="field max-w-xs flex-1 !py-2.5" />
                <label :for="`ages-${l.id}`" class="sr-only">Âges</label>
                <input :id="`ages-${l.id}`" v-model="draft(l).ages" type="text" class="field !w-40 !py-2.5" placeholder="Âges" />
                <span class="text-sm text-muted">{{ l.courses_count }} cours · {{ l.students_count }} élève{{ l.students_count > 1 ? 's' : '' }}</span>
                <button type="button" class="btn-secondary ml-auto" @click="save(l)">Enregistrer</button>
                <button type="button" class="flex size-11 items-center justify-center rounded-xl text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${l.name}`" @click="remove(l)">
                    <Trash2 class="size-4" />
                </button>
            </div>
        </section>
    </AdminLayout>
</template>
