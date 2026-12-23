<script setup>
import LearnerLayout from '@/Layouts/LearnerLayout.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, BookOpen, Download, Lock, Maximize2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({ book: Object, canRead: Boolean, readUrl: String });
const page = usePage();
const Layout = computed(() => (page.props.auth.user ? LearnerLayout : PublicLayout));
const reading = ref(false);
</script>

<template>
    <Head :title="book.title" />
    <component :is="Layout">
        <div class="flex flex-col gap-6" :class="!$page.props.auth.user && 'mx-auto w-full max-w-[1100px] px-6 py-12'">
            <Link href="/livres" class="flex items-center gap-1.5 self-start text-sm font-semibold text-brand-600"><ArrowLeft class="size-4" aria-hidden="true" /> Bibliothèque</Link>
            <div class="flex flex-wrap items-start gap-8">
                <img v-if="book.cover_url" :src="book.cover_url" :alt="`Couverture de ${book.title}`" class="aspect-[3/4] w-[200px] rounded-xl object-cover shadow-[var(--shadow-card)]" />
                <span v-else class="flex aspect-[3/4] w-[200px] flex-col justify-between rounded-xl p-5 shadow-[var(--shadow-card)]" :style="{ background: book.color }">
                    <BookOpen class="size-8 text-ink/70" aria-hidden="true" />
                    <span class="font-display text-xl leading-tight font-extrabold text-ink">{{ book.title }}</span>
                </span>
                <div class="flex min-w-[260px] flex-1 flex-col gap-3">
                    <span class="text-sm font-semibold text-brand-600">{{ [book.category, book.level].filter(Boolean).join(' · ') }}</span>
                    <h1 class="text-[30px] leading-tight font-extrabold">{{ book.title }}</h1>
                    <p v-if="book.author" class="text-lg text-ink-soft">{{ book.author }}</p>
                    <p v-if="book.summary" class="whitespace-pre-line text-[16px] leading-relaxed text-ink-soft">{{ book.summary }}</p>
                    <p class="text-sm text-muted">
                        <template v-if="book.pages">{{ book.pages }} pages · </template><template v-if="book.size">{{ book.size }} · </template>{{ book.reads }} lecture{{ book.reads > 1 ? 's' : '' }}<template v-if="book.license"> · {{ book.license }}</template>
                    </p>
                    <div v-if="canRead && book.has_file" class="flex flex-wrap gap-3">
                        <button type="button" class="btn-primary" @click="reading = true"><BookOpen class="size-4" aria-hidden="true" /> Lire en ligne</button>
                        <a :href="readUrl" target="_blank" rel="noopener" class="btn-secondary"><Maximize2 class="size-4" aria-hidden="true" /> Plein écran</a>
                        <a v-if="book.downloadable" :href="`${readUrl}?telecharger=1`" class="btn-secondary"><Download class="size-4" aria-hidden="true" /> Télécharger</a>
                    </div>
                    <div v-else-if="!$page.props.auth.user" class="flex flex-wrap items-center gap-3 rounded-xl bg-sand-100 p-4">
                        <Lock class="size-5 text-muted" aria-hidden="true" />
                        <span class="flex-1 text-[15px]">Créez un compte gratuit pour lire ce livre.</span>
                        <Link href="/inscription" class="btn-primary">Créer un compte</Link>
                        <Link href="/connexion" class="btn-secondary">Se connecter</Link>
                    </div>
                    <p v-else-if="book.course" class="rounded-xl bg-sand-100 p-4 text-[15px]">
                        Ce livre accompagne le cours <Link :href="`/cours/${book.course_slug}`" class="font-semibold text-brand-600">« {{ book.course }} »</Link> : inscrivez-vous au cours pour le lire.
                    </p>
                </div>
            </div>
            <section v-if="reading" class="card overflow-hidden !rounded-[18px]">
                <iframe :src="readUrl" :title="`Lecture : ${book.title}`" class="h-[80vh] w-full border-0" />
            </section>
        </div>
    </component>
</template>
