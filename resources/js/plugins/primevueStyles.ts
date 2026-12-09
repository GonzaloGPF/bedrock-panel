import BaseStyle from '@primevue/core/base/style'
import AutoCompleteStyle from 'primevue/autocomplete/style'
import AvatarStyle from 'primevue/avatar/style'
import BadgeStyle from 'primevue/badge/style'
import ButtonStyle from 'primevue/button/style'
import ButtonGroupStyle from 'primevue/buttongroup/style'
import CardStyle from 'primevue/card/style'
import ChartStyle from 'primevue/chart/style'
import CheckboxStyle from 'primevue/checkbox/style'
import ChipStyle from 'primevue/chip/style'
import DataTableStyle from 'primevue/datatable/style'
import DatePickerStyle from 'primevue/datepicker/style'
import DialogStyle from 'primevue/dialog/style'
import IconFieldStyle from 'primevue/iconfield/style'
import ImageStyle from 'primevue/image/style'
import InputIconStyle from 'primevue/inputicon/style'
import InputTextStyle from 'primevue/inputtext/style'
import MenuStyle from 'primevue/menu/style'
import MenubarStyle from 'primevue/menubar/style'
import MessageStyle from 'primevue/message/style'
import MultiSelectStyle from 'primevue/multiselect/style'
import PaginatorStyle from 'primevue/paginator/style'
import ProgressBarStyle from 'primevue/progressbar/style'
import RippleStyle from 'primevue/ripple/style'
import SelectStyle from 'primevue/select/style'
import SkeletonStyle from 'primevue/skeleton/style'
import TagStyle from 'primevue/tag/style'
import TextareaStyle from 'primevue/textarea/style'
import TooltipStyle from 'primevue/tooltip/style'
import VirtualScrollerStyle from 'primevue/virtualscroller/style'

type StyleSheets = {
  getStyleSheet?: (extendedCSS?: string, props?: object) => string | undefined
  getThemeStyleSheet?: (params?: object, props?: object) => string | undefined
}

/**
 * The components of PrimeVue the application uses (and the ones they use inside), whose styles the server renders.
 */
const COMPONENT_STYLES = [
  AutoCompleteStyle,
  AvatarStyle,
  BadgeStyle,
  ButtonStyle,
  ButtonGroupStyle,
  CardStyle,
  ChartStyle,
  CheckboxStyle,
  ChipStyle,
  DataTableStyle,
  DatePickerStyle,
  DialogStyle,
  IconFieldStyle,
  ImageStyle,
  InputIconStyle,
  InputTextStyle,
  MenuStyle,
  MenubarStyle,
  MessageStyle,
  MultiSelectStyle,
  PaginatorStyle,
  ProgressBarStyle,
  RippleStyle,
  SelectStyle,
  SkeletonStyle,
  TagStyle,
  TextareaStyle,
  TooltipStyle,
  VirtualScrollerStyle,
] as StyleSheets[]

// Its types do not declare the methods its code has (see @primevue/core/base/style/index.mjs)
const base = BaseStyle as unknown as StyleSheets & {
  getCommonThemeStyleSheet: () => string
}

let styleSheets: string | undefined

/**
 * The <style> tags of PrimeVue for the head of a page the server renders. In the browser PrimeVue adds them when
 * its components mount, which never happens in the server: without them, the page is shown unstyled until the
 * JavaScript runs. They have the ids PrimeVue gives them (data-primevue-style-id), so the browser takes them over
 * instead of adding them again. The theme does not change, so they are made once, after PrimeVue set it up.
 */
export function primeVueStyleSheets(): string {
  styleSheets ??= [
    base.getCommonThemeStyleSheet(),
    base.getStyleSheet?.(),
    base.getThemeStyleSheet?.(),
    ...COMPONENT_STYLES.flatMap((style) => [
      style.getStyleSheet?.(),
      style.getThemeStyleSheet?.(),
    ]),
  ]
    .filter(Boolean)
    .join('')

  return styleSheets
}
