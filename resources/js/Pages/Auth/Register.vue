<script setup>
import AuthCard from '@/Components/AuthCard.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({ educationLevels: { type: Array, default: () => [] }, goalTypes: { type: Object, default: () => ({}) } });
const form = useForm({ account: 'student', education_level_id: '', goal_type: '', goal: '', name: '', email: '', phone: '', whatsapp_opt_in: false, password: '', password_confirmation: '' });
const submit = () => form.post('/inscription', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Créer un compte" />
    <AuthCard title="Créer un compte" subtitle="Rejoignez la plateforme de formation de la Mairie de Pikine Nord.">
        <p v-if="!$page.props.registrationOpen" class="rounded-xl bg-amber-50 px-4 py-3 text-[15px] text-amber-700">Les inscriptions sont fermées pour le moment. Revenez bientôt ou contactez le centre multimédia de la mairie.</p>
        <form v-else class="flex flex-col gap-5" @submit.prevent="submit">
            <fieldset>
                <legend class="field-label">Je suis</legend>
                <div class="grid grid-cols-2 gap-2.5">
                    <label
                        v-for="opt in [{ v: 'student', l: 'Élève, étudiant ou apprenant' }, { v: 'parent', l: 'Parent d’élève' }]"
                        :key="opt.v"
                        class="flex min-h-12 cursor-pointer items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-[15px] font-medium"
                        :class="form.account === opt.v ? 'border-brand-600 bg-brand-50' : 'border-sand-300'"
                    >
                        <input v-model="form.account" type="radio" :value="opt.v" class="size-[18px] accent-brand-600" /> {{ opt.l }}
                    </label>
                </div>
            </fieldset>
            <template v-if="form.account === 'student'">
                <div>
                    <label for="level" class="field-label">Mon niveau <span class="font-normal text-muted">(facultatif)</span></label>
                    <select id="level" v-model="form.education_level_id" class="field">
                        <option value="">Je ne sais pas encore</option>
                        <option v-for="l in educationLevels" :key="l.id" :value="l.id">{{ l.name }}</option>
                    </select>
                    <p v-if="form.errors.education_level_id" class="field-error">{{ form.errors.education_level_id }}</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-[180px_1fr]">
                    <div>
                        <label for="goal_type" class="field-label">Mon objectif</label>
                        <select id="goal_type" v-model="form.goal_type" class="field">
                            <option value="">Plus tard</option>
                            <option v-for="(label, key) in goalTypes" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div v-if="form.goal_type">
                        <label for="goal" class="field-label">{{ form.goal_type === 'formation' ? 'Quelle formation ?' : 'Quel métier ?' }}</label>
                        <input id="goal" v-model="form.goal" type="text" class="field" :placeholder="form.goal_type === 'formation' ? 'Ex. : licence d’informatique' : 'Ex. : infirmière, développeur web'" />
                        <p v-if="form.errors.goal" class="field-error">{{ form.errors.goal }}</p>
                    </div>
                </div>
            </template>
            <div>
                <label for="name" class="field-label">Prénom et nom</label>
                <input id="name" v-model="form.name" type="text" class="field" autocomplete="name" required />
                <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
            </div>
            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" required />
                <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
            </div>
            <div>
                <label for="phone" class="field-label">Numéro WhatsApp <span class="font-normal text-muted">(facultatif, pour recevoir les invitations du maître)</span></label>
                <input id="phone" v-model="form.phone" type="tel" class="field" autocomplete="tel" placeholder="77 123 45 67" />
                <p v-if="form.errors.phone" class="field-error">{{ form.errors.phone }}</p>
                <label v-if="form.phone" class="mt-2 flex items-start gap-2.5 text-[15px]">
                    <input v-model="form.whatsapp_opt_in" type="checkbox" class="mt-1 size-5 accent-brand-600" />
                    <span>J’accepte de recevoir sur WhatsApp les alertes de mes classes (nouveaux devoirs, TD, cours). Je peux l’arrêter dans mon profil.</span>
                </label>
                <p v-if="form.errors.phone" class="field-error">{{ form.errors.phone }}</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="field-label">Mot de passe</label>
                    <input id="password" v-model="form.password" type="password" class="field" autocomplete="new-password" required />
                </div>
                <div>
                    <label for="password_confirmation" class="field-label">Confirmation</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="field" autocomplete="new-password" required />
                </div>
            </div>
            <p v-if="form.errors.password" class="field-error -mt-3">{{ form.errors.password }}</p>
            <button type="submit" class="btn-primary w-full" :disabled="form.processing">Créer mon compte</button>
            <p class="text-center text-[15px] text-muted">Déjà inscrit ? <Link href="/connexion" class="font-semibold text-brand-600 hover:text-brand-700">Se connecter</Link></p>
        </form>
    </AuthCard>
</template>
