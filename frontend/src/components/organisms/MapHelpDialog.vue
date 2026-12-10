<script setup lang="ts">
import {
  CircleHelp,
  Keyboard,
  Layers,
  Locate,
  LogIn,
  Move,
  PanelLeftOpen,
  Phone,
} from '@lucide/vue'
import { ref } from 'vue'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import BaseDialog from '@/components/molecules/BaseDialog.vue'
import { STATUS_OPTIONS } from '@/constants/filters'
import { flameDataUri } from '@/helpers/map/flame'

const open = ref(false)
</script>

<template>
  <BaseIconButton
    class="help_toggle"
    label="Hoe werkt deze kaart?"
    aria-haspopup="dialog"
    @click="open = true"
  >
    <CircleHelp aria-hidden="true" />
  </BaseIconButton>

  <BaseDialog
    v-model:open="open"
    title="Hoe werkt deze kaart?"
    description="Een overzicht van natuurbranden in België: bos-, heide- en duinbranden."
  >
    <div class="help">
      <p class="help_emergency">
        <Phone aria-hidden="true" />
        <span>
          <strong>Zie je een brand? Bel meteen 112.</strong>
          Via deze site kan je geen brand melden aan de hulpdiensten.
        </span>
      </p>

      <section class="help_section">
        <h3>Wat zie je op de kaart?</h3>
        <p>
          De exacte plaats van een brand is gevoelige informatie. Daarom zie je op de publieke kaart
          enkel een zone van enkele kilometers rond een verschoven middelpunt. Alleen overheden en
          beheerders met een account zien de exacte gegevens.
        </p>
      </section>

      <section class="help_section">
        <h3>Kleur van een brand</h3>
        <p>
          Elke brand staat als een vlammetje op de kaart. Ingelogd staat het op het ontstekingspunt,
          als dat gekend is. Wie niet ingelogd is, ziet het in het midden van de zone, niet op de
          plaats van de brand. De kleur toont de status:
        </p>
        <ul class="help_legend">
          <li v-for="option in STATUS_OPTIONS" :key="option.value">
            <img :src="flameDataUri(option.value)" alt="" />
            {{ option.label }}
          </li>
        </ul>
      </section>

      <section class="help_section">
        <h3><PanelLeftOpen aria-hidden="true" /> Filteren en sorteren</h3>
        <p>
          Links staat het paneel met de filters. Kies bijvoorbeeld een periode, plaats, ecosysteem
          of oorzaak. Onderaan het paneel klap je de lijst met de gefilterde branden open, en daar
          kan je ze ook sorteren. Klap het paneel in om meer van de kaart te zien.
        </p>
      </section>

      <section class="help_section">
        <h3><Layers aria-hidden="true" /> Kaartlagen</h3>
        <p>
          Met de lagenknop rechts kies je de ondergrond, zoals een luchtfoto of OpenStreetMap, en
          leg je extra lagen zoals het reliëf bovenop de kaart.
        </p>
      </section>

      <section class="help_section">
        <h3><Locate aria-hidden="true" /> Mijn locatie</h3>
        <p>
          Met deze knop zie je waar je zelf bent. Je browser vraagt eerst toestemming. Je positie
          blijft in je browser en wordt niet naar onze server gestuurd.
        </p>
      </section>

      <section class="help_section">
        <h3><Move aria-hidden="true" /> De kaart verplaatsen</h3>
        <p>
          Sleep over de kaart, of gebruik de knop Kaart verplaatsen als slepen niet lukt. De knoppen
          plus en min zoomen in en uit.
        </p>
      </section>

      <section class="help_section">
        <h3><Keyboard aria-hidden="true" /> Met het toetsenbord</h3>
        <p>
          Met Tab ga je langs alle knoppen, en de eerste link springt meteen naar de kaart. Op de
          kaart verschuif je met de pijltjestoetsen en zoom je met plus en min. Escape sluit een
          menu of venster.
        </p>
      </section>

      <section class="help_section">
        <h3><LogIn aria-hidden="true" /> Inloggen</h3>
        <p>Inloggen is enkel nodig voor overheden en beheerders.</p>
      </section>

      <p class="help_links">
        Meer lezen: <RouterLink to="/privacy">privacyverklaring</RouterLink> en
        <RouterLink to="/cookies">cookievoorkeuren</RouterLink>.
      </p>
    </div>

    <template #footer>
      <BaseButton @click="open = false">Begrepen</BaseButton>
    </template>
  </BaseDialog>
</template>

<style scoped lang="scss">
.help {
  display: flex;
  flex-direction: column;
  gap: spacing(4);
  @include text-style('small');

  svg {
    flex-shrink: 0;
    width: 1.125rem;
    height: 1.125rem;
  }

  &_toggle {
    box-shadow: $shadow-md;
  }

  &_emergency {
    display: flex;
    gap: spacing(3);
    padding: spacing(3);
    background-color: $color-primary-light;
    border: 0.0625rem solid $color-primary;
    border-radius: $radius-md;

    svg {
      color: $color-primary-dark;
    }

    strong {
      display: block;
    }
  }

  &_section {
    display: flex;
    flex-direction: column;
    gap: spacing(1);

    h3 {
      display: flex;
      align-items: center;
      gap: spacing(2);
      font-size: 0.875rem;
      font-weight: $font-weight-bold;
    }
  }

  &_legend {
    display: flex;
    flex-direction: column;
    gap: spacing(1);

    li {
      display: flex;
      align-items: center;
      gap: spacing(2);
    }

    img {
      width: auto;
      height: 1.25rem;
    }
  }

  &_links {
    color: $color-text-muted;
  }
}
</style>
