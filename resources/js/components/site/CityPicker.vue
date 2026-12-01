<script setup lang="ts">
import type { City } from '@/types';
import { LoaderCircle, MapPin, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

/** Campo de cidade com busca em todos os municípios do Brasil. */
const props = withDefaults(
    defineProps<{
        modelValue: number | null;
        initial?: City | null;
        id?: string;
        placeholder?: string;
        required?: boolean;
        inputClass?: string;
    }>(),
    { initial: null, id: undefined, placeholder: 'Digite o nome da cidade', required: false, inputClass: '' },
);
const emit = defineEmits<{ 'update:modelValue': [number | null]; select: [City | null] }>();

const selected = ref<City | null>(props.initial);
const label = (c: City | null) => (c ? `${c.name} / ${c.state}` : '');
const text = ref(label(props.initial));
const results = ref<City[]>([]);
const open = ref(false);
const loading = ref(false);
const active = ref(-1);
const listId = `${props.id ?? 'city'}-options`;

let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;

async function search(q: string) {
    controller?.abort();
    if (q.trim().length < 2) {
        results.value = [];
        loading.value = false;
        return;
    }
    controller = new AbortController();
    loading.value = true;
    try {
        const r = await fetch(`${route('cities.search')}?q=${encodeURIComponent(q)}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        results.value = r.ok ? await r.json() : [];
        active.value = results.value.length ? 0 : -1;
    } catch {
        /* busca cancelada pela próxima digitação */
    } finally {
        loading.value = false;
    }
}

function onInput() {
    open.value = true;
    if (selected.value) {
        // começou a editar: a cidade escolhida deixa de valer até escolher outra
        selected.value = null;
        emit('update:modelValue', null);
        emit('select', null);
    }
    clearTimeout(timer);
    timer = setTimeout(() => search(text.value), 200);
}

function choose(c: City) {
    selected.value = c;
    text.value = label(c);
    open.value = false;
    results.value = [];
    emit('update:modelValue', c.id);
    emit('select', c);
}

function clear() {
    text.value = '';
    onInput();
}

function onKey(e: KeyboardEvent) {
    if (!open.value || !results.value.length) return;
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        active.value = (active.value + 1) % results.value.length;
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        active.value = (active.value - 1 + results.value.length) % results.value.length;
    } else if (e.key === 'Enter' && active.value >= 0) {
        e.preventDefault();
        choose(results.value[active.value]);
    } else if (e.key === 'Escape') {
        open.value = false;
    }
}

function onBlur() {
    // deixa o clique na opção acontecer antes de fechar
    setTimeout(() => (open.value = false), 150);
}

watch(
    () => props.initial,
    (c) => {
        if (c && c.id !== selected.value?.id) {
            selected.value = c;
            text.value = label(c);
        }
    },
);

const showEmpty = computed(() => open.value && !loading.value && text.value.trim().length >= 2 && !results.value.length && !selected.value);

onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>

<template>
    <div class="relative">
        <input
            :id="id"
            v-model="text"
            type="text"
            role="combobox"
            autocomplete="off"
            :aria-expanded="open && results.length > 0"
            :aria-controls="listId"
            :aria-activedescendant="active >= 0 ? `${listId}-${active}` : undefined"
            :placeholder="placeholder"
            :required="required && !selected"
            :class="['pr-9', inputClass]"
            @input="onInput"
            @keydown="onKey"
            @focus="text && !selected && (open = true)"
            @blur="onBlur"
        />
        <span class="absolute right-2 top-1/2 mt-0.5 -translate-y-1/2 text-muted-foreground">
            <LoaderCircle v-if="loading" class="h-4 w-4 animate-spin" />
            <button v-else-if="text" type="button" class="rounded p-1 hover:bg-accent" aria-label="Limpar cidade" @mousedown.prevent="clear">
                <X class="h-3.5 w-3.5" />
            </button>
        </span>
        <ul
            v-if="open && results.length"
            :id="listId"
            role="listbox"
            class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-md border bg-popover py-1 text-sm shadow-lg"
        >
            <li
                v-for="(c, i) in results"
                :id="`${listId}-${i}`"
                :key="c.id"
                role="option"
                :aria-selected="i === active"
                class="flex cursor-pointer items-center gap-2 px-3 py-2"
                :class="i === active ? 'bg-accent' : ''"
                @mousedown.prevent="choose(c)"
                @mouseenter="active = i"
            >
                <MapPin class="h-3.5 w-3.5 shrink-0 text-muted-foreground" />
                <span>{{ c.name }}</span>
                <span class="ml-auto text-xs text-muted-foreground">{{ c.state }}</span>
            </li>
        </ul>
        <p v-if="showEmpty" class="absolute z-30 mt-1 w-full rounded-md border bg-popover px-3 py-2 text-sm text-muted-foreground shadow-lg">
            Nenhuma cidade encontrada.
        </p>
    </div>
</template>
