<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import BookingMap from '@/components/BookingMap.vue';
import { home, login, register, dashboard } from '@/routes';

interface RentPoint {
  id: number;
  lat: number;
  lng: number;
  label: string;
  type: 'start' | 'end';
}

interface RentPrice {
  from_point_id: number;
  to_point_id: number;
  price: number;
}

interface RentRoute {
  id: number;
  name: string;
  description: string | null;
  points: RentPoint[];
  prices: RentPrice[];
}

const props = withDefaults(
  defineProps<{
    canRegister: boolean;
    rentRoutes: RentRoute[];
  }>(),
  { canRegister: true, rentRoutes: () => [] }
);

const startPointId = ref<number | null>(null);
const endPointId = ref<number | null>(null);
const quantity = ref(1);
const startTime = ref('');
const endTime = ref('');
const customerName = ref('');
const customerEmail = ref('');
const customerPhone = ref('');
const submitting = ref(false);
const submitError = ref('');
const submitSuccess = ref(false);

const selectedRouteId = ref<number | null>(
  props.rentRoutes.length ? props.rentRoutes[0].id : null,
);

const activeRoute = computed(() => {
  const routes = props.rentRoutes as RentRoute[];
  if (!routes.length || selectedRouteId.value === null) return null;
  return routes.find((r) => r.id === selectedRouteId.value) ?? routes[0] ?? null;
});

watch(selectedRouteId, () => {
  startPointId.value = null;
  endPointId.value = null;
});

const defaultPrice = computed(() => {
  const route = activeRoute.value;
  if (!route || !route.prices.length) return null;
  // Use the first configured price for this route as the base rental
  return route.prices[0];
});

watch(defaultPrice, (price) => {
  if (!price) {
    startPointId.value = null;
    endPointId.value = null;
    return;
  }
  startPointId.value = price.from_point_id;
  endPointId.value = price.to_point_id;
}, { immediate: true });

const totalPrice = computed(() => {
  if (!defaultPrice.value) return null;
  return defaultPrice.value.price * quantity.value;
});

function submitBooking() {
  submitError.value = '';
  const route = activeRoute.value;
  if (!route) {
    submitError.value = 'No rent route available.';
    return;
  }
  if (!defaultPrice.value) {
    submitError.value = 'Selected route is not available.';
    return;
  }
  if (!startTime.value || !endTime.value) {
    submitError.value = 'Please set start and end time.';
    return;
  }
  if (!customerName.value.trim() || !customerEmail.value.trim()) {
    submitError.value = 'Please enter your name and email.';
    return;
  }
  submitting.value = true;
  const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '';
  fetch('/api/bookings', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Accept': 'application/json',
      'X-CSRF-TOKEN': csrf,
      'X-Requested-With': 'XMLHttpRequest',
    },
    body: JSON.stringify({
      rent_route_id: route.id,
      from_point_id: startPointId.value,
      to_point_id: endPointId.value,
      quantity: quantity.value,
      start_time: startTime.value,
      end_time: endTime.value,
      customer_name: customerName.value.trim(),
      customer_email: customerEmail.value.trim(),
      customer_phone: customerPhone.value.trim() || null,
    }),
  })
    .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
    .then(({ ok, data }) => {
      if (ok) {
        submitSuccess.value = true;
        startPointId.value = null;
        endPointId.value = null;
        quantity.value = 1;
        startTime.value = '';
        endTime.value = '';
        customerName.value = '';
        customerEmail.value = '';
        customerPhone.value = '';
      } else {
        submitError.value = data.errors ? Object.values(data.errors).flat().join(' ') : data.message || 'Submission failed.';
      }
    })
    .catch(() => {
      submitError.value = 'Network error. Please try again.';
    })
    .finally(() => {
      submitting.value = false;
    });
}
</script>

<template>
  <Head title="OldKhiva Bicycle">
    <link rel="preconnect" href="https://rsms.me/" />
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
  </Head>
  <div class="min-h-screen bg-stone-900">
    <header class="absolute left-0 right-0 top-0 z-50 border-b border-white/10 bg-stone-900/80 backdrop-blur-sm">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
        <Link :href="home()" class="text-lg font-semibold text-white">OldKhiva Bicycle</Link>
        <nav class="flex items-center gap-4">
          <Link
            v-if="$page.props.auth?.user"
            :href="dashboard()"
            class="rounded-lg border border-white/30 px-4 py-2 text-sm font-medium text-white hover:bg-white/10"
          >
            Dashboard
          </Link>
          <template v-else>
            <Link :href="login()" class="text-sm font-medium text-stone-300 hover:text-white">Log in</Link>
            <Link
              v-if="canRegister"
              :href="register()"
              class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white hover:bg-amber-600"
            >
              Register
            </Link>
          </template>
        </nav>
      </div>
    </header>

    <main
      id="booking-section"
      class="relative flex min-h-screen flex-col bg-cover bg-center bg-no-repeat px-4 pt-20 pb-12 sm:px-6 sm:pt-24"
      style="
        background-image: linear-gradient(to bottom, rgba(28,25,23,0.7), rgba(28,25,23,0.85)), url('/images/hero.jpg');
        background-size: cover;
        background-position: center;
      "
    >
      <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col items-center gap-10 py-8 lg:gap-12 lg:pt-20">
        <div class="flex-shrink-0 text-center">
          <h1 class="text-4xl font-bold tracking-tight text-white drop-shadow-lg sm:text-5xl xl:text-6xl">
            OldKhiva Bicycle
          </h1>
          <p class="mx-auto mt-4 max-w-md text-lg text-stone-200 drop-shadow sm:text-xl">
            "Explore the ancient city on two wheels — where every pedal brings you closer to history."
          </p>
        </div>

        <div class="w-full max-w-5xl flex-shrink-0">
          <div class="rounded-2xl border border-white/10 bg-white/95 p-6 shadow-2xl backdrop-blur sm:p-8">
            <div class="grid gap-6 md:grid-cols-[minmax(0,1.7fr),minmax(0,1fr)] items-start">
              <div>
                <h2 class="text-xl font-bold text-stone-900 sm:text-2xl">Book your ride</h2>
                <p class="mt-1 text-sm text-stone-600">Pick a route, number of bicycles, and time slot.</p>

                <div v-if="props.rentRoutes.length" class="mt-4 space-y-2">
                  <label class="mb-1 block text-sm font-medium text-stone-600">Route</label>
                  <div class="flex flex-wrap gap-2">
                    <button
                      v-for="route in props.rentRoutes"
                      :key="route.id"
                      type="button"
                      class="rounded-full border px-3 py-1.5 text-xs sm:text-sm transition"
                      :class="selectedRouteId === route.id
                        ? 'border-amber-500 bg-amber-50 text-amber-900'
                        : 'border-stone-200 bg-white text-stone-700 hover:border-amber-300 hover:bg-amber-50/60'"
                      @click="selectedRouteId = route.id"
                    >
                      {{ route.name }}
                    </button>
                  </div>
                </div>

                <div v-if="activeRoute" class="mt-4">
                  <BookingMap
                    :key="selectedRouteId ?? 'route-map'"
                    :points="activeRoute.points"
                    :prices="activeRoute.prices"
                    :disabled="true"
                    v-model:start-point-id="startPointId"
                    v-model:end-point-id="endPointId"
                  />
                </div>

                <form v-if="activeRoute" class="mt-6 space-y-5" @submit.prevent="submitBooking">
                  <div>
                    <label class="mb-1 block text-sm font-medium text-stone-600">Number of bicycles</label>
                    <select
                      v-model.number="quantity"
                      class="w-full max-w-[8rem] rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                    >
                      <option v-for="n in 20" :key="n" :value="n">{{ n }}</option>
                    </select>
                  </div>

                  <div v-if="totalPrice !== null" class="rounded-lg bg-amber-50 px-4 py-3 text-amber-900">
                    <span class="font-semibold">Total ({{ quantity }} bicycle{{ quantity > 1 ? 's' : '' }}):</span>
                    <span class="ml-2 text-lg font-bold">{{ totalPrice?.toLocaleString() }} UZS</span>
                  </div>

                  <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                      <label class="mb-1 block text-sm font-medium text-stone-600">Start time</label>
                      <input
                        v-model="startTime"
                        type="datetime-local"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                        required
                      />
                    </div>
                    <div>
                      <label class="mb-1 block text-sm font-medium text-stone-600">End time</label>
                      <input
                        v-model="endTime"
                        type="datetime-local"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                        required
                      />
                    </div>
                  </div>

                  <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                      <label class="mb-1 block text-sm font-medium text-stone-600">Your name</label>
                      <input
                        v-model="customerName"
                        type="text"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                        required
                        placeholder="John Doe"
                      />
                    </div>
                    <div>
                      <label class="mb-1 block text-sm font-medium text-stone-600">Email</label>
                      <input
                        v-model="customerEmail"
                        type="email"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                        required
                        placeholder="john@example.com"
                      />
                    </div>
                    <div>
                      <label class="mb-1 block text-sm font-medium text-stone-600">Phone (optional)</label>
                      <input
                        v-model="customerPhone"
                        type="tel"
                        class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-stone-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500"
                        placeholder="+998 90 123 45 67"
                      />
                    </div>
                  </div>

                  <div v-if="submitError" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ submitError }}
                  </div>
                  <div v-if="submitSuccess" class="rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">
                    Booking submitted successfully. We will confirm by email.
                  </div>

                  <button
                    type="submit"
                    :disabled="submitting || !totalPrice"
                    class="w-full rounded-xl bg-amber-500 py-3 font-semibold text-white shadow-lg shadow-amber-500/20 transition hover:bg-amber-600 disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    {{ submitting ? 'Submitting…' : 'Submit booking' }}
                  </button>
                </form>

                <div v-else class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-center text-sm text-amber-800">
                  No rental routes are available at the moment. Check back later or contact the administrator.
                </div>
              </div>

              <div class="relative mt-4 h-40 overflow-hidden rounded-xl bg-stone-900/5 sm:h-56 lg:mt-0 lg:h-full">
                <img
                  src="/images/bicycle.jpg"
                  alt="OldKhiva bicycle"
                  class="h-full w-full object-cover"
                />
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <footer class="border-t border-white/10 bg-stone-900/90 py-6">
      <div class="mx-auto max-w-6xl px-4 text-center text-sm text-stone-400">
        OldKhiva Bicycle — Explore Khiva on two wheels.
      </div>
    </footer>
  </div>
</template>
