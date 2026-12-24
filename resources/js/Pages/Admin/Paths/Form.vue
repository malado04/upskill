<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Eye, Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    path: { type: Object, default: null },
    educationLevels: Array,
    goalTypes: Object,
    courses: Array,
});

const editing = computed(() => !!props.path);
const form = useForm({
    title: props.path?.title ?? '',
    summary: props.path?.summary ?? '',
    description: props.path?.description ?? '',
    goal_type: props.path?.goal_type ?? 'formation',
    keywords: props.path?.keywords ?? '',
    education_level_id: props.path?.education_level_id ?? '',
    color: props.path?.color ?? '#8FC7AE',
    status: props.path?.status ?? 'draft',
    steps: props.path?.steps ?? [],
});

const submit = () => (editing.value ? form.put(`/admin/parcours/${props.path.slug}`, { preserveScroll: true }) : form.post('/admin/parcours'));
const addStep = () => form.steps.push({ course_id: '', note: '' });
const move = (i, dir) => {
    const j = i + dir;
    if (j < 0 || j >= form.steps.length) return;
    [form.steps[i], form.steps[j]] = [form.steps[j], form.steps[i]];
};
const destroy = () => window.confirm('Supprimer ce parcours ?') && router.delete(`/admin/parcours/${props.path.slug}`);
const courseLabel = (c) => `${c.title}${c.level ? ` · ${c.level}` : ''}${c.status !== 'published' ? ' (non publié)' : ''}`;
</script>

<template>
    <Head :title="editing ? path.title : 'Nouveau parcours'" />
    <AdminLayout :title="editing ? path.title : 'Nouveau parcours'" breadcrumb="Parcours">
        <template #actions>
            <Link v-if="editing && path.status === 'published'" :href="`/parcours/${path.slug}`" class="btn-secondary"><Eye class="size-4" aria-hidden="true" /> Voir la page</Link>
            <button type="submit" form="path-form" class="btn-primary" :disabled="form.processing">{{ editing ? 'Enregistrer' : 'Créer le parcours' }}</button>
        </template>
        <form id="path-form" class="flex flex-wrap items-start gap-5.5" @submit.prevent="submit">
            <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-5.5">
                <section class="card flex flex-col gap-5 !rounded-[18px] p-6">
                    <div>
                        <label for="title" class="field-label">Titre du parcours</label>
                        <input id="title" v-model="form.title" type="text" class="field" placeholder="Préparer une licence d’informatique" required />
                        <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
                    </div>
                    <div>
                        <label for="summary" class="field-label">Résumé</label>
                        <textarea id="summary" v-model="form.summary" rows="2" maxlength="300" class="field" required />
                        <p v-if="form.errors.summary" class="field-error">{{ form.errors.summary }}</p>
                    </div>
                    <div>
                        <label for="description" class="field-label">Description</label>
                        <textarea id="description" v-model="form.description" rows="4" class="field" />
                    </div>
                </section>
                <section class="card flex flex-col gap-3 !rounded-[18px] p-6">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold">Étapes</h2>
                        <button type="button" class="btn-secondary" @click="addStep"><Plus class="size-4" aria-hidden="true" /> Ajouter un cours</button>
                    </div>
                    <p v-if="!form.steps.length" class="text-muted">Ajoutez les cours, TD et TP dans l’ordre où l’élève doit les suivre.</p>
                    <div v-for="(step, i) in form.steps" :key="i" class="flex flex-wrap items-center gap-2 rounded-xl border border-sand-300 bg-sand-50 p-3">
                        <span class="font-display w-7 text-center font-extrabold text-muted">{{ i + 1 }}</span>
                        <label :for="`s-${i}`" class="sr-only">Cours de l’étape {{ i + 1 }}</label>
                        <select :id="`s-${i}`" v-model="step.course_id" class="field min-w-[220px] flex-1 !py-2.5" required>
                            <option value="" disabled>Choisir un cours</option>
                            <option v-for="c in courses" :key="c.id" :value="c.id">{{ courseLabel(c) }}</option>
                        </select>
                        <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Monter l’étape" @click="move(i, -1)"><ArrowUp class="size-4" /></button>
                        <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Descendre l’étape" @click="move(i, 1)"><ArrowDown class="size-4" /></button>
                        <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Retirer l’étape" @click="form.steps.splice(i, 1)"><Trash2 class="size-4" /></button>
                        <label :for="`n-${i}`" class="sr-only">Conseil pour cette étape</label>
                        <input :id="`n-${i}`" v-model="step.note" type="text" maxlength="200" class="field ml-9 w-full !py-2" placeholder="Conseil pour cette étape (facultatif)" />
                        <p v-if="form.errors[`steps.${i}.course_id`]" class="field-error ml-9">{{ form.errors[`steps.${i}.course_id`] }}</p>
                    </div>
                </section>
            </div>
            <div class="flex min-w-0 flex-[1_1_300px] flex-col gap-5.5">
                <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                    <fieldset class="flex flex-col gap-2">
                        <legend class="field-label">Statut</legend>
                        <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="draft" class="size-[18px] accent-brand-600" /> Brouillon</label>
                        <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.status" type="radio" value="published" class="size-[18px] accent-brand-600" /> Publié</label>
                    </fieldset>
                    <div>
                        <label for="goal_type" class="field-label">Objectif</label>
                        <select id="goal_type" v-model="form.goal_type" class="field">
                            <option v-for="(label, key) in goalTypes" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="keywords" class="field-label">Mots-clés <span class="font-normal text-muted">(pour retrouver les élèves concernés)</span></label>
                        <input id="keywords" v-model="form.keywords" type="text" class="field" placeholder="informatique, développeur, licence" />
                    </div>
                    <div>
                        <label for="level" class="field-label">Niveau de départ</label>
                        <select id="level" v-model="form.education_level_id" class="field">
                            <option value="">Tous niveaux</option>
                            <option v-for="l in educationLevels" :key="l.id" :value="l.id">{{ l.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="color" class="field-label">Couleur</label>
                        <input id="color" v-model="form.color" type="color" class="h-[50px] w-20 cursor-pointer rounded-xl border border-sand-400 bg-white p-1" />
                    </div>
                </section>
                <button v-if="editing" type="button" class="btn self-start text-[#B3261E] hover:bg-[#FBE1D9]" @click="destroy"><Trash2 class="size-4" aria-hidden="true" /> Supprimer ce parcours</button>
            </div>
        </form>
    </AdminLayout>
</template>
