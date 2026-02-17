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
*
* Don't forget to prefix your containers with your own identifier
* to avoid any conflicts with others containers.
*/

function checkSelectedCategoryFilters()
{
	var id_category = $('select#id_category').val();
	
	var data_values = {
		id_category: id_category
	};

	$.ajax({
		type: "POST",
		url: (typeof ajax_url != 'undefined' ? ajax_url : '/modules/gsfiltersseodata/ajax-admin.php'),
		data: data_values,
		success: function(data){
			var selected_filters = jQuery.parseJSON(data);
			var selector_filters = $("select#filter");
				selector_filters.empty(); // remove old options
				
			var selector_filters2 = $("select#filter2");
				selector_filters2.empty(); // remove old options

			var selector_filters3 = $("select#filter3");
				selector_filters3.empty(); // remove old options
				
				$.each(selected_filters, function(key,value) {
				  selector_filters.append($("<option></option>")
					 .attr("value", value.filter).text(value.title));
				
				  selector_filters2.append($("<option></option>")
					 .attr("value", value.filter).text(value.title));			
				
				  selector_filters3.append($("<option></option>")
					 .attr("value", value.filter).text(value.title));
					 
			});
		}
	});
}

/*
var getUrlParameter = function getUrlParameter(sParam) {
    var sPageURL = decodeURIComponent(window.location.search.substring(1)),
        sURLVariables = sPageURL.split('&'),
        sParameterName,
        i;

    for (i = 0; i < sURLVariables.length; i++) {
        sParameterName = sURLVariables[i].split('=');

        if (sParameterName[0] === sParam) {
            return sParameterName[1] === undefined ? true : sParameterName[1];
        }
    }
};
*/


$(document).ready(function(){
	$('select#id_category').on('change', function(){
		checkSelectedCategoryFilters();
	});
	
	// CSV Template Download
	$('#btn_download_template').on('click', function(){
		var id_category = $('#csv_template_category').val();
		if (!id_category || id_category == '0') {
			$('#template_download_status').html('<div class="alert alert-warning">Моля изберете категория.</div>');
			return;
		}
		
		$('#template_download_status').html('<div class="alert alert-info"><i class="icon-spinner icon-spin"></i> Генериране на шаблон...</div>');
		
		// Use a hidden iframe for download to handle both success and error
		var downloadUrl = (typeof csvAjaxUrl != 'undefined' ? csvAjaxUrl : (typeof ajax_url != 'undefined' ? ajax_url : '/modules/gsfiltersseodata/ajax-admin.php'));
		downloadUrl += '?action=downloadCsvTemplate&id_category=' + id_category;
		
		// First check if the template can be generated (AJAX check)
		$.ajax({
			type: "GET",
			url: downloadUrl,
			xhrFields: {
				responseType: 'blob'
			},
			success: function(data, status, xhr) {
				var contentType = xhr.getResponseHeader('Content-Type');
				
				if (contentType && contentType.indexOf('application/json') !== -1) {
					// Error response
					var reader = new FileReader();
					reader.onload = function() {
						try {
							var json = JSON.parse(this.result);
							$('#template_download_status').html('<div class="alert alert-danger">' + json.error + '</div>');
						} catch(e) {
							$('#template_download_status').html('<div class="alert alert-danger">Грешка при генериране на шаблон.</div>');
						}
					};
					reader.readAsText(data);
				} else {
					// Success - trigger download
					var blob = new Blob([data], {type: 'text/csv;charset=utf-8'});
					var filename = 'seo_template_cat_' + id_category + '.csv';
					
					// Try to get filename from Content-Disposition header
					var disposition = xhr.getResponseHeader('Content-Disposition');
					if (disposition && disposition.indexOf('filename=') !== -1) {
						filename = disposition.split('filename=')[1].replace(/"/g, '');
					}
					
					var link = document.createElement('a');
					link.href = window.URL.createObjectURL(blob);
					link.download = filename;
					document.body.appendChild(link);
					link.click();
					document.body.removeChild(link);
					window.URL.revokeObjectURL(link.href);
					
					$('#template_download_status').html('<div class="alert alert-success"><i class="icon-check"></i> Шаблонът е свален успешно!</div>');
				}
			},
			error: function(xhr) {
				try {
					var json = JSON.parse(xhr.responseText);
					$('#template_download_status').html('<div class="alert alert-danger">' + json.error + '</div>');
				} catch(e) {
					$('#template_download_status').html('<div class="alert alert-danger">Грешка при генериране на шаблон.</div>');
				}
			}
		});
	});
	
	// CSV Import
	$('#btn_import_csv').on('click', function(){
		var fileInput = document.getElementById('csv_import_file');
		if (!fileInput.files || !fileInput.files[0]) {
			$('#csv_import_status').html('<div class="alert alert-warning">Моля изберете CSV файл.</div>');
			return;
		}
		
		var file = fileInput.files[0];
		if (!file.name.toLowerCase().endsWith('.csv')) {
			$('#csv_import_status').html('<div class="alert alert-warning">Моля изберете .csv файл.</div>');
			return;
		}
		
		$('#csv_import_status').html('<div class="alert alert-info"><i class="icon-spinner icon-spin"></i> Импортиране... Моля изчакайте.</div>');
		$('#btn_import_csv').prop('disabled', true);
		
		var formData = new FormData();
		formData.append('csv_file', file);
		formData.append('action', 'importCsv');
		
		var importUrl = (typeof csvAjaxUrl != 'undefined' ? csvAjaxUrl : (typeof ajax_url != 'undefined' ? ajax_url : '/modules/gsfiltersseodata/ajax-admin.php'));
		
		$.ajax({
			type: "POST",
			url: importUrl,
			data: formData,
			processData: false,
			contentType: false,
			success: function(data){
				$('#btn_import_csv').prop('disabled', false);
				
				var result;
				if (typeof data === 'string') {
					try {
						result = JSON.parse(data);
					} catch(e) {
						$('#csv_import_status').html('<div class="alert alert-danger">Невалиден отговор от сървъра.</div>');
						return;
					}
				} else {
					result = data;
				}
				
				if (result.error) {
					$('#csv_import_status').html('<div class="alert alert-danger">' + result.error + '</div>');
					return;
				}
				
				var statusHtml = '<div class="alert alert-success">';
				statusHtml += '<h4><i class="icon-check"></i> Импортът приключи!</h4>';
				statusHtml += '<p><strong>Нови записи:</strong> ' + result.imported + '</p>';
				statusHtml += '<p><strong>Актуализирани:</strong> ' + result.updated + '</p>';
				statusHtml += '<p><strong>Пропуснати:</strong> ' + result.skipped + '</p>';
				if (result.delimiter_used) {
					statusHtml += '<p><strong>Открит разделител:</strong> ' + result.delimiter_used + '</p>';
				}
				
				if (result.errors && result.errors.length > 0) {
					statusHtml += '<p><strong>Грешки:</strong></p><ul>';
					for (var i = 0; i < result.errors.length; i++) {
						statusHtml += '<li>' + result.errors[i] + '</li>';
					}
					statusHtml += '</ul>';
				}
				
				statusHtml += '</div>';
				$('#csv_import_status').html(statusHtml);
				
				// Reload the page after 3 seconds to show new records
				if (result.imported > 0 || result.updated > 0) {
					setTimeout(function(){
						location.reload();
					}, 3000);
				}
			},
			error: function(xhr){
				$('#btn_import_csv').prop('disabled', false);
				$('#csv_import_status').html('<div class="alert alert-danger">Грешка при импортиране. Моля опитайте отново.</div>');
			}
		});
	});
	
	// Export Existing Records
	$('#btn_export_existing').on('click', function(){
		var id_category = $('#csv_export_category').val();
		
		$('#export_existing_status').html('<div class="alert alert-info"><i class="icon-spinner icon-spin"></i> Експортиране...</div>');
		
		var exportUrl = (typeof csvAjaxUrl != 'undefined' ? csvAjaxUrl : (typeof ajax_url != 'undefined' ? ajax_url : '/modules/gsfiltersseodata/ajax-admin.php'));
		exportUrl += '?action=exportExistingCsv&id_category=' + (id_category ? id_category : '0');
		
		$.ajax({
			type: "GET",
			url: exportUrl,
			xhrFields: {
				responseType: 'blob'
			},
			success: function(data, status, xhr) {
				var contentType = xhr.getResponseHeader('Content-Type');
				
				if (contentType && contentType.indexOf('application/json') !== -1) {
					var reader = new FileReader();
					reader.onload = function() {
						try {
							var json = JSON.parse(this.result);
							$('#export_existing_status').html('<div class="alert alert-danger">' + json.error + '</div>');
						} catch(e) {
							$('#export_existing_status').html('<div class="alert alert-danger">Грешка при експорт.</div>');
						}
					};
					reader.readAsText(data);
				} else {
					var blob = new Blob([data], {type: 'text/csv;charset=utf-8'});
					var filename = 'seo_export.csv';
					
					var disposition = xhr.getResponseHeader('Content-Disposition');
					if (disposition && disposition.indexOf('filename=') !== -1) {
						filename = disposition.split('filename=')[1].replace(/"/g, '');
					}
					
					var link = document.createElement('a');
					link.href = window.URL.createObjectURL(blob);
					link.download = filename;
					document.body.appendChild(link);
					link.click();
					document.body.removeChild(link);
					window.URL.revokeObjectURL(link.href);
					
					$('#export_existing_status').html('<div class="alert alert-success"><i class="icon-check"></i> Експортът е свален успешно!</div>');
				}
			},
			error: function(xhr) {
				try {
					var json = JSON.parse(xhr.responseText);
					$('#export_existing_status').html('<div class="alert alert-danger">' + json.error + '</div>');
				} catch(e) {
					$('#export_existing_status').html('<div class="alert alert-danger">Грешка при експорт.</div>');
				}
			}
		});
	});
	
	/*var addFilterSeo = getUrlParameter('updategsfiltersseodata');
	if (addFilterSeo){
		checkSelectedCategoryFilters();
	}*/
});