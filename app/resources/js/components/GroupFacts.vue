<script setup lang="ts">
import { computed } from 'vue';
import FactList from '@/components/FactList.vue';
import type { IconName } from '@/components/Icon.vue';
import { t } from '@/lang';
import type { Group } from '@/types';

const props = defineProps<{ group: Group }>();
const facts = computed(() =>
    (
        [
            ['cap', t('group.name'), props.group.name],
            ['route', t('group.dates'), props.group.endsAt ? `${props.group.startsAt} – ${props.group.endsAt}` : t('group.from', { date: props.group.startsAt })],
            ['clock', t('group.schedule'), props.group.schedule],
            ['user', t('group.curator'), props.group.curator],
        ] as [IconName, string, string | null][]
    ).filter((fact): fact is [IconName, string, string] => Boolean(fact[2])),
);
</script>

<template>
    <FactList :facts="facts" class="flex flex-wrap gap-x-8 gap-y-4" />
</template>
