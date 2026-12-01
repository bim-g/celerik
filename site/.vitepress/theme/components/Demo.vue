<script setup>
// A live demo: site/public/demos/<name>.html (rendered by site/demos/build.php) in an
// iframe, so Bootstrap's styles never reach the documentation pages. It follows the
// site's dark mode and grows with its content.
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useData, withBase } from 'vitepress';

const props = defineProps({
  name: { type: String, required: true },
  title: { type: String, default: '' },
  minHeight: { type: Number, default: 160 },
});

const { isDark } = useData();
const frame = ref(null);
const height = ref(props.minHeight);
const label = computed(() => props.title || props.name.replace(/-/g, ' ').replace(/^./, (c) => c.toUpperCase()));
const src = computed(() => withBase(`/demos/${props.name}.html?mode=${isDark.value ? 'dark' : 'light'}`));
// The same demo in the example app's admin layout (site/demos/example/build.php).
const app = computed(() => withBase(`/example/${props.name}.html?mode=${isDark.value ? 'dark' : 'light'}`));

let observer = null;
let lastGrowth = 0;

// Grows the frame to its page's height. A page whose height follows the window's (a
// min-height: 100vh layout plus a margin) is taller again after each growth, by the same
// amount: then the frame stops growing and scrolls inside, instead of growing forever.
function measure() {
  const doc = frame.value?.contentDocument;
  if (!doc?.documentElement) {
    return;
  }
  const next = Math.max(props.minHeight, Math.ceil(doc.documentElement.scrollHeight));
  const growth = next - height.value;
  if (growth > 0 && growth === lastGrowth) {
    observer?.disconnect();
    return;
  }
  lastGrowth = Math.max(growth, 0);
  height.value = next;
}

function onLoad() {
  observer?.disconnect();
  lastGrowth = 0;
  const doc = frame.value?.contentDocument;
  if (!doc) {
    return;
  }
  observer = new ResizeObserver(measure);
  observer.observe(doc.documentElement);
  measure();
}

watch(src, () => {
  height.value = Math.max(props.minHeight, height.value);
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
  <figure class="caelrik-demo">
    <div class="caelrik-demo__bar">
      <a :href="app" target="_blank" rel="noopener">Open it in the example app<span class="visually-hidden"> ({{ label }}, in a new tab)</span></a>
    </div>
    <iframe
      ref="frame"
      :src="src"
      :title="`Demo: ${label}`"
      :style="{ height: `${height}px` }"
      loading="lazy"
      @load="onLoad"
    />
    <figcaption>{{ label }} demo. Data is embedded and nothing is saved.</figcaption>
  </figure>
</template>
