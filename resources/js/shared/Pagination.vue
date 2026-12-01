<template>
    <nav
        class="flex flex-row flex-wrap items-center justify-between gap-4"
        aria-label="Pagination"
    >
        <p class="text-sm text-gray-600">
            Showing {{ model.from }} to {{ model.to }} of {{ model.total }} results
        </p>

        <ul
            v-if="model.last_page > 1"
            class="flex flex-row items-center overflow-x-auto rounded-lg border border-gray-200 divide-x divide-gray-200 bg-white text-sm shadow-sm"
        >
            <li
                v-for="(link, index) in model.links"
                :key="`pagination-link-${index}`"
            >
                <Link
                    v-if="link.url"
                    :href="link.url"
                    v-html="link.label"
                    as="button"
                    class="h-10 px-3 flex items-center justify-center text-nowrap cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-sky-500"
                    :class="link.active ? 'bg-sky-100 font-bold text-sky-800' : 'hover:bg-gray-100'"
                    :aria-current="link.active ? 'page' : null"
                    prefetch="click"
                    preserve-scroll
                />
                <span
                    v-else
                    class="h-10 px-3 flex items-center justify-center text-nowrap cursor-not-allowed text-gray-400"
                    aria-disabled="true"
                    v-html="link.label"
                ></span>
            </li>
        </ul>
    </nav>
</template>

<script>
export default {
    props: {
        model: Object,
    },
}
</script>

