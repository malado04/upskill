<script setup>
import { useForm } from '@inertiajs/vue3';

const props = defineProps({ submissionId: { type: Number, required: true }, comments: { type: Array, default: () => [] }, placeholder: { type: String, default: 'Écrire un commentaire…' } });
const form = useForm({ body: '' });
const send = () => form.post(route('submissions.comment', props.submissionId), { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <div class="flex flex-col gap-2">
        <div v-for="c in comments" :key="c.id" class="flex" :class="c.mine ? 'justify-end' : 'justify-start'">
            <div class="max-w-[85%] rounded-2xl px-3.5 py-2 text-[15px]" :class="c.mine ? 'rounded-br-md bg-brand-600 text-white' : 'rounded-bl-md bg-sand-100'">
                <span class="block text-xs font-semibold" :class="c.mine ? 'text-brand-100' : 'text-muted'">{{ c.author }}<template v-if="c.teacher"> · maître</template> · {{ c.when }}</span>
                <span class="whitespace-pre-line">{{ c.body }}</span>
            </div>
        </div>
        <form class="flex items-end gap-2" @submit.prevent="send">
            <label :for="`c-${submissionId}`" class="sr-only">Commentaire</label>
            <textarea :id="`c-${submissionId}`" v-model="form.body" rows="1" maxlength="3000" class="field min-h-11 flex-1 !py-2" :placeholder="placeholder" required />
            <button type="submit" class="btn-secondary !min-h-11 !px-4" :disabled="form.processing">Envoyer</button>
        </form>
        <p v-if="form.errors.body" class="field-error">{{ form.errors.body }}</p>
    </div>
</template>
