<template>
    <component
        :is="link ? 'Link' : 'button'"
        :type="link ? null : 'button'"
        class="inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm/6 font-semibold text-nowrap cursor-pointer shadow-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50"
        :class="colors[color]"
    >
        <slot/>
    </component>
</template>

<script>
export default {
    props: {
        color: {type: String, default: 'sky'},
        link: {type: Boolean, default: false},
    },
    data() {
        return {
            colors: {
                red: 'bg-red-600 text-white hover:bg-red-700',
                green: 'bg-green-700 text-white hover:bg-green-800',
                blue: 'bg-blue-600 text-white hover:bg-blue-700',
                yellow: 'bg-yellow-400 text-gray-900 hover:bg-yellow-500',
                cyan: 'bg-cyan-700 text-white hover:bg-cyan-800',
                sky: 'bg-sky-700 text-white hover:bg-sky-800',
                gray: 'bg-gray-600 text-white hover:bg-gray-700',
                white: 'bg-white text-gray-800 border border-gray-300 hover:bg-gray-50',
            },
        };
    },
}
</script>
