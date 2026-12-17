<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ profile: Object, isStudent: Boolean, cycles: { type: Array, default: () => [] } });

const form = useForm({ ...props.profile, grade_id: props.profile.grade_id ?? '', current_password: '', password: '', password_confirmation: '' });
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
                <div v-if="isStudent">
                    <label for="grade" class="field-label">Ma classe</label>
                    <select id="grade" v-model="form.grade_id" class="field">
                        <option value="">Formation pour adultes ou autre</option>
                        <optgroup v-for="c in cycles.filter((c) => c.grades.length)" :key="c.id" :label="c.name">
                            <option v-for="g in c.grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                        </optgroup>
                    </select>
                    <p v-if="form.errors.grade_id" class="field-error">{{ form.errors.grade_id }}</p>
                </div>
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
