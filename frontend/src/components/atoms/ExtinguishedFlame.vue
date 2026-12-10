<template>
  <svg class="flame" viewBox="0 0 120 160" aria-hidden="true" focusable="false">
    <g class="flame_smoke">
      <path
        class="flame_wisp"
        pathLength="100"
        stroke-width="3"
        d="M60 112 C52 98 68 90 60 76 C54 66 64 58 60 46"
      />
      <path
        class="flame_wisp flame_wisp--left"
        pathLength="100"
        stroke-width="2.5"
        d="M52 116 C44 106 54 98 48 88 C44 80 50 74 46 66"
      />
      <path
        class="flame_wisp flame_wisp--right"
        pathLength="100"
        stroke-width="2.5"
        d="M68 116 C76 106 66 98 72 88 C76 80 70 74 74 66"
      />
    </g>

    <g class="flame_fire">
      <g class="flame_flicker">
        <path
          class="flame_outer"
          d="M60 30 C66 50 88 64 88 94 C88 116 76 130 60 130 C44 130 32 116 32 96 C32 80 42 70 47 56 C51 66 55 71 60 73 C57 59 55 46 60 30 Z"
        />
        <path
          class="flame_inner"
          d="M60 72 C64 84 75 92 75 107 C75 120 68 128 60 128 C52 128 45 120 45 109 C45 99 51 92 55 84 C57 90 58 92 60 94 C59 86 58 79 60 72 Z"
        />
      </g>
    </g>

    <ellipse class="flame_ember" cx="60" cy="130" rx="18" ry="4" />

    <g class="flame_logs">
      <rect x="22" y="128" width="76" height="12" rx="6" transform="rotate(-14 60 134)" />
      <rect x="22" y="128" width="76" height="12" rx="6" transform="rotate(14 60 134)" />
    </g>
  </svg>
</template>

<style scoped lang="scss">
$burn: 1000ms;
$fade: 500ms;
$smoke: 3200ms;

.flame {
  display: block;
  width: spacing(36);
  height: spacing(48);

  &_outer {
    fill: $color-primary;
  }

  &_inner {
    fill: $color-primary-light;
  }

  &_fire {
    opacity: 0;
    transform-box: fill-box;
    transform-origin: 50% 100%;
  }

  &_flicker {
    transform-box: fill-box;
    transform-origin: 50% 100%;
  }

  &_ember,
  &_logs {
    fill: $color-text-muted;
  }

  &_wisp {
    fill: none;
    stroke: $color-border-strong;
    stroke-linecap: round;
    opacity: 0.6;
    transform-box: fill-box;

    &--left,
    &--right {
      opacity: 0.4;
    }
  }

  @include motion-safe {
    &_fire {
      animation: extinguish $fade ease-in $burn both;
    }

    &_flicker {
      animation: flicker 250ms ease-in-out 4 alternate;
    }

    &_ember {
      animation: cool $fade ease-out $burn both;
    }

    &_wisp {
      stroke-dasharray: 100;
      animation: smoke $smoke ease-in-out calc($burn + 300ms) infinite both;

      &--left {
        animation-delay: calc($burn + 1300ms);
      }

      &--right {
        animation-delay: calc($burn + 2300ms);
      }
    }
  }
}

@keyframes flicker {
  from {
    transform: scale(1, 1) skewX(0deg);
  }

  to {
    transform: scale(0.94, 1.06) skewX(-2deg);
  }
}

@keyframes extinguish {
  0% {
    opacity: 1;
    transform: scale(1);
  }

  40% {
    opacity: 1;
    transform: scale(0.7, 0.55);
  }

  100% {
    opacity: 0;
    transform: scale(0.1, 0.05);
  }
}

@keyframes cool {
  from {
    fill: $color-primary;
  }

  to {
    fill: $color-text-muted;
  }
}

@keyframes smoke {
  0% {
    stroke-dashoffset: 100;
    opacity: 0;
    transform: translate(0, 15%);
  }

  30% {
    opacity: 0.7;
  }

  60% {
    transform: translate(6%, -5%);
  }

  100% {
    stroke-dashoffset: -100;
    opacity: 0;
    transform: translate(-4%, -20%);
  }
}
</style>
