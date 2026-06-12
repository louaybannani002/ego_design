<script setup>
import { onMounted, ref } from 'vue';
import { getJson, patchJson } from '../lib/api';

const token = ref(localStorage.getItem('ego_admin_token') || '');
const authenticated = ref(false);
const orders = ref([]);
const error = ref('');
const loading = ref(false);

const statuses = ['pending', 'in_production', 'shipped', 'delivered', 'cancelled'];

async function loadOrders() {
    loading.value = true;
    error.value = '';
    try {
        const data = await fetch('/api/admin/orders', {
            headers: { Accept: 'application/json', 'X-Admin-Token': token.value },
        }).then(async (r) => {
            if (!r.ok) throw new Error(r.status === 401 ? 'Invalid admin token.' : 'Could not load orders.');
            return r.json();
        });
        orders.value = data.data;
        authenticated.value = true;
        localStorage.setItem('ego_admin_token', token.value);
    } catch (e) {
        error.value = e.message;
        authenticated.value = false;
    } finally {
        loading.value = false;
    }
}

async function updateStatus(order, status) {
    try {
        await patchJson(`/api/admin/orders/${order.reference}/status`, { status }, { 'X-Admin-Token': token.value });
        order.status = status;
    } catch (e) {
        alert(e.message);
    }
}

onMounted(() => {
    if (token.value) loadOrders();
});
</script>

<template>
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <h1 class="text-2xl font-bold text-ink">Orders dashboard</h1>

        <div v-if="!authenticated" class="mt-6 max-w-sm">
            <label class="block text-sm font-medium text-stone-700">
                Admin token
                <input v-model="token" type="password" class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2.5 focus:border-ink focus:outline-none" @keyup.enter="loadOrders" />
            </label>
            <button class="mt-3 rounded-full bg-ink px-6 py-2.5 text-sm font-semibold text-cream" :disabled="loading" @click="loadOrders">
                {{ loading ? 'Checking…' : 'Sign in' }}
            </button>
            <p v-if="error" class="mt-2 text-sm text-red-600">{{ error }}</p>
        </div>

        <div v-else class="mt-6 overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-xs text-stone-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Design</th>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Delivery</th>
                        <th class="px-4 py-3">Size / Qty</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="order in orders" :key="order.reference" class="border-b border-stone-100 align-top">
                        <td class="px-4 py-3">
                            <a v-if="order.preview_url" :href="order.preview_url" target="_blank">
                                <img :src="order.preview_url" class="h-16 w-24 rounded-lg border border-stone-100 object-cover" alt="" />
                            </a>
                            <a v-if="order.artwork_url" :href="order.artwork_url" target="_blank" class="mt-1 block text-xs text-accent underline">artwork file</a>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ order.reference }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ order.customer_name }}</p>
                            <p class="text-xs text-stone-500">{{ order.phone }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ order.city }}</p>
                            <p class="text-xs text-stone-500">{{ order.address }}</p>
                        </td>
                        <td class="px-4 py-3">EU {{ order.shoe_size }} × {{ order.quantity }}</td>
                        <td class="px-4 py-3 font-semibold">{{ order.total_tnd }} TND</td>
                        <td class="px-4 py-3">
                            <select
                                :value="order.status"
                                class="rounded-lg border border-stone-300 px-2 py-1.5 text-xs"
                                @change="updateStatus(order, $event.target.value)"
                            >
                                <option v-for="status in statuses" :key="status" :value="status">{{ status.replace('_', ' ') }}</option>
                            </select>
                        </td>
                    </tr>
                    <tr v-if="orders.length === 0">
                        <td colspan="7" class="px-4 py-10 text-center text-stone-400">No orders yet.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
