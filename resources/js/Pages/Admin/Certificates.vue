<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ certificates: Array });
</script>

<template>
    <Head title="Certificats" />
    <AdminLayout title="Certificats" breadcrumb="Formation">
        <section class="card overflow-hidden !rounded-[18px]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-sand-50 text-xs font-semibold tracking-[.05em] text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">Apprenant</th>
                            <th scope="col" class="px-4 py-3.5">Cours</th>
                            <th scope="col" class="px-4 py-3.5">Délivré le</th>
                            <th scope="col" class="px-4 py-3.5">N°</th>
                            <th scope="col" class="px-4 py-3.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!certificates.length"><td colspan="5" class="px-4 py-10 text-center text-muted">Aucun certificat délivré.</td></tr>
                        <tr v-for="c in certificates" :key="c.code" class="border-t border-sand-200">
                            <th scope="row" class="px-4 py-3.5 font-semibold">{{ c.student }}</th>
                            <td class="px-4 py-3.5">{{ c.course }}</td>
                            <td class="px-4 py-3.5">{{ c.issued_at }}</td>
                            <td class="px-4 py-3.5 font-mono text-xs">{{ c.code }}</td>
                            <td class="px-4 py-3.5 text-right"><a :href="route('certificates.show', c.code)" class="font-semibold text-brand-600 hover:text-brand-700">Voir</a></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
