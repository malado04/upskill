<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Megaphone, MessageSquare, Users, Video } from 'lucide-vue-next';

defineProps({ course: Object, work: Array, announcements: Array, lives: { type: Array, default: () => [] } });

const statusClass = (w) =>
    w.done ? 'bg-brand-50 text-brand-700' : w.status === 'En retard' ? 'bg-[#FBE1D9] text-[#A33A1C]' : 'bg-amber-100 text-amber-700';
</script>

<template>
    <Head :title="course.title" />
    <LearnerLayout>
        <div class="flex flex-col gap-6">
            <section class="relative overflow-hidden rounded-[22px] p-7 text-white" :style="{ background: '#0E6B4D' }">
                <div class="relative flex flex-wrap items-end gap-5">
                    <div class="flex min-w-0 flex-[1_1_320px] flex-col gap-1.5">
                        <span class="text-[13px] font-semibold tracking-[.06em] text-brand-100 uppercase">{{ course.program }}<template v-if="course.period"> · {{ course.period }}</template></span>
                        <h1 class="font-display text-[28px] font-extrabold">{{ course.title }}</h1>
                        <p class="text-[15px] text-[#DDEFE5]">{{ course.summary }}</p>
                        <span class="mt-1 flex flex-wrap items-center gap-4 text-sm text-[#DDEFE5]">
                            <span v-if="course.teacher">Maître : <b class="text-white">{{ course.teacher.name }}</b></span>
                            <span class="flex items-center gap-1.5"><Users class="size-4" aria-hidden="true" /> {{ course.classmates }} élève(s)</span>
                        </span>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <Link :href="route('learn', course.slug)" class="btn-accent font-bold">Ouvrir le cours</Link>
                        <Link v-if="course.teacher" :href="`/espace/messages?avec=${course.teacher.id}`" class="flex min-h-12 items-center gap-2 rounded-xl bg-white/10 px-4 font-semibold text-white hover:bg-white/20">
                            <MessageSquare class="size-4" aria-hidden="true" /> Écrire au maître
                        </Link>
                    </div>
                </div>
                <div class="relative mt-5 flex max-w-md items-center gap-3 text-sm text-[#DDEFE5]"><ProgressBar :value="course.percent" label="Progression dans le cours" /> {{ course.percent }}%</div>
            </section>

            <section v-if="lives.length" class="card flex flex-col gap-3 !rounded-[18px] p-5">
                <h2 class="flex items-center gap-2 text-[19px] font-bold"><Video class="size-5 text-brand-600" aria-hidden="true" /> Classe en visio</h2>
                <div v-for="l in lives" :key="l.id" class="flex flex-wrap items-center gap-4 rounded-xl bg-sand-100 p-4">
                    <span class="flex min-w-[220px] flex-1 flex-col gap-0.5">
                        <b class="font-semibold">{{ l.title }}</b>
                        <span class="text-sm text-muted">{{ l.when }} · {{ l.duration }} min<template v-if="l.host"> · avec {{ l.host }}</template></span>
                        <span v-if="l.notes" class="text-sm text-ink-soft">{{ l.notes }}</span>
                    </span>
                    <a v-if="l.state === 'ouverte'" :href="l.join_url" class="btn-primary">Rejoindre la visio</a>
                    <span v-else class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-700">Ouvre 15 min avant</span>
                </div>
            </section>

            <div class="flex flex-wrap items-start gap-6">
                <section class="flex min-w-0 flex-[2_1_480px] flex-col gap-4">
                    <h2 class="flex items-center gap-2 text-[19px] font-bold"><Megaphone class="size-5 text-brand-600" aria-hidden="true" /> Annonces</h2>
                    <p v-if="!announcements.length" class="card p-6 text-muted">Le maître n’a encore rien annoncé.</p>
                    <article v-for="a in announcements" :key="a.id" class="card flex flex-col gap-1.5 !rounded-[18px] p-5">
                        <span class="text-sm text-muted"><b class="font-semibold text-ink">{{ a.author }}</b> · {{ a.when }}</span>
                        <p class="text-[15px] whitespace-pre-line">{{ a.body }}</p>
                    </article>
                </section>

                <section class="card flex min-w-0 flex-[1_1_320px] flex-col gap-3 !rounded-[18px] p-5">
                    <h2 class="flex items-center gap-2 text-[19px] font-bold"><Clock class="size-5 text-amber-600" aria-hidden="true" /> Travaux et dates limites</h2>
                    <p v-if="!work.length" class="text-[15px] text-muted">Rien à rendre pour l’instant.</p>
                    <Link v-for="w in work" :key="w.key" :href="w.href" class="flex items-start gap-3 rounded-xl bg-sand-100 p-3 text-ink hover:bg-sand-200">
                        <CheckCircle2 v-if="w.done" class="mt-0.5 size-5 shrink-0 text-brand-600" aria-hidden="true" />
                        <span v-else class="mt-0.5 size-5 shrink-0 rounded-full border-2 border-[#C9C4B5]" aria-hidden="true" />
                        <span class="flex min-w-0 flex-1 flex-col gap-0.5 text-sm">
                            <span><span class="mr-1.5 text-xs font-bold text-amber-700">{{ w.label }}</span><b class="font-semibold">{{ w.title }}</b></span>
                            <span v-if="w.due" class="text-muted">Avant le {{ w.due }}</span>
                        </span>
                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="statusClass(w)">{{ w.status }}</span>
                    </Link>
                </section>
            </div>
        </div>
    </LearnerLayout>
</template>
