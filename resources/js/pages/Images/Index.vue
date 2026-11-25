<template>

    <Link :href="route('images.create')" class="text-blue-500 hover:underline">
        Create Image
    </Link>

    <h1 class="text-3xl my-6">Images</h1>

    <div>
        Data:
        {{ images.data }}
    </div>

    <div>
        Links:
        {{ images.links}}
    </div>

</template>

<script>
import Layout from "@/layouts/Layout.vue"

export default {
    props: {
        images: Object,
    },
    layout: Layout,
}
</script>
