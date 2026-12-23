<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Mail } from 'lucide-vue-next';

const props = defineProps({ invitation: Object });
const accept = () => router.post(route('invitations.accept', props.invitation.token));
const decline = () => router.post(route('invitations.decline', props.invitation.token));
</script>

<template>
    <Head title="Invitation dans une classe" />
    <LearnerLayout>
        <div class="card mx-auto flex w-full max-w-xl flex-col gap-5 !rounded-[22px] p-8">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-50"><Mail class="size-7 text-brand-600" aria-hidden="true" /></span>
            <div class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-brand-600">{{ invitation.course.program }}<template v-if="invitation.course.period"> · {{ invitation.course.period }}</template></span>
                <h1 class="text-2xl font-extrabold">{{ invitation.course.title }}</h1>
                <p class="text-muted">{{ invitation.course.summary }}</p>
                <p v-if="invitation.teacher" class="text-[15px]"><b class="font-semibold">{{ invitation.teacher }}</b> vous invite à rejoindre sa classe.</p>
            </div>
            <template v-if="!invitation.mine">
                <p class="rounded-xl bg-amber-50 px-4 py-3 text-[15px] text-amber-700">Cette invitation a été envoyée à {{ invitation.email }}. Connectez-vous avec ce compte pour l’accepter.</p>
            </template>
            <template v-else-if="invitation.status === 'pending'">
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="btn-primary" @click="accept">Rejoindre la classe</button>
                    <button type="button" class="btn-secondary" @click="decline">Refuser</button>
                </div>
            </template>
            <p v-else class="rounded-xl bg-sand-100 px-4 py-3 text-[15px] text-muted">
                Vous avez refusé cette invitation. Demandez au maître de vous inviter à nouveau, ou utilisez le code de la classe.
            </p>
            <Link href="/espace" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Retour à mon espace</Link>
        </div>
    </LearnerLayout>
</template>
