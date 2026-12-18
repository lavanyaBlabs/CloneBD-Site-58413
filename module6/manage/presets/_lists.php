<?php
/** Shared helpers for module6/manage/presets/<data_id>.php */
declare(strict_types=1);

function m6a_shell(string $key, array $meta, array $rows, array $extra = []): array {
    $type = (int)$meta['type'];
  return array_merge([
        'key' => $key,
        'data_id' => (int)$meta['data_id'],
        'data_type' => $type,
        'name' => $meta['name'],
        'prefix' => $meta['prefix'],
        'table' => $meta['table'] ?? ($type === 4 ? 'users_portfolio_groups' : 'data_posts'),
        'pk' => $meta['pk'] ?? ($type === 4 ? 'group_id' : 'post_id'),
        'sticky' => !empty($meta['sticky']),
        'dates' => $meta['dates'] ?? ['created', 'last_edit', 'id'],
        'col_widths' => $meta['col_widths'] ?? [24, 225, 195, 753],
        'rows' => $rows,
    ], $extra);
}
