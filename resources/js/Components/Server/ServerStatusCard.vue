<script setup lang="ts">
import Skeleton from 'primevue/skeleton'
import Tag from 'primevue/tag'
import AppCard from '@/Components/Core/AppCard.vue'
import { Formatter } from '@/objects/Formatter'
import { Translator } from '@/objects/Translator'
import type { ServerStatus } from '@/types/server'

type Props = {
  /** Skeletons take its place while it is undefined */
  status?: ServerStatus
}

defineProps<Props>()
</script>
<template>
  <AppCard :title="Translator.tl('status')" icon="dns" data-server-status>
    <div v-if="status" class="flex flex-col gap-4">
      <div class="flex flex-wrap items-center gap-3">
        <Tag
          :severity="status.online ? 'success' : 'danger'"
          :value="Translator.tl(status.online ? 'online' : 'offline')"
          data-server-online
        />
        <span
          v-if="status.startedAt"
          class="text-sm text-muted-color"
          v-text="
            Translator.tl('started_ago', {
              time: Formatter.date(status.startedAt, true),
            })
          "
        />
      </div>
      <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
        <dt class="text-muted-color" v-text="Translator.tl('version')" />
        <dd v-text="status.version ?? '-'" />
        <dt class="text-muted-color" v-text="Translator.tl('players')" />
        <dd class="flex flex-wrap gap-2" data-server-players>
          <Tag
            v-for="player in status.players"
            :key="player"
            severity="secondary"
            :value="player"
          />
          <span
            v-if="!status.players.length"
            class="text-muted-color"
            v-text="Translator.tl('nobody_playing')"
          />
        </dd>
      </dl>
    </div>
    <div v-else class="flex flex-col gap-3">
      <Skeleton width="6rem" height="1.75rem" />
      <Skeleton width="60%" height="1.25rem" />
      <Skeleton width="40%" height="1.25rem" />
    </div>
  </AppCard>
</template>
