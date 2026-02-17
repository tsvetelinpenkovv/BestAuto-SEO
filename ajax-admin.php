<?php
/**
* 2007-2015 PrestaShop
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
*  @author PrestaShop SA <contact@prestashop.com>
*  @copyright  2007-2015 PrestaShop SA
*  @license    http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*  International Registred Trademark & Property of PrestaShop SA
*/

include(dirname(__FILE__).'/../../config/config.inc.php');
include(dirname(__FILE__).'/../../init.php');

$gsfiltersseodata = Module::getInstanceByName('gsfiltersseodata');

$action = Tools::getValue('action', '');

/**
 * Helper: auto-detect CSV delimiter from first line
 */
function detectCsvDelimiter($file)
{
    $handle = fopen($file, 'r');
    if (!$handle) return ';';

    // Skip BOM
    $bom = fread($handle, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($handle);
    }

    $firstLine = fgets($handle);
    fclose($handle);

    if (!$firstLine) return ';';

    // Count occurrences of each possible delimiter
    $delimiters = [
        ';' => substr_count($firstLine, ';'),
        ',' => substr_count($firstLine, ','),
        "\t" => substr_count($firstLine, "\t"),
    ];

    // Return delimiter with most occurrences
    arsort($delimiters);
    $best = key($delimiters);

    // If no delimiter found at all, default to ;
    return ($delimiters[$best] > 0) ? $best : ';';
}

/**
 * Helper: write a CSV row with a given delimiter
 */
function writeCsvRow($fields, $delimiter = ';')
{
    $escaped = [];
    foreach ($fields as $field) {
        $field = (string)$field;
        // Always quote fields that contain delimiter, quotes, or newlines
        if (strpos($field, $delimiter) !== false || strpos($field, '"') !== false || strpos($field, "\n") !== false || strpos($field, "\r") !== false) {
            $field = '"' . str_replace('"', '""', $field) . '"';
        }
        $escaped[] = $field;
    }
    return implode($delimiter, $escaped) . "\n";
}


// =========================================================
// ACTION: Download CSV Template (OPTIMIZED)
// =========================================================
if ($action === 'downloadCsvTemplate') {
    // Prevent timeout on large catalogs
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');

    $id_category = (int) Tools::getValue('id_category');
    $id_lang = (int) Context::getContext()->language->id;

    if (!$id_category) {
        header('Content-Type: application/json');
        die(Tools::jsonEncode(['error' => 'Моля изберете категория.']));
    }

    $brandFeatureId = (int) Configuration::get('GSFILTERSSETTINGS_FEATURE_PARENT_1');
    $modelFeatureId = (int) Configuration::get('GSFILTERSSETTINGS_FEATURE_PARENT_2');
    $yearFeatureId = (int) Configuration::get('GSFILTERSSETTINGS_FEATURE_PARENT_OF_2');

    if (!$brandFeatureId || !$modelFeatureId || !$yearFeatureId) {
        header('Content-Type: application/json');
        die(Tools::jsonEncode(['error' => 'Feature настройките (Марка/Модел/Година) не са конфигурирани.']));
    }

    // Get the category name
    $category = new Category($id_category, $id_lang);
    $categoryName = $category->name;

    // Get feature names (1 tiny query)
    $brandFeatureName = '';
    $modelFeatureName = '';
    $yearFeatureName = '';
    $featureNames = Db::getInstance()->executeS(
        'SELECT id_feature, name FROM `' . _DB_PREFIX_ . 'feature_lang`
         WHERE id_feature IN (' . $brandFeatureId . ',' . $modelFeatureId . ',' . $yearFeatureId . ')
         AND id_lang = ' . $id_lang
    );
    foreach ($featureNames as $fn) {
        if ($fn['id_feature'] == $brandFeatureId) $brandFeatureName = $fn['name'];
        if ($fn['id_feature'] == $modelFeatureId) $modelFeatureName = $fn['name'];
        if ($fn['id_feature'] == $yearFeatureId) $yearFeatureName = $fn['name'];
    }

    // -------------------------------------------------------
    // STEP 1: Get active product IDs in this category (fast)
    // -------------------------------------------------------
    $productIds = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
        'SELECT DISTINCT cp.id_product
         FROM `' . _DB_PREFIX_ . 'category_product` cp
         INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps
            ON cp.id_product = ps.id_product AND ps.id_shop = ' . (int)Context::getContext()->shop->id . '
         WHERE cp.id_category = ' . $id_category . ' AND ps.active = 1'
    );

    if (!$productIds || count($productIds) == 0) {
        header('Content-Type: application/json');
        die(Tools::jsonEncode(['error' => 'Няма активни продукти в тази категория.']));
    }

    $pIds = array_column($productIds, 'id_product');
    // Process in chunks if very large
    $pIdChunks = array_chunk($pIds, 5000);

    // -------------------------------------------------------
    // STEP 2: 3 SEPARATE fast queries — no JOINs at all
    // -------------------------------------------------------
    $brandByProduct = [];
    $modelByProduct = [];
    $yearByProduct = [];

    foreach ($pIdChunks as $chunk) {
        $inList = implode(',', array_map('intval', $chunk));

        // Brands
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT id_product, id_feature_value FROM `' . _DB_PREFIX_ . 'feature_product`
             WHERE id_product IN (' . $inList . ') AND id_feature = ' . $brandFeatureId
        );
        if ($rows) {
            foreach ($rows as $r) {
                $brandByProduct[(int)$r['id_product']] = (int)$r['id_feature_value'];
            }
        }

        // Models
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT id_product, id_feature_value FROM `' . _DB_PREFIX_ . 'feature_product`
             WHERE id_product IN (' . $inList . ') AND id_feature = ' . $modelFeatureId
        );
        if ($rows) {
            foreach ($rows as $r) {
                $modelByProduct[(int)$r['id_product']] = (int)$r['id_feature_value'];
            }
        }

        // Years
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT id_product, id_feature_value FROM `' . _DB_PREFIX_ . 'feature_product`
             WHERE id_product IN (' . $inList . ') AND id_feature = ' . $yearFeatureId
        );
        if ($rows) {
            foreach ($rows as $r) {
                $yearByProduct[(int)$r['id_product']] = (int)$r['id_feature_value'];
            }
        }
    }

    // Build unique combos in PHP
    $combos = [];
    foreach ($pIds as $pid) {
        $pid = (int)$pid;
        $bId = isset($brandByProduct[$pid]) ? $brandByProduct[$pid] : 0;
        if (!$bId) continue;

        $mId = isset($modelByProduct[$pid]) ? $modelByProduct[$pid] : 0;
        $yId = isset($yearByProduct[$pid]) ? $yearByProduct[$pid] : 0;

        // Triple
        if ($bId && $mId && $yId) {
            $key = $bId . '_' . $mId . '_' . $yId;
            if (!isset($combos[$key])) {
                $combos[$key] = ['b' => $bId, 'm' => $mId, 'y' => $yId];
            }
        }
        // Double
        if ($bId && $mId) {
            $key2 = $bId . '_' . $mId . '_0';
            if (!isset($combos[$key2])) {
                $combos[$key2] = ['b' => $bId, 'm' => $mId, 'y' => 0];
            }
        }
        // Single
        $key1 = $bId . '_0_0';
        if (!isset($combos[$key1])) {
            $combos[$key1] = ['b' => $bId, 'm' => 0, 'y' => 0];
        }
    }

    // Free memory
    unset($brandByProduct, $modelByProduct, $yearByProduct, $pIds, $pIdChunks, $productIds);

    if (count($combos) == 0) {
        header('Content-Type: application/json');
        die(Tools::jsonEncode(['error' => 'Не са намерени комбинации от филтри за тази категория.']));
    }

    // -------------------------------------------------------
    // STEP 3: Batch-fetch ALL needed feature value names (1 query)
    // -------------------------------------------------------
    $allFvIds = [];
    foreach ($combos as $c) {
        if ($c['b']) $allFvIds[$c['b']] = true;
        if ($c['m']) $allFvIds[$c['m']] = true;
        if ($c['y']) $allFvIds[$c['y']] = true;
    }

    $fvNames = []; // id => name
    if (!empty($allFvIds)) {
        $fvIdList = implode(',', array_map('intval', array_keys($allFvIds)));
        $fvRows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS(
            'SELECT id_feature_value, value FROM `' . _DB_PREFIX_ . 'feature_value_lang`
             WHERE id_feature_value IN (' . $fvIdList . ') AND id_lang = ' . $id_lang
        );
        if ($fvRows) {
            foreach ($fvRows as $fvr) {
                $fvNames[(int)$fvr['id_feature_value']] = $fvr['value'];
            }
        }
    }

    // -------------------------------------------------------
    // STEP 4: Sort and stream CSV output
    // -------------------------------------------------------

    // Sort combos: triples first, then doubles, then singles; alphabetically by brand > model > year
    uasort($combos, function($a, $b) use ($fvNames) {
        // Sort by type: triple (3) > double (2) > single (1)
        $aType = ($a['y'] ? 3 : ($a['m'] ? 2 : 1));
        $bType = ($b['y'] ? 3 : ($b['m'] ? 2 : 1));
        if ($aType !== $bType) return $bType - $aType; // triples first

        // Then alphabetically
        $aBrand = isset($fvNames[$a['b']]) ? $fvNames[$a['b']] : '';
        $bBrand = isset($fvNames[$b['b']]) ? $fvNames[$b['b']] : '';
        $cmp = strcmp($aBrand, $bBrand);
        if ($cmp !== 0) return $cmp;

        $aModel = $a['m'] ? (isset($fvNames[$a['m']]) ? $fvNames[$a['m']] : '') : '';
        $bModel = $b['m'] ? (isset($fvNames[$b['m']]) ? $fvNames[$b['m']] : '') : '';
        $cmp = strcmp($aModel, $bModel);
        if ($cmp !== 0) return $cmp;

        $aYear = $a['y'] ? (isset($fvNames[$a['y']]) ? $fvNames[$a['y']] : '') : '';
        $bYear = $b['y'] ? (isset($fvNames[$b['y']]) ? $fvNames[$b['y']] : '') : '';
        return strcmp($aYear, $bYear);
    });

    // Stream output
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="seo_template_cat_' . $id_category . '_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');

    // BOM
    fwrite($out, "\xEF\xBB\xBF");

    // Header
    fputcsv($out, ['id_category', 'category_name', 'filter', 'filter_info', 'h1', 'meta_title', 'meta_description', 'keywords', 'seo_text', 'indexed'], ';');

    $seen = [];

    foreach ($combos as $c) {
        $filterParts = [];
        $filterInfoParts = [];

        if ($c['b']) {
            $filterParts[] = 'feature_' . $c['b'];
            $filterInfoParts[] = 'Функции: ' . $brandFeatureName . ', ' . (isset($fvNames[$c['b']]) ? $fvNames[$c['b']] : $c['b']);
        }
        if ($c['m']) {
            $filterParts[] = 'feature_' . $c['m'];
            $filterInfoParts[] = 'Функции: ' . $modelFeatureName . ', ' . (isset($fvNames[$c['m']]) ? $fvNames[$c['m']] : $c['m']);
        }
        if ($c['y']) {
            $filterParts[] = 'feature_' . $c['y'];
            $filterInfoParts[] = 'Функции: ' . $yearFeatureName . ', ' . (isset($fvNames[$c['y']]) ? $fvNames[$c['y']] : $c['y']);
        }

        sort($filterParts);
        $filterValue = implode('|', $filterParts);

        if (isset($seen[$filterValue])) continue;
        $seen[$filterValue] = true;

        $filterInfo = implode('; ', $filterInfoParts);

        fputcsv($out, [
            $id_category,
            $categoryName,
            $filterValue,
            $filterInfo,
            '', '', '', '', '', '1'
        ], ';');
    }

    fclose($out);
    exit;
}


// =========================================================
// ACTION: Export existing records from DB
// =========================================================
if ($action === 'exportExistingCsv') {
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');
    $id_category = (int) Tools::getValue('id_category');
    $id_lang = (int) Context::getContext()->language->id;

    // Build query - get all existing records, optionally filtered by category
    $where = '';
    if ($id_category) {
        $where = ' WHERE fseo.id_category = ' . $id_category;
    }

    $records = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS('
        SELECT fseo.id_gsfiltersseodata, fseo.id_category, fseo.filter, fseo.indexed,
               cl.name as category_name,
               fseol.h1, fseol.meta_title, fseol.meta_description, fseol.keywords, fseol.seo_text
        FROM `' . _DB_PREFIX_ . 'gsfiltersseodata` fseo
        LEFT JOIN `' . _DB_PREFIX_ . 'gsfiltersseodata_lang` fseol 
            ON fseo.id_gsfiltersseodata = fseol.id_gsfiltersseodata AND fseol.id_lang = ' . $id_lang . '
        LEFT JOIN `' . _DB_PREFIX_ . 'category_lang` cl 
            ON fseo.id_category = cl.id_category AND cl.id_lang = ' . $id_lang . '
        ' . $where . '
        ORDER BY fseo.id_category ASC, fseo.id_gsfiltersseodata ASC
    ');

    if (!$records || count($records) == 0) {
        header('Content-Type: application/json');
        die(Tools::jsonEncode(['error' => 'Няма намерени записи' . ($id_category ? ' за тази категория.' : '.')]));
    }

    // Build human-readable filter_info for each record
    // Parse filter value to get readable names
    $delimiter = ';';
    $output = "\xEF\xBB\xBF"; // BOM

    $output .= writeCsvRow(['id_category', 'category_name', 'filter', 'filter_info', 'h1', 'meta_title', 'meta_description', 'keywords', 'seo_text', 'indexed'], $delimiter);

    foreach ($records as $record) {
        // Build filter_info from the filter value
        $filterInfoParts = [];
        $filterParts = explode('|', $record['filter']);

        foreach ($filterParts as $fp) {
            $parts = explode('_', $fp, 2);
            if (count($parts) < 2) continue;

            $type = $parts[0];
            $valueId = (int)$parts[1];

            if ($type === 'feature' && $valueId) {
                $info = Db::getInstance()->getRow('
                    SELECT fl.name as feature_name, fvl.value as value_name
                    FROM `' . _DB_PREFIX_ . 'feature_value` fv
                    LEFT JOIN `' . _DB_PREFIX_ . 'feature_lang` fl ON fl.id_feature = fv.id_feature AND fl.id_lang = ' . $id_lang . '
                    LEFT JOIN `' . _DB_PREFIX_ . 'feature_value_lang` fvl ON fvl.id_feature_value = fv.id_feature_value AND fvl.id_lang = ' . $id_lang . '
                    WHERE fv.id_feature_value = ' . $valueId
                );
                if ($info) {
                    $filterInfoParts[] = 'Функции: ' . $info['feature_name'] . ', ' . $info['value_name'];
                }
            } elseif ($type === 'manufacturer' && $valueId) {
                $mName = Db::getInstance()->getValue('SELECT name FROM `' . _DB_PREFIX_ . 'manufacturer` WHERE id_manufacturer = ' . $valueId);
                if ($mName) {
                    $filterInfoParts[] = 'Производител: ' . $mName;
                }
            } elseif ($type === 'attribute' && $valueId) {
                $info = Db::getInstance()->getRow('
                    SELECT agl.name as group_name, al.name as attr_name
                    FROM `' . _DB_PREFIX_ . 'attribute` a
                    LEFT JOIN `' . _DB_PREFIX_ . 'attribute_group_lang` agl ON agl.id_attribute_group = a.id_attribute_group AND agl.id_lang = ' . $id_lang . '
                    LEFT JOIN `' . _DB_PREFIX_ . 'attribute_lang` al ON al.id_attribute = a.id_attribute AND al.id_lang = ' . $id_lang . '
                    WHERE a.id_attribute = ' . $valueId
                );
                if ($info) {
                    $filterInfoParts[] = 'Атрибут: ' . $info['group_name'] . ', ' . $info['attr_name'];
                }
            }
        }

        $filterInfo = implode('; ', $filterInfoParts);

        $output .= writeCsvRow([
            $record['id_category'],
            $record['category_name'],
            $record['filter'],
            $filterInfo,
            $record['h1'],
            $record['meta_title'],
            $record['meta_description'],
            $record['keywords'],
            $record['seo_text'],
            $record['indexed']
        ], $delimiter);
    }

    $filename = 'seo_export' . ($id_category ? '_cat_' . $id_category : '_all') . '_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo $output;
    exit;
}


// =========================================================
// ACTION: CSV Import
// =========================================================
if ($action === 'importCsv') {
    @set_time_limit(0);
    @ini_set('memory_limit', '512M');
    header('Content-Type: application/json');

    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        die(Tools::jsonEncode(['error' => 'Няма качен файл или грешка при качване.']));
    }

    $file = $_FILES['csv_file']['tmp_name'];
    $id_lang = (int) Context::getContext()->language->id;

    // Auto-detect delimiter
    $delimiter = detectCsvDelimiter($file);

    $handle = fopen($file, 'r');
    if (!$handle) {
        die(Tools::jsonEncode(['error' => 'Не може да се отвори CSV файлът.']));
    }

    // Remove BOM if present
    $bom = fread($handle, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($handle);
    }

    // Read header
    $header = fgetcsv($handle, 0, $delimiter);
    if (!$header) {
        fclose($handle);
        die(Tools::jsonEncode(['error' => 'CSV файлът е празен или с невалиден формат.']));
    }

    // Normalize header keys - trim whitespace and BOM remnants
    $header = array_map(function($h) {
        $h = trim($h);
        $h = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $h); // strip non-ascii control chars
        // But we need to keep normal UTF-8 chars for column names, so let's just trim common issues
        $h = trim($h, "\xEF\xBB\xBF\t\n\r\0\x0B ");
        return strtolower($h);
    }, $header);

    // Map columns
    $colMap = [];
    $expectedCols = ['id_category', 'filter', 'h1', 'meta_title', 'meta_description', 'keywords', 'seo_text', 'indexed'];
    foreach ($expectedCols as $col) {
        $idx = array_search($col, $header);
        if ($idx !== false) {
            $colMap[$col] = $idx;
        }
    }

    // Debug info for error message
    if (!isset($colMap['id_category']) || !isset($colMap['filter'])) {
        fclose($handle);
        $detectedHeaders = implode(', ', $header);
        die(Tools::jsonEncode([
            'error' => 'CSV файлът трябва да съдържа колони id_category и filter. Открити колони (разделител "' 
                . ($delimiter === "\t" ? 'TAB' : $delimiter) . '"): [' . $detectedHeaders . ']. '
                . 'Брой колони: ' . count($header) . '.'
        ]));
    }

    $imported = 0;
    $updated = 0;
    $skipped = 0;
    $errors = [];
    $lineNum = 1;

    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        $lineNum++;

        if (!isset($row[$colMap['id_category']]) || !isset($row[$colMap['filter']])) {
            $skipped++;
            continue;
        }

        $id_category = (int) trim($row[$colMap['id_category']]);
        $filter = trim($row[$colMap['filter']]);

        if (!$id_category || !$filter) {
            $skipped++;
            continue;
        }

        $h1 = isset($colMap['h1']) && isset($row[$colMap['h1']]) ? trim($row[$colMap['h1']]) : '';
        $meta_title = isset($colMap['meta_title']) && isset($row[$colMap['meta_title']]) ? trim($row[$colMap['meta_title']]) : '';
        $meta_description = isset($colMap['meta_description']) && isset($row[$colMap['meta_description']]) ? trim($row[$colMap['meta_description']]) : '';
        $keywords = isset($colMap['keywords']) && isset($row[$colMap['keywords']]) ? trim($row[$colMap['keywords']]) : '';
        $seo_text = isset($colMap['seo_text']) && isset($row[$colMap['seo_text']]) ? trim($row[$colMap['seo_text']]) : '';
        $indexed = isset($colMap['indexed']) && isset($row[$colMap['indexed']]) ? (int) trim($row[$colMap['indexed']]) : 1;

        // If all text fields are empty, skip
        if (empty($h1) && empty($meta_title) && empty($meta_description) && empty($keywords) && empty($seo_text)) {
            $skipped++;
            continue;
        }

        // Sort filter parts to maintain consistency
        $filterParts = explode('|', $filter);
        sort($filterParts);
        $filter = implode('|', $filterParts);

        // Check if record exists
        $existingId = Db::getInstance()->getValue(
            'SELECT id_gsfiltersseodata FROM `' . _DB_PREFIX_ . 'gsfiltersseodata` 
             WHERE id_category = ' . $id_category . ' AND `filter` = "' . pSQL($filter) . '"'
        );

        if ($existingId) {
            $gsfiltersseodata = new FiltersSeoData((int) $existingId);
            $isUpdate = true;
        } else {
            $gsfiltersseodata = new FiltersSeoData();
            $isUpdate = false;
        }

        $gsfiltersseodata->id_category = $id_category;
        $gsfiltersseodata->filter = $filter;
        $gsfiltersseodata->indexed = $indexed;
        $gsfiltersseodata->date_add = date('Y-m-d H:i:s');

        foreach (Language::getLanguages(true) as $lang) {
            $gsfiltersseodata->h1[$lang['id_lang']] = $h1;
            $gsfiltersseodata->meta_title[$lang['id_lang']] = $meta_title;
            $gsfiltersseodata->meta_description[$lang['id_lang']] = $meta_description;
            $gsfiltersseodata->keywords[$lang['id_lang']] = $keywords;
            $gsfiltersseodata->seo_text[$lang['id_lang']] = $seo_text;
        }

        try {
            if ($gsfiltersseodata->save()) {
                if ($isUpdate) {
                    $updated++;
                } else {
                    $imported++;
                }
            } else {
                $errors[] = 'Ред ' . $lineNum . ': грешка при запис';
            }
        } catch (Exception $e) {
            $errors[] = 'Ред ' . $lineNum . ': ' . $e->getMessage();
        }
    }

    fclose($handle);

    die(Tools::jsonEncode([
        'success' => true,
        'imported' => $imported,
        'updated' => $updated,
        'skipped' => $skipped,
        'errors' => $errors,
        'delimiter_used' => ($delimiter === "\t" ? 'TAB' : $delimiter)
    ]));
}

// Default action - get available filters for category
if ($_POST) {
    $id_category = Tools::getValue('id_category');
    die(Tools::jsonEncode($gsfiltersseodata->getAvailableFilters((int) $id_category)));
}
