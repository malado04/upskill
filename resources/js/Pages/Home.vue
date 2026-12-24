<script setup>
import ReviewCard from '@/Components/ReviewCard.vue';
import StarRating from '@/Components/StarRating.vue';
import CourseCard from '@/Components/CourseCard.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Award } from 'lucide-vue-next';

defineProps({
    stats: Object,
    categories: Array,
    educationLevels: Array,
    paths: Array,
    featured: Array,
    nextEvent: Object,
    news: { type: Array, default: () => [] },
    testimonials: { type: Array, default: () => [] },
    siteRating: { type: Object, default: null },
});

const formatNumber = (n) => new Intl.NumberFormat('fr-FR').format(n);
const formatDate = (iso) => new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(new Date(iso));

const steps = [
    { title: 'Créez votre compte', text: 'Inscription en deux minutes, depuis votre téléphone ou votre ordinateur.' },
    { title: 'Suivez les leçons', text: 'Vidéos courtes, documents et quiz. Votre progression est enregistrée automatiquement.' },
    { title: 'Obtenez votre certificat', text: 'Un certificat signé par la Mairie, à télécharger et à partager avec vos employeurs.' },
];
</script>

<template>
    <Head title="Accueil" />
    <PublicLayout>
        <section class="mx-auto flex max-w-[1240px] flex-wrap items-center gap-14 px-6 pt-16 pb-14 lg:pt-20">
            <div class="flex min-w-0 flex-[1_1_480px] flex-col gap-5.5">
                <span class="chip self-start">Une initiative de la Mairie de Pikine Nord</span>
                <h1 class="text-[40px] leading-[1.06] font-extrabold tracking-[-0.02em] sm:text-[56px]">
                    Apprenez à votre rythme,<br />du préscolaire<br /><span class="text-brand-600">à l’université.</span>
                </h1>
                <p class="max-w-[520px] text-lg leading-relaxed text-ink-soft sm:text-[19px]">
                    Des cours, des TD, des TP et des examens pour chaque niveau, et des parcours qui vous préparent à votre futur métier ou à votre formation. Sur téléphone ou ordinateur.
                </p>
                <div class="mt-1.5 flex flex-wrap gap-3">
                    <Link href="/cours" class="btn-primary px-6.5 py-4 text-base">Découvrir les cours <ArrowRight class="size-[18px]" aria-hidden="true" /></Link>
                    <Link href="/connexion" class="btn-secondary px-6.5 py-4 text-base">J’ai déjà un compte</Link>
                </div>
                <dl class="mt-3.5 flex flex-wrap gap-7 border-t border-sand-300 pt-5.5">
                    <div>
                        <dt class="sr-only">Apprenants</dt>
                        <dd class="font-display text-[26px] font-extrabold">{{ formatNumber(stats.students) }}</dd>
                        <dd class="text-sm text-muted">apprenants inscrits</dd>
                    </div>
                    <div>
                        <dt class="sr-only">Cours</dt>
                        <dd class="font-display text-[26px] font-extrabold">{{ formatNumber(stats.courses) }}</dd>
                        <dd class="text-sm text-muted">cours disponibles</dd>
                    </div>
                    <div>
                        <dt class="sr-only">Certificats</dt>
                        <dd class="font-display text-[26px] font-extrabold">{{ formatNumber(stats.certificates) }}</dd>
                        <dd class="text-sm text-muted">certificats délivrés</dd>
                    </div>
                </dl>
            </div>

            <div class="relative hidden h-[500px] min-w-0 flex-[1_1_460px] md:block" aria-hidden="true">
                <div class="absolute inset-[20px_0_0_40px] overflow-hidden rounded-[32px] bg-brand-600">
                    <svg class="size-full" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice">
                        <g fill="none" stroke="#2C8A69" stroke-width="1.5"><circle cx="330" cy="70" r="60" /><circle cx="330" cy="70" r="100" /><circle cx="330" cy="70" r="140" /><circle cx="330" cy="70" r="180" /><circle cx="330" cy="70" r="220" /></g>
                    </svg>
                </div>
                <div class="absolute top-14 left-0 w-[330px] overflow-hidden rounded-[20px] bg-white shadow-[0_24px_48px_rgba(16,35,28,.18)]">
                    <div class="flex h-32 items-end bg-[#F2C46D] p-4"><span class="rounded-lg bg-white px-2.5 py-1 text-xs font-semibold text-[#6B4A0E]">Numérique</span></div>
                    <div class="flex flex-col gap-2.5 px-5 pt-4.5 pb-5">
                        <div class="font-display text-lg font-bold">Initiation à l’informatique</div>
                        <div class="text-[13px] text-muted">Leçon 7 sur 12 · Word et mise en page</div>
                        <div class="h-2 rounded-full bg-sand-200"><div class="h-2 w-[58%] rounded-full bg-brand-600" /></div>
                        <div class="flex justify-between text-[13px]"><span class="text-muted">58 % terminé</span><span class="font-semibold text-brand-600">Reprendre</span></div>
                    </div>
                </div>
                <div class="absolute top-0 right-6 flex items-center gap-3 rounded-2xl bg-white px-4.5 py-3.5 shadow-[0_16px_32px_rgba(16,35,28,.16)]">
                    <span class="flex size-[42px] items-center justify-center rounded-xl bg-amber-100 text-[#A8650B]"><Award class="size-[22px]" /></span>
                    <span class="flex flex-col"><span class="text-sm font-semibold">Certificat obtenu</span><span class="text-[13px] text-muted">Gérer une petite entreprise</span></span>
                </div>
                <div class="absolute right-0 bottom-0 flex w-[270px] flex-col gap-3 rounded-[18px] bg-white p-4.5 shadow-[0_16px_32px_rgba(16,35,28,.16)]">
                    <div class="text-[13px] font-semibold text-muted">Cette semaine</div>
                    <div class="flex h-[70px] items-end gap-2.5">
                        <div v-for="(h, i) in [40, 65, 30, 90, 55, 20, 45]" :key="i" class="flex-1 rounded-md" :class="i === 3 ? 'bg-brand-600' : 'bg-brand-100'" :style="{ height: `${h}%` }" />
                    </div>
                    <div class="text-sm"><b>4 h 20</b> <span class="text-muted">de formation suivies</span></div>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-[1240px] px-6 pt-6 pb-12">
            <div class="mb-6">
                <h2 class="mb-2 text-[28px] font-extrabold tracking-[-0.01em] sm:text-[32px]">Du préscolaire à l’université</h2>
                <p class="text-[17px] text-muted">Choisissez votre niveau : cours, TD, TP, QCM et examens adaptés.</p>
            </div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-3.5">
                <Link
                    v-for="c in educationLevels"
                    :key="c.slug"
                    :href="`/cours?niveau=${c.slug}`"
                    class="card card-hover flex flex-col gap-3 !rounded-2xl p-5 text-ink"
                >
                    <span class="font-display flex size-12 items-center justify-center rounded-xl text-xl font-extrabold text-ink" :style="{ background: c.color }" aria-hidden="true">{{ c.name.charAt(0) }}</span>
                    <span class="flex flex-col gap-0.5">
                        <span class="text-[16px] font-bold">{{ c.name }}</span>
                        <span class="text-[13px] text-muted">{{ c.ages }}</span>
                        <span class="text-[13px] font-semibold text-brand-600">{{ c.courses_count }} cours</span>
                    </span>
                </Link>
            </div>
        </section>

        <section v-if="paths.length" class="mx-auto max-w-[1240px] px-6 pb-12">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="mb-2 text-[28px] font-extrabold tracking-[-0.01em] sm:text-[32px]">Des parcours vers votre objectif</h2>
                    <p class="text-[17px] text-muted">Un métier à apprendre, une licence ou un examen à préparer : suivez les étapes dans l’ordre.</p>
                </div>
                <Link href="/parcours" class="text-[15px] font-semibold text-brand-600 hover:text-brand-700">Tous les parcours →</Link>
            </div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-4">
                <Link v-for="p in paths" :key="p.slug" :href="`/parcours/${p.slug}`" class="card card-hover flex flex-col gap-3 overflow-hidden !rounded-[18px] text-ink">
                    <div class="h-2" :style="{ background: p.color }" />
                    <div class="flex flex-1 flex-col gap-2 px-5 pb-5">
                        <b class="text-[17px] leading-snug font-bold">{{ p.title }}</b>
                        <p class="text-sm text-muted">{{ p.summary }}</p>
                        <p class="mt-auto pt-2 text-[13px] font-semibold text-brand-600">{{ p.steps }} étapes<template v-if="p.level"> · dès le {{ p.level.toLowerCase() }}</template></p>
                    </div>
                </Link>
            </div>
        </section>

        <section class="mx-auto max-w-[1240px] px-6 pb-16">
            <h2 class="mb-4 text-xl font-bold">Par matière</h2>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-3.5">
                <Link
                    v-for="cat in categories.filter((c) => c.courses_count > 0)"
                    :key="cat.slug"
                    :href="`/cours?categories[]=${cat.slug}`"
                    class="card card-hover flex items-center gap-3.5 !rounded-2xl p-4.5 text-ink"
                >
                    <span class="size-11 shrink-0 rounded-xl" :style="{ background: cat.color }" />
                    <span class="flex flex-col">
                        <span class="text-[15px] font-semibold">{{ cat.name }}</span>
                        <span class="text-[13px] text-muted">{{ cat.courses_count }} cours</span>
                    </span>
                </Link>
            </div>
        </section>

        <section class="mx-auto max-w-[1240px] px-6 pb-20">
            <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="mb-2 text-[32px] font-extrabold tracking-[-0.01em] sm:text-4xl">Cours à la une</h2>
                    <p class="text-[17px] text-muted">Les formations les plus suivies ce mois-ci par les habitants.</p>
                </div>
                <Link href="/cours" class="text-[15px] font-semibold text-brand-600 hover:text-brand-700">Voir tout le catalogue →</Link>
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-5.5">
                <CourseCard v-for="course in featured" :key="course.id" :course="course" compact />
            </div>
        </section>

        <section id="fonctionnement" class="border-y border-sand-300 bg-white">
            <div class="mx-auto max-w-[1240px] px-6 py-20">
                <h2 class="mb-10 text-center text-[32px] font-extrabold sm:text-4xl">Comment ça marche</h2>
                <ol class="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-6">
                    <li v-for="(step, i) in steps" :key="step.title" class="flex flex-col gap-3 rounded-[20px] bg-sand-100 p-7">
                        <span class="font-display flex size-11 items-center justify-center rounded-full font-extrabold" :class="i === 2 ? 'bg-amber-500 text-ink' : 'bg-brand-600 text-white'">{{ i + 1 }}</span>
                        <h3 class="text-xl font-bold">{{ step.title }}</h3>
                        <p class="leading-relaxed text-ink-soft">{{ step.text }}</p>
                    </li>
                </ol>
            </div>
        </section>

        <section v-if="testimonials.length" class="mx-auto max-w-[1240px] px-6 pt-20">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div class="flex flex-col gap-1">
                    <h2 class="text-[28px] font-extrabold sm:text-[32px]">Ils nous font confiance</h2>
                    <span v-if="siteRating?.average" class="flex items-center gap-2 text-ink-soft"><StarRating :model-value="siteRating.average" /> {{ String(siteRating.average).replace('.', ',') }} sur 5 · {{ siteRating.count }} avis</span>
                </div>
                <Link href="/avis" class="flex items-center gap-1.5 font-semibold text-brand-600">Tous les avis <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-6">
                <ReviewCard v-for="r in testimonials" :key="r.id" :review="r" />
            </div>
        </section>
        <section v-if="news.length" class="mx-auto max-w-[1240px] px-6 pt-20">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <h2 class="text-[28px] font-extrabold sm:text-[32px]">Actualités</h2>
                <Link href="/actualites" class="flex items-center gap-1.5 font-semibold text-brand-600">Toutes les actualités <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(300px,1fr))] gap-6">
                <Link v-for="n in news" :key="n.slug" :href="`/actualites/${n.slug}`" class="card flex flex-col gap-2 !rounded-[20px] p-5 hover:-translate-y-0.5 transition">
                    <span class="text-sm text-muted">{{ n.date }}</span>
                    <b class="text-lg leading-snug font-bold">{{ n.title }}</b>
                    <span class="text-[15px] text-ink-soft">{{ n.summary }}</span>
                </Link>
            </div>
        </section>
        <section v-if="nextEvent" id="actus" class="mx-auto max-w-[1240px] px-6 py-20">
            <div class="flex flex-wrap items-center justify-between gap-8 rounded-[28px] bg-brand-700 p-8 text-white sm:p-14">
                <div class="flex flex-[1_1_420px] flex-col gap-3">
                    <h2 class="text-[28px] leading-tight font-extrabold sm:text-[34px]">
                        Prochaine session en présentiel<template v-if="nextEvent.location"> au {{ nextEvent.location.charAt(0).toLowerCase() + nextEvent.location.slice(1) }}</template>
                    </h2>
                    <p class="text-[17px] leading-relaxed text-brand-100">
                        {{ nextEvent.title }} le {{ formatDate(nextEvent.starts_at) }}. Places limitées, inscription depuis votre espace.
                    </p>
                </div>
                <Link href="/espace" class="btn-accent px-6.5 py-4 text-base font-bold">Je m’inscris</Link>
            </div>
        </section>
    </PublicLayout>
</template>
