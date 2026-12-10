<script setup lang="ts">
import type { DateValue } from '@internationalized/date'
import { CalendarRange, ChevronLeft, ChevronRight, ChevronsLeft, ChevronsRight } from '@lucide/vue'
import {
  type DateRange,
  Label,
  NumberFieldInput,
  NumberFieldRoot,
  PopoverClose,
  PopoverContent,
  PopoverPortal,
  PopoverRoot,
  PopoverTrigger,
  RangeCalendarCell,
  RangeCalendarCellTrigger,
  RangeCalendarGrid,
  RangeCalendarGridBody,
  RangeCalendarGridHead,
  RangeCalendarGridRow,
  RangeCalendarHeadCell,
  RangeCalendarHeader,
  RangeCalendarHeading,
  RangeCalendarNext,
  RangeCalendarPrev,
  RangeCalendarRoot,
  ToggleGroupItem,
  ToggleGroupRoot,
  VisuallyHidden,
} from 'reka-ui'
import { computed, ref, shallowRef, useId, watch } from 'vue'
import { useMediaQuery } from '@/composables/useMediaQuery'
import { PERIOD_OPTIONS } from '@/constants/filters'
import { currentDay, formatRange, periodLabel, periodRange } from '@/helpers/period'
import type { PeriodPreset } from '@/types/filters'

const period = defineModel<PeriodPreset>('period', { required: true })
const year = defineModel<string>('year', { required: true })
const from = defineModel<string>('from', { required: true })
const to = defineModel<string>('to', { required: true })

const PRESETS = PERIOD_OPTIONS.filter(
  (option) => option.value !== 'year' && option.value !== 'custom',
)
const FIRST_YEAR = 1900

const open = ref(false)
const wide = useMediaQuery('(min-width: 48rem)')
const yearId = useId()
const today = currentDay()

const selection = computed(() => ({
  period: period.value,
  year: year.value,
  from: from.value,
  to: to.value,
}))
const range = computed(() => periodRange(selection.value))
const label = computed(() => periodLabel(selection.value))
const rangeText = computed(() =>
  period.value === 'custom' || period.value === 'all' ? '' : formatRange(range.value),
)

const draft = shallowRef<DateRange>(range.value)
const placeholder = shallowRef<DateValue>(range.value.start ?? today)

watch(range, (next) => {
  draft.value = next
})

watch(open, (isOpen) => {
  if (isOpen) placeholder.value = range.value.start ?? today
})

const preset = computed({
  get: () => (PRESETS.some((option) => option.value === period.value) ? period.value : ''),
  set: (next: string) => {
    if (!next) return

    period.value = next as PeriodPreset
    placeholder.value = range.value.start ?? today
  },
})

const chosenYear = computed({
  get: () => (period.value === 'year' && /^\d{4}$/.test(year.value) ? Number(year.value) : null),
  set: (next: number | null) => {
    if (next === null || next < FIRST_YEAR || next > today.year) return

    year.value = String(next)
    period.value = 'year'
    placeholder.value = range.value.start ?? today
  },
})

function choose(next: DateRange): void {
  draft.value = next

  if (!next.start || !next.end) return

  from.value = next.start.toString()
  to.value = next.end.toString()
  period.value = 'custom'
}

const previousYear = (date: DateValue) => date.subtract({ years: 1 })
const nextYear = (date: DateValue) => date.add({ years: 1 })
</script>

<template>
  <PopoverRoot v-model:open="open">
    <PopoverTrigger class="period_trigger">
      <CalendarRange class="period_icon" aria-hidden="true" />
      <span class="period_text">
        <VisuallyHidden>Periode: </VisuallyHidden>
        <span class="period_label">{{ label }}</span>
        <span v-if="rangeText" class="period_range">{{ rangeText }}</span>
      </span>
    </PopoverTrigger>

    <PopoverPortal>
      <PopoverContent
        class="period_panel"
        side="bottom"
        align="start"
        :side-offset="6"
        :collision-padding="12"
        aria-label="Periode kiezen"
      >
        <div class="period_layout">
          <div class="period_presets">
            <ToggleGroupRoot
              v-model="preset"
              type="single"
              orientation="vertical"
              class="period_preset-list"
              aria-label="Snel kiezen"
            >
              <ToggleGroupItem
                v-for="option in PRESETS"
                :key="option.value"
                :value="option.value"
                class="period_preset"
              >
                {{ option.label }}
              </ToggleGroupItem>
            </ToggleGroupRoot>

            <div class="period_year">
              <Label :for="yearId">Een bepaald jaar</Label>
              <NumberFieldRoot
                v-model="chosenYear"
                :min="FIRST_YEAR"
                :max="today.year"
                :format-options="{ useGrouping: false }"
                locale="nl-BE"
              >
                <NumberFieldInput :id="yearId" class="period_year-input" placeholder="jjjj" />
              </NumberFieldRoot>
            </div>
          </div>

          <RangeCalendarRoot
            v-slot="{ weekDays, grid }"
            :model-value="draft"
            v-model:placeholder="placeholder"
            class="calendar"
            role="group"
            locale="nl-BE"
            calendar-label="Zelf een periode kiezen"
            :week-starts-on="1"
            :number-of-months="wide ? 2 : 1"
            :max-value="today"
            paged-navigation
            fixed-weeks
            @update:model-value="choose"
          >
            <RangeCalendarHeader class="calendar_header">
              <RangeCalendarPrev
                class="calendar_nav"
                aria-label="Vorig jaar"
                :prev-page="previousYear"
              >
                <ChevronsLeft aria-hidden="true" />
              </RangeCalendarPrev>
              <RangeCalendarPrev class="calendar_nav" aria-label="Vorige maand">
                <ChevronLeft aria-hidden="true" />
              </RangeCalendarPrev>
              <RangeCalendarHeading class="calendar_heading" />
              <RangeCalendarNext class="calendar_nav" aria-label="Volgende maand">
                <ChevronRight aria-hidden="true" />
              </RangeCalendarNext>
              <RangeCalendarNext
                class="calendar_nav"
                aria-label="Volgend jaar"
                :next-page="nextYear"
              >
                <ChevronsRight aria-hidden="true" />
              </RangeCalendarNext>
            </RangeCalendarHeader>

            <div class="calendar_months">
              <RangeCalendarGrid
                v-for="month in grid"
                :key="month.value.toString()"
                class="calendar_grid"
              >
                <RangeCalendarGridHead>
                  <RangeCalendarGridRow class="calendar_row">
                    <RangeCalendarHeadCell
                      v-for="day in weekDays"
                      :key="day"
                      class="calendar_weekday"
                    >
                      {{ day }}
                    </RangeCalendarHeadCell>
                  </RangeCalendarGridRow>
                </RangeCalendarGridHead>
                <RangeCalendarGridBody>
                  <RangeCalendarGridRow
                    v-for="(week, index) in month.rows"
                    :key="`week-${index}`"
                    class="calendar_row"
                  >
                    <RangeCalendarCell v-for="day in week" :key="day.toString()" :date="day">
                      <RangeCalendarCellTrigger
                        :day="day"
                        :month="month.value"
                        class="calendar_day"
                      />
                    </RangeCalendarCell>
                  </RangeCalendarGridRow>
                </RangeCalendarGridBody>
              </RangeCalendarGrid>
            </div>
          </RangeCalendarRoot>
        </div>

        <div class="period_footer">
          <PopoverClose class="button button--primary button--sm">Klaar</PopoverClose>
        </div>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<style scoped lang="scss">
.period {
  &_trigger {
    display: flex;
    align-items: center;
    gap: spacing(2);
    width: 100%;
    padding: spacing(2) spacing(3);
    color: $color-text;
    text-align: left;
    background-color: $color-white;
    border: 0.0625rem solid $color-border-strong;
    border-radius: $radius-md;
    cursor: pointer;
    transition: border-color $transition-fast;
    @include text-style('small');

    &:hover,
    &[data-state='open'] {
      border-color: $color-text;
    }
  }

  &_icon {
    flex-shrink: 0;
    width: 1rem;
    height: 1rem;
    color: $color-text-muted;
  }

  &_text {
    display: flex;
    flex-direction: column;
    min-width: 0;
  }

  &_label {
    @include truncate;
  }

  &_range {
    color: $color-text-muted;
    font-size: 0.75rem;
  }
}
</style>

<style lang="scss">
.period_panel {
  @include floating-panel;
  z-index: $z-popover;
  display: flex;
  flex-direction: column;
  gap: spacing(3);
  max-width: var(--reka-popover-content-available-width);
  max-height: var(--reka-popover-content-available-height);
  padding: spacing(3);
  overflow-y: auto;
}

.period_layout {
  display: flex;
  flex-direction: column;
  gap: spacing(3);

  @include respond-to('md') {
    flex-direction: row;
  }
}

.period_presets {
  display: flex;
  flex-direction: column;
  gap: spacing(3);

  @include respond-to('md') {
    width: 10rem;
    padding-right: spacing(3);
    border-right: 0.0625rem solid $color-border;
  }
}

.period_preset-list {
  display: flex;
  flex-wrap: wrap;
  gap: spacing(1);

  @include respond-to('md') {
    flex-direction: column;
  }
}

.period_preset {
  min-height: 2rem;
  padding: spacing(1) spacing(2);
  color: $color-text;
  text-align: left;
  background-color: transparent;
  border: 0.0625rem solid $color-border;
  border-radius: $radius-sm;
  cursor: pointer;
  @include text-style('small');

  @include respond-to('md') {
    border-color: transparent;
  }

  &:hover {
    background-color: $color-surface;
  }

  &[data-state='on'] {
    color: $color-primary-dark;
    font-weight: $font-weight-bold;
    background-color: $color-primary-light;
    border-color: $color-primary;
  }

  &:focus-visible {
    @include focus-ring;
  }
}

.period_year {
  display: flex;
  flex-direction: column;
  gap: spacing(1);
  @include text-style('small');
}

.period_year-input {
  width: 100%;
  max-width: 6rem;
  padding: spacing(1) spacing(2);
  color: $color-text;
  background-color: $color-white;
  border: 0.0625rem solid $color-border-strong;
  border-radius: $radius-md;
  @include text-style('small');
}

.period_footer {
  display: flex;
  justify-content: flex-end;
}

.calendar {
  user-select: none;

  &_header {
    display: flex;
    align-items: center;
    gap: spacing(1);
  }

  &_heading {
    flex: 1;
    font-weight: $font-weight-bold;
    text-align: center;
    @include text-style('small');
  }

  &_nav {
    @include flex-center;
    width: 2rem;
    height: 2rem;
    padding: 0;
    color: $color-text;
    background-color: transparent;
    border: 0;
    border-radius: $radius-sm;
    cursor: pointer;

    svg {
      width: 1rem;
      height: 1rem;
    }

    &:hover {
      background-color: $color-surface;
    }

    &[data-disabled] {
      color: $color-border-strong;
      cursor: not-allowed;
    }

    &:focus-visible {
      @include focus-ring;
    }
  }

  &_months {
    display: flex;
    flex-direction: column;
    gap: spacing(4);
    padding-top: spacing(2);

    @include respond-to('md') {
      flex-direction: row;
    }
  }

  &_grid {
    width: 100%;
    border-collapse: collapse;
  }

  &_row {
    display: grid;
    grid-template-columns: repeat(7, 2.25rem);
  }

  &_weekday {
    padding-bottom: spacing(1);
    color: $color-text-muted;
    font-size: 0.75rem;
    font-weight: $font-weight-regular;
  }

  &_day {
    @include flex-center;
    width: 2.25rem;
    height: 2.25rem;
    color: $color-text;
    border-radius: $radius-sm;
    cursor: pointer;
    outline: none;
    @include text-style('small');

    &:hover {
      background-color: $color-surface;
    }

    &[data-today] {
      font-weight: $font-weight-bold;
      text-decoration: underline;
    }

    &[data-highlighted],
    &[data-selected] {
      background-color: $color-primary-light;
    }

    &[data-selection-start],
    &[data-selection-end] {
      color: $color-white;
      background-color: $color-primary;
    }

    &[data-outside-view] {
      color: $color-text-muted;
      background-color: transparent;
    }

    &[data-disabled],
    &[data-unavailable] {
      color: $color-border-strong;
      text-decoration: line-through;
      pointer-events: none;
    }

    &:focus-visible {
      @include focus-ring;
    }
  }
}
</style>
