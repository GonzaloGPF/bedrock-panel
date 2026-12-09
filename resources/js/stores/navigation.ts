import { defineStore } from 'pinia'
import { router } from '@inertiajs/vue3'
import { ref } from 'vue'

export const useNavigation = defineStore('navigation', () => {
  // The server renders the page with no location: the first navigation in the browser sets it
  const currentLocation = ref(
    typeof window !== 'undefined' ? window.location.href : ''
  )

  router.on('navigate', (event) => {
    currentLocation.value = event.detail.page.props.ziggy.location
  })

  return {
    currentLocation,
  }
})
