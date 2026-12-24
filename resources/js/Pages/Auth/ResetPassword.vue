<script setup>
import AuthCard from '@/Components/AuthCard.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ token: String, email: String });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const submit = () => form.post('/nouveau-mot-de-passe', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Nouveau mot de passe" />
    <AuthCard title="Nouveau mot de passe" subtitle="Choisissez un mot de passe d’au moins 8 caractères.">
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <div>
                <label for="email" class="field-label">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" required :aria-invalid="!!form.errors.email" />
                <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
            </div>
            <div>
                <label for="password" class="field-label">Nouveau mot de passe</label>
                <input id="password" v-model="form.password" type="password" class="field" autocomplete="new-password" required autofocus />
                <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>
            </div>
            <div>
                <label for="password_confirmation" class="field-label">Confirmation</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="field" autocomplete="new-password" required />
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="form.processing">Enregistrer le mot de passe</button>
        </form>
    </AuthCard>
</template>
