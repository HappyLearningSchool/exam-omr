<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({ drafts: { type: Array, required: true } });
const modified = new Intl.DateTimeFormat('es', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <main class="min-h-screen bg-slate-50 px-5 py-12 text-slate-900">
        <div class="mx-auto max-w-4xl">
            <header class="mb-8 flex flex-wrap items-end justify-between gap-5">
                <div>
                    <p class="mb-2 text-sm font-semibold text-teal-700">Mis exámenes</p>
                    <h1 class="text-3xl font-bold tracking-tight">Borradores</h1>
                </div>
                <Link href="/exams/drafts/create" class="rounded-lg bg-teal-800 px-5 py-3 font-medium text-white hover:bg-teal-900">
                    + Nuevo borrador
                </Link>
            </header>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div v-if="!drafts.length" class="px-6 py-20 text-center">
                    <h2 class="text-xl font-semibold">Todavía no tienes borradores</h2>
                    <p class="mt-2 text-slate-600">Elige un curso y una asignatura. Puedes añadir las preguntas más tarde.</p>
                </div>
                <ul v-else class="divide-y divide-slate-200">
                    <li v-for="draft in drafts" :key="draft.id">
                        <Link :href="`/exams/drafts/${draft.id}/edit`"
                              class="flex items-center justify-between gap-4 p-5 hover:bg-teal-50">
                            <div>
                                <h2 class="font-semibold">{{ draft.subject }} · {{ draft.course }}</h2>
                                <p class="mt-1 text-sm text-slate-600">
                                    Borrador {{ draft.id }} · Editado
                                    <time :datetime="draft.updatedAt">{{ modified.format(new Date(draft.updatedAt)) }}</time>
                                </p>
                            </div>
                            <span class="font-semibold text-teal-800">Editar →</span>
                        </Link>
                    </li>
                </ul>
            </div>
        </div>
    </main>
</template>
