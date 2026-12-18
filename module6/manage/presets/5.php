<?php
declare(strict_types=1);
require_once __DIR__ . '/_lists.php';

return [
    '_ids' => [5 => 'soundcloud'],
    'soundcloud' => array (
  'key' => 'soundcloud',
  'data_id' => 5,
  'data_type' => 20,
  'name' => 'SoundCloud Post',
  'prefix' => 'audio',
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
),
];
