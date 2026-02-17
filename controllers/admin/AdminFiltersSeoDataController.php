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

class AdminFiltersSeoDataController extends ModuleAdminController
{
    public function __construct()
    {
        //Set variables
        $this->table = 'gsfiltersseodata';
        $this->className = 'FiltersSeoData';
        $this->module = Module::getInstanceByName('gsfiltersseodata');
        $this->bootstrap = true;
        $this->lang = true;
        $this->context = Context::getContext();
        $this->actions = ['edit', 'delete'];
        $this->fields_list = $this->fieldList();
        $this->php_self = 'admingsfiltersseodata';
		
		$this->_defaultOrderBy = 'id_gsfiltersseodata';
        $this->_defaultOrderWay = 'DESC';

        parent::__construct();

        $this->bulk_actions = [
            'delete' => [
                'text' => $this->l('Изтрий избраните'),
                'icon' => 'icon-trash',
                'confirm' => $this->l('Сигурни ли сте, че искате да изтриете избраните записи?'),
            ],
            'enableIndexed' => [
                'text' => $this->l('Включи индексация'),
                'icon' => 'icon-check',
            ],
            'disableIndexed' => [
                'text' => $this->l('Изключи индексация'),
                'icon' => 'icon-remove',
            ],
        ];
		
		

        $this->_select = 'cl.`name` as category_name, CONCAT(
			(CASE 
				WHEN m.id_manufacturer IS NOT NULL THEN CONCAT("'.$this->module->l('Manufacturer').': ", m.name) 
				WHEN fvl.id_feature_value IS NOT NULL THEN CONCAT("'.$this->module->l('Feature').': ", fl.`name`, ", ", fvl.`value`) 
				WHEN al.id_attribute IS NOT NULL THEN CONCAT("'.$this->module->l('Attribute').': ", attl.`name`, ", ", al.`name`) 
				ELSE "'.$this->module->l('No value').'" 
			END),
			
			(CASE 
				WHEN m2.id_manufacturer IS NOT NULL THEN CONCAT("; ","'.$this->module->l('Manufacturer').': ", m2.name) 
				WHEN fvl2.id_feature_value IS NOT NULL THEN CONCAT("; ","'.$this->module->l('Feature').': ", fl2.`name`, ", ", fvl2.`value`) 
				WHEN al2.id_attribute IS NOT NULL THEN CONCAT("; ","'.$this->module->l('Attribute').': ", attl2.`name`, ", ", al2.`name`) 
				ELSE "" 
			END),
			
			(CASE 
				WHEN m3.id_manufacturer IS NOT NULL THEN CONCAT("; ","'.$this->module->l('Manufacturer').': ", m3.name) 
				WHEN fvl3.id_feature_value IS NOT NULL THEN CONCAT("; ","'.$this->module->l('Feature').': ", fl3.`name`, ", ", fvl3.`value`) 
				WHEN al3.id_attribute IS NOT NULL THEN CONCAT("; ","'.$this->module->l('Attribute').': ", attl3.`name`, ", ", al3.`name`) 
				ELSE "" 
			END)

			) as "filter_info_name"';
        $this->_join = '
			LEFT JOIN '._DB_PREFIX_.'category_lang cl ON a.id_category = cl.id_category AND cl.id_lang = '.$this->context->language->id.'
			
			LEFT JOIN `'._DB_PREFIX_.'manufacturer` m ON SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 1), "_", -1 ) = m.id_manufacturer AND SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", 1), "_", 1 ) = "manufacturer"
			LEFT JOIN `'._DB_PREFIX_.'manufacturer` m2 ON SUBSTRING_INDEX( SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 2),"|", -1), "_", -1 ) = m2.id_manufacturer AND SUBSTRING_INDEX( SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 2),"|", -1), "_", 1 ) = "manufacturer" AND m2.id_manufacturer != m.id_manufacturer
			LEFT JOIN `'._DB_PREFIX_.'manufacturer` m3 ON SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", -1), "_", -1 ) = m3.id_manufacturer AND SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", -1), "_", 1 ) = "manufacturer" AND m3.id_manufacturer != m2.id_manufacturer
			
			
			LEFT JOIN `'._DB_PREFIX_.'attribute_lang` al ON SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 1), "_", -1 ) = al.id_attribute  AND SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", 1), "_", 1 ) = "attribute" AND al.id_lang = '.$this->context->language->id.'
			LEFT JOIN `'._DB_PREFIX_.'attribute_lang` al2 ON SUBSTRING_INDEX( SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 2),"|", -1), "_", -1 ) = al2.id_attribute  AND SUBSTRING_INDEX( SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 2),"|", -1), "_", 1 ) = "attribute" AND al.id_lang = '.$this->context->language->id.' AND al2.id_attribute != al.id_attribute
			LEFT JOIN `'._DB_PREFIX_.'attribute_lang` al3 ON SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", -1), "_", -1 ) = al3.id_attribute  AND SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", -1), "_", 1 ) = "attribute" AND al.id_lang = '.$this->context->language->id.' AND al3.id_attribute != al2.id_attribute
			
			
			LEFT JOIN `'._DB_PREFIX_.'attribute` att ON att.id_attribute = al.id_attribute
			
			LEFT JOIN `'._DB_PREFIX_.'attribute_group_lang` attl ON attl.id_attribute_group = att.id_attribute_group  AND attl.id_lang = '.$this->context->language->id.'
			LEFT JOIN `'._DB_PREFIX_.'attribute_group_lang` attl2 ON attl2.id_attribute_group = att.id_attribute_group  AND attl2.id_lang = '.$this->context->language->id.'
			LEFT JOIN `'._DB_PREFIX_.'attribute_group_lang` attl3 ON attl3.id_attribute_group = att.id_attribute_group  AND attl3.id_lang = '.$this->context->language->id.'
			
			
			LEFT JOIN `'._DB_PREFIX_.'feature_value_lang` fvl ON SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 1), "_", -1 ) = fvl.id_feature_value  AND SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", 1), "_", 1 ) = "feature" AND fvl.id_lang = '.$this->context->language->id.'
			LEFT JOIN `'._DB_PREFIX_.'feature_value_lang` fvl2 ON SUBSTRING_INDEX( SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 2),"|", -1), "_", -1 ) = fvl2.id_feature_value  AND SUBSTRING_INDEX( SUBSTRING_INDEX(SUBSTRING_INDEX(a.`filter`, "|", 2),"|", -1), "_", 1 ) = "feature" AND fvl2.id_lang = '.$this->context->language->id.' AND fvl2.id_feature_value != fvl.id_feature_value
			LEFT JOIN `'._DB_PREFIX_.'feature_value_lang` fvl3 ON SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", -1), "_", -1 ) = fvl3.id_feature_value  AND SUBSTRING_INDEX( SUBSTRING_INDEX(a.`filter`, "|", -1), "_", 1 ) = "feature" AND fvl3.id_lang = '.$this->context->language->id.'	AND fvl3.id_feature_value != fvl2.id_feature_value
			
			LEFT JOIN `'._DB_PREFIX_.'feature_value` fv ON fv.id_feature_value = fvl.id_feature_value
			LEFT JOIN `'._DB_PREFIX_.'feature_value` fv2 ON fv2.id_feature_value = fvl2.id_feature_value
			LEFT JOIN `'._DB_PREFIX_.'feature_value` fv3 ON fv3.id_feature_value = fvl3.id_feature_value
			
			LEFT JOIN `'._DB_PREFIX_.'feature_lang` fl ON fl.id_feature = fv.id_feature  AND fl.id_lang = '.$this->context->language->id.'
			LEFT JOIN `'._DB_PREFIX_.'feature_lang` fl2 ON fl2.id_feature = fv2.id_feature  AND fl2.id_lang = '.$this->context->language->id.'
			LEFT JOIN `'._DB_PREFIX_.'feature_lang` fl3 ON fl3.id_feature = fv3.id_feature  AND fl3.id_lang = '.$this->context->language->id.'';
    }

    public function fieldList()
    {
        // determine object fields in here. it will be processed by renderList() method
        // Note: fieldList can also determined directly on class constructor
        return [
            'id_gsfiltersseodata' => [
                'title' => $this->module->l('ID'),
                'align' => 'center',
                'width' => 25,
				'search' => true,
				'filter_key' => 'a!id_gsfiltersseodata',
				'filter_type' => 'string',
            ],
            'category_name' => [
                'title' => $this->module->l('Category'),
                'width' => 100,
                'filter_key' => 'cl!name',
				'filter_type' => 'string',
            ],
           /* 'filter' => array(
                'title' => $this->module->l('Filter'),
                'align' => 'left',
            ),*/
            'filter_info_name' => [
                'title' => $this->module->l('Filter'),
                'align' => 'left',
				'havingFilter' => true
            ],
            'h1' => [
                'title' => $this->module->l('H1'),
                'align' => 'left',
				'filter_key' => 'b!h1',
				'filter_type' => 'string',
            ],
            'meta_title' => [
                'title' => $this->module->l('Meta title'),
                'align' => 'left',
				'filter_key' => 'b!meta_title',
				'filter_type' => 'string',
            ],
            'meta_description' => [
                'title' => $this->module->l('Meta description'),
                'align' => 'left',
				'filter_key' => 'b!meta_description',
				'filter_type' => 'string',
            ],
            'keywords' => [
                'title' => $this->module->l('Keywords'),
                'align' => 'left',
				'filter_key' => 'b!keywords',
				'filter_type' => 'string',
            ],
            'seo_text' => [
                'title' => $this->module->l('Seo text'),
                'align' => 'left',
				'filter_key' => 'b!seo_text',
				'filter_type' => 'string',
				'maxlength' => 200,
            ],
            'indexed' => [
                'title' => $this->module->l('Indexed'),
                'align' => 'center',
				'filter_key' => 'a!indexed',
				'filter_type' => 'bool',
            ],
        ];
    }

    // Function used to render the list to display for this controller
    public function renderList()
    {
        $csvPanel = $this->renderCsvPanel();
        return $csvPanel . parent::renderList();
    }

    /**
     * Render CSV Import/Export panel
     */
    public function renderCsvPanel()
    {
        // Get all categories for the dropdown
        $categories = [];
        $newCategory = new Category();
        $allCategories = $newCategory->getCategories($this->context->language->id);

        foreach ($allCategories as $allCategory) {
            foreach ($allCategory as $infoCategory) {
                foreach ($infoCategory as $catElem) {
                    if (1 !== (int) $catElem['id_category'] && 2 !== (int) $catElem['id_category']) {
                        $categories[] = [
                            'id_category' => $catElem['id_category'],
                            'name' => $catElem['id_category'] . ' ' . $catElem['name'],
                        ];
                    }
                }
            }
        }

        $ajaxUrl = $this->module->getPathUri() . 'ajax-admin.php';

        $html = '
        <div class="panel" id="csv-import-export-panel">
            <div class="panel-heading">
                <i class="icon-file-text"></i> ' . $this->module->l('CSV Импорт / Експорт на SEO данни') . '
            </div>
            <div class="panel-body">
                <div class="row">
                    <!-- Download Template Section -->
                    <div class="col-lg-6">
                        <div class="well">
                            <h4><i class="icon-download"></i> ' . $this->module->l('Свалете шаблон') . '</h4>
                            <p class="text-muted">' . $this->module->l('Изберете категория и свалете CSV шаблон с всички комбинации на коли (Марка, Модел, Година). Филтрите ще бъдат автоматично попълнени.') . '</p>
                            <div class="form-group">
                                <label>' . $this->module->l('Категория') . ':</label>
                                <select id="csv_template_category" class="form-control chosen" style="width:100%">
                                    <option value="0">' . $this->module->l('Изберете категория') . '</option>';

        foreach ($categories as $cat) {
            $html .= '<option value="' . $cat['id_category'] . '">' . htmlspecialchars($cat['name']) . '</option>';
        }

        $html .= '
                                </select>
                            </div>
                            <button type="button" id="btn_download_template" class="btn btn-primary">
                                <i class="icon-download"></i> ' . $this->module->l('Свали шаблон') . '
                            </button>
                            <div id="template_download_status" class="mt-2" style="margin-top:10px;"></div>
                        </div>
                    </div>

                    <!-- Import CSV Section -->
                    <div class="col-lg-6">
                        <div class="well">
                            <h4><i class="icon-upload"></i> ' . $this->module->l('Импорт на CSV') . '</h4>
                            <p class="text-muted">' . $this->module->l('Качете попълнен CSV файл за импортиране на SEO данни. Съществуващи записи ще бъдат актуализирани. Поддържа разделители: ; , TAB') . '</p>
                            <div class="form-group">
                                <label>' . $this->module->l('CSV Файл') . ':</label>
                                <input type="file" id="csv_import_file" accept=".csv" class="form-control" />
                            </div>
                            <button type="button" id="btn_import_csv" class="btn btn-success">
                                <i class="icon-upload"></i> ' . $this->module->l('Импортирай') . '
                            </button>
                            <div id="csv_import_status" class="mt-2" style="margin-top:10px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Export Existing Records Section -->
                <div class="row" style="margin-top:15px;">
                    <div class="col-lg-12">
                        <div class="well">
                            <h4><i class="icon-share"></i> ' . $this->module->l('Експорт на съществуващи записи') . '</h4>
                            <p class="text-muted">' . $this->module->l('Свалете CSV с вече въведените SEO данни. Може да филтрирате по категория или да свалите всичко. Полезно за справка и редакция.') . '</p>
                            <div class="form-group" style="display:inline-block; width:400px; margin-right:15px;">
                                <label>' . $this->module->l('Категория (незадължителна)') . ':</label>
                                <select id="csv_export_category" class="form-control chosen" style="width:100%">
                                    <option value="0">' . $this->module->l('Всички категории') . '</option>';

        foreach ($categories as $cat) {
            $html .= '<option value="' . $cat['id_category'] . '">' . htmlspecialchars($cat['name']) . '</option>';
        }

        $html .= '
                                </select>
                            </div>
                            <div style="display:inline-block; vertical-align:bottom;">
                                <button type="button" id="btn_export_existing" class="btn btn-info">
                                    <i class="icon-share"></i> ' . $this->module->l('Експорт на записи') . '
                                </button>
                            </div>
                            <div id="export_existing_status" class="mt-2" style="margin-top:10px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Info about template format -->
                <div class="alert alert-info" style="margin-top:15px;">
                    <h4><i class="icon-info-circle"></i> ' . $this->module->l('Формат на CSV шаблона') . '</h4>
                    <p>' . $this->module->l('Шаблонът използва точка и запетая (;) като разделител. При импорт разделителят се разпознава автоматично (; , TAB). Колони:') . '</p>
                    <ul>
                        <li><strong>id_category</strong> - ' . $this->module->l('ID на категорията (попълнено автоматично)') . '</li>
                        <li><strong>category_name</strong> - ' . $this->module->l('Име на категорията (за справка, не се импортира)') . '</li>
                        <li><strong>filter</strong> - ' . $this->module->l('Стойност на филтъра (попълнено автоматично, НЕ ПРОМЕНЯЙТЕ)') . '</li>
                        <li><strong>filter_info</strong> - ' . $this->module->l('Описание на филтъра - четимо име (за справка, не се импортира)') . '</li>
                        <li><strong>h1</strong> - ' . $this->module->l('H1 заглавие') . '</li>
                        <li><strong>meta_title</strong> - ' . $this->module->l('Мета заглавие') . '</li>
                        <li><strong>meta_description</strong> - ' . $this->module->l('Мета описание') . '</li>
                        <li><strong>keywords</strong> - ' . $this->module->l('Ключови думи') . '</li>
                        <li><strong>seo_text</strong> - ' . $this->module->l('SEO текст (може да съдържа HTML)') . '</li>
                        <li><strong>indexed</strong> - ' . $this->module->l('Индексиране (1 = да, 0 = не)') . '</li>
                    </ul>
                    <p><strong>' . $this->module->l('Забележка:') . '</strong> ' . $this->module->l('Редове без попълнени SEO полета (h1, meta_title, meta_description, keywords, seo_text) ще бъдат пропуснати при импорт.') . '</p>
                </div>
            </div>
        </div>
        <script>
            var csvAjaxUrl = "' . addslashes($ajaxUrl) . '";
        </script>';

        return $html;
    }

    // Function used to render the view page
    public function renderView()
    {
        // form to add/edit my object are dermined here

        return parent::renderForm();
    }

    // Function used to render the form for this controller
    public function renderForm()
    {
        // form to add/edit my object are dermined here

        return $this->renderAddForm();
    }

    public function renderAddForm()
    {
        $categories = [];

        $id_category = Tools::getValue('id_category', false);

        if (Tools::isSubmit('id_gsfiltersseodata') && $this->checkIfFilterSeoExists((int) Tools::getValue('id_gsfiltersseodata'))) {
            $gsfiltersseodata = new FiltersSeoData((int) Tools::getValue('id_gsfiltersseodata'));
            $id_category = $gsfiltersseodata->id_category;
        }

        $filters = $this->module->getAvailableFilters($id_category);

        $newCategory = new Category();
        $allCategories = $newCategory->getCategories($this->context->language->id);

        foreach ($allCategories as $allCategory) {
            foreach ($allCategory as $infoCategory) {
                foreach ($infoCategory as $catElem) {
                    if (1 !== (int) $catElem['id_category'] && 2 !== (int) $catElem['id_category']) {
                        $categories[] = [
                            'id_category' => $catElem['id_category'],
                            'name' => $catElem['id_category'].' '.$catElem['name'],
                        ];
                    }
                }
            }
        }

        array_unshift($categories, ['id_category' => 0, 'name' => $this->module->l('Choose category')]);

        $this->fields_form = [
            'legend' => [
                'title' => $this->module->l('Settings'),
                'icon' => 'icon-cogs',
            ],
            'input' => [
                [
                    'type' => 'select',
                    'label' => $this->module->l('Category'),
                    'name' => 'id_category',
					'class' => 'chosen',
                    'options' => [
                        'query' => $categories,
                        'id' => 'id_category',
                        'name' => 'name',
                    ],
                    'required' => true,
                    'disabled' => ($id_category ? true : false),
                ],
				[
                    'type' => 'select',
                    'label' => $this->module->l('Filter'),
                    'name' => 'filter',
                    'options' => [
                        'query' => $filters,
                        'id' => 'filter',
                        'name' => 'title',
                    ],
                    'required' => true,
                    'disabled' => ($id_category ? true : false),
                ],
                [
                    'type' => 'select',
                    'label' => $this->module->l('Filter 2'),
					'desc' => $this->module->l('Use it for multiple features'),
                    'name' => 'filter2',
                    'options' => [
                        'query' => $filters,
                        'id' => 'filter',
                        'name' => 'title',
                    ],
                    'disabled' => ($id_category ? true : false),
                ],
				[
                    'type' => 'select',
                    'label' => $this->module->l('Filter 3'),
					'desc' => $this->module->l('Use it for multiple features'),
                    'name' => 'filter3',
                    'options' => [
                        'query' => $filters,
                        'id' => 'filter',
                        'name' => 'title',
                    ],
                    'disabled' => ($id_category ? true : false),
                ],				
                [
                    'type' => 'switch',
                    'label' => $this->module->l('Indexed'),
                    'name' => 'indexed',
                    'is_bool' => true,
                    'values' => [
                        [
                            'id' => 'indexed_on',
                            'value' => true,
                            'label' => $this->module->l('Enabled'),
                        ],
                        [
                            'id' => 'indexed_off',
                            'value' => false,
                            'label' => $this->module->l('Disabled'),
                        ],
                    ],
                ],
                [
                    'type' => 'text',
                    'label' => $this->module->l('H1'),
                    'name' => 'h1',
                    'lang' => true,
                ],
                [
                    'type' => 'text',
                    'label' => $this->module->l('Meta title'),
                    'name' => 'meta_title',
                    'lang' => true,
                ],
                [
                    'type' => 'text',
                    'label' => $this->module->l('Meta description'),
                    'name' => 'meta_description',
                    'lang' => true,
                ],
                [
                    'type' => 'text',
                    'label' => $this->module->l('Keywords'),
                    'name' => 'keywords',
                    'lang' => true,
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->module->l('Seo text'),
                    'name' => 'seo_text',
                    'lang' => true,
                    'rows' => 10,
                    'cols' => 62,
                    'class' => 'rte',
                    'autoload_rte' => true,
                    'desc' => $this->module->l('Enter Your Seo text'),
                ],
            ],
            'submit' => [
                'title' => $this->module->l('Save'),
            ],
        ];

        if (Tools::getValue('id_gsfiltersseodata')) {
            $this->fields_form['input'][] = ['type' => 'hidden', 'name' => 'id_gsfiltersseodata'];
            $this->fields_form['input'][] = ['type' => 'hidden', 'name' => 'id_category'];
            $this->fields_form['input'][] = ['type' => 'hidden', 'name' => 'filter'];
			$this->fields_form['input'][] = ['type' => 'hidden', 'name' => 'filter2'];
			$this->fields_form['input'][] = ['type' => 'hidden', 'name' => 'filter3'];
        }

        if (false !== Tools::getValue('add'.$this->table)) {
            $this->fields_form['input'][] = ['type' => 'hidden', 'name' => 'add'.$this->table];
        }

        $this->fields_value = $this->getFieldsFormValues();

        return parent::renderForm();
    }

    public static function checkIfFilterSeoDataExists($id_category, $filter)
    {	
        return Db::getInstance()->getValue('
            SELECT id_gsfiltersseodata FROM `'._DB_PREFIX_.'gsfiltersseodata` 
            WHERE id_category  = '.(int) $id_category.' AND filter = "'.$filter.'"');
    }

    public static function checkIfFilterSeoExists($id_gsfiltersseodata)
    {
        return Db::getInstance()->getValue('
            SELECT id_gsfiltersseodata FROM `'._DB_PREFIX_.'gsfiltersseodata` 
            WHERE id_gsfiltersseodata  = '.(int) $id_gsfiltersseodata);
    }

    public function postProcess()
    {
        // Handle bulk enable indexed
        if (Tools::isSubmit('submitBulkenableIndexed'.$this->table)) {
            return $this->processBulkEnableIndexed();
        }

        // Handle bulk disable indexed
        if (Tools::isSubmit('submitBulkdisableIndexed'.$this->table)) {
            return $this->processBulkDisableIndexed();
        }

        // Handle bulk delete
        if (Tools::isSubmit('submitBulkdelete'.$this->table)) {
            return $this->processBulkDelete();
        }

        if (Tools::isSubmit('submitAdd'.$this->table)) {	
			
            if (!Tools::getValue('id_category') || !Tools::getValue('filter')) {
                return  $this->context->controller->errors[] = $this->module->l('Please choose category and filter.');
            }
			
			$filters = [Tools::getValue('filter')];
			if (Tools::getValue('filter2'))
				$filters[] = Tools::getValue('filter2');
			if (Tools::getValue('filter3'))
				$filters[] = Tools::getValue('filter3');
				
			asort($filters);
			
			$filter_values = implode('|', $filters);
			
            if (Tools::getValue('add'.$this->table) && $this->checkIfFilterSeoDataExists(Tools::getValue('id_category'), $filter_values)) {
                return  $this->context->controller->errors[] = $this->module->l('This record already exists.');
            }
			
			if (!Tools::getValue('filter2') && Tools::getValue('filter3')) {
                return  $this->context->controller->errors[] = $this->module->l('Please choose filter 2 first.');
            }
			
			if ((Tools::getValue('filter2') && Tools::getValue('filter2') == Tools::getValue('filter')) || (Tools::getValue('filter2') && Tools::getValue('filter3') && Tools::getValue('filter2') == Tools::getValue('filter3')) || (Tools::getValue('filter3') && Tools::getValue('filter3') == Tools::getValue('filter')) || (Tools::getValue('filter2') == Tools::getValue('filter') && Tools::getValue('filter') == Tools::getValue('filter3'))) {
                return  $this->context->controller->errors[] = $this->module->l('Filters must be different.');
            }

            if (Tools::getValue('id_gsfiltersseodata')) {
                $id_gsfiltersseodata = Tools::getValue('id_gsfiltersseodata');
                $gsfiltersseodata = new FiltersSeoData((int) $id_gsfiltersseodata);
            } else {
                $gsfiltersseodata = new FiltersSeoData();
            }
			
			
			//Tools::getValue('filter2') Tools::getValue('filter3')
			

            //Main fields
            $gsfiltersseodata->id_category = Tools::getValue('id_category');
            $gsfiltersseodata->indexed = Tools::getValue('indexed');
            $gsfiltersseodata->date_add = date('Y-m-d H:i:s');
            $gsfiltersseodata->filter = $filter_values;

            //Lang fields
            foreach (Language::getLanguages(true) as $lang) {
                $gsfiltersseodata->h1[$lang['id_lang']] = Tools::getValue('h1_'.$lang['id_lang']);
                $gsfiltersseodata->meta_title[$lang['id_lang']] = Tools::getValue('meta_title_'.$lang['id_lang']);
                $gsfiltersseodata->meta_description[$lang['id_lang']] = Tools::getValue('meta_description_'.$lang['id_lang']);
                $gsfiltersseodata->keywords[$lang['id_lang']] = Tools::getValue('keywords_'.$lang['id_lang']);
                $gsfiltersseodata->seo_text[$lang['id_lang']] = Tools::getValue('seo_text_'.$lang['id_lang']);
            }

            if ($gsfiltersseodata->save()) {
                return $this->context->controller->confirmations[] = $this->module->l('Seo datas successfully saved.');
            }

            return $this->context->controller->errors[] = $this->module->l('There was error while saving seo data. Please try again.');
        } elseif (Tools::isSubmit('delete'.$this->table) && Tools::getValue('id_gsfiltersseodata')) {
            $gsfiltersseodata = new FiltersSeoData(Tools::getValue('id_gsfiltersseodata'));
            $gsfiltersseodata->delete();
        }
		else {
            parent::postProcess(true);
        }
    }

    /**
     * Bulk delete selected records
     */
    protected function processBulkDelete()
    {
        $ids = Tools::getValue($this->table.'Box');
        if (!is_array($ids) || empty($ids)) {
            $this->errors[] = $this->module->l('Моля изберете поне един запис.');
            return false;
        }

        $count = 0;
        foreach ($ids as $id) {
            $obj = new FiltersSeoData((int) $id);
            if (Validate::isLoadedObject($obj)) {
                if ($obj->delete()) {
                    $count++;
                }
            }
        }

        $this->confirmations[] = sprintf($this->module->l('Успешно изтрити: %d записа.'), $count);
        return true;
    }

    /**
     * Bulk enable indexation
     */
    protected function processBulkEnableIndexed()
    {
        $ids = Tools::getValue($this->table.'Box');
        if (!is_array($ids) || empty($ids)) {
            $this->errors[] = $this->module->l('Моля изберете поне един запис.');
            return false;
        }

        $idsList = implode(',', array_map('intval', $ids));
        Db::getInstance()->execute(
            'UPDATE `'._DB_PREFIX_.'gsfiltersseodata` SET `indexed` = 1 WHERE `id_gsfiltersseodata` IN ('.$idsList.')'
        );

        $this->confirmations[] = sprintf($this->module->l('Индексацията е включена за %d записа.'), count($ids));
        return true;
    }

    /**
     * Bulk disable indexation
     */
    protected function processBulkDisableIndexed()
    {
        $ids = Tools::getValue($this->table.'Box');
        if (!is_array($ids) || empty($ids)) {
            $this->errors[] = $this->module->l('Моля изберете поне един запис.');
            return false;
        }

        $idsList = implode(',', array_map('intval', $ids));
        Db::getInstance()->execute(
            'UPDATE `'._DB_PREFIX_.'gsfiltersseodata` SET `indexed` = 0 WHERE `id_gsfiltersseodata` IN ('.$idsList.')'
        );

        $this->confirmations[] = sprintf($this->module->l('Индексацията е изключена за %d записа.'), count($ids));
        return true;
    }

    /**
     * Set values for the inputs.
     */
    protected function getFieldsFormValues()
    {
        $fields = [];

        if (Tools::isSubmit('id_gsfiltersseodata') && $this->checkIfFilterSeoExists((int) Tools::getValue('id_gsfiltersseodata'))) {
            $gsfiltersseodata = new FiltersSeoData((int) Tools::getValue('id_gsfiltersseodata'));
            $fields['id_gsfiltersseodata'] = (int) Tools::getValue('id_gsfiltersseodata', $gsfiltersseodata->id_gsfiltersseodata);
        } else {
            $gsfiltersseodata = new FiltersSeoData();
        }

        //Main fields
        $fields['id_category'] = Tools::getValue('id_category', $gsfiltersseodata->id_category);
        $fields['indexed'] = Tools::getValue('indexed', $gsfiltersseodata->indexed);
        $fields['date_add'] = $gsfiltersseodata->date_add = date('Y-m-d H:i:s');

        //Must have special type to save info - filter-type_id - explode by "_" to use it - first is type, second - id
		
		$selectedFilters = false;
		if ($gsfiltersseodata->filter)
		{
			$selectedFilters = explode('|', $gsfiltersseodata->filter);
		}
		

        $fields['filter'] = Tools::getValue('filter', ($selectedFilters && isset($selectedFilters[0]) ? $selectedFilters[0] : ''));
		$fields['filter2'] = Tools::getValue('filter2', ($selectedFilters && isset($selectedFilters[1]) ? $selectedFilters[1] : ''));
		$fields['filter3'] = Tools::getValue('filter3', ($selectedFilters && isset($selectedFilters[2]) ? $selectedFilters[2] : ''));

        //Lang fields
        foreach (Language::getLanguages(true) as $lang) {
            $fields['h1_'.$lang['id_lang']] = Tools::getValue('h1_'.$lang['id_lang'], $gsfiltersseodata->h1[$lang['id_lang']]);
            $fields['meta_title_'.$lang['id_lang']] = Tools::getValue('meta_title_'.$lang['id_lang'], $gsfiltersseodata->meta_title[$lang['id_lang']]);
            $fields['meta_description_'.$lang['id_lang']] = Tools::getValue('meta_description_'.$lang['id_lang'], $gsfiltersseodata->meta_description[$lang['id_lang']]);
            $fields['keywords_'.$lang['id_lang']] = Tools::getValue('keywords_'.$lang['id_lang'], $gsfiltersseodata->keywords[$lang['id_lang']]);
            $fields['seo_text_'.$lang['id_lang']] = Tools::getValue('seo_text_'.$lang['id_lang'], $gsfiltersseodata->seo_text[$lang['id_lang']]);
        }

        if (false !== Tools::getValue('add'.$this->table)) {
            $fields['add'.$this->table] = 1;
        }

        return $fields;
    }
}
