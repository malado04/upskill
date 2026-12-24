<script setup>
import LessonEditor from '@/Components/LessonEditor.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Eye, ImagePlus, Plus, Trash2, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    course: { type: Object, default: null },
    categories: Array,
    instructors: Array,
    levels: Object,
    educationLevels: Array,
    kinds: Object,
    aiEnabled: Boolean,
    canChooseInstructor: Boolean,
    canPublish: Boolean,
    programs: { type: Object, default: () => ({}) },
    visibilities: { type: Object, default: () => ({}) },
});

const editing = computed(() => !!props.course);

const form = useForm({
    title: props.course?.title ?? '',
    summary: props.course?.summary ?? '',
    description: props.course?.description ?? '',
    category_id: props.course?.category_id ?? props.categories[0]?.id ?? '',
    education_level_id: props.course?.education_level_id ?? '',
    instructor_id: props.course?.instructor_id ?? '',
    level: props.course?.level ?? 'debutant',
    price: props.course?.price ?? 0,
    status: props.course?.status ?? 'draft',
    visibility: props.course?.visibility ?? 'public',
    program: props.course?.program ?? 'cours',
    starts_on: props.course?.starts_on ?? '',
    ends_on: props.course?.ends_on ?? '',
    has_certificate: props.course?.has_certificate ?? true,
    has_live_sessions: props.course?.has_live_sessions ?? false,
    cover: null,
    remove_cover: false,
    pass_mark: props.course?.pass_mark ?? 70,
    modules: clone(props.course?.modules) ?? [{ id: null, title: 'Introduction', lessons: [newLesson('Présentation du cours')] }],
});

const coverPreview = ref(props.course?.cover_url ?? null);
const pickCover = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    form.cover = file;
    form.remove_cover = false;
    coverPreview.value = URL.createObjectURL(file);
};
const removeCover = () => {
    form.cover = null;
    form.remove_cover = true;
    coverPreview.value = null;
};
const aiContext = computed(() => ({
    slug: props.course?.slug ?? null,
    title: form.title,
    level: props.educationLevels.find((l) => l.id === form.education_level_id)?.name ?? null,
}));

function clone(value) {
    return value ? JSON.parse(JSON.stringify(value)) : null;
}

function newLesson(title = '') {
    return { id: null, title, type: 'video', kind: 'cours', duration: 10, video_url: '', content: '', summary: '', documents: [], uploads: [], links: [], questions: [] };
}

// Envoi en multipart (photo du cours, documents) : la mise à jour passe par POST + _method=put.
// Les drapeaux *_sync indiquent que la liste est complète, même vide.
const payload = (data) => ({
    ...data,
    modules: data.modules.map((m) => ({
        ...m,
        lessons: m.lessons.map((l) => ({
            ...l,
            documents: (l.documents ?? []).map((d) => ({ id: d.id, title: d.title })),
            docs_sync: true,
            questions_sync: true,
        })),
    })),
});
const page = usePage();
const submit = () => {
    const options = {
        preserveScroll: true,
        forceFormData: true,
        // Après l'enregistrement, on repart du programme enregistré (nouveaux documents inclus).
        onSuccess: () => {
            form.cover = null;
            if (page.props.course) form.modules = clone(page.props.course.modules);
        },
    };
    if (editing.value) {
        form.transform((data) => ({ ...payload(data), _method: 'put' })).post(`/admin/cours/${props.course.slug}`, options);
    } else {
        form.transform(payload).post('/admin/cours', options);
    }
};

const addModule = () => form.modules.push({ id: null, title: '', lessons: [] });
const addLesson = (m) => m.lessons.push(newLesson());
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
            <Link v-if="editing" :href="route('admin.classroom', course.slug)" class="btn-secondary"><Users class="size-4" aria-hidden="true" /> Gérer la classe</Link>
            <Link v-if="editing" :href="route('courses.show', course.slug)" class="btn-secondary"><Eye class="size-4" aria-hidden="true" /> Voir la page</Link>
            <button type="submit" form="course-form" class="btn-primary" :disabled="form.processing">{{ editing ? 'Enregistrer' : 'Créer le cours' }}</button>
        </template>

        <form id="course-form" class="flex flex-wrap items-start gap-5.5" @submit.prevent="submit">
            <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-5.5">
                <section class="card flex flex-col gap-5 !rounded-[18px] p-6">
                    <h2 class="text-lg font-bold">Informations</h2>
                    <div>
                        <span class="field-label">Photo ou logo du cours</span>
                        <div class="flex flex-wrap items-center gap-4">
                            <div class="flex h-28 w-48 items-center justify-center overflow-hidden rounded-2xl border border-sand-300 bg-sand-100">
                                <img v-if="coverPreview" :src="coverPreview" alt="Aperçu de la photo du cours" class="size-full object-cover" />
                                <ImagePlus v-else class="size-8 text-muted" aria-hidden="true" />
                            </div>
                            <div class="flex flex-col gap-2">
                                <label class="btn-secondary cursor-pointer">
                                    {{ coverPreview ? 'Changer l’image' : 'Choisir une image' }}
                                    <input type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="pickCover" />
                                </label>
                                <button v-if="coverPreview" type="button" class="text-left text-sm font-semibold text-[#B3261E] hover:underline" @click="removeCover">Retirer l’image</button>
                                <span class="text-sm text-muted">JPG, PNG ou WebP, 2 Mo maximum. Format paysage conseillé.</span>
                            </div>
                        </div>
                        <p v-if="err('cover')" class="field-error">{{ err('cover') }}</p>
                    </div>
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
                            <LessonEditor
                                v-for="(l, li) in m.lessons"
                                :key="l.id ?? `new-${mi}-${li}`"
                                :lesson="l"
                                :mi="mi"
                                :li="li"
                                :errors="form.errors"
                                :kinds="kinds"
                                :ai-enabled="aiEnabled"
                                :context="aiContext"
                                @remove="m.lessons.splice(li, 1)"
                                @up="move(m.lessons, li, -1)"
                                @down="move(m.lessons, li, 1)"
                            />
                            <button type="button" class="self-start py-2 text-sm font-semibold text-brand-600 hover:text-brand-700" @click="addLesson(m)">+ Ajouter une leçon</button>
                        </div>
                    </div>
                    <p v-if="editing" class="text-sm text-muted">Retirer une leçon supprime aussi la progression des apprenants sur cette leçon.</p>
                </section>
            </div>

            <div class="flex min-w-0 flex-[1_1_300px] flex-col gap-5.5">
                <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                    <h2 class="text-lg font-bold">Type de cours</h2>
                    <fieldset class="flex flex-col gap-2">
                        <legend class="field-label">Qui peut suivre ce cours ?</legend>
                        <label v-for="(label, key) in visibilities" :key="key" class="flex items-start gap-2.5 text-[15px]">
                            <input v-model="form.visibility" type="radio" :value="key" class="mt-0.5 size-[18px] accent-brand-600" />
                            <span>{{ label }}<span v-if="key === 'classe'" class="block text-sm text-muted">Comme une classe Classroom : vous invitez vos élèves, ils acceptent. Le cours n’apparaît pas dans le catalogue.</span></span>
                        </label>
                    </fieldset>
                    <div>
                        <label for="program" class="field-label">Type <span class="font-normal text-muted">(le titre du cours précise le reste)</span></label>
                        <select id="program" v-model="form.program" class="field">
                            <option v-for="(label, key) in programs" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="starts_on" class="field-label">Début</label>
                            <input id="starts_on" v-model="form.starts_on" type="date" class="field" />
                        </div>
                        <div>
                            <label for="ends_on" class="field-label">Fin</label>
                            <input id="ends_on" v-model="form.ends_on" type="date" class="field" />
                        </div>
                    </div>
                    <p v-if="err('ends_on')" class="field-error -mt-2">{{ err('ends_on') }}</p>
                    <p v-if="course?.join_code" class="rounded-xl bg-brand-50 px-3.5 py-2.5 text-sm text-brand-700">Code de la classe : <b class="font-display tracking-widest">{{ course.join_code }}</b></p>
                </section>

                <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                    <h2 class="text-lg font-bold">Publication</h2>
                    <fieldset class="flex flex-col gap-2">
                        <legend class="field-label">Statut</legend>
                        <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="draft" class="size-[18px] accent-brand-600" /> Brouillon</label>
                        <template v-if="canPublish">
                            <label v-if="course?.status === 'pending'" class="flex items-center gap-2.5 text-[15px]">
                                <input v-model="form.status" type="radio" value="pending" class="size-[18px] accent-brand-600" /> En attente de validation
                            </label>
                            <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="published" class="size-[18px] accent-brand-600" /> Publié</label>
                        </template>
                        <template v-else>
                            <label v-if="course?.status === 'published' || form.visibility === 'classe'" class="flex items-center gap-2.5 text-[15px]">
                                <input v-model="form.status" type="radio" value="published" class="size-[18px] accent-brand-600" /> Publié
                            </label>
                            <label v-if="form.visibility !== 'classe' && course?.status !== 'published'" class="flex items-center gap-2.5 text-[15px]">
                                <input v-model="form.status" type="radio" value="pending" class="size-[18px] accent-brand-600" /> Envoyer pour validation
                            </label>
                        </template>
                    </fieldset>
                    <p v-if="course?.status === 'pending'" class="rounded-xl bg-amber-50 px-3.5 py-2.5 text-sm text-amber-700">
                        {{ canPublish ? 'Ce cours attend votre validation : choisissez « Publié » pour le mettre en ligne.' : 'Ce cours attend la validation de l’administrateur.' }}
                    </p>
                    <div>
                        <label for="category" class="field-label">Matière ou catégorie</label>
                        <select id="category" v-model="form.category_id" class="field">
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="err('category_id')" class="field-error">{{ err('category_id') }}</p>
                    </div>
                    <div>
                        <label for="education_level" class="field-label">Niveau</label>
                        <select id="education_level" v-model="form.education_level_id" class="field">
                            <option value="">Tous niveaux</option>
                            <option v-for="l in educationLevels" :key="l.id" :value="l.id">{{ l.name }}</option>
                        </select>
                        <p v-if="err('education_level_id')" class="field-error">{{ err('education_level_id') }}</p>
                    </div>
                    <div v-if="canChooseInstructor">
                        <label for="instructor" class="field-label">Formateur</label>
                        <select id="instructor" v-model="form.instructor_id" class="field">
                            <option value="">Aucun</option>
                            <option v-for="i in instructors" :key="i.id" :value="i.id">{{ i.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="level" class="field-label">Difficulté</label>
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
                    <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.has_live_sessions" type="checkbox" class="size-[18px] accent-brand-600" /> Avec classes en direct</label>
                </section>
                <button v-if="editing" type="button" class="btn self-start text-[#B3261E] hover:bg-[#FBE1D9]" @click="destroy"><Trash2 class="size-4" aria-hidden="true" /> Supprimer ce cours</button>
            </div>
        </form>
    </AdminLayout>
</template>
