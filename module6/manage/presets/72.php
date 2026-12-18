<?php
declare(strict_types=1);
require_once __DIR__ . '/_lists.php';

return [
    '_ids' => [72 => 'sub_account'],
    'sub_account' => array (
  'key' => 'sub_account',
  'data_id' => 72,
  'data_type' => 20,
  'name' => 'Sub Account',
  'prefix' => 'sub-accounts',
  'table' => 'data_posts',
  'pk' => 'post_id',
  'sticky' => true,
  'dates' => 
  array (
    0 => 'created',
    1 => 'last_edit',
    2 => 'id',
  ),
  'col_widths' => 
  array (
    0 => 24,
    1 => 225,
    2 => 195,
    3 => 753,
  ),
  'rows' => 
  array (
  ),
  'empty_message' => 'No matching records found',
),
];
