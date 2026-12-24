<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import ProgressRing from '@/Components/ProgressRing.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Award, Download, GraduationCap, Mail, Route, Sparkles, Target, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    stats: Array,
    current: Object,
    courses: Array,
    assignments: Array,
    certificates: Array,
    events: Array,
    profile: { type: Object, default: () => ({ complete: true }) },
    recommended: { type: Array, default: () => [] },
    paths: { type: Array, default: () => [] },
    suggestedPaths: { type: Array, default: () => [] },
    invitations: { type: Array, default: () => [] },
    classes: { type: Array, default: () => [] },
});

const join = useForm({ code: '' });
const joinClass = () => join.post(route('classroom.join'), { preserveScroll: true });
const accept = (i) => router.post(route('invitations.accept', i.token));
const decline = (i) => router.post(route('invitations.decline', i.token), {}, { preserveScroll: true });

const user = computed(() => usePage().props.auth.user);

const weekCount = computed(() => props.assignments.filter((a) => a.this_week).length);
</script>

<template>
    <Head title="Mon espace" />
    <LearnerLayout>
        <div class="flex flex-col gap-6">
            <div>
                <h1 class="mb-1.5 text-[28px] font-extrabold sm:text-3xl">Bon retour, {{ user.first_name }}</h1>
                <p class="text-base text-muted">
                    <template v-if="weekCount">Vous avez {{ weekCount }} devoir{{ weekCount > 1 ? 's' : '' }} à rendre cette semaine.</template>
                    <template v-else-if="assignments.length">Vous avez {{ assignments.length }} devoir{{ assignments.length > 1 ? 's' : '' }} à rendre prochainement.</template>
                    <template v-else>Continuez sur votre lancée !</template>
                </p>
            </div>

            <div v-if="!profile.complete" class="flex flex-wrap items-center gap-4 rounded-[20px] border border-amber-200 bg-amber-50 p-5">
                <Target class="size-9 shrink-0 text-amber-700" aria-hidden="true" />
                <div class="flex flex-[1_1_260px] flex-col gap-0.5">
                    <b class="font-bold">Dites-nous ce que vous voulez devenir</b>
                    <span class="text-[15px] text-muted">Indiquez votre niveau et votre objectif : nous vous proposerons des cours, des TD et un parcours adaptés.</span>
                </div>
                <Link href="/espace/profil" class="btn-primary">Compléter mon profil</Link>
            </div>
            <p v-else-if="profile.goal" class="flex flex-wrap items-center gap-2 text-[15px] text-muted">
                <Target class="size-4 text-brand-600" aria-hidden="true" /> Votre objectif : <b class="font-semibold text-ink">{{ profile.goal }}</b>
                <template v-if="profile.level"> · niveau {{ profile.level }}</template>
                <Link href="/espace/profil" class="font-semibold text-brand-600 hover:text-brand-700">Modifier</Link>
            </p>

            <section v-for="i in invitations" :key="i.token" class="flex flex-wrap items-center gap-4 rounded-[20px] border border-brand-200 bg-brand-50 p-5">
                <Mail class="size-9 shrink-0 text-brand-600" aria-hidden="true" />
                <div class="flex flex-[1_1_260px] flex-col gap-0.5">
                    <b class="font-bold">{{ i.teacher ?? 'Un maître' }} vous invite dans sa classe « {{ i.course }} »</b>
                    <span class="text-[15px] text-muted">{{ i.program }}</span>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn-primary" @click="accept(i)">Rejoindre</button>
                    <button type="button" class="btn-secondary" @click="decline(i)">Refuser</button>
                </div>
            </section>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(190px,1fr))] gap-4">
                <div v-for="tile in stats" :key="tile.label" class="card flex flex-col gap-1.5 !rounded-2xl px-5 py-4.5">
                    <span class="text-sm text-muted">{{ tile.label }}</span>
                    <span class="font-display text-[30px] font-extrabold">{{ tile.value }}</span>
                    <span class="text-[13px] font-semibold text-brand-600">{{ tile.sub }}</span>
                </div>
            </div>

            <div class="flex flex-wrap items-start gap-6">
                <div class="flex min-w-0 flex-[2_1_480px] flex-col gap-6">
                    <div v-if="current" class="flex flex-wrap items-center gap-6 rounded-[20px] bg-brand-600 p-6.5 text-white">
                        <ProgressRing :value="current.percent" />
                        <div class="flex flex-[1_1_240px] flex-col gap-2">
                            <span class="text-[13px] font-semibold tracking-[.06em] text-brand-100 uppercase">Reprendre là où vous étiez</span>
                            <span class="font-display text-[22px] font-bold">{{ current.title }}</span>
                            <span v-if="current.resume" class="text-[15px] text-[#DDEFE5]">Leçon {{ current.resume.number }} · {{ current.resume.title }} · {{ current.resume.duration }}</span>
                        </div>
                        <Link :href="route('learn', current.resume ? [current.slug, current.resume.id] : current.slug)" class="btn-accent font-bold">Continuer</Link>
                    </div>
                    <div v-else class="flex flex-wrap items-center gap-5 rounded-[20px] bg-brand-600 p-6.5 text-white">
                        <GraduationCap class="size-12 text-amber-300" aria-hidden="true" />
                        <div class="flex flex-[1_1_240px] flex-col gap-1">
                            <span class="font-display text-[22px] font-bold">Choisissez votre prochaine formation</span>
                            <span class="text-[15px] text-[#DDEFE5]">Des formations gratuites et certifiantes vous attendent.</span>
                        </div>
                        <Link href="/cours" class="btn-accent font-bold">Voir le catalogue</Link>
                    </div>

                    <section class="card p-5.5">
                        <div class="mb-3.5 flex items-center justify-between">
                            <h2 class="text-[19px] font-bold">Mes cours</h2>
                            <Link href="/espace/cours" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Tout voir</Link>
                        </div>
                        <p v-if="!courses.length" class="border-t border-sand-200 py-6 text-muted">Aucun cours en cours. <Link href="/cours" class="font-semibold text-brand-600">Parcourir le catalogue</Link></p>
                        <Link
                            v-for="course in courses"
                            :key="course.slug"
                            :href="route('learn', course.slug)"
                            class="flex flex-wrap items-center gap-4 border-t border-sand-200 py-3.5 text-ink hover:bg-sand-50"
                        >
                            <img v-if="course.cover_url" :src="course.cover_url" alt="" class="size-[52px] shrink-0 rounded-[14px] object-cover" />
                            <span v-else class="size-[52px] shrink-0 rounded-[14px]" :style="{ background: course.color }" />
                            <span class="flex flex-[1_1_200px] flex-col gap-1">
                                <b class="text-[15px] font-semibold">{{ course.title }}</b>
                                <span class="text-[13px] text-muted">{{ course.meta }}</span>
                            </span>
                            <span class="flex flex-[0_1_220px] items-center gap-2.5 text-[13px] text-muted">
                                <ProgressBar :value="course.percent" :label="`Progression : ${course.title}`" />
                                {{ course.percent }}%
                            </span>
                        </Link>
                    </section>

                    <section v-if="recommended.length" class="flex flex-col gap-3.5">
                        <div class="flex items-center justify-between">
                            <h2 class="flex items-center gap-2 text-[19px] font-bold"><Sparkles class="size-5 text-amber-600" aria-hidden="true" /> Recommandé pour vous</h2>
                            <Link href="/cours" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Catalogue</Link>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <Link
                                v-for="c in recommended"
                                :key="c.slug"
                                :href="route('courses.show', c.slug)"
                                class="card card-hover flex gap-3.5 p-4 text-ink"
                            >
                                <img v-if="c.cover_url" :src="c.cover_url" alt="" class="size-16 shrink-0 rounded-[14px] object-cover" />
                                <span v-else class="size-16 shrink-0 rounded-[14px]" :style="{ background: c.color }" />
                                <span class="flex min-w-0 flex-col gap-1">
                                    <span class="self-start rounded-md bg-brand-50 px-2 py-0.5 text-xs font-semibold text-brand-700">{{ c.reason }}</span>
                                    <b class="line-clamp-2 text-[15px] font-semibold">{{ c.title }}</b>
                                    <span class="truncate text-[13px] text-muted">{{ [c.education_level, c.category, c.duration].filter(Boolean).join(' · ') }}</span>
                                </span>
                            </Link>
                        </div>
                    </section>
                </div>

                <div class="flex min-w-0 flex-[1_1_300px] flex-col gap-6">
                    <section class="card flex flex-col gap-3.5 p-5.5">
                        <h2 class="flex items-center gap-2 text-[19px] font-bold"><Users class="size-5 text-brand-600" aria-hidden="true" /> Mes classes</h2>
                        <Link v-for="c in classes" :key="c.slug" :href="route('classroom.show', c.slug)" class="flex items-center gap-3 rounded-xl bg-sand-100 p-3 text-ink hover:bg-sand-200">
                            <span class="size-10 shrink-0 rounded-xl" :style="{ background: c.color }" aria-hidden="true" />
                            <span class="flex min-w-0 flex-col"><b class="truncate font-semibold">{{ c.title }}</b><span class="truncate text-[13px] text-muted">{{ c.program }}<template v-if="c.teacher"> · {{ c.teacher }}</template></span></span>
                        </Link>
                        <form class="flex flex-col gap-2" @submit.prevent="joinClass">
                            <label for="join-code" class="text-[15px] text-muted">{{ classes.length ? 'Rejoindre une autre classe' : 'Votre maître vous a donné un code ? Rejoignez sa classe.' }}</label>
                            <div class="flex gap-2">
                                <input id="join-code" v-model="join.code" type="text" maxlength="12" class="field !py-2.5 uppercase tracking-widest" placeholder="Code" autocomplete="off" required />
                                <button type="submit" class="btn-primary" :disabled="join.processing">Rejoindre</button>
                            </div>
                            <p v-if="join.errors.code" class="field-error">{{ join.errors.code }}</p>
                        </form>
                    </section>
                    <section v-if="paths.length || suggestedPaths.length" class="card flex flex-col gap-3.5 p-5.5">
                        <div class="flex items-center justify-between">
                            <h2 class="flex items-center gap-2 text-[19px] font-bold"><Route class="size-5 text-brand-600" aria-hidden="true" /> Mes parcours</h2>
                            <Link href="/parcours" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Tout voir</Link>
                        </div>
                        <div v-for="p in paths" :key="p.slug" class="flex flex-col gap-2 rounded-xl bg-sand-100 p-3.5">
                            <div class="flex items-baseline justify-between gap-2">
                                <Link :href="`/parcours/${p.slug}`" class="font-semibold hover:text-brand-700">{{ p.title }}</Link>
                                <span class="shrink-0 text-[13px] text-muted">{{ p.done }}/{{ p.steps }}</span>
                            </div>
                            <ProgressBar :value="p.percent" :label="`Parcours : ${p.title}`" />
                            <Link v-if="p.next" :href="p.next.enrolled ? route('learn', p.next.slug) : route('courses.show', p.next.slug)" class="text-[13px] font-semibold text-brand-600 hover:text-brand-700">
                                Étape suivante : {{ p.next.title }}
                            </Link>
                            <span v-else class="text-[13px] font-semibold text-brand-600">Parcours terminé, bravo !</span>
                        </div>
                        <template v-if="!paths.length">
                            <p class="text-[15px] text-muted">Suivez un parcours pour avancer étape par étape vers votre objectif.</p>
                            <Link v-for="p in suggestedPaths" :key="p.slug" :href="`/parcours/${p.slug}`" class="flex flex-col rounded-xl border border-sand-300 p-3.5 hover:bg-sand-50">
                                <b class="font-semibold">{{ p.title }}</b>
                                <span class="text-[13px] text-muted">{{ p.steps }} étapes<template v-if="p.level"> · {{ p.level }}</template></span>
                            </Link>
                        </template>
                    </section>

                    <section class="card flex flex-col gap-3 p-5.5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[19px] font-bold">À rendre</h2>
                            <Link href="/espace/devoirs" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Tout voir</Link>
                        </div>
                        <p v-if="!assignments.length" class="text-[15px] text-muted">Aucun devoir en attente.</p>
                        <div v-for="(a, i) in assignments" :key="a.id" class="flex items-start gap-3 rounded-xl p-3" :class="i === 0 ? 'bg-amber-50' : 'bg-sand-100'">
                            <span class="rounded-lg bg-white px-2 py-1.5 text-center text-xs leading-tight font-bold">{{ a.day }}<br />{{ a.month }}</span>
                            <span class="flex flex-col gap-0.5 text-sm"><b class="font-semibold">{{ a.title }}</b><span class="text-muted">{{ a.course }}</span></span>
                        </div>
                    </section>

                    <section class="card flex flex-col gap-3 p-5.5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-[19px] font-bold">Mes certificats</h2>
                            <Link href="/espace/certificats" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Tout voir</Link>
                        </div>
                        <p v-if="!certificates.length" class="text-[15px] text-muted">Terminez un cours pour obtenir votre premier certificat.</p>
                        <div v-for="c in certificates" :key="c.code" class="flex items-center gap-3 rounded-2xl border border-[#F0D9AE] bg-[#FFFBF2] p-3.5">
                            <Award class="size-[30px] shrink-0 text-[#A8650B]" aria-hidden="true" />
                            <span class="flex flex-1 flex-col text-sm"><b class="font-semibold">{{ c.course }}</b><span class="text-muted">Obtenu le {{ c.issued_at }}</span></span>
                            <a
                                :href="route('certificates.show', c.code)"
                                class="flex size-11 items-center justify-center rounded-[10px] border border-sand-300 bg-white hover:bg-sand-50"
                                :aria-label="`Voir le certificat ${c.course}`"
                            >
                                <Download class="size-[18px] text-brand-600" aria-hidden="true" />
                            </a>
                        </div>
                    </section>

                    <section v-if="events.length" class="card flex flex-col gap-2.5 p-5.5">
                        <h2 class="mb-1 text-[19px] font-bold">Agenda</h2>
                        <div v-for="e in events" :key="e.title" class="flex gap-2.5 text-sm">
                            <span class="w-2 rounded" :class="e.kind === 'live' ? 'bg-brand-600' : 'bg-amber-500'" />
                            <span><b class="font-semibold">{{ e.title }}</b> · {{ e.when }}</span>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </LearnerLayout>
</template>
