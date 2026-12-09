<script setup lang="ts">
import Skeleton from 'primevue/skeleton'
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'
import AppButton from '@/Components/Core/AppButton.vue'
import AppCard from '@/Components/Core/AppCard.vue'
import { Translator } from '@/objects/Translator'
import { useConfirm } from '@/stores/confirm'
import type { ServerUpgrade } from '@/types/server'

type Props = {
  /** Skeletons take its place while it is undefined */
  upgrade?: ServerUpgrade
  installed?: string | null
  /** Another operation is on the way: the button waits */
  busy?: boolean
}

const props = defineProps<Props>()

const { showConfirm } = useConfirm()
const sending = ref(false)

async function upgradeServer() {
  const confirmed = await showConfirm(
    Translator.tl('upgrade_confirm', { version: props.upgrade?.latest ?? '' }),
    { okText: Translator.tl('upgrade') }
  )

  if (!confirmed) return

  router.post(
    route('server-upgrades.store'),
    {},
    {
      preserveScroll: true,
      onStart: () => (sending.value = true),
      onFinish: () => (sending.value = false),
    }
  )
}
</script>
<template>
  <AppCard
    :title="Translator.tl('upgrades')"
    icon="upgrade"
    data-server-upgrade
  >
    <div v-if="upgrade" class="flex flex-col gap-3">
      <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
        <dt
          class="text-muted-color"
          v-text="Translator.tl('installed_version')"
        />
        <dd v-text="installed ?? '-'" />
        <dt class="text-muted-color" v-text="Translator.tl('latest_version')" />
        <dd data-latest-version v-text="upgrade.latest ?? '-'" />
      </dl>
      <div v-if="upgrade.available">
        <AppButton
          :label="
            Translator.tl('upgrade_to', { version: upgrade.latest ?? '' })
          "
          icon="upgrade"
          size="small"
          :loading="sending"
          :disabled="busy"
          data-upgrade
          @click="upgradeServer"
        />
      </div>
      <p
        v-else
        class="text-sm text-muted-color"
        v-text="Translator.tl('up_to_date')"
      />
    </div>
    <div v-else class="flex flex-col gap-2">
      <Skeleton width="60%" height="1.25rem" />
      <Skeleton width="50%" height="1.25rem" />
    </div>
  </AppCard>
</template>
