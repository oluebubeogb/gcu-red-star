<script setup>
import { Link } from '@inertiajs/vue3';
import SiteLayout from '@/Layouts/SiteLayout.vue';
import TagList from '@/Components/TagList.vue';
import Icon from '@/Components/Icon.vue';
import Reveal from '@/Components/Reveal.vue';
defineProps({ member: Object, contributions: Object, contributionGroups: { type: Object, default: () => ({ groups: [], total: 0 }) }, tags: Array, isMe: Boolean });
const label = { student: 'Student', old_boy: 'Old Boy', teacher: 'Teacher / Staff', friend: 'Friend of GCU', editorial: 'Editorial team', admin: 'Administrator' };
</script>
<template>
    <SiteLayout :title="member.name">
        <section class="mx-auto max-w-4xl px-5 py-14">
            <div class="flex flex-wrap items-center gap-5">
                <img v-if="member.avatar" :src="member.avatar" :alt="member.name" class="h-20 w-20 rounded-full object-cover ring-1 ring-brown-soft/30" />
                <span v-else class="flex h-20 w-20 items-center justify-center rounded-full bg-star font-display text-3xl font-bold text-white">{{ member.name.charAt(0) }}</span>
                <div>
                    <p class="eyebrow"><Icon :name="member.category === 'student' ? 'cap' : member.category === 'teacher' ? 'book-open' : 'user'" />{{ label[member.category] || 'Member' }}</p>
                    <h1 class="font-display text-4xl font-extrabold">{{ member.name }}</h1>
                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink/60">
                        <span class="inline-flex items-center gap-1"><Icon name="at" />{{ member.username }}</span>
                        <Link v-if="member.admission_year" :href="route('sets.show', member.admission_year)" class="inline-flex items-center gap-1 hover:text-star"><Icon name="calendar" />Class of {{ member.admission_year }}</Link>
                        <Link v-if="member.house" :href="route('houses.show', member.house_slug)" class="inline-flex items-center gap-1 hover:text-star"><Icon name="shield" />{{ member.house }}</Link>
                    </p>
                </div>
            </div>
            <p v-if="member.bio" class="mt-6 max-w-2xl text-lg leading-relaxed text-ink/80">{{ member.bio }}</p>
            <p v-if="isMe && !member.public" class="mt-6 rounded-xl bg-pink-soft p-3 text-sm">Your profile is private — only you and the editors can see this page. <Link :href="route('profile.edit')" class="font-semibold underline">Change</Link></p>
            <div v-if="contributions.badges.length" class="mt-8 flex flex-wrap items-center gap-2">
                <span v-for="b in contributions.badges" :key="b" class="inline-flex items-center gap-1.5 rounded-full bg-star px-3 py-1 text-xs font-bold text-white"><Icon name="star" />{{ b }}</span>
            </div>

            <!-- Contributions: only types with a count above zero; the whole section is omitted when there are none. -->
            <section v-if="contributionGroups.total > 0" class="mt-10" aria-labelledby="contrib-h">
                <h2 id="contrib-h" class="flex items-center gap-2 font-display text-2xl font-bold"><Icon name="sparkles" class="text-star" />Contributions to The Red Star</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a v-for="g in contributionGroups.groups" :key="g.key" :href="`#c-${g.key}`" class="btn-micro inline-flex items-center gap-2 rounded-full bg-card px-3.5 py-1.5 text-sm font-semibold shadow-soft ring-1 ring-brown-soft/30 hover:text-star">
                        <Icon :name="g.icon" class="text-star" /><span class="tabular-nums">{{ g.count }}</span> {{ g.label }}
                    </a>
                </div>
                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <Reveal v-for="(g, i) in contributionGroups.groups" :key="g.key" :delay="i * 60">
                        <div :id="`c-${g.key}`" class="h-full rounded-2xl bg-card p-5 shadow-soft ring-1 ring-brown-soft/30">
                            <h3 class="flex items-center gap-2 font-display text-lg font-bold">
                                <span class="icon-badge !h-9 !w-9 !rounded-xl"><Icon :name="g.icon" /></span>{{ g.label }}
                                <span class="ml-auto rounded-full bg-blush px-2.5 py-0.5 text-sm font-bold tabular-nums text-star-700">{{ g.count }}</span>
                            </h3>
                            <ul v-if="g.items.length" class="mt-3 divide-y divide-brown-soft/20">
                                <li v-for="(it, j) in g.items" :key="j" class="py-2.5">
                                    <Link v-if="it.url" :href="it.url" class="group flex items-start gap-2">
                                        <Icon name="arrow-right" class="mt-1 text-brown/50 transition group-hover:translate-x-0.5 group-hover:text-star" />
                                        <span class="min-w-0"><span class="block font-semibold group-hover:text-star">{{ it.title }}</span><span class="block text-xs text-ink/55">{{ it.meta }}</span></span>
                                    </Link>
                                    <span v-else class="block"><span class="block font-semibold">{{ it.title }}</span><span class="block text-xs text-ink/55">{{ it.meta }}</span></span>
                                </li>
                            </ul>
                            <Link v-if="g.url" :href="g.url" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold text-star">Open<Icon name="arrow-right" /></Link>
                            <p v-if="g.count > g.items.length && g.items.length" class="mt-2 text-xs text-ink/50">Showing the latest {{ g.items.length }} of {{ g.count }}.</p>
                        </div>
                    </Reveal>
                </div>
            </section>

            <h2 class="mt-10 flex items-center gap-2 font-display text-2xl font-bold"><Icon name="image" class="text-star" />Tagged in the archive</h2>
            <div class="mt-4"><TagList :tags="tags" empty="Not tagged in any edition yet." /></div>
        </section>
    </SiteLayout>
</template>
