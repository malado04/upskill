<script setup>
import StarRating from '@/Components/StarRating.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ action: String, mine: Object, placeholder: String });
const form = useForm({ rating: props.mine?.rating ?? 0, body: props.mine?.body ?? '' });
const submit = () => form.post(props.action, { preserveScroll: true });
</script>

<template>
    <form class="card flex flex-col gap-4 !rounded-[18px] p-5" @submit.prevent="submit">
        <h3 class="text-lg font-bold">{{ mine ? 'Modifier votre avis' : 'Donner votre avis' }}</h3>
        <p v-if="mine?.is_hidden" class="rounded-xl bg-amber-50 px-4 py-2.5 text-sm text-amber-700">Votre avis a été masqué par l’administration. Vous pouvez le modifier.</p>
        <StarRating v-model="form.rating" editable label="Votre note" />
        <p v-if="form.errors.rating" class="field-error">{{ form.errors.rating }}</p>
        <div>
            <label for="review-body" class="field-label">Votre commentaire <span class="font-normal text-muted">(facultatif)</span></label>
            <textarea id="review-body" v-model="form.body" rows="3" maxlength="1500" class="field" :placeholder="placeholder" />
        </div>
        <button type="submit" class="btn-primary self-start" :disabled="form.processing || !form.rating">{{ mine ? 'Mettre à jour' : 'Publier mon avis' }}</button>
    </form>
</template>
