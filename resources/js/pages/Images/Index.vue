<template>
    <div class="flex flex-col gap-6">
        <Head title="Images"/>

        <div class="flex items-center justify-between gap-4">
            <h1 class="text-3xl">Images</h1>

            <FormButton link color="green" :href="route('images.create')">
                Create Image
            </FormButton>
        </div>

        <template v-if="images.data.length > 0">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <ImageCard
                    v-for="image in images.data"
                    :key="image.id"
                    :image="image"
                />
            </div>

            <Pagination :model="images.meta"/>
        </template>

        <p v-else class="rounded-lg border border-dashed border-gray-300 p-12 text-center text-gray-500">
            You have no images yet.
        </p>
    </div>
</template>

<script>
import Layout from "@/layouts/Layout.vue"
import FormButton from "@/shared/FormButton.vue";
import ImageCard from "@/shared/ImageCard.vue";
import Pagination from "@/shared/Pagination.vue";

export default {
    components: {FormButton, ImageCard, Pagination},
    props: {
        images: Object,
    },
    layout: Layout,
}
</script>
