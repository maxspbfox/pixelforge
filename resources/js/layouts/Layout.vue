<template>
    <div class="flex flex-col min-h-screen">
        <header class="h-20 w-full bg-blue-100  flex items-center justify-between px-6">
            <div>
                Hi, {{ user?.name }}
            </div>

            <nav>
                <form @submit.prevent="submit">
                    <FormButton type="submit">
                        Sign Out
                    </FormButton>

                </form>
            </nav>
        </header>

        <main class="bg-gray-100 flex-1 min-w-0">
            <div class="mx-auto max-w-6xl py-6">
                <slot/>
            </div>
        </main>

        <footer class="bg-black text-white h-20 flex items-center justify-center">
            Footer
        </footer>
    </div>


</template>

<script>
import FormButton from "../shared/FormButton.vue";
import {router, usePage} from "@inertiajs/vue3";


export default {
    components: {FormButton},
    methods: {
        submit() {
            router.delete(this.route('session.destroy'))
        }
    },
    computed: {
        user() {
            return usePage().props.auth?.user;
        }
    }

}
</script>

<style lang="scss" scoped>

</style>
