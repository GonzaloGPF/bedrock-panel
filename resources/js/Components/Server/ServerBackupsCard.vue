<script setup lang="ts">
import Skeleton from 'primevue/skeleton'
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppButton from '@/Components/Core/AppButton.vue'
import AppCard from '@/Components/Core/AppCard.vue'
import AppEmpty from '@/Components/Core/AppEmpty.vue'
import { Formatter } from '@/objects/Formatter'
import { Translator } from '@/objects/Translator'
import type { Backup } from '@/types/server'

type Props = {
  /** Skeletons take their place while it is undefined */
  backups?: Backup[]
  /** Another operation is on the way: the button waits */
  busy?: boolean
}

defineProps<Props>()

const sending = ref(false)

const backUp = () =>
  router.post(
    route('server-backups.store'),
    {},
    {
      preserveScroll: true,
      onStart: () => (sending.value = true),
      onFinish: () => (sending.value = false),
    }
  )
</script>
<template>
  <AppCard
    :title="Translator.tl('backups')"
    icon="inventory_2"
    data-server-backups
  >
    <div class="flex flex-col gap-3">
      <div>
        <AppButton
          :label="Translator.tl('back_up_now')"
          icon="save"
          size="small"
          :loading="sending"
          :disabled="busy"
          data-back-up
          @click="backUp"
        />
      </div>
      <ul v-if="backups?.length" class="flex flex-col gap-2">
        <li
          v-for="backup in backups"
          :key="backup.name"
          class="flex flex-wrap justify-between gap-2 text-sm"
          data-backup
        >
          <span class="font-mono" v-text="backup.name" />
          <span class="text-muted-color">
            {{ Formatter.bytes(backup.size) }} ·
            {{ Formatter.date(backup.createdAt, true) }}
          </span>
        </li>
      </ul>
      <AppEmpty
        v-else-if="backups"
        :label="Translator.tl('no_backups')"
        class="text-muted-color"
      />
      <div v-else class="flex flex-col gap-2">
        <Skeleton width="100%" height="1.25rem" />
        <Skeleton width="90%" height="1.25rem" />
      </div>
    </div>
  </AppCard>
</template>
