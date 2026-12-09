<script setup lang="ts">
import Tag from 'primevue/tag'
import AppCard from '@/Components/Core/AppCard.vue'
import { Formatter } from '@/objects/Formatter'
import { Translator } from '@/objects/Translator'
import type { OperationStatus, ServerOperation } from '@/types/server'

type Props = {
  operation: ServerOperation
}

defineProps<Props>()

const SEVERITIES: Record<OperationStatus, string> = {
  pending: 'secondary',
  running: 'info',
  succeeded: 'success',
  failed: 'danger',
}
</script>
<template>
  <AppCard
    :title="Translator.tConstName('server_operation_types', operation.type)"
    icon="terminal"
    data-server-operation
  >
    <div class="flex flex-col gap-3">
      <Tag
        :severity="SEVERITIES[operation.status]"
        :value="Translator.tConstName('operation_statuses', operation.status)"
        class="self-start"
        data-operation-status
      />
      <ol
        v-if="operation.log.length"
        class="flex max-h-80 flex-col gap-1 overflow-y-auto font-mono text-xs"
        data-operation-log
      >
        <li v-for="(step, index) in operation.log" :key="index">
          <span
            class="mr-2 text-muted-color"
            v-text="Formatter.timeFormat(step.at)"
          />
          <span v-text="step.message" />
        </li>
      </ol>
    </div>
  </AppCard>
</template>
