<?php
/**
* 2007-2019 PrestaShop
*
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@prestashop.com so we can send you a copy immediately.
*
* DISCLAIMER
*
* Do not edit or add to this file if you wish to upgrade PrestaShop to newer
* versions in the future. If you wish to customize PrestaShop for your
* needs please refer to http://www.prestashop.com for more information.
*
*  @author    PrestaShop SA <contact@prestashop.com>
*  @copyright 2007-2019 PrestaShop SA
*  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*  International Registered Trademark & Property of PrestaShop SA
*/

class FiltersSeoData extends ObjectModel
{
    public $id_gsfiltersseodata;
    public $id_category;
    public $indexed;
    public $filter;
    public $date_add;

    //Lang
    public $h1;
    public $meta_title;
    public $meta_description;
    public $keywords;
    public $seo_text;

    public static $definition = [
        'table' => 'gsfiltersseodata',
        'primary' => 'id_gsfiltersseodata',
        'multilang' => true,
        'fields' => [
            'id_category' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'],
            'indexed' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'filter' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 1024],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate'],

            //Lang
            'h1' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 128],
            'meta_title' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 128],
            'meta_description' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'keywords' => ['type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255],
            'seo_text' => ['type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'],
        ],
    ];

    public function __construct($id_gsfiltersseodata = null, $id_lang = null)
    {
        parent::__construct($id_gsfiltersseodata, $id_lang);
    }
}
