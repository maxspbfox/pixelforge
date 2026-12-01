<template>
    <div class="mx-auto flex w-full max-w-md flex-col gap-6 px-4 py-12 sm:px-6">
        <div class="flex flex-col gap-1 text-center">
            <h1 class="text-2xl font-semibold text-gray-900">{{ title }}</h1>
            <p class="text-sm text-gray-600">{{ description }}</p>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <slot/>
        </div>

        <p class="text-center text-sm text-gray-600">
            <slot name="footer"/>
        </p>
    </div>
</template>

<script>
export default {
    props: {
        title: {type: String, required: true},
        description: {type: String, required: true},
    },
}
</script>
