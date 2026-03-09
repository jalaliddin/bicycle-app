<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import L from 'leaflet';
import { ref, onMounted, onUnmounted, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Point {
  id: number;
  lat: string;
  lng: string;
  label: string;
  type: string;
  sort_order: number;
}

interface Price {
  id: number;
  from_point_id: number;
  to_point_id: number;
  price: string;
  from_point?: Point;
  to_point?: Point;
}

interface Route {
  id: number;
  name: string;
  description: string | null;
  is_active: boolean;
  points: Point[];
  prices: Price[];
}

const props = defineProps<{
  routes: Route[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/dashboard' },
  { title: 'Rent routes', href: '/admin/routes' },
];

const newRouteName = ref('');
const newRouteDescription = ref('');
const addingRoute = ref(false);
const mapContainers = ref<Record<number, HTMLElement>>({});

function setMapEl(routeId: number, el: unknown) {
  if (el instanceof HTMLElement) {
    mapContainers.value[routeId] = el;
    const route = props.routes.find((r) => r.id === routeId);
    if (route) setTimeout(() => initMap(routeId, route.points), 50);
  }
}
const mapInstances: Record<number, L.Map> = {};
const newPointLat = ref<number | null>(null);
const newPointLng = ref<number | null>(null);
const newPointLabel = ref('');
const newPointType = ref<'start' | 'end'>('start');
const addingPointForRouteId = ref<number | null>(null);
const newPriceFromId = ref('');
const newPriceToId = ref('');
const newPriceAmount = ref('');
const addingPriceForRouteId = ref<number | null>(null);
const editRouteId = ref<number | null>(null);
const editName = ref('');
const editDescription = ref('');
const editActive = ref(true);

function addRoute() {
  if (!newRouteName.value.trim()) return;
  router.post('/admin/routes', {
    name: newRouteName.value.trim(),
    description: newRouteDescription.value.trim() || null,
  }, { preserveScroll: true });
  newRouteName.value = '';
  newRouteDescription.value = '';
  addingRoute.value = false;
}

function deleteRoute(route: Route) {
  if (!confirm(`Delete route "${route.name}" and all its points and prices?`)) return;
  router.delete(`/admin/routes/${route.id}`);
}

function startAddPoint(routeId: number) {
  addingPointForRouteId.value = routeId;
  newPointLabel.value = '';
  newPointType.value = 'start';
  newPointLat.value = null;
  newPointLng.value = null;
}

function cancelAddPoint() {
  addingPointForRouteId.value = null;
  newPointLat.value = null;
  newPointLng.value = null;
  newPointLabel.value = '';
  if (addingPointForRouteId.value != null) {
    const map = mapInstances[addingPointForRouteId.value];
    if (map) map.off('click');
  }
}

function initMap(routeId: number, points: Point[]) {
  const el = mapContainers.value[routeId];
  if (!el || mapInstances[routeId]) return;
  const center = points.length
    ? [points.reduce((s, p) => s + Number(p.lat), 0) / points.length, points.reduce((s, p) => s + Number(p.lng), 0) / points.length]
    : [41.3783, 60.3614];
  const map = L.map(el).setView(center as [number, number], 14);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap',
  }).addTo(map);
  points.forEach((p) => {
    const m = L.marker([Number(p.lat), Number(p.lng)]).addTo(map);
    m.bindPopup(p.label + ' (' + p.type + ')');
  });
  mapInstances[routeId] = map;
}

function onMapClick(routeId: number, lat: number, lng: number) {
  if (addingPointForRouteId.value !== routeId) return;
  newPointLat.value = lat;
  newPointLng.value = lng;
}

function submitPoint() {
  const routeId = addingPointForRouteId.value;
  if (routeId == null || newPointLat.value == null || newPointLng.value == null || !newPointLabel.value.trim()) return;
  router.post(`/admin/routes/${routeId}/points`, {
    lat: newPointLat.value,
    lng: newPointLng.value,
    label: newPointLabel.value.trim(),
    type: newPointType.value,
  }, { preserveScroll: true });
  cancelAddPoint();
}

function deletePoint(route: Route, point: Point) {
  if (!confirm('Remove this point?')) return;
  router.delete(`/admin/routes/${route.id}/points/${point.id}`);
}

function openAddPrice(routeId: number) {
  addingPriceForRouteId.value = routeId;
  newPriceFromId.value = '';
  newPriceToId.value = '';
  newPriceAmount.value = '';
}

function submitPrice() {
  const routeId = addingPriceForRouteId.value;
  if (routeId == null || !newPriceFromId.value || !newPriceToId.value || newPriceFromId.value === newPriceToId.value || !newPriceAmount.value) return;
  router.post(`/admin/routes/${routeId}/prices`, {
    from_point_id: newPriceFromId.value,
    to_point_id: newPriceToId.value,
    price: newPriceAmount.value,
  }, { preserveScroll: true });
  addingPriceForRouteId.value = null;
}

function deletePrice(route: Route, price: Price) {
  router.delete(`/admin/routes/${route.id}/prices/${price.id}`);
}

function startEdit(route: Route) {
  editRouteId.value = route.id;
  editName.value = route.name;
  editDescription.value = route.description || '';
  editActive.value = route.is_active;
}

function saveEdit() {
  const id = editRouteId.value;
  if (id == null) return;
  router.put(`/admin/routes/${id}`, {
    name: editName.value,
    description: editDescription.value || null,
    is_active: editActive.value,
  }, { preserveScroll: true });
  editRouteId.value = null;
}

onMounted(() => {});

watch(addingPointForRouteId, (routeId) => {
  if (routeId == null) return;
  const map = mapInstances[routeId];
  if (!map) return;
  const handler = (e: L.LeafletMouseEvent) => onMapClick(routeId, e.latlng.lat, e.latlng.lng);
  map.on('click', handler);
  return () => map.off('click', handler);
});

onUnmounted(() => {
  Object.values(mapInstances).forEach((m) => m.remove());
});
</script>

<template>
  <Head title="Rent routes - Admin" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="space-y-8 p-4">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-stone-900">Rent routes</h1>
        <button
          v-if="!addingRoute"
          type="button"
          class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600"
          @click="addingRoute = true"
        >
          Add route
        </button>
      </div>

      <div v-if="addingRoute" class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-stone-800">New route</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
          <div>
            <label class="block text-sm font-medium text-stone-600">Name</label>
            <input v-model="newRouteName" type="text" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2" placeholder="e.g. Old City Loop" />
          </div>
          <div>
            <label class="block text-sm font-medium text-stone-600">Description</label>
            <input v-model="newRouteDescription" type="text" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2" placeholder="Optional" />
          </div>
        </div>
        <div class="mt-4 flex gap-2">
          <button type="button" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600" @click="addRoute">Create</button>
          <button type="button" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium text-stone-700" @click="addingRoute = false">Cancel</button>
        </div>
      </div>

      <div v-for="route in routes" :key="route.id" class="rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="border-b border-stone-100 p-4">
          <div v-if="editRouteId === route.id" class="flex flex-wrap items-end gap-4">
            <div class="min-w-[200px]">
              <label class="block text-sm font-medium text-stone-600">Name</label>
              <input v-model="editName" type="text" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2" />
            </div>
            <div class="min-w-[200px]">
              <label class="block text-sm font-medium text-stone-600">Description</label>
              <input v-model="editDescription" type="text" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2" />
            </div>
            <label class="flex items-center gap-2">
              <input v-model="editActive" type="checkbox" class="rounded border-stone-300" />
              <span class="text-sm text-stone-600">Active</span>
            </label>
            <button type="button" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600" @click="saveEdit">Save</button>
            <button type="button" class="rounded-lg border border-stone-300 px-4 py-2 text-sm" @click="editRouteId = null">Cancel</button>
          </div>
          <div v-else class="flex items-center justify-between">
            <div>
              <h2 class="text-lg font-semibold text-stone-900">{{ route.name }}</h2>
              <p v-if="route.description" class="text-sm text-stone-500">{{ route.description }}</p>
              <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-medium" :class="route.is_active ? 'bg-green-100 text-green-800' : 'bg-stone-200 text-stone-600'">
                {{ route.is_active ? 'Active' : 'Inactive' }}
              </span>
            </div>
            <div class="flex gap-2">
              <button type="button" class="rounded-lg border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50" @click="startEdit(route)">Edit</button>
              <button type="button" class="rounded-lg border border-red-200 px-3 py-1.5 text-sm text-red-700 hover:bg-red-50" @click="deleteRoute(route)">Delete</button>
            </div>
          </div>
        </div>

        <div class="p-4">
          <h3 class="mb-2 text-sm font-semibold text-stone-700">Points (click map to add)</h3>
          <div :ref="(el) => setMapEl(route.id, el)" :id="`map-route-${route.id}`" class="h-64 w-full rounded-lg border border-stone-200"></div>
          <div v-if="addingPointForRouteId === route.id" class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <p class="text-sm text-amber-900">Click the map above to set location, then fill label and type.</p>
            <div class="mt-2 flex flex-wrap gap-4">
              <div>
                <label class="block text-xs font-medium text-stone-600">Label</label>
                <input v-model="newPointLabel" type="text" class="mt-1 rounded border border-stone-300 px-2 py-1" placeholder="e.g. West Gate" />
              </div>
              <div>
                <label class="block text-xs font-medium text-stone-600">Type</label>
                <select v-model="newPointType" class="mt-1 rounded border border-stone-300 px-2 py-1">
                  <option value="start">Start</option>
                  <option value="end">End</option>
                </select>
              </div>
              <div v-if="newPointLat != null" class="text-xs text-stone-500">Lat: {{ newPointLat.toFixed(5) }}, Lng: {{ newPointLng?.toFixed(5) }}</div>
              <button type="button" class="rounded bg-amber-500 px-3 py-1 text-sm text-white hover:bg-amber-600" :disabled="!newPointLabel.trim() || newPointLat == null" @click="submitPoint">Add point</button>
              <button type="button" class="rounded border border-stone-300 px-3 py-1 text-sm" @click="cancelAddPoint">Cancel</button>
            </div>
          </div>
          <button
            v-else
            type="button"
            class="mt-2 rounded-lg border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50"
            @click="startAddPoint(route.id)"
          >
            + Add point on map
          </button>

          <div class="mt-4">
            <p class="text-sm font-medium text-stone-700">Current points</p>
            <ul class="mt-1 space-y-1 text-sm text-stone-600">
              <li v-for="p in route.points" :key="p.id" class="flex items-center justify-between rounded bg-stone-50 px-2 py-1">
                <span>{{ p.label }} ({{ p.type }}) — {{ p.lat }}, {{ p.lng }}</span>
                <button type="button" class="text-red-600 hover:underline" @click="deletePoint(route, p)">Remove</button>
              </li>
              <li v-if="route.points.length === 0" class="text-stone-400">No points yet.</li>
            </ul>
          </div>

          <h3 class="mt-6 text-sm font-semibold text-stone-700">Prices (from → to)</h3>
          <div v-if="addingPriceForRouteId === route.id" class="mt-2 flex flex-wrap items-end gap-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <div>
              <label class="block text-xs font-medium text-stone-600">From point</label>
              <select v-model="newPriceFromId" class="mt-1 rounded border border-stone-300 px-2 py-1">
                <option value="">Select</option>
                <option v-for="p in route.points.filter(pp => pp.type === 'start')" :key="p.id" :value="p.id">{{ p.label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-stone-600">To point</label>
              <select v-model="newPriceToId" class="mt-1 rounded border border-stone-300 px-2 py-1">
                <option value="">Select</option>
                <option v-for="p in route.points.filter(pp => pp.type === 'end')" :key="p.id" :value="p.id">{{ p.label }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-medium text-stone-600">Price (UZS)</label>
              <input v-model="newPriceAmount" type="number" min="0" step="0.01" class="mt-1 w-28 rounded border border-stone-300 px-2 py-1" />
            </div>
            <button type="button" class="rounded bg-amber-500 px-3 py-1 text-sm text-white hover:bg-amber-600" @click="submitPrice">Add price</button>
            <button type="button" class="rounded border border-stone-300 px-3 py-1 text-sm" @click="addingPriceForRouteId = null">Cancel</button>
          </div>
          <button
            v-else
            type="button"
            class="mt-2 rounded-lg border border-stone-300 px-3 py-1.5 text-sm hover:bg-stone-50"
            @click="openAddPrice(route.id)"
          >
            + Add price
          </button>
          <ul class="mt-2 space-y-1 text-sm text-stone-600">
            <li v-for="pr in route.prices" :key="pr.id" class="flex items-center justify-between rounded bg-stone-50 px-2 py-1">
              <span>{{ (route.points.find(pp => pp.id === pr.from_point_id)?.label || pr.from_point_id) }} → {{ (route.points.find(pp => pp.id === pr.to_point_id)?.label || pr.to_point_id) }}: {{ pr.price }} UZS</span>
              <button type="button" class="text-red-600 hover:underline" @click="deletePrice(route, pr)">Remove</button>
            </li>
            <li v-if="route.prices.length === 0" class="text-stone-400">No prices set.</li>
          </ul>
        </div>
      </div>

      <p v-if="routes.length === 0 && !addingRoute" class="text-stone-500">No rent routes yet. Add one to get started.</p>
    </div>
  </AppLayout>
</template>
