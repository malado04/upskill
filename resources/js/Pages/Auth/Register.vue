<script setup>
import AuthCard from '@/Components/AuthCard.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

import { computed } from 'vue';

const props = defineProps({ cycles: { type: Array, default: () => [] } });
const form = useForm({ account: 'student', grade_id: '', name: '', email: '', phone: '', password: '', password_confirmation: '' });
const schoolCycles = computed(() => props.cycles.filter((c) => c.grades.length));
const submit = () => form.post('/inscription', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Créer un compte" />
    <AuthCard title="Créer un compte" subtitle="Rejoignez la plateforme de formation de la Mairie de Pikine Nord.">
        <form class="flex flex-col gap-5" @submit.prevent="submit">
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
            <div v-if="form.account === 'student'">
                <label for="grade" class="field-label">Ma classe <span class="font-normal text-muted">(facultatif)</span></label>
                <select id="grade" v-model="form.grade_id" class="field">
                    <option value="">Formation pour adultes ou autre</option>
                    <optgroup v-for="c in schoolCycles" :key="c.id" :label="c.name">
                        <option v-for="g in c.grades" :key="g.id" :value="g.id">{{ g.name }}</option>
                    </optgroup>
                </select>
                <p v-if="form.errors.grade_id" class="field-error">{{ form.errors.grade_id }}</p>
            </div>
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
