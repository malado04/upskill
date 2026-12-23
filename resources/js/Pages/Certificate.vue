<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, Printer } from 'lucide-vue-next';

defineProps({ certificate: Object });
const print = () => window.print();
</script>

<template>
    <Head :title="`Certificat · ${certificate.course}`" />
    <div class="min-h-screen bg-sand-100 px-5 py-8 print:bg-white print:p-0">
        <div class="mx-auto mb-5 flex max-w-[900px] justify-between print:hidden">
            <Link href="/espace" class="btn-secondary"><ChevronLeft class="size-4" aria-hidden="true" /> Mon espace</Link>
            <button type="button" class="btn-primary" @click="print"><Printer class="size-4" aria-hidden="true" /> Imprimer ou enregistrer en PDF</button>
        </div>
        <article class="mx-auto flex max-w-[900px] flex-col items-center gap-6 rounded-[28px] border-[10px] border-brand-600 bg-white px-8 py-14 text-center sm:px-16">
            <BrandLogo subtitle="Mairie de Pikine Nord" />
            <p class="text-sm font-semibold tracking-[.2em] text-muted uppercase">Certificat de réussite</p>
            <p class="text-lg text-ink-soft">Ce certificat est décerné à</p>
            <h1 class="text-[38px] leading-tight font-extrabold text-brand-700 sm:text-5xl">{{ certificate.name }}</h1>
            <p class="max-w-xl text-lg leading-relaxed text-ink-soft">
                pour avoir suivi avec succès la formation <b class="text-ink">« {{ certificate.course }} »</b> sur la plateforme LMS Pikine Nord.
            </p>
            <div class="mt-6 grid w-full grid-cols-1 gap-6 border-t border-sand-300 pt-6 text-sm sm:grid-cols-3">
                <div><div class="text-muted">Délivré le</div><div class="font-semibold">{{ certificate.issued_at }}</div></div>
                <div><div class="text-muted">Formateur</div><div class="font-semibold">{{ certificate.instructor ?? '—' }}</div></div>
                <div><div class="text-muted">N° de certificat</div><div class="font-semibold">{{ certificate.code }}</div></div>
            </div>
            <p class="text-xs text-muted">Vérifier l’authenticité : {{ certificate.verify_url }}</p>
        </article>
    </div>
</template>
