<script setup lang="ts">
export interface DataTableColumn {
  key: string;
  label: string;
  width?: string;
  align?: "left" | "center" | "right";
  headerClass?: string;
  cellClass?: string;
}

const props = withDefaults(defineProps<{
  columns: DataTableColumn[];
  minWidth?: string;
  tableClass?: string;
  empty?: boolean;
}>(), {
  minWidth: "56rem",
  tableClass: "",
  empty: false,
});

const alignmentClass = (align: DataTableColumn["align"] = "left"): string => {
  if (align === "center") {
    return "text-center";
  }

  if (align === "right") {
    return "text-right";
  }

  return "text-left";
};
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest shadow-modern-sm">
    <div class="overflow-x-auto">
      <table
        :class="['w-full table-fixed', props.tableClass]"
        :style="{ minWidth: props.minWidth }">
        <colgroup>
          <col
            v-for="column in props.columns"
            :key="column.key"
            :style="{ width: column.width }" />
        </colgroup>

        <thead class="bg-surface-container-low text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          <tr>
            <th
              v-for="column in props.columns"
              :key="column.key"
              scope="col"
              :class="[
                'px-4 py-3',
                alignmentClass(column.align),
                column.headerClass,
              ]">
              {{ column.label }}
            </th>
          </tr>
        </thead>

        <tbody
          v-if="!props.empty"
          class="divide-y divide-outline-variant [&>tr:nth-child(even)]:bg-surface-container-low/45 [&>tr:nth-child(odd)]:bg-surface-container-lowest">
          <slot />
        </tbody>

        <tbody v-else>
          <tr>
            <td
              :colspan="props.columns.length"
              class="px-4 py-10">
              <slot name="empty" />
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div
      v-if="$slots.footer"
      class="border-t border-outline-variant bg-surface-container-low">
      <slot name="footer" />
    </div>
  </div>
</template>
