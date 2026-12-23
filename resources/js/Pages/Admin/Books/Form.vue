<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({ book: { type: Object, default: null }, categories: Array, levels: Array, courses: Array });
const b = props.book ?? {};
const form = useForm({
    _method: props.book ? 'put' : 'post',
    title: b.title ?? '',
    author: b.author ?? '',
    summary: b.summary ?? '',
    category_id: b.category_id ?? '',
    education_level_id: b.education_level_id ?? '',
    course_id: b.course_id ?? '',
    pages: b.pages ?? '',
    license: b.license ?? '',
    downloadable: b.downloadable ?? true,
    is_published: b.is_published ?? true,
    file: null,
    cover: null,
});
const submit = () => form.transform((d) => Object.fromEntries(Object.entries(d).map(([k, v]) => [k, v === '' ? null : v])))
    .post(props.book ? route('admin.books.update', props.book.slug) : route('admin.books.store'), { forceFormData: true });
</script>

<template>
    <Head :title="book ? 'Modifier le livre' : 'Ajouter un livre'" />
    <AdminLayout :title="book ? 'Modifier le livre' : 'Ajouter un livre'" breadcrumb="Livres numériques">
        <form class="card flex max-w-3xl flex-col gap-5 !rounded-[18px] p-6" @submit.prevent="submit">
            <div>
                <label for="title" class="field-label">Titre</label>
                <input id="title" v-model="form.title" class="field" required />
                <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="author" class="field-label">Auteur</label><input id="author" v-model="form.author" class="field" /></div>
                <div><label for="pages" class="field-label">Nombre de pages</label><input id="pages" v-model="form.pages" type="number" min="1" class="field" /></div>
            </div>
            <div>
                <label for="summary" class="field-label">Présentation</label>
                <textarea id="summary" v-model="form.summary" rows="4" class="field" />
            </div>
            <div class="grid gap-5 sm:grid-cols-3">
                <div>
                    <label for="category" class="field-label">Domaine</label>
                    <select id="category" v-model="form.category_id" class="field"><option value="">—</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                </div>
                <div>
                    <label for="level" class="field-label">Niveau</label>
                    <select id="level" v-model="form.education_level_id" class="field"><option value="">Tous niveaux</option><option v-for="l in levels" :key="l.id" :value="l.id">{{ l.name }}</option></select>
                </div>
                <div>
                    <label for="course" class="field-label">Réservé au cours</label>
                    <select id="course" v-model="form.course_id" class="field"><option value="">Ouvert à tous les comptes</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.title }}</option></select>
                </div>
            </div>
            <div>
                <label for="license" class="field-label">Droits de diffusion</label>
                <input id="license" v-model="form.license" class="field" list="licenses" placeholder="Domaine public, Licence Creative Commons, Autorisation de l’éditeur…" required />
                <datalist id="licenses"><option value="Domaine public" /><option value="Licence Creative Commons BY" /><option value="Manuel du ministère de l’Éducation" /><option value="Autorisation de l’auteur" /></datalist>
                <p v-if="form.errors.license" class="field-error">{{ form.errors.license }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="file" class="field-label">Fichier PDF <span class="font-normal text-muted">(50 Mo au plus)</span></label>
                    <input id="file" type="file" accept="application/pdf" class="field" @change="form.file = $event.target.files[0]" />
                    <p v-if="book?.has_file" class="mt-1 text-sm text-muted">Un PDF est déjà déposé ; choisissez-en un autre pour le remplacer.</p>
                    <p v-if="form.errors.file" class="field-error">{{ form.errors.file }}</p>
                </div>
                <div>
                    <label for="cover" class="field-label">Couverture <span class="font-normal text-muted">(image, facultatif)</span></label>
                    <input id="cover" type="file" accept="image/*" class="field" @change="form.cover = $event.target.files[0]" />
                    <img v-if="book?.cover_url" :src="book.cover_url" alt="Couverture actuelle" class="mt-2 h-24 rounded-md" />
                </div>
            </div>
            <label class="flex items-center gap-2.5"><input v-model="form.downloadable" type="checkbox" class="size-5 accent-brand-600" /> Autoriser le téléchargement</label>
            <label class="flex items-center gap-2.5"><input v-model="form.is_published" type="checkbox" class="size-5 accent-brand-600" /> Publié dans la bibliothèque</label>
            <div class="flex gap-3">
                <button type="submit" class="btn-primary" :disabled="form.processing">Enregistrer</button>
                <Link :href="route('admin.books.index')" class="btn-secondary">Annuler</Link>
            </div>
        </form>
    </AdminLayout>
</template>
