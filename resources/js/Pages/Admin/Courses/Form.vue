<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    course: { type: Object, default: null },
    categories: Array,
    instructors: Array,
    levels: Object,
});

const editing = computed(() => !!props.course);

const form = useForm({
    title: props.course?.title ?? '',
    summary: props.course?.summary ?? '',
    description: props.course?.description ?? '',
    category_id: props.course?.category_id ?? props.categories[0]?.id ?? '',
    instructor_id: props.course?.instructor_id ?? '',
    level: props.course?.level ?? 'debutant',
    price: props.course?.price ?? 0,
    status: props.course?.status ?? 'draft',
    has_certificate: props.course?.has_certificate ?? true,
    pass_mark: props.course?.pass_mark ?? 70,
    modules: props.course?.modules ?? [{ id: null, title: 'Introduction', lessons: [{ id: null, title: 'Présentation du cours', type: 'video', duration: 10 }] }],
});

const submit = () => {
    const options = { preserveScroll: true };
    editing.value ? form.put(`/admin/cours/${props.course.slug}`, options) : form.post('/admin/cours', options);
};

const addModule = () => form.modules.push({ id: null, title: '', lessons: [] });
const addLesson = (m) => m.lessons.push({ id: null, title: '', type: 'video', duration: 10 });
const move = (list, i, dir) => {
    const j = i + dir;
    if (j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
};
const destroy = () => {
    if (window.confirm('Supprimer définitivement ce cours, ses leçons et les inscriptions associées ?')) {
        router.delete(`/admin/cours/${props.course.slug}`);
    }
};
const err = (key) => form.errors[key];
</script>

<template>
    <Head :title="editing ? course.title : 'Nouveau cours'" />
    <AdminLayout :title="editing ? course.title : 'Nouveau cours'" breadcrumb="Cours et leçons">
        <template #actions>
            <Link v-if="editing" :href="route('courses.show', course.slug)" class="btn-secondary"><Eye class="size-4" aria-hidden="true" /> Voir la page</Link>
            <button type="submit" form="course-form" class="btn-primary" :disabled="form.processing">{{ editing ? 'Enregistrer' : 'Créer le cours' }}</button>
        </template>

        <form id="course-form" class="flex flex-wrap items-start gap-5.5" @submit.prevent="submit">
            <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-5.5">
                <section class="card flex flex-col gap-5 !rounded-[18px] p-6">
                    <h2 class="text-lg font-bold">Informations</h2>
                    <div>
                        <label for="title" class="field-label">Titre du cours</label>
                        <input id="title" v-model="form.title" type="text" class="field" required />
                        <p v-if="err('title')" class="field-error">{{ err('title') }}</p>
                    </div>
                    <div>
                        <label for="summary" class="field-label">Résumé <span class="font-normal text-muted">(affiché sur les cartes)</span></label>
                        <textarea id="summary" v-model="form.summary" rows="2" maxlength="300" class="field" required />
                        <p v-if="err('summary')" class="field-error">{{ err('summary') }}</p>
                    </div>
                    <div>
                        <label for="description" class="field-label">Description</label>
                        <textarea id="description" v-model="form.description" rows="5" class="field" />
                        <p v-if="err('description')" class="field-error">{{ err('description') }}</p>
                    </div>
                </section>

                <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold">Programme</h2>
                        <button type="button" class="btn-secondary" @click="addModule"><Plus class="size-4" aria-hidden="true" /> Ajouter un module</button>
                    </div>
                    <p v-if="!form.modules.length" class="text-muted">Aucun module pour l’instant.</p>
                    <div v-for="(m, mi) in form.modules" :key="mi" class="rounded-2xl border border-sand-300 bg-sand-50 p-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display w-7 text-center font-extrabold text-muted">{{ mi + 1 }}</span>
                            <label :for="`m-${mi}`" class="sr-only">Titre du module {{ mi + 1 }}</label>
                            <input :id="`m-${mi}`" v-model="m.title" type="text" class="field flex-1 !py-2.5 font-semibold" placeholder="Titre du module" required />
                            <button type="button" class="flex size-11 items-center justify-center rounded-xl hover:bg-sand-200" aria-label="Monter le module" @click="move(form.modules, mi, -1)"><ArrowUp class="size-4" /></button>
                            <button type="button" class="flex size-11 items-center justify-center rounded-xl hover:bg-sand-200" aria-label="Descendre le module" @click="move(form.modules, mi, 1)"><ArrowDown class="size-4" /></button>
                            <button type="button" class="flex size-11 items-center justify-center rounded-xl text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Retirer le module" @click="form.modules.splice(mi, 1)"><Trash2 class="size-4" /></button>
                        </div>
                        <p v-if="err(`modules.${mi}.title`)" class="field-error ml-9">{{ err(`modules.${mi}.title`) }}</p>
                        <div class="mt-3 ml-9 flex flex-col gap-2">
                            <div v-for="(l, li) in m.lessons" :key="li" class="flex flex-wrap items-center gap-2 rounded-xl bg-white p-2">
                                <label :for="`l-${mi}-${li}`" class="sr-only">Titre de la leçon</label>
                                <input :id="`l-${mi}-${li}`" v-model="l.title" type="text" class="field min-w-[180px] flex-1 !py-2" placeholder="Titre de la leçon" required />
                                <label :for="`t-${mi}-${li}`" class="sr-only">Type</label>
                                <select :id="`t-${mi}-${li}`" v-model="l.type" class="field !w-auto !py-2">
                                    <option value="video">Vidéo</option>
                                    <option value="text">Lecture</option>
                                    <option value="quiz">Quiz</option>
                                </select>
                                <label :for="`d-${mi}-${li}`" class="sr-only">Durée en minutes</label>
                                <span class="flex items-center gap-1.5 text-sm text-muted">
                                    <input :id="`d-${mi}-${li}`" v-model.number="l.duration" type="number" min="1" max="600" class="field !w-20 !py-2" required /> min
                                </span>
                                <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Monter la leçon" @click="move(m.lessons, li, -1)"><ArrowUp class="size-4" /></button>
                                <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Descendre la leçon" @click="move(m.lessons, li, 1)"><ArrowDown class="size-4" /></button>
                                <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Retirer la leçon" @click="m.lessons.splice(li, 1)"><Trash2 class="size-4" /></button>
                            </div>
                            <button type="button" class="self-start py-2 text-sm font-semibold text-brand-600 hover:text-brand-700" @click="addLesson(m)">+ Ajouter une leçon</button>
                        </div>
                    </div>
                    <p v-if="editing" class="text-sm text-muted">Retirer une leçon supprime aussi la progression des apprenants sur cette leçon.</p>
                </section>
            </div>

            <div class="flex min-w-0 flex-[1_1_300px] flex-col gap-5.5">
                <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                    <h2 class="text-lg font-bold">Publication</h2>
                    <fieldset class="flex flex-col gap-2">
                        <legend class="field-label">Statut</legend>
                        <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="draft" class="size-[18px] accent-brand-600" /> Brouillon</label>
                        <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="published" class="size-[18px] accent-brand-600" /> Publié</label>
                    </fieldset>
                    <div>
                        <label for="category" class="field-label">Catégorie</label>
                        <select id="category" v-model="form.category_id" class="field">
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="err('category_id')" class="field-error">{{ err('category_id') }}</p>
                    </div>
                    <div>
                        <label for="instructor" class="field-label">Formateur</label>
                        <select id="instructor" v-model="form.instructor_id" class="field">
                            <option value="">Aucun</option>
                            <option v-for="i in instructors" :key="i.id" :value="i.id">{{ i.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="level" class="field-label">Niveau</label>
                        <select id="level" v-model="form.level" class="field">
                            <option v-for="(label, key) in levels" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="price" class="field-label">Prix (FCFA) <span class="font-normal text-muted">0 = gratuit</span></label>
                        <input id="price" v-model.number="form.price" type="number" min="0" step="500" class="field" />
                        <p v-if="err('price')" class="field-error">{{ err('price') }}</p>
                    </div>
                    <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.has_certificate" type="checkbox" class="size-[18px] accent-brand-600" /> Délivrer un certificat</label>
                </section>
                <button v-if="editing" type="button" class="btn self-start text-[#B3261E] hover:bg-[#FBE1D9]" @click="destroy"><Trash2 class="size-4" aria-hidden="true" /> Supprimer ce cours</button>
            </div>
        </form>
    </AdminLayout>
</template>
