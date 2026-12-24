<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { CircleCheck, CircleDashed } from 'lucide-vue-next';

const props = defineProps({ settings: Object, status: Object });
const form = useForm({ ...props.settings });
const save = () => form.put(route('admin.settings.update'), { preserveScroll: true });
</script>

<template>
    <Head title="Paramètres" />
    <AdminLayout title="Paramètres" breadcrumb="Gestion">
        <form class="flex max-w-3xl flex-col gap-6" @submit.prevent="save">
            <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                <h2 class="text-lg font-bold">Coordonnées affichées sur le site</h2>
                <div><label for="s-address" class="field-label">Adresse</label><input id="s-address" v-model="form.contact_address" class="field" /></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label for="s-phone" class="field-label">Téléphone</label><input id="s-phone" v-model="form.contact_phone" class="field" /></div>
                    <div><label for="s-email" class="field-label">E-mail</label><input id="s-email" v-model="form.contact_email" class="field" /></div>
                </div>
            </section>

            <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                <h2 class="text-lg font-bold">Site public</h2>
                <div>
                    <label for="s-banner" class="field-label">Bandeau d’information <span class="font-normal text-muted">(en haut du site, vide pour le cacher)</span></label>
                    <input id="s-banner" v-model="form.banner" maxlength="300" class="field" placeholder="Ex. : Le centre multimédia est fermé du 24 au 26 décembre." />
                </div>
                <label class="flex items-center gap-2.5"><input v-model="form.registration_open" type="checkbox" class="size-5 accent-brand-600" /> Inscriptions ouvertes à tous</label>
            </section>

            <section class="card flex flex-col gap-4 !rounded-[18px] p-6">
                <h2 class="text-lg font-bold">WhatsApp et assistant IA</h2>
                <div class="max-w-[220px]">
                    <label for="s-country" class="field-label">Indicatif par défaut des numéros</label>
                    <input id="s-country" v-model="form.whatsapp_country" inputmode="numeric" class="field" />
                    <p v-if="form.errors.whatsapp_country" class="field-error">{{ form.errors.whatsapp_country }}</p>
                </div>
                <label class="flex items-center gap-2.5"><input v-model="form.ai_enabled" type="checkbox" class="size-5 accent-brand-600" /> Assistant IA activé pour les formateurs</label>
                <div class="max-w-[220px]">
                    <label for="s-budget" class="field-label">Budget IA par mois (dollars)</label>
                    <input id="s-budget" v-model="form.ai_monthly_budget_usd" type="number" min="0" step="1" class="field" />
                </div>
            </section>

            <section class="card flex flex-col gap-3 !rounded-[18px] p-6">
                <h2 class="text-lg font-bold">Services techniques</h2>
                <p class="text-sm text-muted">Ces services se règlent dans le fichier .env du serveur, pour garder les clés secrètes hors de la base de données.</p>
                <p class="flex items-center gap-2"><component :is="status.ai_key ? CircleCheck : CircleDashed" class="size-5" :class="status.ai_key ? 'text-brand-600' : 'text-muted'" aria-hidden="true" /> Clé de l’assistant IA : {{ status.ai_key ? 'configurée' : 'absente' }}</p>
                <p class="flex items-center gap-2"><component :is="status.whatsapp_api ? CircleCheck : CircleDashed" class="size-5" :class="status.whatsapp_api ? 'text-brand-600' : 'text-muted'" aria-hidden="true" /> Alertes WhatsApp automatiques : {{ status.whatsapp_api ? 'actives' : 'inactives' }}</p>
                <p class="flex items-center gap-2"><CircleCheck class="size-5 text-brand-600" aria-hidden="true" /> Envoi des e-mails : {{ status.mail }}</p>
            </section>

            <button type="submit" class="btn-primary self-start" :disabled="form.processing">Enregistrer</button>
        </form>
    </AdminLayout>
</template>
