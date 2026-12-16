<script setup>
import AuthCard from '@/Components/AuthCard.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
const submit = () => form.post('/inscription', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Créer un compte" />
    <AuthCard title="Créer un compte" subtitle="Rejoignez la plateforme de formation de la Mairie de Pikine Nord.">
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div>
                <label for="name" class="field-label">Prénom et nom</label>
                <input id="name" v-model="form.name" type="text" class="field" autocomplete="name" required autofocus />
                <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
            </div>
            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" required />
                <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
            </div>
            <div>
                <label for="phone" class="field-label">Téléphone <span class="font-normal text-muted">(facultatif)</span></label>
                <input id="phone" v-model="form.phone" type="tel" class="field" autocomplete="tel" />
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
