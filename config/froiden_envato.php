<?php

$PRODUCT = 'worksuite-new';
$ENVATO_ID = 20052522;
$PRODUCT_URL = 'https://1.envato.market/worksuite';
$UPDATE_DOMAIN = 'https://froiden-update-hub.s3.ap-south-1.amazonaws.com';
return [

    'envato_item_id' => $ENVATO_ID,

    'envato_product_name' => $PRODUCT,

    'tmp_path' => storage_path() . '/app',
    'update_baseurl' => $UPDATE_DOMAIN . '/' . $PRODUCT,
    'middleware' => ['web', 'auth'],
    'allow_users_id' => false
];
