<template>
    <nav
        class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 pt-6"
        aria-label="Pagination"
    >
        <p class="text-sm text-gray-600 tabular-nums">
            Showing {{ model.from }} to {{ model.to }} of {{ model.total }} images
        </p>

        <div v-if="model.last_page > 1" class="flex items-center gap-1 text-sm max-sm:w-full max-sm:justify-between">
            <component
                :is="previous.url ? 'Link' : 'span'"
                :href="previous.url"
                :class="[linkClass, previous.url ? enabledClass : disabledClass]"
                :aria-disabled="previous.url ? null : 'true'"
            >
                <span aria-hidden="true">←</span> Previous
            </component>

            <span class="text-gray-600 tabular-nums sm:hidden">
                {{ model.current_page }} / {{ model.last_page }}
            </span>

            <ul class="flex items-center gap-1 max-sm:hidden">
                <li v-for="(link, index) in pages" :key="`pagination-link-${index}`">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        :class="[linkClass, link.active ? activeClass : enabledClass]"
                        :aria-label="`Page ${link.label}`"
                        :aria-current="link.active ? 'page' : null"
                    >
                        {{ link.label }}
                    </Link>

                    <span v-else :class="[linkClass, disabledClass]">…</span>
                </li>
            </ul>

            <component
                :is="next.url ? 'Link' : 'span'"
                :href="next.url"
                :class="[linkClass, next.url ? enabledClass : disabledClass]"
                :aria-disabled="next.url ? null : 'true'"
            >
                Next <span aria-hidden="true">→</span>
            </component>
        </div>
    </nav>
</template>

<script>
export default {
    props: {
        model: Object,
    },
    data() {
        return {
            linkClass: 'flex h-9 min-w-9 items-center justify-center gap-1 rounded-md px-3 font-medium tabular-nums transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500',
            activeClass: 'bg-sky-700 text-white',
            enabledClass: 'text-gray-700 hover:bg-gray-200',
            disabledClass: 'text-gray-400',
        };
    },
    computed: {
        previous() {
            return this.model.links[0];
        },
        next() {
            return this.model.links[this.model.links.length - 1];
        },
        pages() {
            return this.model.links.slice(1, -1);
        },
    },
}
</script>
