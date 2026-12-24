<script setup>
import { Star } from 'lucide-vue-next';
import { ref } from 'vue';

// Affiche une note, ou permet de la choisir quand « editable » est vrai (v-model).
const props = defineProps({
    modelValue: { type: Number, default: 0 },
    editable: { type: Boolean, default: false },
    size: { type: String, default: 'size-4' },
    label: { type: String, default: 'Note' },
});
const emit = defineEmits(['update:modelValue']);
const hover = ref(0);
const words = ['', 'Très décevant', 'Décevant', 'Correct', 'Bien', 'Excellent'];
</script>

<template>
    <span v-if="!editable" class="inline-flex items-center gap-0.5" role="img" :aria-label="`${modelValue} sur 5 étoiles`">
        <Star v-for="i in 5" :key="i" :class="[size, i <= Math.round(modelValue) ? 'fill-amber-400 text-amber-400' : 'fill-sand-200 text-sand-300']" aria-hidden="true" />
    </span>
    <fieldset v-else class="flex flex-wrap items-center gap-3">
        <legend class="field-label">{{ label }}</legend>
        <span class="inline-flex" @mouseleave="hover = 0">
            <label v-for="i in 5" :key="i" class="flex size-11 cursor-pointer items-center justify-center rounded-lg focus-within:ring-2 focus-within:ring-brand-600" @mouseenter="hover = i">
                <input type="radio" class="sr-only" name="rating" :value="i" :checked="modelValue === i" @change="emit('update:modelValue', i)" />
                <span class="sr-only">{{ i }} étoile{{ i > 1 ? 's' : '' }} : {{ words[i] }}</span>
                <Star class="size-8 transition" :class="i <= (hover || modelValue) ? 'fill-amber-400 text-amber-400' : 'fill-transparent text-sand-300'" aria-hidden="true" />
            </label>
        </span>
        <span class="text-[15px] font-semibold text-ink-soft">{{ words[hover || modelValue] }}</span>
    </fieldset>
</template>
