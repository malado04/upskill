<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ExternalLink, Mic, Video } from 'lucide-vue-next';

defineProps({ live: Object, manager: Boolean, backUrl: String });
</script>

<template>
    <Head :title="`Visio : ${live.title}`" />
    <LearnerLayout>
        <div class="flex flex-col gap-5">
            <a :href="backUrl" class="flex items-center gap-1.5 self-start text-sm font-semibold text-brand-600"><ArrowLeft class="size-4" aria-hidden="true" /> {{ live.course.title }}</a>
            <section class="flex flex-wrap items-center gap-4 rounded-[22px] bg-brand-600 p-6 text-white">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-white/15"><Video class="size-7" aria-hidden="true" /></span>
                <span class="flex min-w-0 flex-1 flex-col gap-1">
                    <h1 class="text-[26px] font-extrabold">{{ live.title }}</h1>
                    <span class="text-brand-100">{{ live.when }} · {{ live.duration }} min<template v-if="live.host"> · avec {{ live.host }}</template></span>
                </span>
                <span class="rounded-full bg-white/15 px-3 py-1 text-sm font-semibold">{{ live.state_label }}</span>
            </section>

            <p v-if="live.notes" class="card !rounded-[18px] p-5 whitespace-pre-line"><b>À préparer :</b> {{ live.notes }}</p>

            <template v-if="live.embed_url">
                <iframe :src="live.embed_url" :title="`Visio ${live.title}`" allow="camera; microphone; fullscreen; display-capture; autoplay" class="h-[70vh] min-h-[480px] w-full rounded-[18px] border border-sand-300 bg-ink" />
                <a :href="live.meeting_url" target="_blank" rel="noopener" class="flex items-center gap-1.5 self-start text-sm font-semibold text-brand-600"><ExternalLink class="size-4" aria-hidden="true" /> Ouvrir dans un nouvel onglet</a>
            </template>
            <section v-else-if="live.meeting_url" class="card flex flex-col items-start gap-4 !rounded-[18px] p-6">
                <h2 class="text-xl font-bold">La salle est ouverte</h2>
                <a :href="live.meeting_url" target="_blank" rel="noopener" class="btn-primary"><Video class="size-5" aria-hidden="true" /> {{ manager ? 'Lancer la visio' : 'Rejoindre la visio' }}</a>
                <ul class="flex flex-col gap-2 text-[15px] text-ink-soft">
                    <li class="flex gap-2"><Mic class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Autorisez la caméra et le micro quand le navigateur le demande.</li>
                    <li>Sur téléphone, l’application gratuite « Jitsi Meet » s’ouvre directement.</li>
                    <li v-if="manager">Sur {{ live.domain }}, le premier arrivé ouvre la salle en se connectant (compte Google, GitHub ou Facebook). Arrivez avant les élèves.</li>
                </ul>
            </section>
            <section v-else class="card flex flex-col gap-2 !rounded-[18px] p-6">
                <h2 class="text-xl font-bold">{{ live.state === 'terminee' ? 'Cette visio est terminée' : 'La salle n’est pas encore ouverte' }}</h2>
                <p class="text-ink-soft">{{ live.state === 'terminee' ? 'Revoyez les leçons et les travaux de la classe.' : 'Le bouton pour rejoindre apparaît 15 minutes avant le début. Revenez sur cette page à ce moment-là.' }}</p>
            </section>
        </div>
    </LearnerLayout>
</template>
