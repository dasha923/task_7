<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Loader;

Loc::loadMessages(__FILE__);

class CIBlockPropertyCPropHtml
{
    public static function GetUserTypeDescription()
    {
        return array(
            'PROPERTY_TYPE' => 'S',
            'USER_TYPE' => 'CpropHtml',
            'DESCRIPTION' => Loc::getMessage('CPROPHTML_DESC'),
            'GetPropertyFieldHtml' => array(__CLASS__, 'GetPropertyFieldHtml'),
            'ConvertToDB' => array(__CLASS__, 'ConvertToDB'),
            'ConvertFromDB' => array(__CLASS__, 'ConvertFromDB'),
            'GetSettingsHTML' => array(__CLASS__, 'GetSettingsHTML'),
            'PrepareSettings' => array(__CLASS__, 'PrepareUserSettings'),
            'GetLength' => array(__CLASS__, 'GetLength'),
            'GetPublicViewHTML' => array(__CLASS__, 'GetPublicViewHTML')
        );
    }

    public static function GetHtmlEditorTypeDescription()
    {
        return array(
            "USER_TYPE_ID" => "cprophtml_editor",
            "CLASS_NAME" => __CLASS__,
            "DESCRIPTION" => Loc::getMessage("CPROPHTML_EDITOR_NAME"),
            "BASE_TYPE" => "string",
            'GetEditFormHTML' => array(__CLASS__, 'GetHtmlEditorHTML'),
            'OnBeforeSave' => array(__CLASS__, 'OnBeforeSaveHtml'),
            'GetSettingsHTML' => array(__CLASS__, 'GetHtmlEditorSettingsHTML'),
            'PrepareSettings' => array(__CLASS__, 'PrepareHtmlEditorSettings'),
        );
    }

    public static function GetPropertyFieldHtml($arProperty, $value, $strHTMLControlName)
    {
        $hideText = Loc::getMessage('CPROPHTML_HIDE_TEXT');
        $clearText = Loc::getMessage('CPROPHTML_CLEAR_TEXT');

        if (isset($arProperty['USER_TYPE_SETTINGS']) && is_array($arProperty['USER_TYPE_SETTINGS']) && count($arProperty['USER_TYPE_SETTINGS']) > 0) {
            $arFields = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);
        } else {
            return '<span>' . Loc::getMessage('CPROPHTML_ERROR_INCORRECT_SETTINGS') . '</span>';
        }

        $result = '';
        $result .= '<div><a class="mf-toggle">' . $hideText . '</a>';
        if ($arProperty['MULTIPLE'] == 'Y') {
            $result .= ' | <a class="mf-delete">' . $clearText . '</a></div>';
        } else {
            $result .= '</div>';
        }
        $result .= '<table class="mf-fields-list">';

        foreach ($arFields as $code => $arItem) {
            if ($arItem['TYPE'] == 'string') {
                $result .= self::showString($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] == 'file') {
                $result .= self::showFile($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] == 'text') {
                $result .= self::showTextarea($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] == 'date') {
                $result .= self::showDate($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] == 'element') {
                $result .= self::showBindElement($code, $arItem['TITLE'], $value, $strHTMLControlName);
            } elseif ($arItem['TYPE'] == 'html') {
                $result .= self::showHtmlEditor($code, $arItem['TITLE'], $value, $strHTMLControlName, $arItem);
            }
        }

        $result .= '</table>';

        return $result;
    }

    public static function GetHtmlEditorHTML($arUserField, $arHtmlControl)
    {
        if ($arUserField["ENTITY_VALUE_ID"] < 1 && isset($arUserField["SETTINGS"]["DEFAULT_VALUE"]) && strlen($arUserField["SETTINGS"]["DEFAULT_VALUE"]) > 0) {
            $arHtmlControl["VALUE"] = htmlspecialcharsbx($arUserField["SETTINGS"]["DEFAULT_VALUE"]);
        }

        if (isset($arUserField["SETTINGS"]["ROWS"]) && $arUserField["SETTINGS"]["ROWS"] < 8) {
            $arUserField["SETTINGS"]["ROWS"] = 8;
        } elseif (!isset($arUserField["SETTINGS"]["ROWS"])) {
            $arUserField["SETTINGS"]["ROWS"] = 8;
        }

        if ($arUserField['MULTIPLE'] == 'Y') {
            $name = preg_replace("/[\[\]]/i", "_", $arHtmlControl["NAME"]);
        } else {
            $name = $arHtmlControl["NAME"];
        }

        ob_start();

        if (Loader::includeModule('fileman')) {
            $editorType = "text";
            if (isset($arHtmlControl["VALUE"]) && strlen($arHtmlControl["VALUE"]) > 0) {
                $editorType = "html";
            }

            CFileMan::AddHTMLEditorFrame(
                $name,
                $arHtmlControl["VALUE"],
                $name . "_TYPE",
                $editorType,
                array(
                    'height' => $arUserField['SETTINGS']['ROWS'] * 10,
                    'width' => '100%',
                    'useFileDialogs' => true,
                    'saveOnBlur' => false,
                )
            );
        } else {
            echo '<textarea name="' . htmlspecialcharsbx($arHtmlControl["NAME"]) . '" rows="' . $arUserField['SETTINGS']['ROWS'] . '" cols="50" style="width:100%;">';
            if (isset($arHtmlControl["VALUE"])) {
                echo htmlspecialcharsbx($arHtmlControl["VALUE"]);
            }
            echo '</textarea>';
        }

        if ($arUserField['MULTIPLE'] == 'Y') {
            echo '<input type="hidden" name="' . $arHtmlControl["NAME"] . '" >';
        }

        $html = ob_get_contents();
        ob_end_clean();

        return $html; 
    }

    public static function OnBeforeSaveHtml($arUserField, $value)
    {
        if ($arUserField['MULTIPLE'] == 'Y') {
            foreach ($_POST as $key => $val) {
                if (preg_match("/" . $arUserField['FIELD_NAME'] . "_([0-9]+)_$/i", $key, $m)) {
                    $value = $val;
                    unset($_POST[$key]);
                    break;
                }
            }
        }
        return $value;
    }

    public static function GetHtmlEditorSettingsHTML($arUserField, $arHtmlControl, $bVarsFromForm)
    {
        $result = '';

        if ($bVarsFromForm) {
            $rows = isset($GLOBALS[$arHtmlControl["NAME"]]["ROWS"]) ? $GLOBALS[$arHtmlControl["NAME"]]["ROWS"] : 8;
            $default = isset($GLOBALS[$arHtmlControl["NAME"]]["DEFAULT_VALUE"]) ? $GLOBALS[$arHtmlControl["NAME"]]["DEFAULT_VALUE"] : '';
        } elseif (is_array($arUserField["SETTINGS"])) {
            $rows = isset($arUserField["SETTINGS"]["ROWS"]) ? $arUserField["SETTINGS"]["ROWS"] : 8;
            $default = isset($arUserField["SETTINGS"]["DEFAULT_VALUE"]) ? $arUserField["SETTINGS"]["DEFAULT_VALUE"] : '';
        } else {
            $rows = 8;
            $default = '';
        }

        $result .= '
        <tr>
            <td>' . Loc::getMessage("CPROPHTML_ROWS") . ':</td>
            <td>
                <input type="text" name="' . $arHtmlControl["NAME"] . '[ROWS]" value="' . $rows . '" size="5">
            </td>
        </tr>

        <tr>
            <td>' . Loc::getMessage("CPROPHTML_DEFAULT_VALUE") . ':</td>
            <td>
                <textarea name="' . $arHtmlControl["NAME"] . '[DEFAULT_VALUE]" rows="5" cols="30">' .
                htmlspecialcharsbx($default) . '</textarea>
            </td>
        </tr>';

        return $result;
    }

    public static function PrepareHtmlEditorSettings($arUserField)
    {
        $rows = 8;
        if (isset($arUserField["SETTINGS"]["ROWS"])) {
            $rows = intval($arUserField["SETTINGS"]["ROWS"]);
            if ($rows <= 0) {
                $rows = 8;
            }
        }

        $defaultValue = '';
        if (isset($arUserField["SETTINGS"]["DEFAULT_VALUE"])) {
            $defaultValue = $arUserField["SETTINGS"]["DEFAULT_VALUE"];
        }

        return array(
            "ROWS" => $rows,
            "DEFAULT_VALUE" => $defaultValue,
        );
    }

    private static function showHtmlEditor($code, $title, $arValue, $strHTMLControlName, $arSettings = array())
    {
        $result = '';

        $v = '';
        if (isset($arValue['VALUE'][$code])) {
            $v = $arValue['VALUE'][$code];
        }

        $fieldName = $strHTMLControlName['VALUE'] . '[' . $code . ']';

        $result .= '<tr>';
        $result .= '<td align="right" valign="top">' . $title . ': </td>';
        $result .= '<td>';

        $arUserField = array(
            'ENTITY_VALUE_ID' => 0,
            'FIELD_NAME' => $fieldName,
            'USER_TYPE_ID' => 'cprophtml_editor',
            'MULTIPLE' => 'N',
            'SETTINGS' => array(
                'ROWS' => 8,
                'DEFAULT_VALUE' => '',
            ),
        );

        if (isset($arSettings['ROWS'])) {
            $arUserField['SETTINGS']['ROWS'] = $arSettings['ROWS'];
        }

        if (isset($arSettings['DEFAULT_VALUE'])) {
            $arUserField['SETTINGS']['DEFAULT_VALUE'] = $arSettings['DEFAULT_VALUE'];
        }

        $arHtmlControl = array(
            'NAME' => $fieldName,
            'VALUE' => $v,
        );

        $result .= self::GetHtmlEditorHTML($arUserField, $arHtmlControl);

        $result .= '</td>';
        $result .= '</tr>';

        return $result;
    }

    private static function showString($code, $title, $arValue, $strHTMLControlName)
    {
        $v = '';
        if (isset($arValue['VALUE'][$code])) {
            $v = $arValue['VALUE'][$code];
        }

        return '<tr>
                <td align="right">' . $title . ': </td>
                <td><input type="text" value="' . htmlspecialcharsbx($v) . '" name="' . $strHTMLControlName['VALUE'] . '[' . $code . ']"/></td>
            </tr>';
    }

    private static function showFile($code, $title, $arValue, $strHTMLControlName)
    {
        $fileId = '';
        if (isset($arValue['VALUE'][$code]) && !is_array($arValue['VALUE'][$code])) {
            $fileId = $arValue['VALUE'][$code];
        } elseif (isset($arValue['VALUE'][$code]['OLD'])) {
            $fileId = $arValue['VALUE'][$code]['OLD'];
        }

        if ($fileId != '') {
            $arPicture = CFile::GetByID($fileId)->Fetch();
            if ($arPicture) {
                $strImageStorePath = COption::GetOptionString('main', 'upload_dir', 'upload');
                $sImagePath = '/' . $strImageStorePath . '/' . $arPicture['SUBDIR'] . '/' . $arPicture['FILE_NAME'];
                $fileType = self::getExtension($sImagePath);

                $content = '';
                if (in_array($fileType, array('png', 'jpg', 'jpeg', 'gif'))) {
                    $content = '<img src="' . $sImagePath . '" style="max-width:300px;">';
                } else {
                    $content = '<div>' . $arPicture['FILE_NAME'] . '</div>';
                }

                return '<tr>
                    <td align="right" valign="top">' . $title . ': </td>
                    <td>
                        <table>
                            <tr>
                                <td>' . $content . '<br>
                                    <div>
                                        <label><input name="' . $strHTMLControlName['VALUE'] . '[' . $code . '][DEL]" value="Y" type="checkbox"> ' . 
                                        Loc::getMessage("CPROPHTML_FILE_DELETE") . '</label>
                                        <input name="' . $strHTMLControlName['VALUE'] . '[' . $code . '][OLD]" value="' . $fileId . '" type="hidden">
                                    </div>
                                </td>
                            </tr>
                        </table>                      
                    </td>
                </tr>';
            }
        }

        return '<tr>
                <td align="right">' . $title . ': </td>
                <td><input type="file" name="' . $strHTMLControlName['VALUE'] . '[' . $code . ']"/></td>
            </tr>';
    }

    private static function showTextarea($code, $title, $arValue, $strHTMLControlName)
    {
        $v = '';
        if (isset($arValue['VALUE'][$code])) {
            $v = $arValue['VALUE'][$code];
        }

        return '<tr>
                <td align="right" valign="top">' . $title . ': </td>
                <td><textarea rows="8" name="' . $strHTMLControlName['VALUE'] . '[' . $code . ']" style="width:100%;">' .
                htmlspecialcharsbx($v) . '</textarea></td>
            </tr>';
    }

    private static function showDate($code, $title, $arValue, $strHTMLControlName)
    {
        $v = '';
        if (isset($arValue['VALUE'][$code])) {
            $v = $arValue['VALUE'][$code];
        }

        return '<tr>
                <td align="right" valign="top">' . $title . ': </td>
                <td>
                    <div class="adm-input-wrap adm-input-wrap-calendar">
                        <input class="adm-input adm-input-calendar" type="text" 
                               name="' . $strHTMLControlName['VALUE'] . '[' . $code . ']" 
                               size="23" value="' . $v . '">
                        <span class="adm-calendar-icon"
                              onclick="BX.calendar({node: this, field:\'' . $strHTMLControlName['VALUE'] . '[' . $code . ']\', 
                              form: \'\', bTime: true, bHideTime: false});"></span>
                    </div>
                </td>
            </tr>';
    }

    private static function showBindElement($code, $title, $arValue, $strHTMLControlName)
    {
        $v = '';
        if (isset($arValue['VALUE'][$code])) {
            $v = $arValue['VALUE'][$code];
        }

        $elUrl = '';
        if ($v != '') {
            $arElem = CIBlockElement::GetList(array(), array('ID' => $v), false, array('nPageSize' => 1), 
                     array('ID', 'IBLOCK_ID', 'IBLOCK_TYPE_ID', 'NAME'))->Fetch();
            if ($arElem) {
                $elUrl = '<a target="_blank" href="/bitrix/admin/iblock_element_edit.php?IBLOCK_ID=' .
                         $arElem['IBLOCK_ID'] . '&ID=' . $arElem['ID'] . '&type=' .
                         $arElem['IBLOCK_TYPE_ID'] . '">' . $arElem['NAME'] . '</a>';
            }
        }

        return '<tr>
                <td align="right">' . $title . ': </td>
                <td>
                    <input name="' . $strHTMLControlName['VALUE'] . '[' . $code . ']" 
                           id="' . $strHTMLControlName['VALUE'] . '[' . $code . ']" 
                           value="' . $v . '" size="8" type="text">
                    <input type="button" value="..." onClick="jsUtils.OpenWindow(\'/bitrix/admin/iblock_element_search.php?lang=' . LANGUAGE_ID .
                           '&IBLOCK_ID=0&n=' . $strHTMLControlName['VALUE'] . '&k=' . $code . '\', 900, 700);">&nbsp;
                    <span>' . $elUrl . '</span>
                </td>
            </tr>';
    }

    public static function GetSettingsHTML($arProperty, $strHTMLControlName, &$arPropertyFields)
    {
        $arPropertyFields = array(
            'USER_TYPE_SETTINGS_TITLE' => Loc::getMessage('CPROPHTML_SETTINGS_TITLE'),
            'HIDE' => array('ROW_COUNT', 'COL_COUNT', 'DEFAULT_VALUE', 'SEARCHABLE', 
                           'SMART_FILTER', 'WITH_DESCRIPTION', 'FILTRABLE', 'MULTIPLE_CNT', 'IS_REQUIRED'),
            'SET' => array(
                'MULTIPLE_CNT' => 1,
                'SMART_FILTER' => 'N',
                'FILTRABLE' => 'N',
            ),
        );

        $result = '<tr><td colspan="2" align="center">
            <table id="many-fields-table" style="width: 100%; margin: 10px 0;">        
                <tr valign="top" style="font-weight: bold; background: #f0f0f0;">
                   <td>XML_ID</td>
                   <td>' . Loc::getMessage('CPROPHTML_SETTING_FIELD_TITLE') . '</td>
                   <td>' . Loc::getMessage('CPROPHTML_SETTING_FIELD_SORT') . '</td>
                   <td>' . Loc::getMessage('CPROPHTML_SETTING_FIELD_TYPE') . '</td>
                </tr>';

        $arSetting = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);

        if (is_array($arSetting) && count($arSetting) > 0) {
            foreach ($arSetting as $code => $arItem) {
                $titleValue = '';
                if (isset($arItem['TITLE'])) {
                    $titleValue = htmlspecialcharsbx($arItem['TITLE']);
                }

                $sortValue = '';
                if (isset($arItem['SORT'])) {
                    $sortValue = $arItem['SORT'];
                }

                $selectedType = 'string';
                if (isset($arItem['TYPE'])) {
                    $selectedType = $arItem['TYPE'];
                }

                $result .= '
                       <tr valign="top">
                           <td><input type="text" size="20" value="' . $code . '" onchange="updateFieldNames(this)"></td>
                           <td><input type="text" size="35" 
                                   name="' . $strHTMLControlName["NAME"] . '[' . $code . '_TITLE]" 
                                   value="' . $titleValue . '"></td>
                           <td><input type="text" size="5" style="text-align: center;"
                                   name="' . $strHTMLControlName["NAME"] . '[' . $code . '_SORT]" 
                                   value="' . $sortValue . '"></td>
                           <td>
                                <select name="' . $strHTMLControlName["NAME"] . '[' . $code . '_TYPE]">
                                    ' . self::getOptionList($selectedType) . '
                                </select>                        
                           </td>
                       </tr>';
            }
        }

        $result .= '
               <tr valign="top">
                    <td><input type="text" size="20"></td>
                    <td><input type="text" size="35"></td>
                    <td><input type="text" size="5" style="text-align: center;" value="500"></td>
                    <td><select>' . self::getOptionList() . '</select></td>
               </tr>
             </table>   

                <tr>
                    <td colspan="2" style="text-align: center;">
                        <input type="button" value="' . Loc::getMessage('CPROPHTML_SETTING_BTN_ADD') . '" 
                               onclick="addNewRow()">
                    </td>
                </tr>
                </td></tr>';

        $result .= '
        <script>
        function addNewRow() {
            var table = document.getElementById("many-fields-table");
            if (table) {
                var newRow = table.insertRow(-1);

                var cell1 = newRow.insertCell(0);
                var cell2 = newRow.insertCell(1);
                var cell3 = newRow.insertCell(2);
                var cell4 = newRow.insertCell(3);

                cell1.innerHTML = \'<input type="text" size="20" onchange="updateFieldNames(this)">\';
                cell2.innerHTML = \'<input type="text" size="35">\';
                cell3.innerHTML = \'<input type="text" size="5" style="text-align: center;" value="500">\';
                cell4.innerHTML = \'<select>' . self::getOptionList() . '</select>\';
            }
        }

        function updateFieldNames(input) {
            var code = input.value.trim();
            var row = input.parentNode.parentNode;

            if (code.length > 0) {
                var namePrefix = "' . $strHTMLControlName["NAME"] . '[" + code;
                row.cells[1].getElementsByTagName("input")[0].name = namePrefix + "_TITLE]";
                row.cells[2].getElementsByTagName("input")[0].name = namePrefix + "_SORT]";
                row.cells[3].getElementsByTagName("select")[0].name = namePrefix + "_TYPE]";
            } else {
                row.cells[1].getElementsByTagName("input")[0].removeAttribute("name");
                row.cells[2].getElementsByTagName("input")[0].removeAttribute("name");
                row.cells[3].getElementsByTagName("select")[0].removeAttribute("name");
            }
        }
        </script>';

        return $result;
    }

    public static function GetPublicViewHTML($arProperty, $value, $strHTMLControlName)
    {
        if (is_array($value) && isset($value['VALUE'])) {
            $arFields = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);
            $result = '';

            foreach ($value['VALUE'] as $code => $val) {
                if (isset($arFields[$code]) && $val != '') {
                    $result .= '<div>';
                    $result .= '<strong>' . $arFields[$code]['TITLE'] . ':</strong> ';

                    if ($arFields[$code]['TYPE'] == 'html') {
                        $result .= $val;
                    } else {
                        $result .= htmlspecialcharsbx($val);
                    }

                    $result .= '</div>';
                }
            }

            return $result;
        }

        return $value;
    }

    public static function PrepareUserSettings($arProperty)
    {
        if (isset($arProperty['USER_TYPE_SETTINGS'])) {
            return $arProperty['USER_TYPE_SETTINGS'];
        }

        return array();
    }

    public static function GetLength($arProperty, $arValue)
    {
        $arFields = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);

        foreach ($arValue['VALUE'] as $code => $value) {
            if (isset($arFields[$code])) {
                if ($arFields[$code]['TYPE'] == 'file') {
                    if ((isset($value['name']) && $value['name'] != '') || 
                        (isset($value['OLD']) && $value['OLD'] != '' && (!isset($value['DEL']) || $value['DEL'] != 'Y'))) {
                        return true;
                    }
                } elseif ($value != '') {
                    return true;
                }
            }
        }

        return false;
    }

    public static function ConvertToDB($arProperty, $arValue)
    {
        $arFields = self::prepareSetting($arProperty['USER_TYPE_SETTINGS']);

        foreach ($arValue['VALUE'] as $code => $value) {
            if (isset($arFields[$code]) && $arFields[$code]['TYPE'] == 'file') {
                $arValue['VALUE'][$code] = self::prepareFileToDB($value);
            }
        }

        $isEmpty = true;
        foreach ($arValue['VALUE'] as $v) {
            if ($v != '') {
                $isEmpty = false;
                break;
            }
        }

        if ($isEmpty == false) {
            return array('VALUE' => json_encode($arValue['VALUE'], JSON_UNESCAPED_UNICODE));
        } else {
            return array('VALUE' => '', 'DESCRIPTION' => '');
        }
    }

    public static function ConvertFromDB($arProperty, $arValue)
    {
        $return = array('VALUE' => array());

        if (isset($arValue['VALUE']) && $arValue['VALUE'] != '') {
            $arData = json_decode($arValue['VALUE'], true);
            if (is_array($arData)) {
                foreach ($arData as $code => $value) {
                    $return['VALUE'][$code] = $value;
                }
            }
        }

        return $return;
    }

    private static function prepareSetting($arSetting)
    {
        $arResult = array();

        if (!is_array($arSetting)) {
            return $arResult;
        }

        foreach ($arSetting as $key => $value) {
            if (strpos($key, '_TITLE') !== false) {
                $code = str_replace('_TITLE', '', $key);
                $arResult[$code]['TITLE'] = $value;
            } elseif (strpos($key, '_SORT') !== false) {
                $code = str_replace('_SORT', '', $key);
                $arResult[$code]['SORT'] = intval($value);
            } elseif (strpos($key, '_TYPE') !== false) {
                $code = str_replace('_TYPE', '', $key);
                $arResult[$code]['TYPE'] = $value;
            }
        }

        uasort($arResult, function($a, $b) {
            $sortA = 500;
            if (isset($a['SORT'])) {
                $sortA = $a['SORT'];
            }

            $sortB = 500;
            if (isset($b['SORT'])) {
                $sortB = $b['SORT'];
            }

            if ($sortA == $sortB) {
                return 0;
            }

            return ($sortA < $sortB) ? -1 : 1;
        });

        return $arResult;
    }

    private static function getOptionList($selected = 'string')
    {
        $arOption = array(
            'string' => Loc::getMessage('CPROPHTML_FIELD_TYPE_STRING'),
            'file' => Loc::getMessage('CPROPHTML_FIELD_TYPE_FILE'),
            'text' => Loc::getMessage('CPROPHTML_FIELD_TYPE_TEXT'),
            'date' => Loc::getMessage('CPROPHTML_FIELD_TYPE_DATE'),
            'element' => Loc::getMessage('CPROPHTML_FIELD_TYPE_ELEMENT'),
            'html' => Loc::getMessage('CPROPHTML_FIELD_TYPE_HTML')
        );

        $result = '';
        foreach ($arOption as $code => $name) {
            $selectedAttr = '';
            if ($code == $selected) {
                $selectedAttr = ' selected';
            }

            $result .= '<option value="' . $code . '"' . $selectedAttr . '>' . $name . '</option>';
        }

        return $result;
    }

    private static function prepareFileToDB($arValue)
    {
        if (isset($arValue['DEL']) && $arValue['DEL'] == 'Y' && isset($arValue['OLD']) && $arValue['OLD'] != '') {
            CFile::Delete($arValue['OLD']);
            return '';
        } elseif (isset($arValue['OLD']) && $arValue['OLD'] != '') {
            return $arValue['OLD'];
        } elseif (isset($arValue['name']) && $arValue['name'] != '') {
            return CFile::SaveFile($arValue, 'cprophtml');
        }

        return '';
    }

    private static function getExtension($filePath)
    {
        $parts = explode('.', $filePath);
        if (count($parts) > 1) {
            return strtolower(end($parts));
        }

        return '';
    }
}