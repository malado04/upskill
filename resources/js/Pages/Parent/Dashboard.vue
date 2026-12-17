<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Award, BookOpen, ClipboardCheck, ListChecks, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({ children: Array, cycles: Array });

const page = usePage();
const firstName = computed(() => page.props.auth.user?.first_name);
const showForm = ref(!props.children.length);
const relationships = { mere: 'Mère', pere: 'Père', tuteur: 'Tuteur ou tutrice' };

const form = useForm({ name: '', email: '', password: '', grade_id: '', birth_date: '', relationship: 'mere' });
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
                        <label for="c-grade" class="field-label">Classe</label>
                        <select id="c-grade" v-model="form.grade_id" class="field" required>
                            <option value="" disabled>Choisir une classe</option>
                            <optgroup v-for="c in cycles.filter((c) => c.grades.length)" :key="c.id" :label="c.name">
                                <option v-for="g in c.grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                            </optgroup>
                        </select>
                        <p v-if="form.errors.grade_id" class="field-error">{{ form.errors.grade_id }}</p>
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
                            <template v-if="child.grade">{{ child.grade }} · {{ child.cycle }}</template><template v-else>Classe non renseignée</template>
                            <template v-if="child.relationship"> · vous êtes {{ (relationships[child.relationship] ?? child.relationship).toLowerCase() }}</template>
                        </p>
                    </div>
                    <Link v-if="child.grade_url" :href="child.grade_url" class="btn-secondary">Cours de sa classe</Link>
                </header>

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
                            <span class="font-display shrink-0 text-lg font-extrabold" :class="scoreClass(q.score)">{{ q.score }} %</span>
                        </div>
                    </section>
                </div>
            </article>
        </div>
    </LearnerLayout>
</template>
