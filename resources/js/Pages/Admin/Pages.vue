<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({ news: Array, legal: Object });
const tab = ref('news');
const editing = ref(null); // null : fermé, 0 : nouvelle, id : modification
const blank = () => ({ title: '', summary: '', body: '', is_published: true, published_at: '', cover: null });
const form = useForm(blank());
const openNew = () => {
    editing.value = 0;
    form.defaults(blank());
    form.reset();
    form.clearErrors();
};
const openEdit = (n) => {
    editing.value = n.id;
    Object.assign(form, { title: n.title, summary: n.summary_raw ?? '', body: n.body, is_published: n.is_published, published_at: n.published_at ?? '', cover: null });
    form.clearErrors();
};
const save = () => {
    const opts = { preserveScroll: true, forceFormData: true, onSuccess: () => (editing.value = null) };
    if (editing.value) form.transform((d) => ({ ...d, _method: 'put' })).post(route('admin.news.update', props.news.find((n) => n.id === editing.value).slug), opts);
    else form.transform((d) => d).post(route('admin.news.store'), opts);
};
const remove = (n) => router.delete(route('admin.news.destroy', n.slug), { preserveScroll: true });

const legalForm = useForm({ ...props.legal });
const saveLegal = () => legalForm.put(route('admin.legal.update'), { preserveScroll: true });
const legalPages = [
    ['conditions', 'Conditions d’utilisation'],
    ['confidentialite', 'Politique de confidentialité'],
    ['cookies', 'Politique des cookies'],
];
</script>

<template>
    <Head title="Actualités et pages" />
    <AdminLayout title="Actualités et pages" breadcrumb="Gestion">
        <div class="flex gap-6 border-b border-sand-300" role="tablist">
            <button type="button" role="tab" class="border-b-2 px-1 pb-3 font-semibold" :class="tab === 'news' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted'" :aria-selected="tab === 'news'" @click="tab = 'news'">Actualités</button>
            <button type="button" role="tab" class="border-b-2 px-1 pb-3 font-semibold" :class="tab === 'legal' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted'" :aria-selected="tab === 'legal'" @click="tab = 'legal'">Pages légales</button>
        </div>

        <template v-if="tab === 'news'">
            <button v-if="editing === null" type="button" class="btn-primary self-start" @click="openNew"><Plus class="size-4" aria-hidden="true" /> Nouvelle actualité</button>
            <form v-if="editing !== null" class="card flex flex-col gap-4 !rounded-[18px] p-6" @submit.prevent="save">
                <h2 class="text-lg font-bold">{{ editing ? 'Modifier l’actualité' : 'Nouvelle actualité' }}</h2>
                <div><label for="n-title" class="field-label">Titre</label><input id="n-title" v-model="form.title" class="field" required /><p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p></div>
                <div><label for="n-summary" class="field-label">Résumé <span class="font-normal text-muted">(affiché dans la liste, facultatif)</span></label><input id="n-summary" v-model="form.summary" maxlength="300" class="field" /></div>
                <div><label for="n-body" class="field-label">Texte</label><textarea id="n-body" v-model="form.body" rows="8" class="field" required /><p v-if="form.errors.body" class="field-error">{{ form.errors.body }}</p></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="n-date" class="field-label">Date de publication</label><input id="n-date" v-model="form.published_at" type="date" class="field" /></div>
                    <div><label for="n-cover" class="field-label">Image <span class="font-normal text-muted">(facultatif)</span></label><input id="n-cover" type="file" accept="image/*" class="field" @change="form.cover = $event.target.files[0]" /></div>
                </div>
                <label class="flex items-center gap-2.5"><input v-model="form.is_published" type="checkbox" class="size-5 accent-brand-600" /> Publiée sur le site</label>
                <div class="flex gap-3">
                    <button type="submit" class="btn-primary" :disabled="form.processing">Enregistrer</button>
                    <button type="button" class="btn-secondary" @click="editing = null">Annuler</button>
                </div>
            </form>
            <p v-if="!news.length" class="card px-6 py-12 text-center text-muted">Aucune actualité.</p>
            <section v-else class="card overflow-hidden !rounded-[18px]">
                <div v-for="n in news" :key="n.id" class="flex flex-wrap items-center gap-4 border-b border-sand-200 px-5 py-3 last:border-b-0">
                    <span class="flex min-w-[220px] flex-1 flex-col"><b class="font-semibold">{{ n.title }}</b><span class="text-sm text-muted">{{ n.date }}</span></span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="n.is_published ? 'bg-brand-50 text-brand-700' : 'bg-sand-200 text-muted'">{{ n.is_published ? 'Publiée' : 'Brouillon' }}</span>
                    <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" :aria-label="`Modifier ${n.title}`" @click="openEdit(n)"><Pencil class="size-4" /></button>
                    <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${n.title}`" @click="remove(n)"><Trash2 class="size-4" /></button>
                </div>
            </section>
        </template>

        <form v-else class="card flex flex-col gap-5 !rounded-[18px] p-6" @submit.prevent="saveLegal">
            <div v-for="[key, label] in legalPages" :key="key">
                <label :for="`l-${key}`" class="field-label">{{ label }} <a :href="`/${key}`" target="_blank" class="ml-2 text-sm font-normal text-brand-600">voir la page</a></label>
                <textarea :id="`l-${key}`" v-model="legalForm[key]" rows="8" class="field" placeholder="Texte de la page. Laissez une ligne vide entre deux paragraphes." />
            </div>
            <button type="submit" class="btn-primary self-start" :disabled="legalForm.processing">Enregistrer les pages</button>
        </form>
    </AdminLayout>
</template>
