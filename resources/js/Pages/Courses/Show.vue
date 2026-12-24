<script setup>
import ProgressBar from '@/Components/ProgressBar.vue';
import ReviewCard from '@/Components/ReviewCard.vue';
import ReviewForm from '@/Components/ReviewForm.vue';
import ReviewSummary from '@/Components/ReviewSummary.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Award, BookOpen, CirclePlay, Clock, FileQuestion, Signal, Star, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({ course: Object, enrolled: Boolean, progress: Number, pendingPayment: { type: String, default: null }, reviews: Object });

const page = usePage();
const user = computed(() => page.props.auth.user);
const form = useForm({});

const enroll = () => form.post(route('courses.enroll', props.course.slug));
</script>

<template>
    <Head :title="course.title" />
    <PublicLayout>
        <section class="bg-brand-900 text-white">
            <div class="mx-auto flex max-w-[1240px] flex-wrap items-start gap-10 px-6 py-12">
                <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-4">
                    <nav aria-label="Fil d’Ariane" class="text-sm text-[#93A59C]">
                        <Link href="/" class="hover:text-white">Accueil</Link> / <Link href="/cours" class="hover:text-white">Cours</Link> / {{ course.category }}
                    </nav>
                    <span v-if="course.status !== 'published'" class="self-start rounded-lg bg-amber-300 px-2.5 py-1 text-xs font-semibold text-ink">Aperçu : ce cours n’est pas encore publié</span>
                    <span class="self-start rounded-lg px-2.5 py-1 text-xs font-semibold text-ink" :style="{ background: course.color }">{{ course.category }}</span>
                    <h1 class="text-[32px] leading-tight font-extrabold sm:text-[42px]">{{ course.title }}</h1>
                    <p class="max-w-[640px] text-lg leading-relaxed text-[#C9D3CE]">{{ course.summary }}</p>
                    <ul class="mt-2 flex flex-wrap gap-x-6 gap-y-2 text-[15px] text-[#C9D3CE]">
                        <li v-if="course.rating" class="flex items-center gap-1.5"><Star class="size-4 fill-amber-300 text-amber-300" aria-hidden="true" /> <a href="#avis" class="text-white underline-offset-2 hover:underline">{{ course.rating }} ({{ reviews.summary.count }} avis)</a></li>
                        <li class="flex items-center gap-1.5"><Users class="size-4" aria-hidden="true" /> {{ course.students }} apprenants</li>
                        <li class="flex items-center gap-1.5"><Signal class="size-4" aria-hidden="true" /> {{ course.level }}</li>
                        <li class="flex items-center gap-1.5"><Clock class="size-4" aria-hidden="true" /> {{ course.duration }}</li>
                    </ul>
                    <p v-if="course.instructor" class="mt-1 flex items-center gap-2.5 text-[15px]">
                        <span class="flex size-9 items-center justify-center rounded-full bg-amber-100 text-sm font-bold text-amber-700">{{ course.instructor_initials }}</span>
                        Formateur : <b>{{ course.instructor }}</b>
                    </p>
                </div>

                <div class="w-full overflow-hidden rounded-[20px] bg-white text-ink shadow-[var(--shadow-card)] md:w-[340px]">
                    <img v-if="course.cover_url" :src="course.cover_url" :alt="`Illustration du cours ${course.title}`" class="aspect-[16/9] w-full object-cover" />
                    <div v-else class="aspect-[16/9] w-full" :style="{ background: course.color }" />
                    <div class="p-6">
                    <div class="font-display text-[28px] font-extrabold text-brand-600">{{ course.price }}</div>
                    <template v-if="enrolled">
                        <div class="mt-4 mb-2 flex justify-between text-sm"><span class="text-muted">Votre progression</span><b>{{ progress }} %</b></div>
                        <ProgressBar :value="progress" />
                        <Link :href="route('learn', course.slug)" class="btn-primary mt-5 w-full">{{ progress > 0 ? 'Reprendre le cours' : 'Commencer le cours' }}</Link>
                    </template>
                    <template v-else-if="user && pendingPayment">
                        <p class="mt-3 text-[15px] text-muted">Votre demande de paiement est enregistrée. Le cours s’ouvrira dès que le paiement sera confirmé.</p>
                        <Link :href="route('payments.show', pendingPayment)" class="btn-primary mt-4 w-full">Voir comment payer</Link>
                    </template>
                    <template v-else-if="user">
                        <button type="button" class="btn-primary mt-5 w-full" :disabled="form.processing" @click="enroll">{{ course.is_free ? 'S’inscrire à ce cours' : 'Acheter ce cours' }}</button>
                        <p v-if="!course.is_free" class="mt-2 text-center text-sm text-muted">Paiement au centre multimédia, en ligne bientôt.</p>
                    </template>
                    <template v-else>
                        <Link href="/inscription" class="btn-primary mt-5 w-full">Créer un compte pour s’inscrire</Link>
                        <Link href="/connexion" class="btn-secondary mt-2.5 w-full">J’ai déjà un compte</Link>
                    </template>
                    <ul class="mt-5 flex flex-col gap-2.5 border-t border-sand-200 pt-5 text-[15px] text-ink-soft">
                        <li class="flex items-center gap-2.5"><BookOpen class="size-[18px] text-brand-600" aria-hidden="true" /> {{ course.lessons_count }} leçons</li>
                        <li class="flex items-center gap-2.5"><Clock class="size-[18px] text-brand-600" aria-hidden="true" /> {{ course.duration }} de contenu</li>
                        <li v-if="course.has_certificate" class="flex items-center gap-2.5">
                            <Award class="size-[18px] text-brand-600" aria-hidden="true" /> Certificat de la Mairie
                        </li>
                    </ul>
                    </div>
                </div>
            </div>
        </section>

        <div class="mx-auto flex max-w-[1240px] flex-wrap gap-10 px-6 py-12">
            <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-8">
                <section v-if="course.description">
                    <h2 class="mb-3 text-2xl font-extrabold">À propos de ce cours</h2>
                    <p class="text-[17px] leading-relaxed whitespace-pre-line text-ink-soft">{{ course.description }}</p>
                </section>
                <section>
                    <h2 class="mb-4 text-2xl font-extrabold">Programme</h2>
                    <div class="flex flex-col gap-4">
                        <div v-for="(module, i) in course.modules" :key="module.id" class="card overflow-hidden !rounded-2xl">
                            <div class="flex justify-between bg-sand-50 px-5 py-3.5 font-semibold">
                                <span>{{ i + 1 }} · {{ module.title }}</span>
                                <span class="text-sm font-medium text-muted">{{ module.lessons.length }} leçons</span>
                            </div>
                            <ul>
                                <li v-for="lesson in module.lessons" :key="lesson.id" class="flex items-center gap-3 border-t border-sand-200 px-5 py-3 text-[15px]">
                                    <FileQuestion v-if="lesson.type === 'quiz'" class="size-[18px] text-amber-500" aria-hidden="true" />
                                    <CirclePlay v-else class="size-[18px] text-brand-600" aria-hidden="true" />
                                    <span class="flex-1">{{ lesson.title }}</span>
                                    <span class="text-sm text-muted">{{ lesson.duration }}</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>
                <section id="avis" class="flex flex-col gap-5">
                    <h2 class="text-2xl font-extrabold">Avis des élèves</h2>
                    <div v-if="reviews.summary.count" class="card !rounded-2xl p-6"><ReviewSummary :summary="reviews.summary" /></div>
                    <ReviewForm v-if="enrolled" :action="route('reviews.course.store', course.slug)" :mine="reviews.mine" placeholder="Qu’avez-vous pensé de ce cours ? Le maître, les exercices, le rythme…" />
                    <p v-else class="text-[15px] text-muted">Seuls les élèves inscrits à ce cours peuvent donner leur avis.</p>
                    <p v-if="!reviews.items.length" class="text-[15px] text-muted">Pas encore d’avis sur ce cours.</p>
                    <div class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-4">
                        <ReviewCard v-for="r in reviews.items" :key="r.id" :review="r" />
                    </div>
                </section>
            </div>
            <aside v-if="course.has_certificate" class="w-full md:w-[340px]">
                <div class="flex items-start gap-3.5 rounded-2xl bg-amber-100 p-5">
                    <Award class="mt-0.5 size-7 shrink-0 text-amber-700" aria-hidden="true" />
                    <p class="text-[15px] leading-relaxed text-[#5C3705]">
                        <b>Certificat inclus.</b> Il est délivré automatiquement dès que toutes les leçons et tous les quiz sont terminés.
                    </p>
                </div>
            </aside>
        </div>
    </PublicLayout>
</template>
