<script setup>
import { postJson } from '@/lib/http';
import { ArrowDown, ArrowUp, FileText, Link2, Paperclip, Plus, Sparkles, Trash2, Video } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    lesson: { type: Object, required: true },
    mi: Number,
    li: Number,
    errors: Object,
    kinds: Object,
    aiEnabled: Boolean,
    // Contexte pour l'IA : titre du cours, niveau, slug du cours enregistré.
    context: Object,
});
const emit = defineEmits(['remove', 'up', 'down']);

const l = props.lesson;
l.questions ??= [];
l.documents ??= [];
l.uploads ??= [];
l.links ??= [];
l.kind ??= 'cours';

const open = ref(false);
const id = (name) => `${name}-${props.mi}-${props.li}`;
const err = (key) => props.errors[`modules.${props.mi}.lessons.${props.li}.${key}`];
const isAssessment = computed(() => l.type === 'quiz' || l.type === 'exam');

const newQuestion = (type = 'single') => ({ question: '', explanation: '', type, points: type === 'open' ? 4 : 1, options: type === 'open' ? [] : [{ label: '', is_correct: true }, { label: '', is_correct: false }] });
const markCorrect = (q, oi) => {
    if (q.type === 'single') q.options.forEach((o, i) => (o.is_correct = i === oi));
    else q.options[oi].is_correct = !q.options[oi].is_correct;
};
const onTypeChange = (q) => {
    if (q.type === 'open') {
        q.options = [];
    } else if (!q.options.length) {
        q.options = newQuestion().options;
    } else if (q.type === 'single') {
        const first = Math.max(q.options.findIndex((o) => o.is_correct), 0);
        q.options.forEach((o, i) => (o.is_correct = i === first));
    }
};

const pickFiles = (e) => {
    l.uploads.push(...e.target.files);
    e.target.value = '';
};
const newLink = ref({ title: '', url: '' });
const addLink = () => {
    if (!newLink.value.title || !newLink.value.url) return;
    l.links.push({ ...newLink.value });
    newLink.value = { title: '', url: '' };
};

// Assistant IA : le résultat remplit le formulaire, le formateur relit puis enregistre.
const ai = ref({ loading: null, error: null, count: 5, goal: '' });
const generate = async (mode) => {
    ai.value.loading = mode;
    ai.value.error = null;
    try {
        const { result } = await postJson('/admin/ia/generer', {
            mode,
            course: props.context.slug,
            course_title: props.context.title || 'Cours',
            level: props.context.level,
            lesson_id: l.id,
            lesson_title: l.title || 'Leçon',
            content: l.content,
            goal: ai.value.goal || null,
            count: ai.value.count,
        });
        if (mode === 'resume') l.summary = result.summary;
        if (mode === 'td') l.content = `${result.title}\n\n${result.content}`;
        if (mode === 'qcm' || mode === 'exam') {
            l.questions.push(
                ...result.questions.map((q) => ({
                    question: q.question,
                    explanation: q.explanation ?? '',
                    type: q.type,
                    points: Math.min(20, Math.max(1, q.points || 1)),
                    options: q.type === 'open' ? [] : q.options.map((o) => ({ label: o.label, is_correct: !!o.is_correct })),
                })),
            );
        }
    } catch (e) {
        ai.value.error = e.message;
    } finally {
        ai.value.loading = null;
    }
};
</script>

<template>
    <div class="flex flex-wrap items-center gap-2 rounded-xl bg-white p-2">
        <label :for="id('l')" class="sr-only">Titre de la leçon</label>
        <input :id="id('l')" v-model="l.title" type="text" class="field min-w-[180px] flex-1 !py-2" placeholder="Titre de la leçon" required />
        <label :for="id('k')" class="sr-only">Nature</label>
        <select :id="id('k')" v-model="l.kind" class="field !w-auto !py-2">
            <option v-for="(label, key) in kinds" :key="key" :value="key">{{ label }}</option>
        </select>
        <label :for="id('t')" class="sr-only">Type</label>
        <select :id="id('t')" v-model="l.type" class="field !w-auto !py-2">
            <option value="video">Vidéo</option>
            <option value="text">Lecture</option>
            <option value="quiz">QCM</option>
            <option value="exam">Examen</option>
        </select>
        <span class="flex items-center gap-1.5 text-sm text-muted">
            <label :for="id('d')" class="sr-only">Durée en minutes</label>
            <input :id="id('d')" v-model.number="l.duration" type="number" min="1" max="600" class="field !w-20 !py-2" required /> min
        </span>
        <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Monter la leçon" @click="emit('up')"><ArrowUp class="size-4" /></button>
        <button type="button" class="flex size-10 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Descendre la leçon" @click="emit('down')"><ArrowDown class="size-4" /></button>
        <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Retirer la leçon" @click="emit('remove')"><Trash2 class="size-4" /></button>
        <button type="button" class="flex min-h-10 w-full items-center gap-2 rounded-lg px-2 text-sm font-semibold text-brand-600 hover:bg-brand-50" :aria-expanded="open" @click="open = !open">
            <Video class="size-4" aria-hidden="true" />
            <template v-if="open">Masquer le contenu</template>
            <template v-else>
                Contenu de la leçon
                <span class="font-normal text-muted">
                    · {{ l.documents.length + l.uploads.length + l.links.length }} document(s)<template v-if="isAssessment"> · {{ l.questions.length }} question(s)</template><template v-if="l.summary"> · résumé</template>
                </span>
            </template>
        </button>

        <div v-if="open" class="flex w-full flex-col gap-4 px-2 pb-2">
            <div v-if="aiEnabled" class="flex flex-wrap items-center gap-2 rounded-xl border border-[#D7CCF0] bg-[#F5F1FC] px-3 py-2.5 text-sm">
                <Sparkles class="size-4 text-[#6A4FB3]" aria-hidden="true" />
                <b class="text-[#4B3787]">Assistant IA</b>
                <label :for="id('goal')" class="sr-only">Objectif des élèves visés</label>
                <input :id="id('goal')" v-model="ai.goal" type="text" class="field min-w-[180px] flex-1 !py-1.5" placeholder="Objectif visé (facultatif) : préparer le BFEM, devenir infirmier…" />
                <button type="button" class="btn-secondary !py-1.5" :disabled="!!ai.loading" @click="generate('resume')">{{ ai.loading === 'resume' ? 'Rédaction…' : 'Résumé' }}</button>
                <button v-if="!isAssessment" type="button" class="btn-secondary !py-1.5" :disabled="!!ai.loading" @click="generate('td')">{{ ai.loading === 'td' ? 'Rédaction…' : 'Fiche TD / TP' }}</button>
                <template v-if="isAssessment">
                    <label :for="id('count')" class="sr-only">Nombre de questions</label>
                    <input :id="id('count')" v-model.number="ai.count" type="number" min="1" max="20" class="field !w-16 !py-1.5" />
                    <button type="button" class="btn-secondary !py-1.5" :disabled="!!ai.loading" @click="generate(l.type === 'exam' ? 'exam' : 'qcm')">
                        {{ ai.loading ? 'Rédaction…' : l.type === 'exam' ? 'Questions d’examen' : 'Questions de QCM' }}
                    </button>
                </template>
                <p class="w-full text-[13px] text-[#4B3787]">L’IA s’appuie sur le texte et les PDF enregistrés de la leçon. Relisez et corrigez avant d’enregistrer.</p>
                <p v-if="ai.error" class="w-full text-[13px] font-semibold text-[#B3261E]" role="alert">{{ ai.error }}</p>
            </div>

            <div v-if="l.type === 'video'">
                <label :for="id('v')" class="field-label">Lien de la vidéo principale</label>
                <input :id="id('v')" v-model="l.video_url" type="url" class="field" placeholder="https://www.youtube.com/watch?v=…" />
                <p v-if="err('video_url')" class="field-error">{{ err('video_url') }}</p>
            </div>
            <div>
                <label :for="id('c')" class="field-label">{{ l.kind === 'cours' ? 'Texte de la leçon' : 'Énoncé (et corrigé)' }}</label>
                <textarea :id="id('c')" v-model="l.content" rows="5" class="field" />
            </div>
            <div>
                <label :for="id('s')" class="field-label">Résumé <span class="font-normal text-muted">(affiché à côté de la leçon)</span></label>
                <textarea :id="id('s')" v-model="l.summary" rows="3" class="field" />
            </div>

            <div class="flex flex-col gap-2">
                <span class="field-label !mb-0">Documents : PDF, vidéos, photos, liens</span>
                <div v-for="(doc, di) in l.documents" :key="doc.id" class="flex items-center gap-2 rounded-lg bg-sand-50 px-2.5 py-1.5 text-sm">
                    <FileText class="size-4 shrink-0 text-muted" aria-hidden="true" />
                    <span class="w-14 shrink-0 text-xs font-semibold text-muted uppercase">{{ doc.type_label }}</span>
                    <label :for="id(`doc-${di}`)" class="sr-only">Titre du document</label>
                    <input :id="id(`doc-${di}`)" v-model="doc.title" type="text" class="field flex-1 !py-1.5" required />
                    <a v-if="doc.href" :href="doc.href" target="_blank" rel="noopener" class="text-brand-600 hover:underline">Ouvrir</a>
                    <button type="button" class="flex size-9 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Retirer ${doc.title}`" @click="l.documents.splice(di, 1)"><Trash2 class="size-3.5" /></button>
                </div>
                <div v-for="(file, fi) in l.uploads" :key="`u${fi}`" class="flex items-center gap-2 rounded-lg bg-amber-50 px-2.5 py-1.5 text-sm">
                    <Paperclip class="size-4 shrink-0 text-amber-700" aria-hidden="true" />
                    <span class="flex-1 truncate">{{ file.name }}</span>
                    <span class="text-muted">à envoyer</span>
                    <button type="button" class="flex size-9 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Retirer ${file.name}`" @click="l.uploads.splice(fi, 1)"><Trash2 class="size-3.5" /></button>
                </div>
                <div v-for="(link, ki) in l.links" :key="`k${ki}`" class="flex items-center gap-2 rounded-lg bg-amber-50 px-2.5 py-1.5 text-sm">
                    <Link2 class="size-4 shrink-0 text-amber-700" aria-hidden="true" />
                    <span class="flex-1 truncate">{{ link.title }} · {{ link.url }}</span>
                    <button type="button" class="flex size-9 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" :aria-label="`Retirer ${link.title}`" @click="l.links.splice(ki, 1)"><Trash2 class="size-3.5" /></button>
                </div>
                <p v-for="(message, key) in Object.fromEntries(Object.entries(errors).filter(([k]) => k.startsWith(`modules.${mi}.lessons.${li}.uploads`) || k.startsWith(`modules.${mi}.lessons.${li}.links`)))" :key="key" class="field-error">{{ message }}</p>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="btn-secondary cursor-pointer !py-2">
                        <Paperclip class="size-4" aria-hidden="true" /> Ajouter des fichiers
                        <input type="file" multiple accept=".pdf,.mp4,.webm,.jpg,.jpeg,.png,.webp,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.odt,.txt" class="sr-only" @change="pickFiles" />
                    </label>
                    <span class="text-[13px] text-muted">PDF, vidéo, photo, Word, PowerPoint… 20 Mo maximum par fichier.</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label :for="id('lt')" class="sr-only">Titre du lien</label>
                    <input :id="id('lt')" v-model="newLink.title" type="text" class="field !w-48 !py-2" placeholder="Titre du lien" />
                    <label :for="id('lu')" class="sr-only">Adresse du lien</label>
                    <input :id="id('lu')" v-model="newLink.url" type="url" class="field min-w-[200px] flex-1 !py-2" placeholder="https://…" @keydown.enter.prevent="addLink" />
                    <button type="button" class="btn-secondary !py-2" @click="addLink"><Link2 class="size-4" aria-hidden="true" /> Ajouter le lien</button>
                </div>
            </div>

            <div v-if="isAssessment" class="flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50 p-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-semibold">
                        {{ l.type === 'exam' ? 'Sujet d’examen' : 'Questions du QCM' }}
                        <span class="font-normal text-muted">{{ l.type === 'exam' ? '(chronométré : la durée de la leçon)' : '(noté automatiquement)' }}</span>
                    </span>
                    <span class="flex gap-2">
                        <button type="button" class="btn-secondary !py-2" @click="l.questions.push(newQuestion())"><Plus class="size-4" aria-hidden="true" /> Question à choix</button>
                        <button v-if="l.type === 'exam'" type="button" class="btn-secondary !py-2" @click="l.questions.push(newQuestion('open'))"><Plus class="size-4" aria-hidden="true" /> Question ouverte</button>
                    </span>
                </div>
                <p v-if="!l.questions.length" class="text-sm text-muted">Sans question, l’élève valide cette leçon avec le bouton « Terminer ».</p>
                <div v-for="(q, qi) in l.questions" :key="qi" class="flex flex-col gap-2 rounded-xl bg-white p-3">
                    <div class="flex flex-wrap items-start gap-2">
                        <label :for="id(`q${qi}`)" class="sr-only">Question {{ qi + 1 }}</label>
                        <textarea :id="id(`q${qi}`)" v-model="q.question" rows="2" class="field min-w-[220px] flex-1 !py-2" :placeholder="`Question ${qi + 1}`" required />
                        <label :for="id(`qt${qi}`)" class="sr-only">Type de question</label>
                        <select :id="id(`qt${qi}`)" v-model="q.type" class="field !w-auto !py-2" @change="onTypeChange(q)">
                            <option value="single">Une réponse</option>
                            <option value="multiple">Plusieurs réponses</option>
                            <option v-if="l.type === 'exam'" value="open">Réponse rédigée</option>
                        </select>
                        <span class="flex items-center gap-1.5 text-sm text-muted">
                            <label :for="id(`qp${qi}`)" class="sr-only">Points</label>
                            <input :id="id(`qp${qi}`)" v-model.number="q.points" type="number" min="1" max="20" class="field !w-16 !py-2" /> pt
                        </span>
                        <button type="button" class="flex size-10 items-center justify-center rounded-lg text-[#B3261E] hover:bg-[#FBE1D9]" aria-label="Retirer la question" @click="l.questions.splice(qi, 1)"><Trash2 class="size-4" /></button>
                    </div>
                    <p v-if="q.type === 'open'" class="pl-2 text-sm text-muted">L’élève rédige sa réponse ; vous la notez dans « Examens à corriger ».</p>
                    <div v-for="(o, oi) in q.options" :key="oi" class="flex items-center gap-2 pl-2">
                        <input
                            :type="q.type === 'single' ? 'radio' : 'checkbox'"
                            :name="id(`ok${qi}`)"
                            :checked="o.is_correct"
                            class="size-[18px] accent-brand-600"
                            :aria-label="`Bonne réponse : choix ${oi + 1}`"
                            @change="markCorrect(q, oi)"
                        />
                        <input v-model="o.label" type="text" class="field flex-1 !py-1.5" :placeholder="`Choix ${oi + 1}`" :aria-label="`Choix ${oi + 1}`" required />
                        <button v-if="q.options.length > 2" type="button" class="flex size-9 items-center justify-center rounded-lg hover:bg-sand-200" aria-label="Retirer ce choix" @click="q.options.splice(oi, 1)"><Trash2 class="size-3.5" /></button>
                    </div>
                    <button v-if="q.type !== 'open' && q.options.length < 8" type="button" class="self-start pl-2 text-sm font-semibold text-brand-600" @click="q.options.push({ label: '', is_correct: false })">+ Ajouter un choix</button>
                    <p v-if="err(`questions.${qi}.options`)" class="field-error">{{ err(`questions.${qi}.options`) }}</p>
                    <label :for="id(`qe${qi}`)" class="pl-2 text-sm font-semibold">Explication de la correction <span class="font-normal text-muted">(montrée à l’élève après son essai)</span></label>
                    <textarea :id="id(`qe${qi}`)" v-model="q.explanation" rows="2" maxlength="2000" class="field !py-2" :placeholder="q.type === 'open' ? 'Éléments attendus dans la réponse' : 'Pourquoi c’est la bonne réponse, et l’erreur à éviter'" />
                </div>
            </div>
        </div>
    </div>
</template>
