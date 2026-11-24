<template>
    <template v-if="link">
        <template v-for="(className, colorName) in colors">
            <Link
                v-if="color===colorName"
                v-bind="$attrs"
                :class="[baseClass, className]"
            >
                <slot/>
            </Link>
        </template>

    </template>

    <template v-else>
        <template v-for="(className, colorName) in colors">
            <button
                v-if="color===colorName"
                v-bind="{type: 'button', ...$attrs}"
                :class="[baseClass, className]"
            >
                <slot/>
            </button>
        </template>
    </template>

</template>

<script>

export default {
    props: {
        color: {type: String, default: 'sky'},
        link: {type: Boolean, default: false},
    },
    data() {
        return {
            baseClass: 'text-white font-semibold px-3 py-2 disabled:bg-gray-300 cursor-pointer',
            colors: {
                red: 'bg-red-500 hover:bg-red-700',
                green: 'bg-green-500 hover:bg-green-700',
                blue: 'bg-blue-500 hover:bg-blue-700',
                yellow: 'bg-yellow-500 hover:bg-yellow-700',
                cyan: 'bg-cyan-500 hover:bg-cyan-700',
                sky: 'bg-sky-500 hover:bg-sky-700',
                gray: 'bg-gray-500 hover:bg-gray-700',
            },
        };
    },
}
</script>
