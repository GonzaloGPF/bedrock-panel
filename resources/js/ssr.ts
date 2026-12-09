import { createSSRApp, h, type DefineComponent } from 'vue'
import { renderToString } from '@vue/server-renderer'
import { createInertiaApp } from '@inertiajs/vue3'
import createServer from '@inertiajs/vue3/server'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { app } from '@/config/app'
import BaseLayout from '@/Layouts/BaseLayout.vue'
import { registerDirectives } from '@/directives/primevue'
import { primeVueStyleSheets } from '@/plugins/primevueStyles'
import { registerPlugins } from '@/plugins/registerPlugins'

createServer(async (page) => {
  const rendered = await createInertiaApp({
    page,
    render: renderToString,
    title: (title) => app.getAppTitle(title, page.props.appName as string),
    resolve: (name) => {
      const page = resolvePageComponent(
        `./Pages/${name}.vue`,
        import.meta.glob<DefineComponent>('./Pages/**/*.vue')
      )

      page.then((module) => {
        module.default.layout = module.default.layout || BaseLayout
      })

      return page
    },
    setup({ App, props, plugin }) {
      const app = createSSRApp({ render: () => h(App, props) }).use(plugin)

      registerPlugins(app, page.props, true)

      // The components call route() as a global, as the browser has it (from @routes): the server has the one Ziggy
      // made with the routes of this page. Only the current location changes from a page to another.
      globalThis.route = app.config.globalProperties.route

      registerDirectives(app)

      return app
    },
  })

  // The styles of PrimeVue, which only the browser adds otherwise: see primeVueStyleSheets()
  return { ...rendered, head: [...rendered.head, primeVueStyleSheets()] }
})
