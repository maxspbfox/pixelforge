<template>
    <AuthCard title="Sign Up" description="Create an account to start generating images.">
        <Head title="Sign Up"/>

        <form @submit.prevent="submit" class="flex flex-col gap-5">
            <div>
                <FormLabel required for="name">
                    Name
                </FormLabel>

                <FormInput
                    id="name"
                    type="text"
                    name="name"
                    autocomplete="name"
                    v-model="form.name"
                    @focus="form.clearErrors('name')"
                />

                <FormError v-if="form.errors.name">
                    {{ form.errors.name }}
                </FormError>
            </div>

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
                    autocomplete="new-password"
                    v-model="form.password"
                    @focus="form.clearErrors('password')"
                />

                <FormError v-if="form.errors.password">
                    {{ form.errors.password }}
                </FormError>
            </div>

            <div>
                <FormLabel required for="password_confirmation">
                    Password Confirmation
                </FormLabel>

                <FormInput
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    v-model="form.password_confirmation"
                    @focus="form.clearErrors('password_confirmation')"
                />

                <FormError v-if="form.errors.password_confirmation">
                    {{ form.errors.password_confirmation }}
                </FormError>
            </div>

            <FormButton type="submit" class="w-full" :disabled="form.processing">
                {{ form.processing ? 'Creating account…' : 'Sign Up' }}
            </FormButton>
        </form>

        <template #footer>
            Already have an account?
            <Link :href="route('login')" class="font-medium text-sky-700 hover:underline">
                Sign in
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
                name: null,
                email: null,
                password: null,
                password_confirmation: null,
            })
        };
    },
    methods: {
        submit() {
            this.form.post(this.route('sign-up.store'));
        }
    },
}
</script>
