<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Eye, ImagePlus, Plus, Trash2, Video } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    course: { type: Object, default: null },
    categories: Array,
    instructors: Array,
    levels: Object,
    cycles: Array,
    canChooseInstructor: Boolean,
    canPublish: Boolean,
});

const editing = computed(() => !!props.course);

const form = useForm({
    title: props.course?.title ?? '',
    summary: props.course?.summary ?? '',
    description: props.course?.description ?? '',
    category_id: props.course?.category_id ?? props.categories[0]?.id ?? '',
    cycle_id: props.course?.cycle_id ?? '',
    grade_id: props.course?.grade_id ?? '',
    instructor_id: props.course?.instructor_id ?? '',
    level: props.course?.level ?? 'debutant',
    price: props.course?.price ?? 0,
    status: props.course?.status ?? 'draft',
    has_certificate: props.course?.has_certificate ?? true,
    has_live_sessions: props.course?.has_live_sessions ?? false,
    cover: null,
    remove_cover: false,
    pass_mark: props.course?.pass_mark ?? 70,
    modules: props.course?.modules ?? [{ id: null, title: 'Introduction', lessons: [newLesson('Présentation du cours')] }],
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
const openLesson = ref(null);
const grades = computed(() => props.cycles.find((c) => c.id === form.cycle_id)?.grades ?? []);
const onCycleChange = () => {
    if (!grades.value.some((g) => g.id === form.grade_id)) form.grade_id = '';
};

const newQuestion = () => ({ question: '', type: 'single', points: 1, options: [{ label: '', is_correct: true }, { label: '', is_correct: false }] });
const addQuestion = (l) => {
    l.questions = l.questions ?? [];
    l.questions.push(newQuestion());
};
const markCorrect = (q, oi) => {
    if (q.type === 'single') q.options.forEach((o, i) => (o.is_correct = i === oi));
    else q.options[oi].is_correct = !q.options[oi].is_correct;
};
const onTypeChange = (q) => {
    if (q.type === 'single') {
        const first = q.options.findIndex((o) => o.is_correct);
        q.options.forEach((o, i) => (o.is_correct = i === Math.max(first, 0)));
    }
};

function newLesson(title = '') {
    return { id: null, title, type: 'video', duration: 10, video_url: '', content: '', questions: [] };
}

// Envoi en multipart (photo du cours) : la mise à jour passe par POST + _method=put.
const submit = () => {
    const options = { preserveScroll: true, forceFormData: true, onSuccess: () => (form.cover = null) };
    if (editing.value) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/cours/${props.course.slug}`, options);
    } else {
        form.post('/admin/cours', options);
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
                                <button
                                    type="button"
                                    class="flex min-h-10 w-full items-center gap-2 rounded-lg px-2 text-sm font-semibold text-brand-600 hover:bg-brand-50"
                                    :aria-expanded="openLesson === `${mi}-${li}`"
                                    @click="openLesson = openLesson === `${mi}-${li}` ? null : `${mi}-${li}`"
                                >
                                    <Video class="size-4" aria-hidden="true" />
                                    <template v-if="openLesson === `${mi}-${li}`">Masquer le contenu</template>
                                    <template v-else-if="l.type === 'quiz'">{{ l.questions?.length ? `${l.questions.length} question(s) · modifier le QCM` : 'Ajouter les questions du QCM' }}</template>
                                    <template v-else>{{ l.video_url ? 'Vidéo ajoutée · modifier la vidéo et le texte' : 'Ajouter la vidéo et le texte' }}</template>
                                </button>
                                <div v-if="openLesson === `${mi}-${li}`" class="flex w-full flex-col gap-3 px-2 pb-2">
                                    <div>
                                        <label :for="`v-${mi}-${li}`" class="field-label">Lien de la vidéo</label>
                                        <input :id="`v-${mi}-${li}`" v-model="l.video_url" type="url" class="field" placeholder="https://www.youtube.com/watch?v=…" />
                                        <p v-if="err(`modules.${mi}.lessons.${li}.video_url`)" class="field-error">{{ err(`modules.${mi}.lessons.${li}.video_url`) }}</p>
                                    </div>
                                    <div>
                                        <label :for="`c-${mi}-${li}`" class="field-label">Texte de la leçon</label>
                                        <textarea :id="`c-${mi}-${li}`" v-model="l.content" rows="4" class="field" />
                                    </div>
                                    <div v-if="l.type === 'quiz'" class="flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="font-semibold">Questions du QCM <span class="font-normal text-muted">(noté automatiquement)</span></span>
                                            <button type="button" class="btn-secondary !py-2" @click="addQuestion(l)"><Plus class="size-4" aria-hidden="true" /> Ajouter une question</button>
                                        </div>
                                        <p v-if="!l.questions?.length" class="text-sm text-muted">Sans question, l’apprenant valide ce quiz avec le bouton « Terminer ».</p>
                                        <div v-for="(q, qi) in l.questions" :key="qi" class="flex flex-col gap-2 rounded-xl bg-white p-3">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <label :for="`q-${mi}-${li}-${qi}`" class="sr-only">Question {{ qi + 1 }}</label>
                                                <input :id="`q-${mi}-${li}-${qi}`" v-model="q.question" type="text" class="field min-w-[200px] flex-1 !py-2" :placeholder="`Question ${qi + 1}`" required />
                                                <label :for="`qt-${mi}-${li}-${qi}`" class="sr-only">Type de question</label>
                                                <select :id="`qt-${mi}-${li}-${qi}`" v-model="q.type" class="field !w-auto !py-2" @change="onTypeChange(q)">
                                                    <option value="single">Une réponse</option>
                                                    <option value="multiple">Plusieurs réponses</option>
                                                </select>
                                                <span class="flex items-center gap-1.5 text-sm text-muted">
                                                    <label :for="`qp-${mi}-${li}-${qi}`" class="sr-only">Points</label>
                                                    <input :id="`qp-${mi}-${li}-${qi}`" v-model.number="q.points" type="number" min="1" max="20" class="field !w-16 !py-2" /> pt
                                                </span>
                                                <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Retirer la question" @click="l.questions.splice(qi, 1)"><Trash2 class="size-4" /></button>
                                            </div>
                                            <div v-for="(o, oi) in q.options" :key="oi" class="flex items-center gap-2 pl-2">
                                                <input
                                                    :type="q.type === 'single' ? 'radio' : 'checkbox'"
                                                    :name="`ok-${mi}-${li}-${qi}`"
                                                    :checked="o.is_correct"
                                                    class="size-[18px] accent-brand-600"
                                                    :aria-label="`Bonne réponse : choix ${oi + 1}`"
                                                    @change="markCorrect(q, oi)"
                                                />
                                                <input v-model="o.label" type="text" class="field flex-1 !py-1.5" :placeholder="`Choix ${oi + 1}`" :aria-label="`Choix ${oi + 1}`" required />
                                                <button v-if="q.options.length > 2" type="button" class="flex size-9 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Retirer ce choix" @click="q.options.splice(oi, 1)"><Trash2 class="size-3.5" /></button>
                                            </div>
                                            <button v-if="q.options.length < 8" type="button" class="self-start pl-2 text-sm font-semibold text-brand-600" @click="q.options.push({ label: '', is_correct: false })">+ Ajouter un choix</button>
                                            <p v-if="err(`modules.${mi}.lessons.${li}.questions.${qi}.options`)" class="field-error">{{ err(`modules.${mi}.lessons.${li}.questions.${qi}.options`) }}</p>
                                        </div>
                                    </div>
                                </div>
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
                        <template v-if="canPublish">
                            <label v-if="course?.status === 'pending'" class="flex items-center gap-2.5 text-[15px]">
                                <input v-model="form.status" type="radio" value="pending" class="size-[18px] accent-brand-600" /> En attente de validation
                            </label>
                            <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="published" class="size-[18px] accent-brand-600" /> Publié</label>
                        </template>
                        <template v-else>
                            <label v-if="course?.status === 'published'" class="flex items-center gap-2.5 text-[15px]">
                                <input v-model="form.status" type="radio" value="published" class="size-[18px] accent-brand-600" /> Publié
                            </label>
                            <label v-else class="flex items-center gap-2.5 text-[15px]">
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
                        <label for="cycle" class="field-label">Cycle</label>
                        <select id="cycle" v-model="form.cycle_id" class="field" @change="onCycleChange">
                            <option value="">Aucun (tout public)</option>
                            <option v-for="c in cycles" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <p v-if="err('cycle_id')" class="field-error">{{ err('cycle_id') }}</p>
                    </div>
                    <div v-if="grades.length">
                        <label for="grade" class="field-label">Classe</label>
                        <select id="grade" v-model="form.grade_id" class="field">
                            <option value="">Toutes les classes du cycle</option>
                            <option v-for="g in grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </select>
                        <p v-if="err('grade_id')" class="field-error">{{ err('grade_id') }}</p>
                    </div>
                    <div v-if="canChooseInstructor">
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
                    <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.has_live_sessions" type="checkbox" class="size-[18px] accent-brand-600" /> Avec classes en direct</label>
                </section>
                <button v-if="editing" type="button" class="btn self-start text-[#B3261E] hover:bg-[#FBE1D9]" @click="destroy"><Trash2 class="size-4" aria-hidden="true" /> Supprimer ce cours</button>
            </div>
        </form>
    </AdminLayout>
</template>
