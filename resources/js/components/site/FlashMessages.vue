<script setup lang="ts">
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { CheckCircle2, CircleAlert, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage<SharedData>();
const success = ref<string | null>(null);
const error = ref<string | null>(null);

watch(
    () => page.props.flash,
    (f) => {
        success.value = f?.success ?? null;
        error.value = f?.error ?? null;
    },
    { immediate: true },
);
</script>

<template>
    <div v-if="success || error" class="mx-auto w-full max-w-6xl px-4 pt-4" role="status" aria-live="polite">
        <div v-if="success" class="flex items-start gap-3 rounded-lg border border-ok/40 bg-ok/10 px-4 py-3 text-sm">
            <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-ok" />
            <p class="flex-1">{{ success }}</p>
            <button aria-label="Fechar" @click="success = null"><X class="h-4 w-4 text-muted-foreground" /></button>
        </div>
        <div v-if="error" class="mt-2 flex items-start gap-3 rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm first:mt-0">
            <CircleAlert class="mt-0.5 h-4 w-4 shrink-0 text-destructive" />
            <p class="flex-1">{{ error }}</p>
            <button aria-label="Fechar" @click="error = null"><X class="h-4 w-4 text-muted-foreground" /></button>
        </div>
    </div>
</template>
