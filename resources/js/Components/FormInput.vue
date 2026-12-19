<script setup>
    import { computed, ref } from 'vue';
    import { EyeIcon, EyeSlashIcon } from '@heroicons/vue/24/outline';

    const props = defineProps({
        modelValue: [String, Number],
        label: String,
        name: String,
        placeholder: String,
        type: String,
        min: Number,
        className: String,
        labelClass: String,
        inputClass: [String, Array, Object],
        hideLabel: Boolean,
        required: Boolean,
        error: String,
        hideError: Boolean,
        disabled: Boolean,
        // Adds a show/hide button to a password field. Off by default, so saved API secrets stay hidden.
        revealable: Boolean
    })

    const isRevealed = ref(false);
    const canReveal = computed(() => props.revealable && props.type === 'password');

    const emit = defineEmits(['update:modelValue']);
    const updateValue = (event) => {
        emit('update:modelValue', event.target.value);
    };
</script>
<template>
    <div :class="className">
        <label v-if="!hideLabel" for="name" class="ui-form-label" :class="labelClass">{{ label ?? name }}</label>
        <div :class="{ relative: canReveal }">
            <input
            class="ui-input placeholder:text-gray-400"
            :class="[inputClass || 'sm:text-sm sm:leading-6', error ? 'ui-input-error' : '', canReveal ? '!pe-12' : '']"
            :type="canReveal && isRevealed ? 'text' : type"
            :value="props.modelValue"
            @input="updateValue"
            :step="'any'"
            :min="min"
            :placeholder="placeholder"
            :disabled="disabled"
            :required="required"
            />
            <button
            v-if="canReveal"
            type="button"
            class="absolute inset-y-0 end-0 flex w-11 items-center justify-center rounded-lg text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-emerald-600 disabled:opacity-50"
            :disabled="disabled"
            :aria-label="isRevealed ? $t('Hide password') : $t('Show password')"
            :aria-pressed="isRevealed"
            @click="isRevealed = !isRevealed"
            >
                <EyeIcon v-if="!isRevealed" class="h-5 w-5" aria-hidden="true" />
                <EyeSlashIcon v-else class="h-5 w-5" aria-hidden="true" />
            </button>
        </div>
        <div v-if="error && !hideError" class="ui-form-error">{{ error }}</div>
    </div>
</template>
