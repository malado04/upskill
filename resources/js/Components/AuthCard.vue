<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import { Link } from '@inertiajs/vue3';

defineProps({ title: String, subtitle: String });
</script>

<template>
    <div class="flex min-h-screen">
        <div class="relative hidden flex-1 overflow-hidden bg-brand-600 p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <svg class="absolute inset-0 size-full" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <g fill="none" stroke="#2C8A69" stroke-width="1.5"><circle cx="330" cy="70" r="60" /><circle cx="330" cy="70" r="100" /><circle cx="330" cy="70" r="140" /><circle cx="330" cy="70" r="180" /><circle cx="330" cy="70" r="220" /><circle cx="330" cy="70" r="260" /></g>
            </svg>
            <Link href="/" class="relative"><BrandLogo dark subtitle="Formation en ligne · Mairie" /></Link>
            <div class="relative max-w-md">
                <p class="font-display text-[40px] leading-tight font-extrabold">Apprenez un métier, à votre rythme.</p>
                <p class="mt-4 text-lg text-brand-100">Des formations gratuites et certifiantes proposées par la Mairie de Pikine Nord.</p>
            </div>
        </div>
        <div class="flex flex-1 items-center justify-center bg-sand-100 px-5 py-12">
            <div class="w-full max-w-[440px]">
                <Link href="/" class="mb-8 inline-block lg:hidden"><BrandLogo /></Link>
                <h1 class="text-[30px] font-extrabold">{{ title }}</h1>
                <p class="mt-2 mb-7 text-muted">{{ subtitle }}</p>
                <slot />
            </div>
        </div>
    </div>
</template>
