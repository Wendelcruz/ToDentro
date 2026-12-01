<script setup lang="ts">
import AgeBadge from '@/components/site/AgeBadge.vue';
import { dayMonth, eventDate, priceLabel } from '@/lib/format';
import type { EventCard } from '@/types';
import { Link } from '@inertiajs/vue3';
import { MapPin } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{ event: EventCard }>();
const dm = computed(() => dayMonth(props.event.starts_at));
</script>

<template>
    <Link :href="event.url" class="group overflow-hidden rounded-xl border bg-card transition hover:-translate-y-0.5 hover:border-primary/50">
        <div class="relative aspect-[16/9] bg-cover bg-center" :style="{ backgroundImage: `url('${event.cover}')` }">
            <div class="absolute left-3 top-3"><AgeBadge :min-age="event.min_age" /></div>
            <div class="absolute right-3 top-3 flex flex-col items-center rounded-lg bg-background/90 px-2.5 py-1 leading-tight">
                <strong class="text-lg">{{ dm.day }}</strong>
                <span class="text-xs uppercase text-muted-foreground">{{ dm.month }}</span>
            </div>
        </div>
        <div class="space-y-1.5 p-4">
            <h3 class="line-clamp-2 font-semibold group-hover:text-primary">{{ event.title }}</h3>
            <p class="text-sm text-muted-foreground">{{ eventDate(event.starts_at) }}</p>
            <p v-if="event.place || event.city" class="flex items-center gap-1 text-sm text-muted-foreground">
                <MapPin class="h-3.5 w-3.5 shrink-0" />
                <span class="truncate">{{ [event.place, event.city].filter(Boolean).join(' · ') }}</span>
            </p>
            <div class="flex items-center justify-between pt-2">
                <span class="flex gap-1">
                    <i v-for="c in event.colors" :key="c" class="h-2.5 w-2.5 rounded-full" :style="{ background: c }" />
                </span>
                <span v-if="event.min_price !== null" class="text-sm font-medium">
                    {{ event.min_price === 0 ? 'Grátis' : `a partir de ${priceLabel(event.min_price)}` }}
                </span>
            </div>
        </div>
    </Link>
</template>
