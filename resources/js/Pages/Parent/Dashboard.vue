<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import SubmissionFiles from '@/Components/SubmissionFiles.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Award, BookOpen, HandHelping, ClipboardCheck, ListChecks, Route, Target, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({ children: Array, educationLevels: { type: Array, default: () => [] }, tutoring: { type: Array, default: () => [] } });

const page = usePage();
const firstName = computed(() => page.props.auth.user?.first_name);
const showForm = ref(!props.children.length);
const relationships = { mere: 'Mère', pere: 'Père', tuteur: 'Tuteur ou tutrice' };

const form = useForm({ name: '', email: '', password: '', education_level_id: '', goal: '', birth_date: '', relationship: 'mere' });
const submit = () =>
    form.post(route('parent.children.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            showForm.value = false;
        },
    });

const scoreClass = (score) => (score === null ? 'text-muted' : score >= 70 ? 'text-brand-600' : score >= 50 ? 'text-amber-700' : 'text-[#B3261E]');
</script>

<template>
    <Head title="Mes enfants" />
    <LearnerLayout>
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-[28px] font-extrabold sm:text-3xl">Bonjour {{ firstName }}</h1>
                    <p class="text-[17px] text-muted">Suivez les cours, les quiz et les devoirs de vos enfants.</p>
                </div>
                <button type="button" class="btn-primary" :aria-expanded="showForm" @click="showForm = !showForm">
                    <UserPlus class="size-4" aria-hidden="true" /> Ajouter un enfant
                </button>
            </div>

            <form v-if="showForm" class="card flex flex-col gap-4 !rounded-[18px] p-6" @submit.prevent="submit">
                <h2 class="text-lg font-bold">Créer le compte de mon enfant</h2>
                <p class="-mt-2 text-sm text-muted">Votre enfant se connectera avec cet e-mail et ce mot de passe. Vous verrez ses résultats ici.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="c-name" class="field-label">Prénom et nom</label>
                        <input id="c-name" v-model="form.name" type="text" class="field" required />
                        <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label for="c-level" class="field-label">Niveau</label>
                        <select id="c-level" v-model="form.education_level_id" class="field" required>
                            <option value="" disabled>Choisir un niveau</option>
                            <option v-for="l in educationLevels" :key="l.id" :value="l.id">{{ l.name }}</option>
                        </select>
                        <p v-if="form.errors.education_level_id" class="field-error">{{ form.errors.education_level_id }}</p>
                    </div>
                    <div>
                        <label for="c-email" class="field-label">E-mail de connexion</label>
                        <input id="c-email" v-model="form.email" type="email" class="field" autocomplete="off" required />
                        <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label for="c-password" class="field-label">Mot de passe <span class="font-normal text-muted">(8 caractères minimum)</span></label>
                        <input id="c-password" v-model="form.password" type="password" class="field" autocomplete="new-password" required />
                        <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label for="c-birth" class="field-label">Date de naissance <span class="font-normal text-muted">(facultatif)</span></label>
                        <input id="c-birth" v-model="form.birth_date" type="date" class="field" />
                        <p v-if="form.errors.birth_date" class="field-error">{{ form.errors.birth_date }}</p>
                    </div>
                    <div>
                        <label for="c-goal" class="field-label">Ce qu’il ou elle veut devenir <span class="font-normal text-muted">(facultatif)</span></label>
                        <input id="c-goal" v-model="form.goal" type="text" class="field" placeholder="Ex. : médecin, ingénieure" />
                        <p v-if="form.errors.goal" class="field-error">{{ form.errors.goal }}</p>
                    </div>
                    <div>
                        <label for="c-rel" class="field-label">Je suis</label>
                        <select id="c-rel" v-model="form.relationship" class="field">
                            <option v-for="(label, key) in relationships" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary self-end" :disabled="form.processing">Créer le compte</button>
            </form>

            <p v-if="!children.length && !showForm" class="card p-8 text-center text-muted">Aucun enfant rattaché pour l’instant.</p>

            <article v-for="child in children" :key="child.id" class="card flex flex-col gap-5 !rounded-[20px] p-6">
                <header class="flex flex-wrap items-center gap-4">
                    <span class="font-display flex size-14 items-center justify-center rounded-full bg-amber-100 text-lg font-extrabold text-amber-700">{{ child.initials }}</span>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold">{{ child.name }}</h2>
                        <p class="text-[15px] text-muted">
                            {{ child.level ?? 'Niveau non renseigné' }}
                            <template v-if="child.relationship"> · vous êtes {{ (relationships[child.relationship] ?? child.relationship).toLowerCase() }}</template>
                        </p>
                    </div>
                    <Link v-if="child.level_url" :href="child.level_url" class="btn-secondary">Cours de son niveau</Link>
                </header>

                <p v-if="child.goal" class="-mt-2 flex items-center gap-2 text-[15px]"><Target class="size-4 text-brand-600" aria-hidden="true" /> Objectif : <b class="font-semibold">{{ child.goal }}</b></p>

                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-2xl bg-sand-100 p-4">
                        <dt class="flex items-center gap-2 text-sm text-muted"><BookOpen class="size-4" aria-hidden="true" /> Cours en cours</dt>
                        <dd class="font-display text-2xl font-extrabold">{{ child.stats.courses }}</dd>
                        <dd class="text-[13px] text-muted">{{ child.stats.completed }} terminé(s)</dd>
                    </div>
                    <div class="rounded-2xl bg-sand-100 p-4">
                        <dt class="flex items-center gap-2 text-sm text-muted"><ListChecks class="size-4" aria-hidden="true" /> Moyenne aux quiz</dt>
                        <dd class="font-display text-2xl font-extrabold" :class="scoreClass(child.stats.quiz_average)">{{ child.stats.quiz_average === null ? '–' : `${child.stats.quiz_average} %` }}</dd>
                    </div>
                    <div class="rounded-2xl bg-sand-100 p-4">
                        <dt class="flex items-center gap-2 text-sm text-muted"><ClipboardCheck class="size-4" aria-hidden="true" /> Devoirs à rendre</dt>
                        <dd class="font-display text-2xl font-extrabold">{{ child.stats.pending_assignments }}</dd>
                        <dd class="text-[13px] text-muted">Moyenne {{ child.stats.assignments_average === null ? '–' : `${child.stats.assignments_average} %` }}</dd>
                    </div>
                    <div class="rounded-2xl bg-sand-100 p-4">
                        <dt class="flex items-center gap-2 text-sm text-muted"><Award class="size-4" aria-hidden="true" /> Certificats</dt>
                        <dd class="font-display text-2xl font-extrabold">{{ child.stats.certificates }}</dd>
                    </div>
                </dl>

                <div class="flex flex-wrap gap-6">
                    <section class="flex min-w-0 flex-[1_1_320px] flex-col gap-3">
                        <h3 class="font-bold">Ses cours</h3>
                        <p v-if="!child.courses.length" class="text-sm text-muted">Pas encore inscrit à un cours.</p>
                        <div v-for="c in child.courses" :key="c.slug" class="flex items-center gap-3">
                            <span class="size-10 shrink-0 rounded-xl" :style="{ background: c.color }" aria-hidden="true" />
                            <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                                <div class="flex justify-between gap-2 text-sm">
                                    <b class="truncate font-semibold">{{ c.title }}</b><span class="shrink-0 text-muted">{{ c.percent }} %</span>
                                </div>
                                <ProgressBar :value="c.percent" :label="`Progression : ${c.title}`" />
                            </div>
                        </div>
                    </section>
                    <section class="flex min-w-0 flex-[1_1_280px] flex-col gap-3">
                        <h3 class="font-bold">Derniers quiz</h3>
                        <p v-if="!child.quizzes.length" class="text-sm text-muted">Aucun quiz passé.</p>
                        <div v-for="q in child.quizzes" :key="q.id" class="flex items-center justify-between gap-3 rounded-xl bg-sand-100 px-3.5 py-2.5 text-sm">
                            <span class="flex min-w-0 flex-col"><b class="truncate font-semibold">{{ q.title }}</b><span class="truncate text-muted">{{ q.course }} · {{ q.when }}</span></span>
                            <span class="font-display shrink-0 text-lg font-extrabold" :class="scoreClass(q.score)">{{ q.score === null ? 'À corriger' : `${q.score} %` }}</span>
                        </div>
                    </section>
                </div>

                <section v-if="child.works.length" class="flex flex-col gap-3">
                    <h3 class="font-bold">Derniers devoirs rendus</h3>
                    <div v-for="w in child.works" :key="w.id" class="flex flex-col gap-2 rounded-xl bg-sand-100 px-4 py-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="flex min-w-0 flex-col"><b class="truncate font-semibold">{{ w.title }}</b><span class="truncate text-muted">{{ w.course }} · {{ w.when }}</span></span>
                            <span class="font-display shrink-0 text-lg font-extrabold" :class="scoreClass(w.grade)">{{ w.grade === null ? 'À corriger' : `${w.grade} %` }}</span>
                        </div>
                        <p v-if="w.answer" class="line-clamp-3 whitespace-pre-line text-ink-soft">{{ w.answer }}</p>
                        <SubmissionFiles :files="w.files" />
                        <p v-if="w.comment" class="rounded-lg bg-white px-3 py-2"><b class="font-semibold">Le maître :</b> {{ w.comment }}</p>
                    </div>
                </section>

                <div v-if="child.paths.length || child.history.length" class="flex flex-wrap gap-6">
                    <section v-if="child.paths.length" class="flex min-w-0 flex-[1_1_320px] flex-col gap-3">
                        <h3 class="flex items-center gap-2 font-bold"><Route class="size-4" aria-hidden="true" /> Ses parcours</h3>
                        <div v-for="p in child.paths" :key="p.slug" class="flex flex-col gap-1.5">
                            <div class="flex justify-between gap-2 text-sm">
                                <Link :href="`/parcours/${p.slug}`" class="truncate font-semibold hover:text-brand-700">{{ p.title }}</Link>
                                <span class="shrink-0 text-muted">{{ p.done }}/{{ p.steps }} étapes</span>
                            </div>
                            <ProgressBar :value="p.percent" :label="`Parcours : ${p.title}`" />
                        </div>
                    </section>
                    <section v-if="child.history.length" class="flex min-w-0 flex-[1_1_280px] flex-col gap-3">
                        <h3 class="font-bold">Son historique</h3>
                        <div v-for="g in child.history" :key="g.level" class="flex flex-col gap-1.5">
                            <span class="text-[13px] font-bold uppercase tracking-wide" :style="{ color: g.color }">{{ g.level }}</span>
                            <div v-for="c in g.courses" :key="c.slug" class="flex items-center justify-between gap-3 rounded-xl bg-sand-100 px-3.5 py-2 text-sm">
                                <span class="min-w-0 truncate"><b class="font-semibold">{{ c.title }}</b> · <span class="text-muted">{{ c.date }}</span></span>
                                <span v-if="c.score !== null" class="font-display shrink-0 font-extrabold" :class="scoreClass(c.score)">{{ c.score }} %</span>
                            </div>
                        </div>
                    </section>
                </div>
            </article>

            <section class="card flex flex-col gap-3 !rounded-[20px] p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="flex items-center gap-2 text-[19px] font-bold"><HandHelping class="size-5 text-brand-600" aria-hidden="true" /> Soutien scolaire</h2>
                    <Link href="/soutien-scolaire#demande" class="btn-secondary">Demander un soutien</Link>
                </div>
                <p v-if="!tutoring.length" class="text-[15px] text-muted">Répétitions, aide aux devoirs ou remise à niveau pour le collège, avec un maître de la commune.</p>
                <div v-for="t in tutoring" :key="t.reference" class="flex flex-wrap items-center gap-3 rounded-xl bg-sand-100 px-4 py-3">
                    <span class="flex min-w-[220px] flex-1 flex-col">
                        <b class="font-semibold">{{ t.child_name }} · {{ t.school_class }} · {{ t.offer }}</b>
                        <span class="text-sm text-muted">{{ t.subjects.join(', ') }} · {{ t.reference }}<template v-if="t.tutor"> · avec {{ t.tutor }}</template></span>
                    </span>
                    <span class="rounded-full bg-white px-3 py-1 text-sm font-semibold text-brand-700">{{ t.status_label }}</span>
                </div>
            </section>
        </div>
    </LearnerLayout>
</template>
