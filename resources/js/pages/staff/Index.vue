<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import { eventDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ScanLine } from 'lucide-vue-next';

defineProps<{ events: { id: number; title: string; starts_at: string; live: boolean; adult: boolean }[] }>();
</script>

<template>
    <Head title="Portaria" />
    <SiteLayout>
        <h1 class="mb-6 text-3xl font-semibold tracking-tight">Portaria</h1>
        <div v-if="!events.length" class="rounded-xl border border-dashed px-6 py-16 text-center text-muted-foreground">
            Nenhum evento publicado para hoje ou para os próximos dias.
        </div>
        <div v-else class="grid gap-3 sm:grid-cols-2">
            <Link
                v-for="e in events"
                :key="e.id"
                :href="route('checkin.show', e.id)"
                class="flex items-center gap-4 rounded-xl border bg-card p-5 hover:border-primary/50"
            >
                <ScanLine class="h-8 w-8 shrink-0" :class="e.live ? 'text-ok' : 'text-muted-foreground'" />
                <div class="min-w-0">
                    <p class="truncate font-semibold">{{ e.title }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ eventDate(e.starts_at) }}<span v-if="e.live" class="text-ok"> · acontecendo agora</span>
                    </p>
                </div>
            </Link>
        </div>
    </SiteLayout>
</template>
