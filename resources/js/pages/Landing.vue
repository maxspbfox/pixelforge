<template>
    <div class="flex flex-1 flex-col">
        <Head title="Generate images from text"/>

        <section class="bg-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
                <div class="flex flex-col items-start gap-6">
                    <h1 class="text-4xl font-semibold tracking-tight text-balance text-gray-900 sm:text-5xl">
                        Describe an image. See the price before you make it.
                    </h1>

                    <p class="max-w-prose text-lg text-pretty text-gray-600">
                        Write a prompt, choose a size and quality, and get an estimate as you type.
                        You pay for what the generation actually used.
                    </p>

                    <div class="flex flex-wrap gap-3">
                        <template v-if="user">
                            <FormButton link :href="route('images.create')">Create Image</FormButton>
                            <FormButton link color="white" :href="route('images.index')">My Images</FormButton>
                        </template>

                        <template v-else>
                            <FormButton link :href="route('sign-up.create')">Create an Account</FormButton>
                            <FormButton link color="white" :href="route('login')">Sign In</FormButton>
                        </template>
                    </div>
                </div>

                <figure class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
                    <svg viewBox="0 0 480 320" class="block w-full" role="img" aria-label="Illustration of a lighthouse on a cliff at dawn">
                        <defs>
                            <linearGradient id="landing-sky" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#1e3a5f"/>
                                <stop offset="0.55" stop-color="#e08e79"/>
                                <stop offset="1" stop-color="#fbd38d"/>
                            </linearGradient>
                        </defs>
                        <rect width="480" height="320" fill="url(#landing-sky)"/>
                        <circle cx="150" cy="215" r="34" fill="#fff3d6"/>
                        <rect y="218" width="480" height="102" fill="#27527a"/>
                        <path d="M0 250h480M0 278h480M0 304h480" stroke="#3b6b96" stroke-width="3" stroke-dasharray="60 34"/>
                        <path d="M300 320V232l34-22h52l34 20 60-12v102z" fill="#1c2b3a"/>
                        <path d="M346 212l6-104h24l6 104z" fill="#f7f3ea"/>
                        <path d="M349 168l1-22h28l1 22z" fill="#c2453b"/>
                        <rect x="348" y="90" width="32" height="20" rx="2" fill="#fde68a"/>
                        <path d="M344 90l20-18 20 18z" fill="#c2453b"/>
                        <path d="M348 96L180 60v56z" fill="#fde68a" opacity="0.35"/>
                    </svg>

                    <figcaption class="flex items-center justify-between gap-4 p-4 text-sm text-gray-700">
                        A lighthouse on a cliff at dawn
                        <StatusBadge status="succeeded" is-final/>
                    </figcaption>
                </figure>
            </div>
        </section>

        <section class="border-t border-gray-200">
            <dl class="mx-auto grid max-w-6xl gap-8 px-4 py-16 sm:px-6 md:grid-cols-3">
                <div v-for="feature in features" :key="feature.title" class="flex flex-col gap-2">
                    <dt class="font-semibold text-gray-900">{{ feature.title }}</dt>
                    <dd class="text-sm/6 text-pretty text-gray-600">{{ feature.text }}</dd>
                </div>
            </dl>
        </section>
    </div>
</template>

<script>
import Guest from "@/layouts/Guest.vue";
import FormButton from "@/shared/FormButton.vue";
import StatusBadge from "@/shared/StatusBadge.vue";

export default {
    components: {FormButton, StatusBadge},
    layout: Guest,
    data() {
        return {
            features: [
                {
                    title: 'Estimates while you type',
                    text: 'The price range updates with your prompt, size, quality and reference images.',
                },
                {
                    title: 'Live progress',
                    text: 'Follow each image from submission to the finished result without reloading the page.',
                },
                {
                    title: 'Failed generations are free',
                    text: 'You are charged only when an image is ready, and your history shows the exact amount.',
                },
            ],
        };
    },
    computed: {
        user() {
            return this.$page.props.auth?.user;
        },
    },
}
</script>
