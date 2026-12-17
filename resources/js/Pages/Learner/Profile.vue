<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    isStudent: Boolean,
    educationLevels: { type: Array, default: () => [] },
    goalTypes: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
});

const form = useForm({
    ...props.profile,
    education_level_id: props.profile.education_level_id ?? '',
    goal_type: props.profile.goal_type ?? '',
    goal: props.profile.goal ?? '',
    interests: props.profile.interests ?? [],
    current_password: '',
    password: '',
    password_confirmation: '',
});
const submit = () => form.put('/espace/profil', { preserveScroll: true, onSuccess: () => form.reset('current_password', 'password', 'password_confirmation') });
</script>

<template>
    <Head title="Mon profil" />
    <LearnerLayout>
        <form class="flex max-w-2xl flex-col gap-6" @submit.prevent="submit">
            <h1 class="text-[28px] font-extrabold sm:text-3xl">Mon profil</h1>
            <section class="card flex flex-col gap-5 p-6">
                <h2 class="text-lg font-bold">Mes informations</h2>
                <div>
                    <label for="name" class="field-label">Prénom et nom</label>
                    <input id="name" v-model="form.name" type="text" class="field" autocomplete="name" required />
                    <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="email" class="field-label">Adresse e-mail</label>
                        <input id="email" v-model="form.email" type="email" class="field" autocomplete="email" required />
                        <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label for="phone" class="field-label">Téléphone</label>
                        <input id="phone" v-model="form.phone" type="tel" class="field" autocomplete="tel" />
                    </div>
                </div>
            </section>
            <section v-if="isStudent" class="card flex flex-col gap-5 p-6">
                <div>
                    <h2 class="text-lg font-bold">Mon projet</h2>
                    <p class="text-sm text-muted">Ces informations servent à vous proposer des cours, des TD et des parcours adaptés.</p>
                </div>
                <div>
                    <label for="level" class="field-label">Mon niveau</label>
                    <select id="level" v-model="form.education_level_id" class="field">
                        <option value="">Non renseigné</option>
                        <option v-for="l in educationLevels" :key="l.id" :value="l.id">{{ l.name }}<template v-if="l.ages"> ({{ l.ages }})</template></option>
                    </select>
                    <p v-if="form.errors.education_level_id" class="field-error">{{ form.errors.education_level_id }}</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-[200px_1fr]">
                    <div>
                        <label for="goal_type" class="field-label">Mon objectif</label>
                        <select id="goal_type" v-model="form.goal_type" class="field">
                            <option value="">Aucun pour l’instant</option>
                            <option v-for="(label, key) in goalTypes" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="goal" class="field-label">{{ form.goal_type === 'formation' ? 'Quelle formation ?' : 'Ce que je veux devenir' }}</label>
                        <input id="goal" v-model="form.goal" type="text" class="field" :placeholder="form.goal_type === 'formation' ? 'Ex. : licence d’informatique, BFEM, CAP couture' : 'Ex. : médecin, développeuse web, entrepreneur'" />
                        <p v-if="form.errors.goal" class="field-error">{{ form.errors.goal }}</p>
                    </div>
                </div>
                <fieldset v-if="categories.length">
                    <legend class="field-label">Mes centres d’intérêt</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="c in categories"
                            :key="c.id"
                            class="flex min-h-10 cursor-pointer items-center gap-2 rounded-full border px-3.5 text-[15px]"
                            :class="form.interests.includes(c.id) ? 'border-brand-600 bg-brand-50 font-semibold' : 'border-sand-300'"
                        >
                            <input v-model="form.interests" type="checkbox" :value="c.id" class="size-4 accent-brand-600" /> {{ c.name }}
                        </label>
                    </div>
                </fieldset>
            </section>
            <section class="card flex flex-col gap-5 p-6">
                <h2 class="text-lg font-bold">Changer de mot de passe</h2>
                <div>
                    <label for="current_password" class="field-label">Mot de passe actuel</label>
                    <input id="current_password" v-model="form.current_password" type="password" class="field" autocomplete="current-password" />
                    <p v-if="form.errors.current_password" class="field-error">{{ form.errors.current_password }}</p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="password" class="field-label">Nouveau mot de passe</label>
                        <input id="password" v-model="form.password" type="password" class="field" autocomplete="new-password" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="field-label">Confirmation</label>
                        <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="field" autocomplete="new-password" />
                    </div>
                </div>
                <p v-if="form.errors.password" class="field-error -mt-3">{{ form.errors.password }}</p>
            </section>
            <button type="submit" class="btn-primary self-start" :disabled="form.processing">Enregistrer</button>
        </form>
    </LearnerLayout>
</template>
