<template>
    <div class="flex min-h-screen flex-col bg-gray-50">
        <AppHeader/>

        <main class="min-w-0 flex-1">
            <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
                <slot/>
            </div>
        </main>

        <AppFooter/>
    </div>
</template>

<script>
import AppFooter from "@/shared/AppFooter.vue";
import AppHeader from "@/shared/AppHeader.vue";

export default {
    components: {AppFooter, AppHeader},
}
</script>
