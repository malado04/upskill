<script setup>
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { BadgeCheck, SearchX, ShieldCheck } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({ code: String, result: { type: Object, default: null } });
const input = ref(props.code ?? '');
const check = () => input.value.trim() && router.get(route('certificates.verify', input.value.trim().toUpperCase()));
</script>

<template>
    <Head title="Vérifier un certificat" />
    <PublicLayout>
        <section class="mx-auto flex max-w-[680px] flex-col gap-6 px-6 py-16">
            <div class="flex flex-col gap-2">
                <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-50"><ShieldCheck class="size-7 text-brand-600" aria-hidden="true" /></span>
                <h1 class="text-[32px] font-extrabold sm:text-4xl">Vérifier un certificat</h1>
                <p class="text-lg text-ink-soft">Entrez le numéro imprimé sur le certificat (par exemple PN-AB12CD34) pour savoir s’il a bien été délivré par LMS Pikine Nord.</p>
            </div>
            <form class="flex flex-wrap gap-3" @submit.prevent="check">
                <label for="code" class="sr-only">Numéro du certificat</label>
                <input id="code" v-model="input" class="field min-w-[220px] flex-1 font-display text-lg tracking-[.08em] uppercase" placeholder="PN-XXXXXXXX" autocomplete="off" required />
                <button type="submit" class="btn-primary">Vérifier</button>
            </form>

            <div v-if="result?.valid" class="card flex items-start gap-4 !rounded-[20px] border-2 !border-brand-500 p-6">
                <BadgeCheck class="size-10 shrink-0 text-brand-600" aria-hidden="true" />
                <div class="flex flex-col gap-1 text-[16px]">
                    <b class="text-lg text-brand-700">Certificat authentique</b>
                    <span>Délivré à <b>{{ result.name }}</b></span>
                    <span>pour la formation <b>« {{ result.course }} »</b></span>
                    <span class="text-muted">le {{ result.issued_at }}<template v-if="result.instructor"> · formateur : {{ result.instructor }}</template> · n° {{ code }}</span>
                </div>
            </div>
            <div v-else-if="result && !result.valid" class="card flex items-start gap-4 !rounded-[20px] border-2 !border-[#E3A08C] p-6">
                <SearchX class="size-10 shrink-0 text-[#B3261E]" aria-hidden="true" />
                <div class="flex flex-col gap-1">
                    <b class="text-lg text-[#8A2A12]">Aucun certificat ne porte ce numéro</b>
                    <span class="text-ink-soft">Vérifiez l’orthographe du numéro. En cas de doute, contactez le centre multimédia de la mairie.</span>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
