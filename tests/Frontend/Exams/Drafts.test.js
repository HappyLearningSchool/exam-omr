import { router } from '@inertiajs/vue3';
import { enableAutoUnmount, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const pages = import.meta.glob('../../../resources/js/Pages/Exams/*.vue', {
    eager: true,
    import: 'default',
});
const base = '/exams/drafts';
const pair = { course: 'course-1', subject: 'subject-1' };
const contexts = [{ ...pair, courseLabel: 'Curso A', subjectLabel: 'Matemática' }];
const saved = {
    id: 42,
    ...pair,
    instructions: 'Leer primero',
    items: [
        { id: 7, prompt: 'Primera', type: 'short_answer' },
        { id: 8, prompt: 'Segunda', type: 'short_answer' },
    ],
};

enableAutoUnmount(afterEach);
beforeEach(() => {
    vi.spyOn(router, 'post').mockImplementation(() => {});
    vi.spyOn(router, 'put').mockImplementation(() => {});
    vi.spyOn(router, 'visit').mockImplementation(() => {
        throw new Error('Visita Inertia inesperada');
    });
});
afterEach(() => vi.restoreAllMocks());

function render(name, props) {
    const component = pages[`../../../resources/js/Pages/Exams/${name}.vue`];
    expect(component, `Falta la página Exams/${name}.vue`).toBeDefined();
    const view = mount(component, {
        props: structuredClone(props),
        global: { stubs: { Link: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
    });
    for (const control of view.findAll('a, button, label, [role="button"]')) {
        const label = `${control.text()} ${control.attributes('aria-label') ?? ''}`;
        expect(label).not.toMatch(/banco|emitir|publicar/i);
    }
    return view;
}

function editor(draft = saved) {
    return render('Edit', { draft, contexts });
}

describe('Borradores propios', () => {
    it('permite empezar desde la lista vacía', () => {
        const view = render('Index', { drafts: [] });
        expect(view.get(`a[href="${base}/create"]`).text()).toMatch(/crear|nuevo/i);
        expect(view.find('a[href$="/edit"]').exists()).toBe(false);
    });

    it('permite reabrir un borrador de la lista', () => {
        const drafts = [{ ...pair, id: 42, updatedAt: '2026-12-15T10:00:00Z' }];
        const view = render('Index', { drafts });
        expect(view.get(`a[href="${base}/42/edit"]`).exists()).toBe(true);
    });

    it('selecciona el contexto y agrega una pregunta sin guardarla en banco', async () => {
        const view = editor(null);
        await view.get('[name="course"]').setValue(pair.course);
        await view.get('[name="subject"]').setValue(pair.subject);
        await view.get('[data-test="add-item"]').trigger('click');
        await view.get('[name="items.0.type"]').setValue('short_answer');
        await view.get('[name="items.0.prompt"]').setValue('¿Cuánto es 2 + 2?');
        await view.get('form').trigger('submit');
        expect(router.post).toHaveBeenCalledTimes(1);
        const [url, form] = router.post.mock.calls[0];
        expect(url).toBe(base);
        expect(form).toMatchObject(pair);
        expect(form.items).toHaveLength(1);
        expect(form.items[0]).toMatchObject({ prompt: '¿Cuánto es 2 + 2?', type: 'short_answer' });
        expect(form.items[0]).not.toHaveProperty('id');
        expect(JSON.stringify(form)).not.toMatch(/"[^"]*(bank|banco)[^"]*":/i);
    });

    it('conserva identidad y texto al mover y enviar las preguntas', async () => {
        const view = editor();
        await view.get('[name="items.1.prompt"]').setValue('Segunda editada');
        await view.findAll('[data-test="item"]')[1].get('[data-test="move-up"]').trigger('click');
        expect(view.get('[name="items.0.prompt"]').element.value).toBe('Segunda editada');
        await view.get('form').trigger('submit');
        expect(router.put).toHaveBeenCalledTimes(1);
        const [url, form] = router.put.mock.calls[0];
        expect(url).toBe(`${base}/42`);
        expect(form.items.map(({ id, prompt }) => [id, prompt])).toEqual([[8, 'Segunda editada'], [7, 'Primera']]);
        expect(router.post).not.toHaveBeenCalled();
    });

    it('conserva la edición al fallar y confirma únicamente tras la respuesta exitosa', async () => {
        const view = editor();
        const field = '[name="items.0.prompt"]';
        const success = /borrador guardado/i;
        await view.get(field).setValue('Cambio local');
        await view.get('form').trigger('submit');
        expect(view.text()).not.toMatch(success);
        const first = router.put.mock.calls[0][2];
        await first.onError({ 'items.0.prompt': 'Revisa el enunciado' });
        await nextTick();
        expect(view.text()).toContain('Revisa el enunciado');
        expect(view.get(field).element.value).toBe('Cambio local');
        expect(view.text()).not.toMatch(success);
        await view.get(field).setValue('Corregida');
        await view.get('form').trigger('submit');
        const [, form, retry] = router.put.mock.calls[1];
        expect(form.items[0].prompt).toBe('Corregida');
        expect(view.text()).not.toMatch(success);
        await retry.onSuccess({ props: { draft: { ...form, id: 42 }, contexts, errors: {} } });
        await nextTick();
        expect(view.text()).not.toContain('Revisa el enunciado');
        expect(view.text()).toMatch(success);
    });
});
