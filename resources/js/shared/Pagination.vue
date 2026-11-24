<template>
    <nav
        class="flex flex-row flex-wrap items-center justify-between gap-4"
        :aria-label="$t('pagination.navigation')"
    >
        <p class="pagination-label text-sm">
            {{ $t('pagination.info', {from: model.from, to: model.to, total: model.total}) }}
        </p>

        <ul class="pagination-list flex flex-row items-center overflow-x-auto rounded-lg border shadow-sm">
            <li
                v-for="(link, index) in model.links"
                :key="`pagination-link-${index}`"
                class="pagination-item"
            >
                <Link
                    v-if="link.url"
                    :href="link.url"
                    v-html="link.label"
                    as="button"
                    class="pagination-link h-10 px-3 flex items-center justify-center text-nowrap cursor-pointer transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-(--table-link-color)"
                    :class="{'pagination-link-active font-bold': link.active}"
                    :aria-current="link.active ? 'page' : null"
                    prefetch="click"
                    preserve-scroll
                    :only="only ?? []"
                    :preserve-state="only !== null"
                />
                <span
                    v-else
                    class="pagination-link pagination-link-disabled h-10 px-3 flex items-center justify-center text-nowrap cursor-not-allowed"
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
        only: {
            type: Array,
            default: null,
        },
    },
}
</script>

<style scoped lang="scss">
.pagination-label {
    color: var(--table-text);
}

.pagination-list {
    background-color: var(--table-bg);
    border-color: var(--table-border);
}

.pagination-item + .pagination-item {
    border-left: 1px solid var(--table-border);
}

.pagination-link {
    color: var(--table-text);
}

.pagination-link:hover:not(.pagination-link-disabled):not(.pagination-link-active) {
    background-color: var(--table-row-hover);
}

.pagination-link-active {
    color: var(--table-link-color);
    background-color: color-mix(in srgb, var(--table-link-color) 12%, transparent);
}

.pagination-link-disabled {
    opacity: 0.5;
}
</style>
