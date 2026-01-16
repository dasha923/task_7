<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

\Bitrix\Main\Loader::registerAutoLoadClasses('custom_phpdevorg.cprop', [
    'CIBlockPropertyCPropHtml' => 'lib/CIBlockPropertyCPropHtml.php',
]);