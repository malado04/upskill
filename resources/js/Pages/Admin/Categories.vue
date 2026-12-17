<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps({ categories: Array });

const form = useForm({ name: '', color: '#8FC7AE' });
const add = () => form.post('/admin/categories', { preserveScroll: true, onSuccess: () => form.reset() });

const drafts = reactive(Object.fromEntries(props.categories.map((c) => [c.id, { name: c.name, color: c.color }])));
const save = (c) => router.put(`/admin/categories/${c.id}`, drafts[c.id] ?? { name: c.name, color: c.color }, { preserveScroll: true });
const remove = (c) => window.confirm(`Supprimer la catégorie « ${c.name} » ?`) && router.delete(`/admin/categories/${c.id}`, { preserveScroll: true });
const draft = (c) => (drafts[c.id] ??= { name: c.name, color: c.color });
</script>

<template>
    <Head title="Catégories" />
    <AdminLayout title="Catégories" breadcrumb="Formation">
        <form class="card flex flex-wrap items-end gap-3 !rounded-[18px] p-5" @submit.prevent="add">
            <div class="min-w-[220px] flex-1">
                <label for="new-name" class="field-label">Nouvelle catégorie</label>
                <input id="new-name" v-model="form.name" type="text" class="field" required />
                <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
            </div>
            <div>
                <label for="new-color" class="field-label">Couleur</label>
                <input id="new-color" v-model="form.color" type="color" class="h-[50px] w-20 cursor-pointer rounded-xl border border-sand-400 bg-white p-1" />
            </div>
            <button type="submit" class="btn-primary" :disabled="form.processing">Ajouter</button>
        </form>
        <section class="card overflow-hidden !rounded-[18px]">
            <div v-for="c in categories" :key="c.id" class="flex flex-wrap items-center gap-3 border-t border-sand-200 px-5 py-3 first:border-t-0">
                <label :for="`color-${c.id}`" class="sr-only">Couleur de {{ c.name }}</label>
                <input :id="`color-${c.id}`" v-model="draft(c).color" type="color" class="h-11 w-14 cursor-pointer rounded-xl border border-sand-300 bg-white p-1" />
                <label :for="`name-${c.id}`" class="sr-only">Nom</label>
                <input :id="`name-${c.id}`" v-model="draft(c).name" type="text" class="field max-w-xs flex-1 !py-2.5" />
                <span class="text-sm text-muted">{{ c.courses_count }} cours</span>
                <button type="button" class="btn-secondary ml-auto" @click="save(c)">Enregistrer</button>
                <button type="button" class="flex size-11 items-center justify-center rounded-xl text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${c.name}`" @click="remove(c)">
                    <Trash2 class="size-4" />
                </button>
            </div>
        </section>
    </AdminLayout>
</template>
