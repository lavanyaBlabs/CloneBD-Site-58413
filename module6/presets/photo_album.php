<?php
declare(strict_types=1);
require_once __DIR__ . '/_lists.php';

return [
    '_ids' => [10 => 'photo_album'],
    'photo_album' => m6p_type(['label'=>'Photo Album','icon'=>'fa-picture-o','form_label'=>'Feature - Photos','approval'=>'admin_control','group'=>1,'photo'=>1,'gallery'=>'1','tab'=>'Photo Albums','order'=>10,'h1'=>'Photo Albums','keyword'=>'level_3','lazy'=>'0','module'=>'Bootstrap Theme - Module - Photo Albums Search','detail_sidebar'=>'Member Profile Page','defaults'=>['photo_form_name'=>'photo_fields']]),
];
