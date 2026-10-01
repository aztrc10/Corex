import { afterEach, describe, expect, it } from 'vitest';
import { defineComponent } from 'vue';
import { enableAutoUnmount, mount } from '@vue/test-utils';

import BaseInput from '@/shared/components/ui/BaseInput.vue';

enableAutoUnmount(afterEach);

describe('BaseInput', () => {
  it('connects each label and message to its own input without explicit IDs', () => {
    const wrapper = mount(
      defineComponent({
        components: { BaseInput },
        template:
          '<BaseInput label="Correo" error="Revisa el correo." /><BaseInput label="Nombre" hint="Tu nombre completo." />',
      }),
    );
    const fields = wrapper.findAllComponents(BaseInput);
    const ids = fields.map((field) => field.get('input').attributes('id'));

    expect(new Set(ids).size).toBe(2);
    for (const field of fields) {
      const input = field.get('input');
      expect(input.attributes('id')).toBeTruthy();
      expect(field.get('label').attributes('for')).toBe(input.attributes('id'));
      expect(field.get('p').attributes('id')).toBe(input.attributes('aria-describedby'));
    }
  });

  it('preserves explicit IDs and reveals only password inputs', async () => {
    const wrapper = mount(BaseInput, {
      props: { id: 'password', type: 'password', revealable: true },
    });
    expect(wrapper.get('input').attributes('id')).toBe('password');
    await wrapper.get('button').trigger('click');
    expect(wrapper.get('input').attributes('type')).toBe('text');
    await wrapper.setProps({ type: 'email' });
    expect(wrapper.get('input').attributes('type')).toBe('email');
    expect(wrapper.find('button').exists()).toBe(false);
  });
});
