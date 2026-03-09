<script setup lang="ts">
import L from 'leaflet';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

export interface RentPoint {
  id: number;
  lat: number;
  lng: number;
  label: string;
  type: 'start' | 'end';
}

export interface RentPrice {
  from_point_id: number;
  to_point_id: number;
  price: number;
}

const props = withDefaults(
  defineProps<{
    points: RentPoint[];
    prices: RentPrice[];
    startPointId: number | null;
    endPointId: number | null;
    disabled?: boolean;
    /** When true, only show pick-up point; no return dropdown (destination chosen in parent via "Where you can go") */
    pickupOnly?: boolean;
  }>(),
  { disabled: false, pickupOnly: false }
);

const emit = defineEmits<{
  'update:startPointId': [value: number | null];
  'update:endPointId': [value: number | null];
}>();

const startPoints = computed(() => props.points.filter((p) => p.type === 'start'));
const endPoints = computed(() => props.points.filter((p) => p.type === 'end'));

const center = computed(() => {
  if (props.points.length === 0) return { lat: 41.3783, lng: 60.3614 };
  const sum = props.points.reduce(
    (acc, p) => ({ lat: acc.lat + p.lat, lng: acc.lng + p.lng }),
    { lat: 0, lng: 0 }
  );
  return { lat: sum.lat / props.points.length, lng: sum.lng / props.points.length };
});

const selectedPrice = computed(() => {
  if (!props.startPointId || !props.endPointId) return null;
  return props.prices.find(
    (pr) => pr.from_point_id === props.startPointId && pr.to_point_id === props.endPointId
  ) ?? null;
});

function selectStart(id: number) {
  emit('update:startPointId', id);
}
function selectEnd(id: number) {
  emit('update:endPointId', id);
}

const mapContainer = ref<HTMLElement | null>(null);
let map: L.Map | null = null;
const markers: L.Marker[] = [];
const polylines: L.Polyline[] = [];

function escapeHtml(s: string) {
  const div = document.createElement('div');
  div.textContent = s;
  return div.innerHTML;
}

function rebuildLayers() {
  if (!map || !mapContainer.value) return;

  // Clear markers and polylines
  markers.forEach((m) => m.remove());
  markers.length = 0;
  polylines.forEach((l) => l.remove());
  polylines.length = 0;

  if (!props.points.length) return;

  // Markers
  props.points.forEach((p) => {
    const marker = L.marker([p.lat, p.lng]);
    const popup = L.popup().setContent(`
      <div class="p-1">
        <span class="font-medium text-sm">${escapeHtml(p.label)}</span>
        ${!props.disabled ? (p.type === 'start' ? `
          <button type="button" class="block mt-1 text-xs text-amber-600 hover:underline map-select-point" data-point-id="${p.id}" data-type="${p.type}">
            Select as pick-up
          </button>
        ` : props.pickupOnly ? '' : `
          <button type="button" class="block mt-1 text-xs text-amber-600 hover:underline map-select-point" data-point-id="${p.id}" data-type="${p.type}">
            Select as return
          </button>
        `) : ''}
      </div>
    `);
    marker.bindPopup(popup);
    marker.addTo(map!);
    marker.on('popupopen', () => {
      mapContainer.value?.querySelector('.map-select-point')?.addEventListener('click', (e) => {
        const t = e.target as HTMLElement;
        const id = Number(t.dataset.pointId);
        const type = t.dataset.type;
        if (type === 'start') selectStart(id);
        else selectEnd(id);
      });
    });
    markers.push(marker);
  });

  // Polylines for each configured price (route segment)
  const orderedPoints = [...props.points];
  for (let i = 0; i < orderedPoints.length - 1; i++) {
    const from = orderedPoints[i];
    const to = orderedPoints[i + 1];
    const line = L.polyline(
      [
        [from.lat, from.lng],
        [to.lat, to.lng],
      ],
      {
        color: '#f97316',
        weight: 3,
        opacity: 0.7,
      },
    );
    line.addTo(map!);
    polylines.push(line);
  }

  const c = center.value;
  map.setView([c.lat, c.lng], map.getZoom());
}

onMounted(() => {
  if (!mapContainer.value) return;
  map = L.map(mapContainer.value).setView([center.value.lat, center.value.lng], 14);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
  }).addTo(map);

  rebuildLayers();
});

watch(
  () => ({ points: props.points, prices: props.prices }),
  () => {
    if (!map || !mapContainer.value) return;
    rebuildLayers();
  },
  { deep: true },
);

watch(center, (c) => {
  if (map) map.setView([c.lat, c.lng], map.getZoom());
});

onUnmounted(() => {
  markers.forEach((m) => m.remove());
  polylines.forEach((l) => l.remove());
  if (map) map.remove();
  map = null;
});
</script>

<template>
  <div class="space-y-4">
    <div v-if="points.length === 0" class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-center text-amber-800">
      No pickup or return points configured yet. Please check back later.
    </div>
    <template v-else>
      <div v-if="!disabled" class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="mb-1 block text-sm font-medium text-stone-600">Pick-up point</label>
          <select
            :value="startPointId ?? ''"
            :disabled="disabled"
            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
            @change="(e) => emit('update:startPointId', (e.target as HTMLSelectElement).value ? Number((e.target as HTMLSelectElement).value) : null)"
          >
            <option value="">Select pick-up point</option>
            <option v-for="p in startPoints" :key="p.id" :value="p.id">{{ p.label }}</option>
          </select>
        </div>
        <div v-if="!pickupOnly">
          <label class="mb-1 block text-sm font-medium text-stone-600">Return point</label>
          <select
            :value="endPointId ?? ''"
            :disabled="disabled"
            class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
            @change="(e) => emit('update:endPointId', (e.target as HTMLSelectElement).value ? Number((e.target as HTMLSelectElement).value) : null)"
          >
            <option value="">Select return point</option>
            <option v-for="p in endPoints" :key="p.id" :value="p.id">{{ p.label }}</option>
          </select>
        </div>
      </div>
      <div class="rounded-xl overflow-hidden border border-stone-200 shadow-inner">
        <div ref="mapContainer" class="h-[280px] w-full z-0"></div>
      </div>
      <div v-if="!pickupOnly && selectedPrice !== null" class="rounded-lg bg-amber-50 px-4 py-3 text-amber-900">
        <span class="font-semibold">Price for this route:</span>
        <span class="ml-2 text-lg font-bold">{{ selectedPrice.price.toFixed(2) }} UZS</span>
      </div>
    </template>
  </div>
</template>
