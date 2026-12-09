<script setup lang="ts">
import AppCard from '@/Components/Core/AppCard.vue'
import AppForm from '@/Components/Core/AppForm.vue'
import iText from '@/Components/Inputs/iText.vue'
import useForm from '@/composables/useForm.js'
import { Translator } from '@/objects/Translator'

const { form } = useForm({ message: '' })

const submit = () =>
  form.post(route('server-messages.store'), {
    preserveScroll: true,
    onSuccess: () => form.reset(),
  })
</script>
<template>
  <AppCard
    :title="Translator.tl('write_to_players')"
    icon="chat"
    data-server-message
  >
    <AppForm
      :label="Translator.actionTitle('send')"
      :loading="form.processing"
      @submit="submit"
    >
      <iText
        v-model="form.message"
        :error="form.errors.message"
        name="message"
        :maxlength="200"
      />
    </AppForm>
  </AppCard>
</template>
