<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';

interface Point {
  id: number;
  label: string;
  type: string;
}

interface Booking {
  id: number;
  rent_route_id: number;
  from_point_id: number;
  to_point_id: number;
  quantity?: number;
  start_time: string;
  end_time: string;
  customer_name: string;
  customer_email: string;
  customer_phone: string | null;
  total_price: string;
  status: string;
  created_at: string;
  rent_route?: { id: number; name: string };
  from_point?: Point;
  to_point?: Point;
}

const props = defineProps<{
  bookings: Booking[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Dashboard', href: '/dashboard' },
  { title: 'Bookings', href: '/admin/bookings' },
];

const updatingStatusId = ref<number | null>(null);

function updateStatus(booking: Booking, status: string) {
  updatingStatusId.value = booking.id;
  router.put(`/admin/bookings/${booking.id}/status`, { status }, {
    preserveScroll: true,
    onFinish: () => { updatingStatusId.value = null; },
  });
}

function formatDate(s: string) {
  return new Date(s).toLocaleString('en-GB', {
    dateStyle: 'short',
    timeStyle: 'short',
  });
}
</script>

<template>
  <Head title="Bookings - Admin" />
  <AppLayout :breadcrumbs="breadcrumbs">
    <div class="p-4">
      <h1 class="text-2xl font-bold text-stone-900">Bookings</h1>
      <p class="mt-1 text-sm text-stone-600">View and update booking status.</p>

      <div class="mt-6 overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-stone-200">
            <thead class="bg-stone-50">
              <tr>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Customer</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Route</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">From → To</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Bicycles</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Start – End</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Price</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Status</th>
                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-stone-600">Actions</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 bg-white">
              <tr v-for="booking in bookings" :key="booking.id" class="hover:bg-stone-50/50">
                <td class="px-4 py-3 text-sm text-stone-900">
                  <div class="font-medium">{{ booking.customer_name }}</div>
                  <div class="text-stone-500">{{ booking.customer_email }}</div>
                  <div v-if="booking.customer_phone" class="text-stone-500">{{ booking.customer_phone }}</div>
                </td>
                <td class="px-4 py-3 text-sm text-stone-700">
                  {{ booking.rent_route?.name ?? '—' }}
                </td>
                <td class="px-4 py-3 text-sm text-stone-700">
                  {{ booking.from_point?.label ?? booking.from_point_id }} → {{ booking.to_point?.label ?? booking.to_point_id }}
                </td>
                <td class="px-4 py-3 text-sm text-stone-700">
                  {{ booking.quantity ?? 1 }}
                </td>
                <td class="px-4 py-3 text-sm text-stone-600">
                  {{ formatDate(booking.start_time) }} – {{ formatDate(booking.end_time) }}
                </td>
                <td class="px-4 py-3 text-sm font-medium text-stone-800">
                  {{ Number(booking.total_price).toLocaleString() }} UZS
                </td>
                <td class="px-4 py-3">
                  <span
                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="{
                      'bg-amber-100 text-amber-800': booking.status === 'pending',
                      'bg-blue-100 text-blue-800': booking.status === 'confirmed',
                      'bg-green-100 text-green-800': booking.status === 'completed',
                      'bg-stone-200 text-stone-600': booking.status === 'cancelled',
                    }"
                  >
                    {{ booking.status }}
                  </span>
                </td>
                <td class="px-4 py-3">
                  <select
                    :value="booking.status"
                    :disabled="updatingStatusId === booking.id"
                    class="rounded border border-stone-300 bg-white px-2 py-1 text-sm text-stone-700"
                    @change="updateStatus(booking, (($event.target as HTMLSelectElement).value))"
                  >
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                  </select>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <p v-if="bookings.length === 0" class="mt-6 text-stone-500">No bookings yet.</p>
    </div>
  </AppLayout>
</template>
