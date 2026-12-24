<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BarChart3, CalendarClock, Video, ClipboardList, Copy, Megaphone, MessageCircle, MessageSquare, Pencil, RefreshCw, Trash2, UserPlus, Users } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    course: Object,
    students: Array,
    invitations: Array,
    assignments: Array,
    lessons: Array,
    announcements: Array,
    kinds: Object,
    stats: Object,
    lives: { type: Array, default: () => [] },
    visioDomain: String,
});

const tabs = [
    { key: 'fil', label: 'Annonces', icon: Megaphone },
    { key: 'travaux', label: 'Travaux', icon: ClipboardList },
    { key: 'eleves', label: 'Élèves', icon: Users },
    { key: 'resultats', label: 'Résultats', icon: BarChart3 },
    { key: 'visio', label: 'Visio', icon: Video },
];
const tab = ref(new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '').get('onglet') ?? 'fil');
const opts = { preserveScroll: true };

// Annonces
const post = useForm({ body: '' });
const publish = () => post.post(route('admin.classroom.announcements.store', props.course.slug), { ...opts, onSuccess: () => post.reset() });
const removeAnnouncement = (a) => router.delete(route('admin.classroom.announcements.destroy', a.id), opts);

// Travaux
const blank = () => ({ title: '', kind: 'devoir', instructions: '', due_at: '' });
const work = useForm(blank());
const editingId = ref(null);
const showWork = ref(false);
const newWork = () => {
    work.defaults(blank());
    work.reset();
    work.clearErrors();
    editingId.value = null;
    showWork.value = true;
};
const editWork = (a) => {
    work.defaults({ title: a.title, kind: a.kind, instructions: a.instructions ?? '', due_at: a.due_at ?? '' });
    work.reset();
    editingId.value = a.id;
    showWork.value = true;
};
const saveWork = () => {
    const done = { ...opts, onSuccess: () => (showWork.value = false) };
    if (editingId.value) work.put(route('admin.classroom.assignments.update', editingId.value), done);
    else work.post(route('admin.classroom.assignments.store', props.course.slug), done);
};
const removeWork = (a) => router.delete(route('admin.classroom.assignments.destroy', a.id), opts);

const deadlines = useForm({ deadlines: Object.fromEntries(props.lessons.map((l) => [l.id, l.due_at ?? ''])) });
const saveDeadlines = () => deadlines.put(route('admin.classroom.deadlines', props.course.slug), opts);

// Élèves
const invite = useForm({ emails: '' });
const sendInvites = () => invite.post(route('admin.classroom.invite', props.course.slug), { ...opts, onSuccess: () => invite.reset() });
const cancelInvite = (i) => router.delete(route('admin.classroom.invitations.destroy', i.id), opts);
const removeStudent = (s) => router.delete(route('admin.classroom.students.destroy', [props.course.slug, s.id]), opts);
const newCode = () => router.post(route('admin.classroom.code', props.course.slug), {}, opts);
const copied = ref(false);
const copyCode = async () => {
    try {
        await navigator.clipboard.writeText(props.course.join_code);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        copied.value = false;
    }
};
// Visio
const liveBlank = () => ({ title: '', starts_at: '', duration_minutes: 60, notes: '' });
const live = useForm(liveBlank());
const liveEditing = ref(null);
const saveLive = () => {
    const done = { ...opts, onSuccess: () => { live.defaults(liveBlank()); live.reset(); liveEditing.value = null; } };
    if (liveEditing.value) live.put(route('admin.live.update', liveEditing.value), done);
    else live.post(route('admin.live.store', props.course.slug), done);
};
const editLive = (l) => {
    liveEditing.value = l.id;
    Object.assign(live, { title: l.title, starts_at: l.starts_at, duration_minutes: l.duration, notes: l.notes ?? '' });
};
const removeLive = (l) => router.delete(route('admin.live.destroy', l.id), opts);
const liveClass = { ouverte: 'bg-[#25D366]/20 text-[#0B5D2E]', a_venir: 'bg-amber-100 text-amber-700', terminee: 'bg-sand-200 text-muted' };

const inviteStatus = { pending: ['En attente', 'bg-amber-100 text-amber-700'], declined: ['Refusée', 'bg-[#FBE1D9] text-[#A33A1C]'] };
</script>

<template>
    <Head :title="`Classe · ${course.title}`" />
    <AdminLayout :title="course.title" breadcrumb="Cours et leçons">
        <template #actions>
            <Link :href="route('admin.courses.edit', course.slug)" class="btn-secondary"><Pencil class="size-4" aria-hidden="true" /> Programme du cours</Link>
        </template>

        <div class="flex flex-col gap-6">
            <section class="flex flex-wrap items-center gap-5 overflow-hidden rounded-[20px] p-6 text-white" :style="{ background: '#0E6B4D' }">
                <div class="flex min-w-0 flex-[1_1_320px] flex-col gap-1.5">
                    <span class="text-[13px] font-semibold tracking-[.06em] text-brand-100 uppercase">{{ course.program }}<template v-if="course.period"> · {{ course.period }}</template></span>
                    <h2 class="font-display text-2xl font-extrabold">{{ course.title }}</h2>
                    <span class="text-[15px] text-[#DDEFE5]">{{ students.length }} élève{{ students.length > 1 ? 's' : '' }}<template v-if="course.visibility === 'classe'"> · classe privée, sur invitation</template><template v-else> · aussi visible dans le catalogue</template></span>
                    <span v-if="course.status !== 'published'" class="mt-1 self-start rounded-lg bg-amber-300 px-2.5 py-1 text-xs font-bold text-ink">Pas encore publié : les élèves invités pourront entrer une fois le cours publié.</span>
                </div>
                <div v-if="course.join_code" class="flex flex-col items-start gap-2 rounded-2xl bg-white/10 p-4">
                    <span class="text-[13px] text-brand-100">Code de la classe</span>
                    <span class="font-display text-[28px] font-extrabold tracking-[.2em]">{{ course.join_code }}</span>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="flex min-h-10 items-center gap-1.5 rounded-lg bg-white px-3 text-sm font-semibold text-brand-700" @click="copyCode"><Copy class="size-4" aria-hidden="true" /> {{ copied ? 'Copié' : 'Copier' }}</button>
                        <a v-if="course.share_whatsapp" :href="course.share_whatsapp" target="_blank" rel="noopener" class="flex min-h-10 items-center gap-1.5 rounded-lg bg-[#25D366] px-3 text-sm font-semibold text-[#0B3D22]"><MessageCircle class="size-4" aria-hidden="true" /> Partager sur WhatsApp</a>
                        <button type="button" class="flex min-h-10 items-center gap-1.5 rounded-lg px-3 text-sm font-semibold text-white hover:bg-white/10" @click="newCode"><RefreshCw class="size-4" aria-hidden="true" /> Nouveau code</button>
                    </div>
                </div>
            </section>

            <div class="flex gap-1 border-b border-sand-300" role="tablist">
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    type="button"
                    role="tab"
                    :aria-selected="tab === t.key"
                    class="-mb-px flex min-h-12 items-center gap-2 border-b-2 px-4 text-[15px] font-semibold"
                    :class="tab === t.key ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted hover:text-ink'"
                    @click="tab = t.key"
                >
                    <component :is="t.icon" class="size-4" aria-hidden="true" /> {{ t.label }}
                </button>
            </div>

            <!-- Annonces -->
            <div v-if="tab === 'fil'" class="flex max-w-3xl flex-col gap-4">
                <form class="card flex flex-col gap-3 !rounded-[18px] p-5" @submit.prevent="publish">
                    <label for="announce" class="field-label">Annoncer quelque chose à la classe</label>
                    <textarea id="announce" v-model="post.body" rows="3" maxlength="3000" class="field" placeholder="Ex. : le TD 2 est en ligne, à rendre vendredi." required />
                    <p v-if="post.errors.body" class="field-error">{{ post.errors.body }}</p>
                    <button type="submit" class="btn-primary self-end" :disabled="post.processing">Publier</button>
                </form>
                <p v-if="!announcements.length" class="card p-6 text-center text-muted">Aucune annonce pour l’instant.</p>
                <article v-for="a in announcements" :key="a.id" class="card flex gap-3 !rounded-[18px] p-5">
                    <Megaphone class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <span class="text-sm text-muted"><b class="font-semibold text-ink">{{ a.author }}</b> · {{ a.when }}</span>
                        <p class="text-[15px] whitespace-pre-line">{{ a.body }}</p>
                    </div>
                    <button type="button" class="flex size-10 shrink-0 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Supprimer l’annonce" @click="removeAnnouncement(a)"><Trash2 class="size-4" /></button>
                </article>
            </div>

            <!-- Travaux -->
            <div v-else-if="tab === 'travaux'" class="flex flex-wrap items-start gap-6">
                <div class="flex min-w-0 flex-[2_1_480px] flex-col gap-4">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-lg font-bold">Devoirs, exercices, TD et TP</h2>
                        <button type="button" class="btn-primary" @click="newWork"><ClipboardList class="size-4" aria-hidden="true" /> Nouveau travail</button>
                    </div>
                    <form v-if="showWork" class="card flex flex-col gap-4 !rounded-[18px] p-5" @submit.prevent="saveWork">
                        <h3 class="font-bold">{{ editingId ? 'Modifier le travail' : 'Nouveau travail' }}</h3>
                        <div class="grid gap-4 sm:grid-cols-[1fr_180px]">
                            <div>
                                <label for="w-title" class="field-label">Titre</label>
                                <input id="w-title" v-model="work.title" type="text" class="field" required />
                                <p v-if="work.errors.title" class="field-error">{{ work.errors.title }}</p>
                            </div>
                            <div>
                                <label for="w-kind" class="field-label">Type</label>
                                <select id="w-kind" v-model="work.kind" class="field">
                                    <option v-for="(label, key) in kinds" :key="key" :value="key">{{ label }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="w-instr" class="field-label">Consignes</label>
                            <textarea id="w-instr" v-model="work.instructions" rows="4" class="field" />
                        </div>
                        <div class="max-w-xs">
                            <label for="w-due" class="field-label">Date limite</label>
                            <input id="w-due" v-model="work.due_at" type="datetime-local" class="field" />
                            <p v-if="work.errors.due_at" class="field-error">{{ work.errors.due_at }}</p>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="btn-secondary" @click="showWork = false">Annuler</button>
                            <button type="submit" class="btn-primary" :disabled="work.processing">{{ editingId ? 'Enregistrer' : 'Publier pour la classe' }}</button>
                        </div>
                    </form>
                    <p v-if="!assignments.length && !showWork" class="card p-6 text-center text-muted">Aucun travail publié. Créez un devoir, un exercice, un TD ou un TP avec sa date limite.</p>
                    <article v-for="a in assignments" :key="a.id" class="card flex flex-wrap items-center gap-4 !rounded-[18px] p-5">
                        <div class="flex min-w-0 flex-[1_1_260px] flex-col gap-1">
                            <span class="flex items-center gap-2"><span class="rounded-md bg-sand-200 px-2 py-0.5 text-xs font-bold text-ink-soft">{{ a.kind_label }}</span><b class="font-semibold">{{ a.title }}</b></span>
                            <span class="text-sm" :class="a.late ? 'text-[#A33A1C]' : 'text-muted'">{{ a.due ? `Date limite : ${a.due}` : 'Sans date limite' }}</span>
                        </div>
                        <Link :href="`/admin/devoirs`" class="text-sm font-semibold text-brand-600 hover:text-brand-700">{{ a.submitted }} rendu(s) · {{ a.graded }} corrigé(s)</Link>
                        <div class="flex gap-1">
                            <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" :aria-label="`Modifier ${a.title}`" @click="editWork(a)"><Pencil class="size-4" /></button>
                            <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${a.title}`" @click="removeWork(a)"><Trash2 class="size-4" /></button>
                        </div>
                    </article>
                </div>

                <form class="card flex min-w-0 flex-[1_1_300px] flex-col gap-4 !rounded-[18px] p-5" @submit.prevent="saveDeadlines">
                    <h2 class="flex items-center gap-2 text-lg font-bold"><CalendarClock class="size-5 text-brand-600" aria-hidden="true" /> Dates limites du programme</h2>
                    <p class="-mt-2 text-sm text-muted">QCM, examens, TD et TP du cours. Les élèves voient la date sur la leçon et dans leur classe.</p>
                    <p v-if="!lessons.length" class="text-sm text-muted">Ajoutez des QCM, un examen, des TD ou des TP dans le programme du cours.</p>
                    <div v-for="l in lessons" :key="l.id">
                        <label :for="`dl-${l.id}`" class="field-label"><span class="mr-1.5 text-xs font-bold text-amber-700">{{ l.label }}</span>{{ l.title }}</label>
                        <input :id="`dl-${l.id}`" v-model="deadlines.deadlines[l.id]" type="datetime-local" class="field" />
                    </div>
                    <button v-if="lessons.length" type="submit" class="btn-primary self-start" :disabled="deadlines.processing">Enregistrer les dates</button>
                </form>
            </div>

            <!-- Visio -->
            <div v-else-if="tab === 'visio'" class="flex flex-wrap items-start gap-6">
                <form class="card flex min-w-0 flex-[1_1_320px] flex-col gap-4 !rounded-[18px] p-5" @submit.prevent="saveLive">
                    <h2 class="text-lg font-bold">{{ liveEditing ? 'Modifier la visio' : 'Programmer une classe en visio' }}</h2>
                    <div><label for="lv-title" class="field-label">Sujet</label><input id="lv-title" v-model="live.title" class="field" placeholder="Ex. : Correction du TD de fractions" required /><p v-if="live.errors.title" class="field-error">{{ live.errors.title }}</p></div>
                    <div class="grid gap-4 sm:grid-cols-[1fr_140px]">
                        <div class="min-w-0"><label for="lv-start" class="field-label">Date et heure</label><input id="lv-start" v-model="live.starts_at" type="datetime-local" class="field" required /><p v-if="live.errors.starts_at" class="field-error">{{ live.errors.starts_at }}</p></div>
                        <div class="min-w-0"><label for="lv-dur" class="field-label">Durée</label>
                            <select id="lv-dur" v-model="live.duration_minutes" class="field"><option :value="30">30 min</option><option :value="45">45 min</option><option :value="60">1 h</option><option :value="90">1 h 30</option><option :value="120">2 h</option></select>
                        </div>
                    </div>
                    <div><label for="lv-notes" class="field-label">À préparer <span class="font-normal text-muted">(facultatif)</span></label><textarea id="lv-notes" v-model="live.notes" rows="3" class="field" placeholder="Ex. : ayez votre cahier et le TD imprimé." /></div>
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary" :disabled="live.processing">{{ liveEditing ? 'Enregistrer' : 'Programmer et prévenir les élèves' }}</button>
                        <button v-if="liveEditing" type="button" class="btn-secondary" @click="liveEditing = null; live.reset()">Annuler</button>
                    </div>
                    <p class="text-sm text-muted">La visio passe par Jitsi Meet ({{ visioDomain }}), gratuit, sans installation : un navigateur ou l’application Jitsi Meet sur téléphone suffit. Les élèves la rejoignent depuis leur classe, 15 minutes avant le début.</p>
                </form>
                <section class="flex min-w-0 flex-[2_1_420px] flex-col gap-3">
                    <p v-if="!lives.length" class="card p-6 text-center text-muted">Aucune visio programmée.</p>
                    <article v-for="l in lives" :key="l.id" class="card flex flex-wrap items-center gap-4 !rounded-[18px] p-5">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><Video class="size-6" aria-hidden="true" /></span>
                        <span class="flex min-w-[200px] flex-1 flex-col gap-0.5">
                            <b class="font-semibold">{{ l.title }}</b>
                            <span class="text-sm text-muted">{{ l.when }} · {{ l.duration }} min</span>
                        </span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="liveClass[l.state]">{{ l.state_label }}</span>
                        <div v-if="l.state !== 'terminee'" class="flex flex-wrap gap-2">
                            <a :href="l.join_url" class="btn-primary !min-h-10 !px-3 text-sm">Lancer la visio</a>
                            <a :href="l.share_whatsapp" target="_blank" rel="noopener" class="flex min-h-10 items-center gap-1.5 rounded-lg bg-[#25D366] px-3 text-sm font-semibold text-[#0B3D22]"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                            <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" :aria-label="`Modifier ${l.title}`" @click="editLive(l)"><Pencil class="size-4" /></button>
                        </div>
                        <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Supprimer ${l.title}`" @click="removeLive(l)"><Trash2 class="size-4" /></button>
                    </article>
                </section>
            </div>

            <!-- Élèves -->
            <div v-else-if="tab === 'resultats'" class="flex flex-col gap-6">
                <div class="flex flex-wrap gap-4">
                    <div class="card flex flex-[1_1_160px] flex-col gap-1 !rounded-[18px] p-4"><span class="text-sm text-muted">Progression moyenne</span><b class="font-display text-2xl">{{ stats.summary.progress }} %</b></div>
                    <div class="card flex flex-[1_1_160px] flex-col gap-1 !rounded-[18px] p-4"><span class="text-sm text-muted">Moyenne aux QCM et examens</span><b class="font-display text-2xl">{{ stats.summary.quiz ?? '–' }}<template v-if="stats.summary.quiz !== null"> %</template></b></div>
                    <div class="card flex flex-[1_1_160px] flex-col gap-1 !rounded-[18px] p-4"><span class="text-sm text-muted">Taux de réussite</span><b class="font-display text-2xl">{{ stats.summary.success ?? '–' }}<template v-if="stats.summary.success !== null"> %</template></b></div>
                    <div class="card flex flex-[1_1_160px] flex-col gap-1 !rounded-[18px] p-4"><span class="text-sm text-muted">Travaux rendus</span><b class="font-display text-2xl">{{ stats.summary.works ?? '–' }}<template v-if="stats.summary.works !== null"> %</template></b></div>
                </div>

                <div class="flex flex-wrap items-start gap-6">
                    <section class="card flex min-w-0 flex-[1_1_420px] flex-col gap-3 !rounded-[18px] p-5">
                        <h2 class="text-lg font-bold">QCM et examens</h2>
                        <p v-if="!stats.assessments.length" class="text-muted">Pas encore de QCM ni d’examen dans ce cours.</p>
                        <div v-for="a in stats.assessments" :key="a.title" class="flex flex-col gap-1.5 border-t border-sand-200 pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2"><b class="font-semibold">{{ a.title }} <span class="font-normal text-muted">· {{ a.label }}</span></b><span class="text-sm text-muted">moyenne {{ a.average ?? '–' }}<template v-if="a.average !== null"> %</template></span></div>
                            <ProgressBar :value="stats.summary.students ? Math.round((a.passed / stats.summary.students) * 100) : 0" :label="`Élèves qui ont réussi ${a.title}`" />
                            <span class="text-sm text-muted">{{ a.passed }} réussi{{ a.passed > 1 ? 's' : '' }} sur {{ stats.summary.students }} · {{ a.done - a.passed }} à retenter · {{ a.missing }} pas encore fait</span>
                        </div>
                    </section>
                    <section class="card flex min-w-0 flex-[1_1_380px] flex-col gap-3 !rounded-[18px] p-5">
                        <h2 class="text-lg font-bold">Questions les plus ratées</h2>
                        <p class="text-sm text-muted">À reprendre en classe ou dans une annonce.</p>
                        <p v-if="!stats.missed.length" class="text-muted">Aucune erreur pour l’instant.</p>
                        <div v-for="q in stats.missed" :key="q.question" class="flex items-start gap-3 border-t border-sand-200 pt-3">
                            <span class="flex h-9 min-w-14 items-center justify-center rounded-lg bg-[#FBE1D9] px-2 text-sm font-bold text-[#A33A1C]">{{ q.rate }} %</span>
                            <span class="flex min-w-0 flex-col text-[15px]"><b class="font-semibold">{{ q.question }}</b><span class="text-sm text-muted">{{ q.lesson }} · {{ q.wrong }} erreur{{ q.wrong > 1 ? 's' : '' }} sur {{ q.total }} réponse{{ q.total > 1 ? 's' : '' }}</span></span>
                        </div>
                    </section>
                </div>

                <section v-if="stats.works.length" class="card flex flex-col gap-3 !rounded-[18px] p-5">
                    <h2 class="text-lg font-bold">Travaux</h2>
                    <div v-for="w in stats.works" :key="w.title" class="flex flex-wrap items-center gap-3 border-t border-sand-200 pt-3 text-[15px]">
                        <b class="min-w-[200px] flex-1 font-semibold">{{ w.title }}</b>
                        <span class="text-muted">{{ w.submitted }} rendu{{ w.submitted > 1 ? 's' : '' }} · {{ w.missing }} manquant{{ w.missing > 1 ? 's' : '' }} · {{ w.graded }} noté{{ w.graded > 1 ? 's' : '' }}</span>
                        <b class="w-16 text-right">{{ w.average ?? '–' }}<template v-if="w.average !== null"> %</template></b>
                    </div>
                </section>

                <section class="card overflow-x-auto !rounded-[18px] p-5">
                    <h2 class="mb-3 text-lg font-bold">Bilan par élève</h2>
                    <table class="w-full min-w-[560px] text-left text-[15px]">
                        <thead class="text-sm text-muted"><tr><th class="py-2 font-semibold">Élève</th><th class="font-semibold">Progression</th><th class="font-semibold">QCM</th><th class="font-semibold">Travaux rendus</th><th class="font-semibold">Note moyenne</th><th class="font-semibold">En retard</th></tr></thead>
                        <tbody>
                            <tr v-for="s in stats.students" :key="s.id" class="border-t border-sand-200">
                                <td class="py-2.5 font-semibold">{{ s.name }}</td>
                                <td>{{ s.progress }} %</td>
                                <td>{{ s.quiz ?? '–' }}<template v-if="s.quiz !== null"> %</template></td>
                                <td>{{ s.works }}</td>
                                <td>{{ s.grades ?? '–' }}<template v-if="s.grades !== null"> %</template></td>
                                <td :class="s.late ? 'font-semibold text-[#B3261E]' : 'text-muted'">{{ s.late }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="!stats.students.length" class="py-3 text-muted">Aucun élève inscrit.</p>
                </section>
            </div>
            <div v-else class="flex flex-wrap items-start gap-6">
                <section class="card flex min-w-0 flex-[2_1_480px] flex-col !rounded-[18px] p-5">
                    <h2 class="mb-3 text-lg font-bold">Élèves inscrits ({{ students.length }})</h2>
                    <p v-if="!students.length" class="py-4 text-muted">Aucun élève pour l’instant. Invitez-les ou donnez-leur le code de la classe.</p>
                    <div v-for="s in students" :key="s.id" class="flex flex-wrap items-center gap-3 border-t border-sand-200 py-3">
                        <span class="flex size-10 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-700">{{ s.initials }}</span>
                        <span class="flex min-w-0 flex-[1_1_180px] flex-col"><b class="truncate font-semibold">{{ s.name }}</b><span class="truncate text-sm text-muted">{{ s.email }}</span>
                            <span v-if="s.guardians.length" class="flex flex-wrap items-center gap-x-2 text-sm text-muted">Parent :
                                <template v-for="g in s.guardians" :key="g.name">
                                    <a v-if="g.whatsapp" :href="g.whatsapp" target="_blank" rel="noopener" class="font-semibold text-[#128C4A] hover:underline" :aria-label="`Écrire à ${g.name} sur WhatsApp`">{{ g.name }} (WhatsApp)</a>
                                    <span v-else>{{ g.name }}</span>
                                </template>
                            </span>
                        </span>
                        <span class="flex flex-[0_1_180px] items-center gap-2 text-sm text-muted"><ProgressBar :value="s.percent" :label="`Progression de ${s.name}`" /> {{ s.percent }}%</span>
                        <a v-if="s.whatsapp" :href="s.whatsapp" target="_blank" rel="noopener" class="flex size-10 items-center justify-center rounded-lg bg-[#E3F8EA] text-[#128C4A] hover:bg-[#C9F0D6]" :aria-label="`Écrire à ${s.name} sur WhatsApp`"><MessageCircle class="size-4" /></a>
                        <Link :href="`/admin/messages?avec=${s.id}`" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" :aria-label="`Écrire à ${s.name}`"><MessageSquare class="size-4" /></Link>
                        <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Retirer ${s.name} de la classe`" @click="removeStudent(s)"><Trash2 class="size-4" /></button>
                    </div>
                </section>

                <div class="flex min-w-0 flex-[1_1_300px] flex-col gap-5">
                    <form class="card flex flex-col gap-3 !rounded-[18px] p-5" @submit.prevent="sendInvites">
                        <h2 class="flex items-center gap-2 text-lg font-bold"><UserPlus class="size-5 text-brand-600" aria-hidden="true" /> Inviter des élèves</h2>
                        <label for="emails" class="field-label">Adresses e-mail ou numéros WhatsApp <span class="font-normal text-muted">(un par ligne)</span></label>
                        <textarea id="emails" v-model="invite.emails" rows="4" class="field" placeholder="eleve1@exemple.sn&#10;77 123 45 67" required />
                        <p v-if="invite.errors.emails" class="field-error">{{ invite.errors.emails }}</p>
                        <p class="text-sm text-muted">Par e-mail, l’élève reçoit l’invitation tout de suite. Pour un numéro, cliquez ensuite sur « WhatsApp » dans la liste : le message part de votre WhatsApp avec le lien de la classe. L’élève l’accepte pour entrer.</p>
                        <button type="submit" class="btn-primary self-start" :disabled="invite.processing">Envoyer les invitations</button>
                    </form>
                    <section v-if="invitations.length" class="card flex flex-col gap-2 !rounded-[18px] p-5">
                        <h2 class="mb-1 font-bold">Invitations</h2>
                        <div v-for="i in invitations" :key="i.id" class="flex items-center gap-2 text-sm">
                            <span class="min-w-0 flex-1 break-all">{{ i.email }}</span>
                            <a v-if="i.whatsapp" :href="i.whatsapp" target="_blank" rel="noopener" class="flex min-h-9 items-center gap-1 rounded-lg bg-[#25D366] px-2.5 text-xs font-bold text-[#0B3D22]" :aria-label="`Envoyer l’invitation à ${i.email} sur WhatsApp`"><MessageCircle class="size-3.5" aria-hidden="true" /> WhatsApp</a>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="inviteStatus[i.status]?.[1]">{{ inviteStatus[i.status]?.[0] ?? i.status }}</span>
                            <button type="button" class="flex size-9 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Retirer l’invitation de ${i.email}`" @click="cancelInvite(i)"><Trash2 class="size-4" /></button>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
