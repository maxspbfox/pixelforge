<template>
    <AuthCard title="Sign In" description="Welcome back. Sign in to create images.">
        <Head title="Sign In"/>

        <form @submit.prevent="submit" class="flex flex-col gap-5">
            <div>
                <FormLabel required for="email">
                    Email
                </FormLabel>

                <FormInput
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    v-model="form.email"
                    @focus="form.clearErrors('email')"
                />

                <FormError v-if="form.errors.email">
                    {{ form.errors.email }}
                </FormError>
            </div>

            <div>
                <FormLabel required for="password">
                    Password
                </FormLabel>

                <FormInput
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    v-model="form.password"
                    @focus="form.clearErrors('password')"
                />

                <FormError v-if="form.errors.password">
                    {{ form.errors.password }}
                </FormError>
            </div>

            <FormButton type="submit" class="w-full" :disabled="form.processing">
                {{ form.processing ? 'Signing in…' : 'Sign In' }}
            </FormButton>
        </form>

        <template #footer>
            Don't have an account?
            <Link :href="route('sign-up.create')" class="font-medium text-sky-700 hover:underline">
                Sign up
            </Link>
        </template>
    </AuthCard>
</template>

<script>
import Guest from "@/layouts/Guest.vue";
import AuthCard from "@/shared/AuthCard.vue";
import FormLabel from "@/shared/FormLabel.vue";
import FormError from "@/shared/FormError.vue";
import FormInput from "@/shared/FormInput.vue";
import FormButton from "@/shared/FormButton.vue";

import {useForm} from "@inertiajs/vue3";

export default {
    components: {AuthCard, FormInput, FormLabel, FormError, FormButton},
    layout: Guest,
    data() {
        return {
            form: useForm({
                email: null,
                password: null,
            })
        };
    },
    methods: {
        submit() {
            this.form.post(this.route('session.store'));
        }
    },
}
</script>
