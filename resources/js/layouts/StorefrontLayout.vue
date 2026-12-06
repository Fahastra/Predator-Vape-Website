<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Boxes, CheckCircle2, LayoutDashboard, LogIn, LogOut, UserCircle2, XCircle } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import type { SharedPageProps } from '@/types';

const page = usePage<SharedPageProps>();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);

function logout(): void {
    router.post(route('logout'));
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50">
        <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                <Link :href="route('catalog.index')" class="flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-700 text-white shadow-xs">
                        <Boxes class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-sm font-bold tracking-tight text-slate-900">Predator Vape Store</p>
                        <p class="text-[11px] font-medium text-teal-700">Katalog Stok Real-Time</p>
                    </div>
                </Link>

                <div class="flex items-center gap-2.5">
                    <template v-if="user">
                        <Link
                            v-if="user.role === 'admin' || user.role === 'manager'"
                            :href="route('dashboard')"
                        >
                            <Button size="sm" variant="default">
                                <LayoutDashboard class="h-4 w-4" />
                                <span>Dashboard</span>
                            </Button>
                        </Link>
                        <Link v-else :href="route('customer.profile')">
                            <Button size="sm" variant="outline">
                                <UserCircle2 class="h-4 w-4" />
                                <span>{{ user.name }}</span>
                            </Button>
                        </Link>
                        <Button size="sm" variant="ghost" @click="logout">
                            <LogOut class="h-4 w-4" />
                            <span class="hidden sm:inline">Keluar</span>
                        </Button>
                    </template>
                    <template v-else>
                        <Link :href="route('register')">
                            <Button size="sm" variant="ghost">Daftar Pelanggan</Button>
                        </Link>
                        <Link :href="route('login')">
                            <Button size="sm" variant="default">
                                <LogIn class="h-4 w-4" />
                                <span>Masuk</span>
                            </Button>
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="flash.success || flash.error" class="mb-6 space-y-2">
                <div
                    v-if="flash.success"
                    class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                >
                    <CheckCircle2 class="h-4 w-4 shrink-0 text-emerald-600" />
                    <span>{{ flash.success }}</span>
                </div>
                <div
                    v-if="flash.error"
                    class="flex items-center gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
                >
                    <XCircle class="h-4 w-4 shrink-0 text-rose-600" />
                    <span>{{ flash.error }}</span>
                </div>
            </div>

            <slot />
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8">
                <p>&copy; {{ new Date().getFullYear() }} Predator Vape Store — Katalog ketersediaan stok layak jual secara real-time.</p>
                <p>Pembelian dilakukan langsung secara tunai (Cash) di toko offline.</p>
            </div>
        </footer>
    </div>
</template>
