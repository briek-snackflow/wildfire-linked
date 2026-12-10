import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import { defineComponent } from 'vue'
import { vDropEmptyAttrs } from '../dropEmptyAttrs'

const Example = defineComponent({
  directives: { DropEmptyAttrs: vDropEmptyAttrs },
  props: { controls: { type: String, default: '' } },
  template: `<button v-drop-empty-attrs="['id', 'required', 'aria-controls']" id="" required="false" :aria-controls="controls" aria-label="Knop">Knop</button>`,
})

describe('vDropEmptyAttrs', () => {
  it('removes listed attributes that are empty or false', () => {
    const button = mount(Example).find('button')

    expect(button.attributes('id')).toBeUndefined()
    expect(button.attributes('required')).toBeUndefined()
    expect(button.attributes('aria-controls')).toBeUndefined()
    expect(button.attributes('aria-label')).toBe('Knop')
  })

  it('keeps a listed attribute that has a real value', async () => {
    const wrapper = mount(Example, { props: { controls: 'inhoud' } })

    expect(wrapper.find('button').attributes('aria-controls')).toBe('inhoud')
  })

  it('also cleans the elements inside with the deep modifier', () => {
    const Group = defineComponent({
      directives: { DropEmptyAttrs: vDropEmptyAttrs },
      template: `<div v-drop-empty-attrs.deep="['required']"><button required="false" role="radio" aria-checked="true">A</button></div>`,
    })

    expect(mount(Group).find('button').attributes('required')).toBeUndefined()
  })
})
