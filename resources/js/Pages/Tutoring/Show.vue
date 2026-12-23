<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { BookOpenCheck, CalendarCheck, ClipboardList, LineChart, MessageCircle, TrendingUp, UserCheck } from 'lucide-vue-next';

const props = defineProps({ classes: Array, subjects: Array, offers: Object, formats: Object, prefill: Object, sent: String });

const form = useForm({
    contact_name: props.prefill?.contact_name ?? '',
    phone: props.prefill?.phone ?? '',
    email: props.prefill?.email ?? '',
    child_name: props.prefill?.children?.[0] ?? '',
    school_class: '6e',
    school: '',
    subjects: [],
    offer: 'repetition',
    format: 'en_ligne',
    availability: '',
    message: '',
    website: '',
});
const submit = () => form.post(route('tutoring.store'), { preserveScroll: true, onSuccess: () => form.reset() });

const offerCards = [
    { key: 'repetition', icon: CalendarCheck, text: 'Des séances chaque semaine avec le même maître pour reprendre les leçons, s’entraîner et garder le rythme toute l’année.' },
    { key: 'devoirs', icon: ClipboardList, text: 'Un accompagnement pour faire les devoirs, apprendre à s’organiser et préparer les contrôles sans stress.' },
    { key: 'remise', icon: TrendingUp, text: 'Un programme court et ciblé pour combler les lacunes d’une matière et rattraper le niveau de la classe.' },
];
const steps = [
    { icon: BookOpenCheck, title: 'On fait le point', text: 'Un maître évalue le niveau de l’élève et écoute ce que la famille attend.' },
    { icon: UserCheck, title: 'Un maître et un programme', text: 'Nous choisissons le maître qui convient et un programme adapté à l’élève.' },
    { icon: LineChart, title: 'Un suivi régulier', text: 'Les parents suivent les progrès, les devoirs et les notes dans leur espace et par message.' },
];
const scrollToForm = () => document.getElementById('demande')?.scrollIntoView({ behavior: 'smooth' });
</script>

<template>
    <Head title="Soutien scolaire au collège" />
    <PublicLayout>
        <section class="bg-brand-600 text-white">
            <div class="mx-auto flex max-w-[1240px] flex-wrap items-center gap-10 px-6 py-16">
                <div class="flex min-w-0 flex-[1_1_440px] flex-col gap-5">
                    <span class="self-start rounded-full bg-white/15 px-3 py-1 text-sm font-semibold">Collège · de la 6e à la 3e</span>
                    <h1 class="text-[36px] leading-tight font-extrabold sm:text-[44px]">Le soutien scolaire de la Mairie de Pikine Nord</h1>
                    <p class="max-w-xl text-lg text-brand-100">Des maîtres de la commune accompagnent les collégiens en ligne, au centre multimédia ou à la maison. Les parents suivent tout depuis leur espace.</p>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="min-h-12 rounded-xl bg-white px-5 font-semibold text-brand-700" @click="scrollToForm">Demander un soutien</button>
                        <a href="#offres" class="flex min-h-12 items-center rounded-xl border border-white/40 px-5 font-semibold">Voir les formules</a>
                    </div>
                </div>
                <ul class="flex flex-[1_1_320px] flex-col gap-3">
                    <li v-for="s in ['Mathématiques, français, anglais, sciences…', 'Séances en petit groupe ou individuelles', 'Devoirs, notes et messages au même endroit']" :key="s" class="rounded-2xl bg-white/10 px-5 py-4 text-[17px] font-medium">{{ s }}</li>
                </ul>
            </div>
        </section>

        <section id="offres" class="mx-auto flex max-w-[1240px] flex-col gap-6 px-6 py-16">
            <h2 class="text-[28px] font-extrabold sm:text-[32px]">Trois formules</h2>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-6">
                <article v-for="o in offerCards" :key="o.key" class="card flex flex-col gap-3 !rounded-[20px] p-6">
                    <span class="flex size-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><component :is="o.icon" class="size-6" aria-hidden="true" /></span>
                    <h3 class="text-xl font-bold">{{ offers[o.key] }}</h3>
                    <p class="text-ink-soft">{{ o.text }}</p>
                </article>
            </div>
        </section>

        <section class="bg-sand-100">
            <div class="mx-auto flex max-w-[1240px] flex-col gap-6 px-6 py-16">
                <h2 class="text-[28px] font-extrabold sm:text-[32px]">Comment ça se passe</h2>
                <ol class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-6">
                    <li v-for="(s, i) in steps" :key="s.title" class="flex gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-lg font-bold text-white">{{ i + 1 }}</span>
                        <span class="flex flex-col gap-1"><b class="text-lg">{{ s.title }}</b><span class="text-ink-soft">{{ s.text }}</span></span>
                    </li>
                </ol>
                <p class="text-ink-soft">Le tarif dépend de la formule et du nombre de séances par semaine. Il vous est communiqué après l’évaluation, avant tout engagement.</p>
            </div>
        </section>

        <section id="demande" class="mx-auto flex max-w-[860px] flex-col gap-5 px-6 py-16">
            <h2 class="text-[28px] font-extrabold sm:text-[32px]">Demander un soutien</h2>
            <p v-if="sent" class="flex items-start gap-3 rounded-2xl bg-brand-50 p-5 text-brand-800" role="status">
                <MessageCircle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <span>Votre demande <b>{{ sent }}</b> est bien envoyée. Nous vous contactons par téléphone ou sur WhatsApp pour fixer l’évaluation.</span>
            </p>
            <form class="card flex flex-col gap-5 !rounded-[20px] p-6" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="t-name" class="field-label">Votre nom (parent ou tuteur)</label><input id="t-name" v-model="form.contact_name" class="field" autocomplete="name" required /><p v-if="form.errors.contact_name" class="field-error">{{ form.errors.contact_name }}</p></div>
                    <div><label for="t-phone" class="field-label">Téléphone ou WhatsApp</label><input id="t-phone" v-model="form.phone" type="tel" class="field" autocomplete="tel" placeholder="77 000 00 00" required /><p v-if="form.errors.phone" class="field-error">{{ form.errors.phone }}</p></div>
                </div>
                <div><label for="t-email" class="field-label">E-mail <span class="font-normal text-muted">(facultatif)</span></label><input id="t-email" v-model="form.email" type="email" class="field" autocomplete="email" /><p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p></div>
                <div class="grid gap-4 sm:grid-cols-[1fr_120px]">
                    <div><label for="t-child" class="field-label">Prénom et nom de l’élève</label><input id="t-child" v-model="form.child_name" class="field" required /><p v-if="form.errors.child_name" class="field-error">{{ form.errors.child_name }}</p></div>
                    <div><label for="t-class" class="field-label">Classe</label><select id="t-class" v-model="form.school_class" class="field"><option v-for="c in classes" :key="c" :value="c">{{ c }}</option></select></div>
                </div>
                <div><label for="t-school" class="field-label">Collège <span class="font-normal text-muted">(facultatif)</span></label><input id="t-school" v-model="form.school" class="field" /></div>
                <fieldset>
                    <legend class="field-label">Matières</legend>
                    <div class="flex flex-wrap gap-2">
                        <label v-for="s in subjects" :key="s" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border px-3.5" :class="form.subjects.includes(s) ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-sand-300'">
                            <input v-model="form.subjects" type="checkbox" :value="s" class="size-4 accent-brand-600" /> {{ s }}
                        </label>
                    </div>
                    <p v-if="form.errors.subjects" class="field-error">Choisissez au moins une matière.</p>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="t-offer" class="field-label">Formule</label><select id="t-offer" v-model="form.offer" class="field"><option v-for="(label, key) in offers" :key="key" :value="key">{{ label }}</option></select></div>
                    <div><label for="t-format" class="field-label">Où</label><select id="t-format" v-model="form.format" class="field"><option v-for="(label, key) in formats" :key="key" :value="key">{{ label }}</option></select></div>
                </div>
                <div><label for="t-avail" class="field-label">Disponibilités <span class="font-normal text-muted">(facultatif)</span></label><input id="t-avail" v-model="form.availability" maxlength="300" class="field" placeholder="Ex. : mercredi après-midi et samedi matin" /></div>
                <div><label for="t-msg" class="field-label">Ce qui vous inquiète ou ce que vous attendez <span class="font-normal text-muted">(facultatif)</span></label><textarea id="t-msg" v-model="form.message" rows="4" maxlength="2000" class="field" /></div>
                <div class="absolute -left-[9999px]" aria-hidden="true"><label for="t-website">Ne pas remplir</label><input id="t-website" v-model="form.website" tabindex="-1" autocomplete="off" /></div>
                <p class="text-sm text-muted">Vos coordonnées servent seulement à organiser le soutien. Elles sont vues par l’équipe du centre et le maître choisi.</p>
                <button type="submit" class="btn-primary self-start" :disabled="form.processing">Envoyer la demande</button>
            </form>
        </section>
    </PublicLayout>
</template>
