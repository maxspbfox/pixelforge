<template>
    <div class="flex min-h-screen flex-col bg-gray-50">
        <AppHeader/>

        <main class="flex flex-1 flex-col justify-center">
            <slot/>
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
