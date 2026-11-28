<script setup lang="ts">
import { ageLabel } from '@/lib/format';
import { computed } from 'vue';

const props = defineProps<{ minAge: number }>();

// cores da classificação indicativa brasileira
const colors: Record<number, string> = { 0: '#16a34a', 10: '#0ea5e9', 12: '#eab308', 14: '#f97316', 16: '#dc2626', 18: '#111111' };
const bg = computed(() => colors[props.minAge] ?? '#111111');
</script>

<template>
    <span
        class="inline-flex h-6 min-w-6 items-center justify-center rounded px-1.5 text-xs font-bold text-white ring-1 ring-white/20"
        :style="{ background: bg }"
        :title="`Classificação indicativa: ${ageLabel(minAge)}`"
    >
        {{ minAge === 0 ? 'L' : minAge }}
    </span>
</template>
