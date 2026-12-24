<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Copy, Smartphone, Store } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({ payment: Object, contact: Object, online: Boolean });
const copied = ref(false);
const copy = async () => {
    try {
        await navigator.clipboard.writeText(props.payment.reference);
        copied.value = true;
    } catch {
        copied.value = false;
    }
};
const cancel = () => router.post(route('payments.cancel', props.payment.reference));
</script>

<template>
    <Head :title="`Paiement : ${payment.course.title}`" />
    <LearnerLayout>
        <div class="mx-auto flex w-full max-w-2xl flex-col gap-5">
            <div>
                <span class="text-sm font-semibold text-brand-600">Cours payant</span>
                <h1 class="text-[28px] font-extrabold">{{ payment.course.title }}</h1>
                <p class="text-muted">{{ payment.course.summary }}</p>
            </div>

            <section class="card flex flex-wrap items-center justify-between gap-4 !rounded-[20px] p-6">
                <div class="flex flex-col gap-1">
                    <span class="text-sm text-muted">Montant à payer</span>
                    <span class="font-display text-[32px] font-extrabold text-brand-600">{{ payment.amount }}</span>
                </div>
                <div class="flex flex-col items-start gap-1.5">
                    <span class="text-sm text-muted">Votre référence de paiement</span>
                    <span class="flex items-center gap-2">
                        <b class="font-display text-2xl tracking-[.12em]">{{ payment.reference }}</b>
                        <button type="button" class="flex min-h-10 items-center gap-1.5 rounded-lg border border-sand-300 px-3 text-sm font-semibold hover:bg-sand-50" @click="copy"><Copy class="size-4" aria-hidden="true" /> {{ copied ? 'Copiée' : 'Copier' }}</button>
                    </span>
                </div>
            </section>

            <section class="card flex flex-col gap-3 !rounded-[20px] p-6">
                <h2 class="flex items-center gap-2 text-lg font-bold"><Store class="size-5 text-brand-600" aria-hidden="true" /> Payer au centre multimédia de la mairie</h2>
                <ol class="flex list-decimal flex-col gap-1.5 pl-5 text-[15px]">
                    <li>Présentez-vous au centre avec votre référence <b>{{ payment.reference }}</b>.</li>
                    <li>Payez {{ payment.amount }} en espèces, ou par Wave ou Orange Money au numéro de la mairie indiqué au guichet.</li>
                    <li>L’agent confirme votre paiement : le cours s’ouvre aussitôt et vous recevez une notification.</li>
                </ol>
                <p class="text-sm text-muted">{{ contact.address }} · {{ contact.phone }}</p>
            </section>

            <section class="card flex items-start gap-3 !rounded-[20px] bg-sand-50 p-6">
                <Smartphone class="mt-0.5 size-5 shrink-0 text-muted" aria-hidden="true" />
                <div class="flex flex-col gap-1">
                    <h2 class="font-bold">Payer en ligne</h2>
                    <p class="text-[15px] text-muted">Le paiement en ligne par Wave, Orange Money ou carte arrive bientôt. En attendant, payez au centre.</p>
                </div>
            </section>

            <div class="flex flex-wrap gap-3">
                <Link :href="route('courses.show', payment.course.slug)" class="btn-secondary">Retour au cours</Link>
                <button type="button" class="px-3 text-sm font-semibold text-[#B3261E] hover:underline" @click="cancel">Annuler ma demande</button>
            </div>
        </div>
    </LearnerLayout>
</template>
