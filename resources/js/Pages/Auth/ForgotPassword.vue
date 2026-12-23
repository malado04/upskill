<script setup>
import AuthCard from '@/Components/AuthCard.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '' });
const submit = () => form.post('/mot-de-passe-oublie');
</script>

<template>
    <Head title="Mot de passe oublié" />
    <AuthCard title="Mot de passe oublié" subtitle="Entrez l’adresse e-mail de votre compte : nous vous envoyons un lien pour choisir un nouveau mot de passe.">
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" required autofocus :aria-invalid="!!form.errors.email" />
                <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="form.processing">Recevoir le lien</button>
            <p class="text-center text-[15px] text-muted">Pas d’adresse e-mail ? Demandez au centre multimédia de la mairie de vous aider.</p>
            <p class="text-center text-[15px]"><Link href="/connexion" class="font-semibold text-brand-600 hover:text-brand-700">Retour à la connexion</Link></p>
        </form>
    </AuthCard>
</template>
