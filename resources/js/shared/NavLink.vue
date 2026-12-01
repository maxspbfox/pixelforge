<template>
    <Link
        class="rounded-md px-3 py-2 text-sm font-medium text-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
        :class="active ? 'bg-gray-100 text-gray-900' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
        :aria-current="active ? 'page' : null"
    >
        <slot/>
    </Link>
</template>

<script>
export default {
    props: {
        active: {type: Boolean, default: false},
    },
}
</script>
