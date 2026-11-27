<script setup>
import { ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import Wordmark from '@/Components/Wordmark.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ title: String });
const page = usePage();
const open = ref(false);
const nav = [
    { label: 'Editions', route: 'editions.index', icon: 'book-open' },
    { label: 'Search', route: 'search', icon: 'search' },
    ...(page.props.ai?.ask ? [{ label: 'Ask', route: 'ask', icon: 'sparkles' }] : []),
    { label: 'Sets', route: 'sets.index', icon: 'users' },
    { label: 'Homecoming', route: 'homecoming', icon: 'flag' },
    { label: 'Contribute', route: 'contribute', icon: 'pen' },
    { label: 'About', route: 'about', icon: 'info' },
];
const year = new Date().getFullYear();
</script>
<template>
    <Head :title="title" />
    <div class="min-h-screen bg-milk text-ink">
        <div class="h-1.5 bg-gradient-to-r from-star via-star to-pink"></div>
        <header class="sticky top-0 z-40 border-b border-brown-soft/30 bg-milk/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-5 py-3">
                <Wordmark compact />
                <nav class="hidden items-center gap-5 lg:flex">
                    <Link v-for="n in nav" :key="n.route" :href="route(n.route)"
                          :class="route().current(n.route) ? 'text-star' : 'text-ink/75 hover:text-star'"
                          class="nav-link inline-flex items-center gap-1.5 text-sm font-semibold transition"><Icon :name="n.icon" class="opacity-70" />{{ n.label }}</Link>
                </nav>
                <div class="hidden items-center gap-3 lg:flex">
                    <template v-if="page.props.auth.user">
                        <Link v-if="page.props.auth.user.is_editor" :href="route('hq.index')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brown hover:text-star"><Icon name="dashboard" />HQ</Link>
                        <Link :href="route('dashboard')" class="btn-micro inline-flex items-center gap-1.5 rounded-full bg-ink px-4 py-2 text-sm font-semibold text-milk hover:bg-star"><Icon name="user" />My Red Star</Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink/75 hover:text-star"><Icon name="log-in" />Sign in</Link>
                        <Link :href="route('register')" class="btn-micro inline-flex items-center gap-1.5 rounded-full bg-star px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-star-700"><Icon name="user-plus" />Join free</Link>
                    </template>
                </div>
                <button class="rounded-lg p-2 lg:hidden" @click="open = !open" aria-label="Menu">
                    <Icon :name="open ? 'x' : 'menu'" class="!h-6 !w-6" />
                </button>
            </div>
            <div v-if="open" class="border-t border-brown-soft/30 bg-milk px-5 pb-6 pt-5 sm:px-8 lg:hidden">
                <nav class="grid grid-cols-2 gap-3 min-[560px]:grid-cols-3 md:grid-cols-4" aria-label="Main">
                    <Link v-for="n in nav" :key="n.route" :href="route(n.route)"
                          :class="route().current(n.route) ? 'ring-star text-star' : 'ring-brown-soft/30'"
                          class="card-lift flex flex-col items-start gap-3 rounded-2xl bg-card p-4 text-[15px] font-semibold shadow-soft ring-1">
                        <span class="icon-badge !h-10 !w-10 !rounded-xl"><Icon :name="n.icon" class="!h-5 !w-5" /></span>{{ n.label }}
                    </Link>
                </nav>
                <div class="mt-5 grid grid-cols-2 gap-3 sm:max-w-md">
                    <template v-if="page.props.auth.user">
                        <Link :href="route('dashboard')" class="col-span-2 flex items-center justify-center gap-1.5 rounded-full bg-ink py-3 text-sm font-semibold text-milk"><Icon name="user" />My Red Star</Link>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="flex items-center justify-center gap-1.5 rounded-full border border-ink/20 py-3 text-sm font-semibold"><Icon name="log-in" />Sign in</Link>
                        <Link :href="route('register')" class="flex items-center justify-center gap-1.5 rounded-full bg-star py-3 text-sm font-semibold text-white"><Icon name="user-plus" />Join free</Link>
                    </template>
                </div>
            </div>
        </header>

        <div v-if="page.props.flash?.status || page.props.errors?.payment" class="mx-auto mt-4 max-w-5xl px-5">
            <p v-if="page.props.flash?.status" class="rounded-xl bg-pink-soft px-4 py-3 text-sm font-semibold text-star-800">{{ page.props.flash.status }}</p>
            <p v-if="page.props.errors?.payment" class="rounded-xl bg-star px-4 py-3 text-sm font-semibold text-white">{{ page.props.errors.payment }}</p>
        </div>
        <Transition name="page" mode="out-in">
            <main :key="page.url"><slot /></main>
        </Transition>

        <footer class="mt-24 bg-ink text-milk">
            <div class="mx-auto grid max-w-6xl gap-10 px-5 py-14 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <Wordmark light />
                    <p class="mt-5 max-w-sm text-milk/70">The voice of Government College Umuahia — a digital publication, searchable archive and community for students, teachers and old boys.</p>
                </div>
                <div>
                    <h4 class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-pink"><Icon name="book-open" />Read</h4>
                    <ul class="mt-4 space-y-2 text-sm text-milk/80">
                        <li><Link :href="route('editions.index')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="book-open" class="opacity-60" />Editions</Link></li>
                        <li><Link :href="route('archive')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="archive" class="opacity-60" />Archive</Link></li>
                        <li><Link :href="route('houses.index')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="shield" class="opacity-60" />Houses</Link></li>
                        <li><Link :href="route('directory')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="briefcase" class="opacity-60" />Alumni businesses</Link></li>
                        <li><Link :href="route('sponsor.index')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="heart" class="opacity-60" />Sponsor</Link></li>
                        <li><Link :href="route('advertise')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="megaphone" class="opacity-60" />Advertise & notices</Link></li>
                    </ul>
                </div>
                <div>
                    <h4 class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-pink"><Icon name="users" />Community</h4>
                    <ul class="mt-4 space-y-2 text-sm text-milk/80">
                        <li><Link :href="route('contribute')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="pen" class="opacity-60" />Contribute</Link></li>
                        <li><Link :href="route('about')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="info" class="opacity-60" />About</Link></li>
                        <li><Link :href="route('register')" class="inline-flex items-center gap-2 hover:text-white"><Icon name="user-plus" class="opacity-60" />Join free</Link></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-white/10">
                <div class="mx-auto max-w-6xl px-5 py-5 text-xs text-milk/50">
                    <span>© {{ year }} The Red Star · Government College Umuahia</span>
                </div>
            </div>
        </footer>
    </div>
</template>
