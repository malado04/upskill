<script setup>
import { Link } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';

defineProps({
    course: { type: Object, required: true },
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <Link :href="route('courses.show', course.slug)" class="card card-hover flex flex-col overflow-hidden text-ink">
        <div class="relative overflow-hidden" :class="compact ? 'h-[150px]' : 'h-36'" :style="{ background: course.color }">
            <img v-if="course.cover_url" :src="course.cover_url" alt="" class="absolute inset-0 size-full object-cover" loading="lazy" />
            <svg v-else class="absolute inset-0 size-full" viewBox="0 0 300 140" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <g fill="none" stroke="#fff" stroke-opacity=".35" stroke-width="2">
                    <circle cx="250" cy="30" r="40" />
                    <circle cx="250" cy="30" r="70" />
                    <circle cx="250" cy="30" r="100" />
                </g>
            </svg>
            <span class="absolute top-3.5 left-3.5 max-w-[55%] truncate rounded-lg bg-white px-2.5 py-1 text-xs font-semibold">{{ course.category }}</span>
            <span v-if="course.program" class="absolute bottom-3.5 left-3.5 max-w-[70%] truncate rounded-lg bg-amber-300 px-2.5 py-1 text-xs font-bold text-ink">{{ course.program }}</span>
            <span v-if="course.education_level" class="absolute top-3.5 right-3.5 max-w-[45%] truncate rounded-lg bg-brand-900/85 px-2.5 py-1 text-xs font-semibold text-white">{{ course.education_level }}</span>
        </div>
        <div class="flex flex-1 flex-col gap-2.5 px-5 pt-4 pb-5">
            <h3 class="text-[17px] leading-snug font-bold">{{ course.title }}</h3>
            <p v-if="course.instructor && !compact" class="flex items-center gap-2 text-sm text-muted">
                <span class="flex size-6 items-center justify-center rounded-full bg-sand-200 text-[11px] font-bold text-ink">{{ course.instructor_initials }}</span>
                {{ course.instructor }}
            </p>
            <p class="text-sm text-muted">{{ course.lessons_count }} leçons · {{ course.duration }} · {{ course.level }}</p>
            <div class="mt-auto flex items-center justify-between border-t border-sand-200 pt-3 text-sm">
                <span v-if="course.rating" class="flex items-center gap-1.5 text-muted">
                    <Star class="size-4 fill-amber-500 text-amber-500" aria-hidden="true" />
                    {{ course.rating }}
                </span>
                <span v-else />
                <span class="font-bold text-brand-600">{{ course.price }}</span>
            </div>
        </div>
    </Link>
</template>
