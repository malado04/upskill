<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Users } from 'lucide-vue-next';

const props = defineProps({ course: Object });
const form = useForm({ code: props.course.code });
const join = () => form.post(route('classroom.join'));
</script>

<template>
    <Head :title="`Rejoindre ${course.title}`" />
    <LearnerLayout>
        <div class="card mx-auto flex w-full max-w-xl flex-col gap-5 !rounded-[22px] p-8">
            <span class="flex size-14 items-center justify-center rounded-2xl bg-brand-50"><Users class="size-7 text-brand-600" aria-hidden="true" /></span>
            <div class="flex flex-col gap-1.5">
                <span class="text-sm font-semibold text-brand-600">{{ course.program }}<template v-if="course.period"> · {{ course.period }}</template></span>
                <h1 class="text-2xl font-extrabold">{{ course.title }}</h1>
                <p class="text-muted">{{ course.summary }}</p>
                <p v-if="course.teacher" class="text-[15px]">Classe de <b class="font-semibold">{{ course.teacher }}</b>.</p>
            </div>
            <p v-if="form.errors.code" class="field-error">{{ form.errors.code }}</p>
            <div class="flex flex-wrap gap-3">
                <button type="button" class="btn-primary" :disabled="form.processing" @click="join">Rejoindre la classe</button>
                <Link href="/espace" class="btn-secondary">Plus tard</Link>
            </div>
        </div>
    </LearnerLayout>
</template>
