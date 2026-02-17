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

if (!defined('_PS_VERSION_')) {
    exit;
}

include_once dirname(__FILE__).'/classes/FiltersSeoData.php';

use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchQuery;
use PrestaShop\PrestaShop\Core\Product\Search\Pagination;
use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchContext;
use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchResult;
use PrestaShop\PrestaShop\Core\Product\Search\Facet;
use PrestaShop\PrestaShop\Core\Product\Search\SortOrder;
use PrestaShop\PrestaShop\Core\Product\Search\ProductSearchProviderInterface;
use PrestaShop\PrestaShop\Core\Product\Search\FacetsRendererInterface;
use PrestaShop\PrestaShop\Adapter\Image\ImageRetriever;

class GSFiltersSeoData extends Module
{
    public $menus = [
        [
            'is_root' => true,
            'name' => 'BestAuto SEO',
            'class_name' => 'gsfiltersseodata',
            'visible' => true,
            'parent_class_name' => 0,
        ],
        [
            'is_root' => false,
            'name' => 'BestAuto SEO Config',
            'class_name' => 'AdminFiltesSeoData',
            'visible' => true,
            'parent_class_name' => 'gsfiltersseodata',
        ],
    ];

    public function __construct()
    {
        $this->name = 'gsfiltersseodata';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Tsvetelin Penkov';
        $this->need_instance = 1;

        // Set $this->bootstrap to true if your module is compliant with bootstrap (PrestaShop 1.6)
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('BestAuto SEO');
        $this->description = $this->l('BestAuto SEO - управление на мета данни за филтри.');

        $this->confirmUninstall = $this->l('Are you sure you want to unistall this module?');

        $this->ps_versions_compliancy = ['min' => '1.7', 'max' => _PS_VERSION_];
    }

    /**
     * Don't forget to create update methods if needed:
     * http://doc.prestashop.com/display/PS16/Enabling+the+Auto-Update.
     */
    public function install()
    {
        $facetedModule = Module::getInstanceByName('ps_facetedsearch');

        if (!$facetedModule || !$facetedModule->active) {
            return false;
        }
        include(dirname(__FILE__).'/sql/install.php');

        //Install admin tab
        if (!$this->installTab('CONFIGURE', 'AdminFiltersSeoData', 'BestAuto SEO')) {
            return false;
        }

        return parent::install() &&
            $this->registerHook('filterProductSearch') &&
            $this->registerHook('header') &&
            $this->registerHook('backOfficeHeader');
    }

    public function uninstall()
    {
        include(dirname(__FILE__).'/sql/uninstall.php');

        if (!$this->uninstallTab('FiltersSeoData')) {
            return false;
        }

        return parent::uninstall();
    }

    // Creating module tab
    public function installTab($parent, $class_name, $name)
    {
        //Create new admin tab
        $tab = new Tab();
        $tab->id_parent = (int) Tab::getIdFromClassName($parent);
        $tab->name = [];
        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = $name;
        }
        $tab->class_name = $class_name;
        $tab->module = $this->name;
        $tab->active = 1;

        return $tab->add();
    }

    /**
     * Removing module tab
     * @param mixed $class_name
     */
    public function uninstallTab($class_name)
    {
        //Retrieve Tab ID
        $id_tab = (int) Tab::getIdFromClassName($class_name);

        //Load tab
        $tab = new Tab($id_tab);

        //Delete it
        return $tab->delete();
    }

    public function getMetaDatasFromModule($active_filters)
    {
        $filter_value_array = [];
		
		$filterNameArr = [];
		
		$brandFeatureId = Configuration::get('GSFILTERSSETTINGS_FEATURE_PARENT_1');
		$modelFeatureId = Configuration::get('GSFILTERSSETTINGS_FEATURE_PARENT_2');
		$yearFeatureId = Configuration::get('GSFILTERSSETTINGS_FEATURE_PARENT_OF_2');
		
		foreach ($active_filters as $active_filter)
		{
			$filterNameKey = 0;
			if ('feature' === $active_filter['type']) {
				$filter_value_array[] = 'feature_'.$active_filter['value'];
				$filterNameKey = 'feature_'.$active_filter['facet_props']['id_feature'];
			} elseif ('attribute_group' === $active_filter['type']) {
				$filter_value_array[] = 'attribute_'.$active_filter['value'];
				$filterNameKey = 'attribute_'.$active_filter['facet_props']['id_attribute_group'];
			} elseif ('manufacturer' === $active_filter['type']) {
				$filter_value_array[] = 'manufacturer_'.$active_filter['value'];
				$filterNameKey = 'manufacturer_'.$active_filter['value'];
			}
						
			$filterNameArr[$filterNameKey] = ('feature' === $active_filter['type'] && isset($active_filter['facet_props']['id_feature']) && $active_filter['facet_props']['id_feature'] == $brandFeatureId ? $this->l('for').' ' : '').$active_filter['label'];
			
		}
		
		if ($filterNameArr && isset($filterNameArr['feature_'.$modelFeatureId]) && $filterNameArr['feature_'.$modelFeatureId] 
					&& isset($filterNameArr['feature_'.$yearFeatureId]) && $filterNameArr['feature_'.$yearFeatureId] 
					&& strpos($filterNameArr['feature_'.$yearFeatureId], $filterNameArr['feature_'.$modelFeatureId]) !== false)
		{
			unset($filterNameArr['feature_'.$modelFeatureId]);
		}
		
		$filter_name = implode(' - ', $filterNameArr);
		
		asort($filter_value_array);
		$filter_value = implode('|',$filter_value_array);

        if ($filter_value == '') {
            return false;
        }
		
		if (!Tools::getValue('id_category'))
				return false;
		
        $meta_datas = Db::getInstance()->executeS('
			SELECT h1, meta_title, meta_description, keywords, seo_text, indexed
			FROM `'._DB_PREFIX_.'gsfiltersseodata_lang` fseol
			LEFT JOIN `'._DB_PREFIX_.'gsfiltersseodata` fseo ON fseo.id_gsfiltersseodata = fseol.id_gsfiltersseodata
			WHERE fseo.`filter` = "'.$filter_value.'" AND fseo.`id_category` = '.Tools::getValue('id_category').' 
					AND fseol.`id_lang` = '.$this->context->language->id.'
			ORDER BY fseo.`date_add` DESC
			LIMIT 1');
			
		//Make universal formulas
		$category = new Category((int)Tools::getValue('id_category'), (int)$this->context->language->id);
			
		$category_name = $category->name;//($category->h1 ? $category->h1 : $category->name);
			
		$min_price = 0;
		$max_price = 0;
		
		$min_max_prices = $this->getCategoryProductsMinAndMaxPriceByFilter((int)Tools::getValue('id_category'), $active_filter);
		
		if ($min_max_prices && isset($min_max_prices['min_price']) && $min_max_prices['min_price'])
		{
			$min_price = $min_max_prices['min_price'];
		}
		
		if ($min_max_prices && isset($min_max_prices['max_price']) && $min_max_prices['max_price'])
		{
			$max_price = $min_max_prices['max_price'];
		}
		
		$universal_meta_datas = array(
			'meta_title' => 'ᐉ '.$category_name.' '.$filter_name.' '.$this->l('на Топ Цени').' — '.Configuration::get('PS_SHOP_NAME'),
			'meta_description' => $this->l('Разгледайте').' ❱❱ '.$category_name.' '.$filter_name.' ❱❱ '.$this->l('на изгодни цени от').' ✈ '.Configuration::get('PS_SHOP_NAME').' '.$this->l('на цени започващи от').' '.Tools::displayPrice($min_price).' '.$this->l('до').' '.Tools::displayPrice($max_price).' '.$this->l('Очакваме ви онлайн или на ☎ 0887400004'),
			'h1' => $category_name.' '.$filter_name
		);

        if ($category->id == 454) {
            $universal_meta_datas = array(
                'meta_title' => $this->l('Стелки').' '.$filter_name.' '.$this->l('от Вносител ТОП Оферта'),
                'meta_description' => $this->l('Богат избор на гумени и мокетени/текстилни стелки').' '.$filter_name.'. '.$this->l('Гумена стелка за багажник').' '.$filter_name.'. '.$this->l('Купи на ТОП цена от Вносител.').' '.$this->l('Бърза и Безплатна Доставка.'),
                'h1' => $this->l('Стелки')
            );
        }

		$metaDatas = [];

        if ($meta_datas && $meta_datas[0]) {
			$metaDatas = $meta_datas[0];
		}
		if (!(isset($metaDatas['h1']) && $metaDatas['h1']))
			$metaDatas['h1'] = $universal_meta_datas['h1'];
		
		if (!(isset($metaDatas['meta_title']) && $metaDatas['meta_title']))
			$metaDatas['meta_title'] = $universal_meta_datas['meta_title'];
		
		if (!(isset($metaDatas['meta_description']) && $metaDatas['meta_description']))
			$metaDatas['meta_description'] = $universal_meta_datas['meta_description'];
		
		return $metaDatas;

        return false;
    }

    /**
     * Change site metas.
     *
     * @param mixed $params
     * @param mixed $ajax
     */
    public function hookFilterProductSearch($params, $ajax = false)
    {
        if (!Tools::getValue('id_category')) {
            return;
        }
        $facetCollection = $params['searchVariables']['result']->getFacetCollection();


        if (empty($facetCollection)) {
            return;
        }

        $facetsVar = array_map(
            [$this, 'prepareFacetForTemplate'],
            $facetCollection->getFacets()
        );

        $activeFilters = [];
		

        foreach ($facetsVar as $facet) {
            foreach ($facet['filters'] as $filter) {				
                if ($filter['active']) {
					$filter['facet_props'] = $facet['properties']; 
                    $activeFilters[] = $filter;
                }
            }
        }

        if (count($activeFilters) <= 0 || count($activeFilters) > 3) {
            return;
        }
        $meta_seo_datas = $this->getMetaDatasFromModule($activeFilters);

        $page_name = $this->getPageName();
        $meta_tags = Meta::getMetaTags($this->context->language->id, $page_name);

        $body_classes = [
            'lang-'.$this->context->language->iso_code => true,
            'lang-rtl' => (bool) $this->context->language->is_rtl,
            'country-'.$this->context->country->iso_code => true,
            'currency-'.$this->context->currency->iso_code => true,
            $this->context->shop->theme->getLayoutNameForPage($this->context->controller->php_self) => true,
            'page-'.$this->context->controller->php_self => true,
            'tax-display-'.($this->getDisplayTaxesLabel() ? 'enabled' : 'disabled') => true,
        ];

        $my_account_controllers = [
            'address',
            'authentication',
            'discount',
            'history',
            'identity',
            'order-follow',
            'order-slip',
            'password',
            'guest-tracking',
        ];

        if (in_array($this->context->controller->php_self, $my_account_controllers, true)) {
            $body_classes['page-customer-account'] = true;
        }

        $page = [
            'title' => '',
            'canonical' => $this->getCanonicalURL(),
            'meta' => [
                'title' => (isset($meta_seo_datas['meta_title']) && $meta_seo_datas['meta_title'] ? $meta_seo_datas['meta_title'] : $meta_tags['meta_title']),
                'description' => (isset($meta_seo_datas['meta_description']) && $meta_seo_datas['meta_description'] ? $meta_seo_datas['meta_description'] : $meta_tags['meta_description']),
                'keywords' => (isset($meta_seo_datas['keywords']) && $meta_seo_datas['keywords'] ? $meta_seo_datas['keywords'] : $meta_tags['meta_keywords']),
                'robots' => (isset($meta_seo_datas['indexed']) ? ($meta_seo_datas['indexed'] ? 'index' : 'noindex') : (count($activeFilters) > 0 ? 'noindex' : 'index')),
            ],
            'page_name' => $page_name,
            'body_classes' => $body_classes,
            'admin_notifications' => [],
        ];

        $categoryObj = new Category(Tools::getValue('id_category'), $this->context->language->id);

        $category = $this->context->controller->objectPresenter->present($categoryObj);
        $category['image'] = $this->getImage($categoryObj, $categoryObj->id_image);

        if (isset($meta_seo_datas['h1']) && $meta_seo_datas['h1']) {
            $category['name'] = $meta_seo_datas['h1'];
			/*if ($category['h1'])
			{
				$category['h1']  = $meta_seo_datas['h1'];
			}*/
        }

        $category['description'] = ((isset($meta_seo_datas['seo_text']) && $meta_seo_datas['seo_text']) ? $meta_seo_datas['seo_text'] : '');

        $this->context->smarty->assign([
            'page' => $page,
            'category' => $category,
        ]);
    }

    public function getCanonicalURL()
    {
        return '';
    }

    public function getPageName()
    {
        // Are we in a payment module
        $module_name = '';
        if (Validate::isModuleName(Tools::getValue('module'))) {
            $module_name = Tools::getValue('module');
        }

        if (!empty($this->page_name)) {
            $page_name = $this->page_name;
        } elseif (!empty($this->context->controller->php_self)) {
            $page_name = $this->context->controller->php_self;
        } elseif ('module' === Tools::getValue('fc') && '' !== $module_name && (Module::getInstanceByName($module_name) instanceof PaymentModule)) {
            $page_name = 'module-payment-submit';
        } elseif (preg_match('#^'.preg_quote($this->context->shop->physical_uri, '#').'modules/([a-zA-Z0-9_-]+?)/(.*)$#', $_SERVER['REQUEST_URI'], $m)) {
            /** @retrocompatibility Are we in a module ? */
            $page_name = 'module-'.$m[1].'-'.str_replace(['.php', '/'], ['', '-'], $m[2]);
        } else {
            $page_name = Dispatcher::getInstance()->getController();
            $page_name = (preg_match('/^[0-9]/', $page_name) ? 'page_'.$page_name : $page_name);
        }

        return $page_name;
    }

    /**
     * Add the CSS & JavaScript files you want to be loaded in the BO.
     */
    public function hookBackOfficeHeader()
    {
        if ('admingsfiltersseodata' === $this->context->controller->php_self) {
            Media::addJsDef(['ajax_url' => $this->_path.'ajax-admin.php']);
            Media::addJsDef(['csvAjaxUrl' => $this->_path.'ajax-admin.php']);

            $this->context->controller->addJS($this->_path.'views/js/back.js');
        }
    }

    public function hookHeader()
    {
        $this->context->controller->addJS($this->_path.'views/js/front.js');
    }

    // Available filters - getting only types for manufacturer, attribute and feature
    public function getAvailableFilters($id_category = false)
    {
        $available_filters = false;
        if ($id_category) {
            $available_filters = $this->getFiltersByIdCategory($id_category);
        }

        $filters_info = [];

        if ($available_filters) {
            if ($available_filters['manufacturer']) {
                $manufacturers = Manufacturer::getManufacturers();

                if ($manufacturers) {
                    foreach ($manufacturers as $manufacturer) {
                        $filters_info[] = [
                            'filter' => 'manufacturer_'.$manufacturer['id_manufacturer'],
                            'title' => $this->l('Manufacturer').': '.$manufacturer['name'],
                        ];
                    }
                }
            }

            if ($available_filters['attribute']) {
                $attributes = Attribute::getAttributes($this->context->language->id);

                if ($attributes) {
                    foreach ($attributes as $attribute) {
                        if (in_array($attribute['id_attribute_group'], $available_filters['attribute'], true)) {
                            $filters_info[] = [
                                'filter' => 'attribute_'.$attribute['id_attribute'],
                                'title' => $this->l('Attribute').': '.$attribute['public_name'].', '.$attribute['name'],
                            ];
                        }
                    }
                }
            }

            if ($available_filters['feature']) {
                $features = Feature::getFeatures($this->context->language->id);
                $feature_values = [];

                foreach ($features as $key => $feature) {
                    if (in_array($feature['id_feature'], $available_filters['feature'], true)) {
                        $feature_values[$key] = FeatureValue::getFeatureValuesWithLang($this->context->language->id, $feature['id_feature']);
                        $feature_values[$key]['name'] = $feature['name'];
                    }
                }

                if ($feature_values) {
                    foreach ($feature_values as $featureInfo) {
                        if ($featureInfo) {
                            foreach ($featureInfo as $feature_value) {
                                if (is_array($feature_value)) {
                                    $filters_info[] = [
                                        'filter' => 'feature_'.$feature_value['id_feature_value'],
                                        'title' => $this->l('Feature').': '.$featureInfo['name'].', '.$feature_value['value'],
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        array_unshift($filters_info, ['filter' => 0, 'title' => $this->l('Choose filter')]);

        return $filters_info;
    }

    public function getFiltersByIdCategory($id_category)
    {
        if (!$id_category) {
            return false;
        }
        //Getting only types - manufacturer, feature, attribute

        $cat_filters = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT type, id_value, filter_show_limit, filter_type FROM '._DB_PREFIX_.'layered_category
			WHERE id_category = '.(int) $id_category.'
				AND id_shop = '.$this->context->shop->id.' AND type IN("manufacturer", "id_feature", "id_attribute_group")
			GROUP BY `type`, id_value ORDER BY position ASC'
        );

        $filters_by_type = [
            'manufacturer' => false,
            'attribute' => [],
            'feature' => [],
        ];

        foreach ($cat_filters as $cat_filter) {
            switch ($cat_filter['type']) {
                case 'manufacturer':
                    $filters_by_type['manufacturer'] = true;

                    break;
                case 'id_attribute_group':
                    $filters_by_type['attribute'][] = $cat_filter['id_value'];

                    break;
                case 'id_feature':
                    $filters_by_type['feature'][] = $cat_filter['id_value'];

                    break;
            }
        }

        return $filters_by_type;
    }

    protected function getImage($object, $id_image)
    {
        $retriever = new ImageRetriever(
            $this->context->link
        );

        return $retriever->getImage($object, $id_image);
    }

    protected function getDisplayTaxesLabel()
    {
        return (Module::isEnabled('ps_legalcompliance') && (bool) Configuration::get('AEUC_LABEL_TAX_INC_EXC')) || $this->context->country->display_tax_label;
    }

    /**
     * Converts a Facet to an array with all necessary
     * information for templating.
     *
     * @param Facet $facet
     *
     * @return array ready for templating
     */
    protected function prepareFacetForTemplate(Facet $facet)
    {
        $facetsArray = $facet->toArray();
        foreach ($facetsArray['filters'] as &$filter) {
            $filter['facetLabel'] = $facet->getLabel();
        }
        unset($filter);

        return $facetsArray;
    }
	
	//Get only indexed filters
	public function getCategoryIndexedFacets($id_category)
	{
		if (!$id_category)
			return false;
		
		$indexedFilters = array();
		$noindexedFilters = array();
		
		$categoryFiltersByFormulas = false;//$this->getCategoryFormulaDatas($id_category);
		
		//Do it for manufacturer - manufacturer_id-manuf
		if ($categoryFiltersByFormulas && $categoryFiltersByFormulas['manufacturer'])
		{
			if ($categoryFiltersByFormulas['manufacturer']['indexed'])
				$indexedFilters['manufacturer'] = 'all';
		}
		else
		{
			$indexedFiltersManuf = $this->getCategoryIndexedFiltersFromDb($id_category, 'manufacturer');
			if ($indexedFiltersManuf)
			{
				foreach ($indexedFiltersManuf as $manuf)
				{
					$indexedFilters['manufacturer'][] = $manuf['value_id'];
				}
			}
		}
		
		//Do it for feature - feature_id-feat
		$indexedFiltersFeature = $this->getCategoryIndexedFiltersFromDb($id_category, 'feature');
		if ($indexedFiltersFeature)
		{
			foreach ($indexedFiltersFeature as $feature)
			{
				$feature_value = new FeatureValue($feature['value_id']);
				$indexedFilters['feature'][$feature_value->id_feature][] = $feature['value_id'];
			}
		}
		
		if ($categoryFiltersByFormulas && $categoryFiltersByFormulas['feature'])
		{
			foreach ($categoryFiltersByFormulas['feature'] as $key_feat => $cat_features)
			{
				if ($categoryFiltersByFormulas['feature'][$key_feat]['indexed'])
					$indexedFilters['feature'][$key_feat] = 'all';
			}
		}
		
		
		//Do it for attribute_group - attribute_id-attr
		$indexedFiltersAttr = $this->getCategoryIndexedFiltersFromDb($id_category, 'attribute');
		if ($indexedFiltersAttr)
		{
			foreach ($indexedFiltersAttr as $attr)
			{
				$attr_value = new Attribute($feature['value_id']);
				$indexedFilters['attribute_group'][$attr_value->id_attribute_group][] = $attr['value_id'];
			}
		}
		
		
		if ($categoryFiltersByFormulas && $categoryFiltersByFormulas['attribute_group'])
		{
			foreach ($categoryFiltersByFormulas['attribute_group'] as $key_attr => $cat_attr)
			{
				if ($categoryFiltersByFormulas['attribute_group'][$key_feat]['indexed'])
					$indexedFilters['attribute_group'][$key_attr] = 'all';
			}
		}
		
		
		//Do it if universal_formula
		if (isset($categoryFiltersByFormulas['universal_formula']) && $categoryFiltersByFormulas['universal_formula'] && isset($categoryFiltersByFormulas['universal_formula']['indexed']) && $categoryFiltersByFormulas['universal_formula']['indexed'])
		{
			$indexedFilters['universal'] = 'all'; //prices - noindex
		}		
		
		
		//Get Db noindexed filters
		if ($noindexedBrands = $this->getCategoryNoindexedFiltersFromDb($id_category, 'manufacturer'))
		{
			foreach ($noindexedBrands as $noindexedBrand)
			{
				$noindexedFilters['manufacturer'][] = $noindexedBrand['value_id'];
			}
		}
		if ($noindexedFeats = $this->getCategoryNoindexedFiltersFromDb($id_category, 'feature'))
		{
			foreach ($noindexedFeats as $noindexedFeat)
			{
				$feature_value = new FeatureValue($noindexedFeat['value_id']);
				$noindexedFilters['feature'][$feature_value->id_feature][] = $noindexedFeat['value_id'];
			}
		}
		if ($noindexedAttrs = $this->getCategoryNoindexedFiltersFromDb($id_category, 'attribute'))
		{
			foreach ($noindexedAttrs as $noindexedAttr)
			{
				$attr_value = new Attribute($noindexedAttr['value_id']);
				$noindexedFilters['attribute'][] = $noindexedAttr['value_id'];
			}
		}
		
		if (!empty($indexedFilters))
		{
			$returned_array = array('indexedFilters' => $indexedFilters);
			
			if (!empty($noindexedFilters))
				$returned_array['noindexedFilters'] = $noindexedFilters;
			
			return $returned_array;
		}
		
		
		return false;
		
		
		
	}
	
	//Get info from db for type and category for indexed filters
	public function getCategoryIndexedFiltersFromDb($id_category, $filter_type)
	{
		if (!$id_category || !$filter_type)
			return false;
		
		return Db::getInstance()->executeS('
				SELECT REPLACE( `filter`, "'.$filter_type.'_", "" ) as value_id  
				FROM `'._DB_PREFIX_.'gsfiltersseodata` 
				WHERE `id_category` = '.(int)$id_category.' AND `filter` LIKE "'.$filter_type.'_%" AND `indexed` = 1');
		
	}
	
	//Get info from db for type and category for noindexed filters
	public function getCategoryNoindexedFiltersFromDb($id_category, $filter_type)
	{
		if (!$id_category || !$filter_type)
			return false;
		
		return Db::getInstance()->executeS('
				SELECT REPLACE( `filter`, "'.$filter_type.'_", "" ) as value_id  
				FROM `'._DB_PREFIX_.'gsfiltersseodata` 
				WHERE `id_category` = '.(int)$id_category.' AND `filter` LIKE "'.$filter_type.'_%" AND `indexed` = 0');
		
	}
	
	public function getCategoryProductsMinAndMaxPriceByFilter($id_category, $active_filter = false)
    {
        if (!$id_category)
            return false;

        $category = new Category((int)$id_category, (int)Context::getContext()->language->id);
        $from_all_cats = (Configuration::get('PS_LAYERED_FULL_TREE') !== null && Configuration::get('PS_LAYERED_FULL_TREE')) ? true : false;
        $result = array();
		
		$filters_left_join = '';
		$filters_where = '';

		 if ('feature' === $active_filter['type']) {			
			$filters_left_join .= ' LEFT JOIN `'._DB_PREFIX_.'feature_product` fp ON p.`id_product` = fp.`id_product` ';
			$filters_where = ' AND fp.`id_feature_value` = '.$active_filter['value'];
		} elseif ('attribute_group' === $active_filter['type']) {
			$filters_left_join .= ' LEFT JOIN `'._DB_PREFIX_.'product_attribute` pa ON p.`id_product` = pa.`id_product`
								   LEFT JOIN `'._DB_PREFIX_.'product_attribute_combination` pac ON pac.`id_product_attribute` = pac.`id_product_attribute` ';
			$filters_where = ' AND pac.`id_attribute` = '.$active_filter['value'];
		} elseif ('manufacturer' === $active_filter['type']) {
			$filters_where = ' AND p.`id_manufacturer` = '.$active_filter['value'].' ';
		}

        $sql_min_price = 'SELECT p.`id_product`, (CASE WHEN (sp.`from` = "0000-00-00 00:00:00" || DATEDIFF(sp.`from`, "'.date('Y-m-d H:i:s').'") < 0) && (sp.`to` = "0000-00-00 00:00:00" || DATEDIFF(sp.`to`, "'.date('Y-m-d H:i:s').'") > 0) &&  sp.`reduction_type` = "amount" THEN (product_shop.`price` - sp.`reduction`) WHEN (sp.`from` = "0000-00-00 00:00:00" || DATEDIFF(sp.`from`, "'.date('Y-m-d H:i:s').'") < 0) && (sp.`to` = "0000-00-00 00:00:00" || DATEDIFF(sp.`to`, "'.date('Y-m-d H:i:s').'") > 0) && sp.`reduction_type` = "percentage" THEN (product_shop.`price`*(1 - sp.`reduction`)) ELSE product_shop.price END) as minPrice
				FROM `'._DB_PREFIX_.'product` p
				'.Shop::addSqlAssociation('product', 'p').'
				LEFT JOIN `'._DB_PREFIX_.'category_product` cp ON p.`id_product` = cp.`id_product`
				LEFT JOIN `'._DB_PREFIX_.'category` c ON cp.`id_category` = c.`id_category`
				LEFT JOIN `'._DB_PREFIX_.'specific_price` sp ON p.`id_product` = sp.`id_product`'.
				$filters_left_join.'
				WHERE product_shop.`visibility` = "both" AND product_shop.`active` = 1  '.$filters_where.
            ($from_all_cats ?
                ' AND (c.`nleft` >= '.$category->nleft.' AND c.`nright` <= '.$category->nright.') ' :
                ' AND cp.`id_category` = '.$category->id).'
				ORDER BY minPrice ASC
				LIMIT 0,1';

        $result_min_price = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql_min_price);

        if ($result_min_price && $result_min_price[0] && $result_min_price[0]['id_product'])
        {
            $product = new Product((int)$result_min_price[0]['id_product'], false, (int)Context::getContext()->language->id);
            $result['min_price'] =  $product->getPrice();
        }

   
		$sql_max_price = 'SELECT p.`id_product`, (CASE WHEN (sp.`from` = "0000-00-00 00:00:00" || DATEDIFF(sp.`from`, "'.date('Y-m-d H:i:s').'") < 0) && (sp.`to` = "0000-00-00 00:00:00" || DATEDIFF(sp.`to`, "'.date('Y-m-d H:i:s').'") > 0) &&  sp.`reduction_type` = "amount" THEN (product_shop.`price` - sp.`reduction`) WHEN (sp.`from` = "0000-00-00 00:00:00" || DATEDIFF(sp.`from`, "'.date('Y-m-d H:i:s').'") < 0) && (sp.`to` = "0000-00-00 00:00:00" || DATEDIFF(sp.`to`, "'.date('Y-m-d H:i:s').'") > 0) && sp.`reduction_type` = "percentage" THEN (product_shop.`price`*(1 - sp.`reduction`)) ELSE product_shop.price END) as maxPrice
			FROM `'._DB_PREFIX_.'product` p
			'.Shop::addSqlAssociation('product', 'p').'
			LEFT JOIN `'._DB_PREFIX_.'category_product` cp ON p.`id_product` = cp.`id_product`
			LEFT JOIN `'._DB_PREFIX_.'category` c ON cp.`id_category` = c.`id_category`
			LEFT JOIN `'._DB_PREFIX_.'specific_price` sp ON p.`id_product` = sp.`id_product`'.
			$filters_left_join.'
			WHERE product_shop.`visibility` = "both" AND product_shop.`active` = 1 '.$filters_where.
			($from_all_cats ?
				' AND (c.`nleft` >= '.$category->nleft.' AND c.`nright` <= '.$category->nright.') ' :
				' AND cp.`id_category` = '.$category->id).'
			ORDER BY maxPrice DESC
			LIMIT 0,1';


		$result_max_price = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql_max_price);

		if ($result_max_price && $result_max_price[0] && $result_max_price[0]['id_product'])
		{
			$product = new Product((int)$result_max_price[0]['id_product'], false, (int)Context::getContext()->language->id);
			$result['max_price'] = $product->getPrice();
		}

        return $result;

    }
}
