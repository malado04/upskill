<script setup>
import AuthCard from '@/Components/AuthCard.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post('/connexion', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Connexion" />
    <AuthCard title="Bon retour parmi nous" subtitle="Connectez-vous pour reprendre vos formations.">
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" required autofocus :aria-invalid="!!form.errors.email" />
                <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
            </div>
            <div>
                <div class="flex items-baseline justify-between gap-3">
                    <label for="password" class="field-label">Mot de passe</label>
                    <Link href="/mot-de-passe-oublie" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Mot de passe oublié ?</Link>
                </div>
                <input id="password" v-model="form.password" type="password" class="field" autocomplete="current-password" required />
                <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>
            </div>
            <label class="flex items-center gap-2.5 text-[15px]"><input v-model="form.remember" type="checkbox" class="size-[18px] accent-brand-600" /> Rester connecté</label>
            <button type="submit" class="btn-primary w-full" :disabled="form.processing">Se connecter</button>
            <p class="text-center text-[15px] text-muted">Pas encore de compte ? <Link href="/inscription" class="font-semibold text-brand-600 hover:text-brand-700">Créer un compte</Link></p>
        </form>
    </AuthCard>
</template>
