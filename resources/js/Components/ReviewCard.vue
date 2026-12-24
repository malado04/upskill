<script setup>
import StarRating from '@/Components/StarRating.vue';

defineProps({ review: Object });
</script>

<template>
    <article class="card flex flex-col gap-3 !rounded-[18px] p-5">
        <div class="flex items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-800">{{ review.initials }}</span>
            <span class="flex min-w-0 flex-1 flex-col"><b class="font-semibold">{{ review.author }}</b><span class="text-sm text-muted">{{ review.role }} · {{ review.date }}</span></span>
        </div>
        <StarRating :model-value="review.rating" />
        <p v-if="review.body" class="text-[15px] leading-relaxed whitespace-pre-line text-ink-soft">{{ review.body }}</p>
    </article>
</template>
