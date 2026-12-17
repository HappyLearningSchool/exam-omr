<script setup>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    draft: { type: Object, default: null },
    contexts: { type: Array, required: true },
});
const id = ref(props.draft?.id);
const types = {
    single_choice: 'Selección única',
    multiple_choice: 'Selección múltiple',
    true_false: 'Verdadero o falso',
    short_answer: 'Respuesta corta',
    development: 'Desarrollo o procedimiento',
};
const courses = computed(() => new Map(props.contexts.map(p => [p.course, p.courseLabel])));
const subjects = computed(() => props.contexts.filter(p => p.course === form.course));

function fields(draft) {
    return {
        course: draft?.course ?? '',
        subject: draft?.subject ?? '',
        instructions: draft?.instructions ?? '',
        date: draft?.date ?? '',
        duration: draft?.duration ?? null,
        items: (draft?.items ?? []).map(item => ({ ...item, settings: { ...item.settings } })),
    };
}

const form = useForm(fields(props.draft));
const success = ref(false);
const reviewing = ref(false);
let nextKey = 0;
const keys = new WeakMap();
function itemKey(item) {
    if (!keys.has(item)) keys.set(item, ++nextKey);
    return keys.get(item);
}

function addItem() {
    success.value = false;
    form.items.push({ prompt: '', type: 'short_answer', settings: {} });
}

function move(index, offset) {
    success.value = false;
    const [item] = form.items.splice(index, 1);
    form.items.splice(index + offset, 0, item);
    // Validation errors belong to the previous list positions.
    const errors = Object.keys(form.errors).filter(key => key.startsWith('items.'));
    if (errors.length) form.clearErrors(...errors);
}

function save() {
    success.value = false;
    const options = {
        preserveScroll: true,
        onSuccess({ props }) {
            id.value = props.draft.id;
            // Adopt the generated identities before the next edit.
            Object.assign(form, fields(props.draft));
            form.clearErrors();
            success.value = true;
        },
        onError() {
            reviewing.value = false;
        },
    };
    form.transform(data => ({
        ...data,
        items: data.items.map(item => ({
            ...item,
            ...(item.options && { options: item.options.filter(Boolean) }),
            ...(item.criteria && { criteria: item.criteria.filter(Boolean) }),
            ...(Array.isArray(item.answer) && { answer: item.answer.filter(Boolean) }),
        })),
    }));
    if (id.value) form.put(`/exams/drafts/${id.value}`, options);
    else form.post('/exams/drafts', options);
}
</script>

<template>
    <main class="min-h-screen bg-slate-50 px-4 py-8 text-slate-900">
        <div class="mx-auto max-w-4xl">
            <Link href="/exams/drafts" class="font-medium text-teal-800 hover:underline">← Mis borradores</Link>
            <h1 class="my-6 text-3xl font-bold tracking-tight">{{ id ? `Borrador ${id}` : 'Nuevo borrador' }}</h1>
            <form @submit.prevent="save" @input="success = false" @change="success = false">
                <fieldset :disabled="form.processing" class="space-y-6">
                    <section class="card grid gap-4 sm:grid-cols-2">
                        <h2 class="sm:col-span-2">Datos del examen</h2>
                        <label>Curso
                            <select v-model="form.course" name="course" required @change="form.subject = ''">
                                <option disabled value="">Selecciona un curso</option>
                                <option v-for="[code, label] in courses" :key="code" :value="code">{{ label }}</option>
                            </select>
                        </label>
                        <label>Asignatura
                            <select v-model="form.subject" name="subject" :disabled="!form.course" required>
                                <option disabled value="">Selecciona una asignatura</option>
                                <option v-for="pair in subjects" :key="pair.subject" :value="pair.subject">{{ pair.subjectLabel }}</option>
                            </select>
                        </label>
                        <label>Fecha (opcional)<input v-model="form.date" name="date" type="date"></label>
                        <label>Duración en minutos (opcional)<input v-model.number="form.duration" name="duration" type="number" step="any"></label>
                        <label class="sm:col-span-2">Instrucciones
                            <textarea v-model="form.instructions" name="instructions" rows="3" />
                        </label>
                    </section>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2>Preguntas ({{ form.items.length }})</h2>
                        <button v-if="form.items.length" type="button" @click="reviewing = !reviewing">
                            {{ reviewing ? 'Volver a editar' : 'Revisar orden' }}
                        </button>
                    </div>
                    <p v-if="!form.items.length" class="text-slate-600">Puedes guardar el borrador sin preguntas y completarlo después.</p>
                    <article v-for="(item, i) in form.items" :key="itemKey(item)" data-test="item" class="card space-y-4">
                        <header class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-semibold text-teal-800">Pregunta {{ i + 1 }}</h3>
                            <div class="flex gap-2">
                                <button type="button" data-test="move-up" :disabled="!i" @click="move(i, -1)">↑ Subir</button>
                                <button type="button" :disabled="i === form.items.length - 1" @click="move(i, 1)">↓ Bajar</button>
                            </div>
                        </header>
                        <div v-if="reviewing">
                            <p class="whitespace-pre-wrap">{{ item.prompt || 'Sin enunciado' }}</p>
                            <p class="mt-2 text-sm text-slate-600">{{ types[item.type] ?? item.type }} · {{ item.points ?? '—' }} puntos</p>
                        </div>
                        <div v-else class="grid gap-4 sm:grid-cols-2">
                            <label class="sm:col-span-2">Enunciado
                                <textarea v-model="item.prompt" :name="`items.${i}.prompt`" rows="2" />
                            </label>
                            <label>Tipo
                                <select v-model="item.type" :name="`items.${i}.type`">
                                    <option v-for="(label, code) in types" :key="code" :value="code">{{ label }}</option>
                                </select>
                            </label>
                            <label>Dificultad
                                <select v-model="item.difficulty">
                                    <option :value="null">Sin indicar</option>
                                    <option value="easy">Fácil</option><option value="medium">Media</option><option value="hard">Difícil</option>
                                </select>
                            </label>
                            <label>Puntos sugeridos<input v-model.number="item.suggestedPoints" type="number" step="any"></label>
                            <label>Puntos del examen<input v-model.number="item.points" type="number" step="any"></label>
                            <label v-for="field in ['options', 'criteria']" :key="field">
                                {{ field === 'options' ? 'Opciones' : 'Criterios' }} (uno por línea)
                                <textarea :value="item[field]?.join('\n')" @input="item[field] = $event.target.value.split('\n')" />
                            </label>
                            <label class="sm:col-span-2">Clave o respuesta esperada
                                <textarea :value="Array.isArray(item.answer) ? item.answer.join('\n') : item.answer"
                                          @input="item.answer = item.type === 'multiple_choice' ? $event.target.value.split('\n') : $event.target.value" />
                            </label>
                            <label class="sm:col-span-2">Explicación (opcional)<textarea v-model="item.explanation" /></label>
                            <label><input v-model="item.settings.shuffle" type="checkbox"> Mezclar opciones</label>
                        </div>
                    </article>
                    <button v-if="!reviewing" type="button" data-test="add-item" @click="addItem">+ Agregar pregunta</button>
                </fieldset>
                <footer class="sticky bottom-0 mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 bg-white p-4">
                    <ul v-if="form.hasErrors" role="alert" class="text-sm text-red-800">
                        <li v-for="(message, key) in form.errors" :key="key">{{ key }}: {{ message }}</li>
                    </ul>
                    <span v-else role="status" class="text-teal-800">{{ success ? 'Borrador guardado' : '' }}</span>
                    <button type="submit" :disabled="form.processing" class="primary">
                        {{ form.processing ? 'Guardando…' : 'Guardar borrador' }}
                    </button>
                </footer>
            </form>
        </div>
    </main>
</template>

<style scoped>
@reference "../../../css/app.css";
.card { @apply rounded-xl border border-slate-200 bg-white p-5 sm:p-6; }
h2 { @apply text-xl font-semibold; }
label { @apply text-sm font-medium; }
input:not([type="checkbox"]), select, textarea {
    @apply mt-1 block w-full rounded-lg border border-slate-300 bg-white p-2.5 text-base font-normal focus:outline-teal-700;
}
button { @apply cursor-pointer rounded-lg border border-teal-700 px-3 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50 disabled:cursor-default disabled:opacity-40; }
.primary { @apply bg-teal-800 px-5 py-3 text-white hover:bg-teal-900; }
</style>
