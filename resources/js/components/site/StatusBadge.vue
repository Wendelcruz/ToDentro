<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string }>();

const map: Record<string, { text: string; cls: string }> = {
    draft: { text: 'Rascunho', cls: 'bg-warn/15 text-warn' },
    published: { text: 'Publicado', cls: 'bg-ok/15 text-ok' },
    cancelled: { text: 'Cancelado', cls: 'bg-destructive/15 text-destructive' },
    requested: { text: 'Solicitado', cls: 'bg-warn/15 text-warn' },
    open: { text: 'Em aberto', cls: 'bg-warn/15 text-warn' },
    paid: { text: 'Pago', cls: 'bg-ok/15 text-ok' },
    rejected: { text: 'Recusado', cls: 'bg-destructive/15 text-destructive' },
    active: { text: 'Ativo', cls: 'bg-ok/15 text-ok' },
    blocked: { text: 'Bloqueado', cls: 'bg-destructive/15 text-destructive' },
};
const s = computed(() => map[props.status] ?? { text: props.status, cls: 'bg-muted text-muted-foreground' });
</script>

<template>
    <span class="inline-block shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium" :class="s.cls">{{ s.text }}</span>
</template>
