/**
 * Yabi Admin JavaScript
 * Funcionalidad AJAX para tabs y administración del plugin
 * 
 * @package yabi_wc
 * @version 4.0.1
 */

(function($) {
    'use strict';

    // Namespace global para Yabi Admin
    window.YabiAdmin = window.YabiAdmin || {};

    /**
     * Configuración inicial
     */
    YabiAdmin.config = {
        ajaxUrl: typeof yabiAdmin !== 'undefined' ? yabiAdmin.ajaxUrl : ajaxurl,
        nonce: typeof yabiAdmin !== 'undefined' ? yabiAdmin.nonce : '',
        currentTab: 'information',
        isLoading: false,
        loadedTabs: {}
    };

    /**
     * Inicialización del módulo
     */
    YabiAdmin.init = function() {
        this.bindEvents();
        this.loadInitialTab();
        this.initNotifications();
    };

    /**
     * Vincular eventos
     */
    YabiAdmin.bindEvents = function() {
        var self = this;

        // Click en tabs
        $(document).on('click', '.yabi-tab-link', function(e) {
            e.preventDefault();
            var tab = $(this).data('tab');
            if (tab && tab !== self.config.currentTab) {
                self.switchTab(tab);
            }
        });

        // Cerrar notificaciones
        $(document).on('click', '.yabi-notice-dismiss', function() {
            $(this).closest('.yabi-notice').fadeOut(300, function() {
                $(this).remove();
            });
        });

        // Manejar formularios con AJAX
        $(document).on('submit', '.yabi-ajax-form', function(e) {
            e.preventDefault();
            self.handleFormSubmit($(this));
        });

        // Navegación por historial del navegador
        $(window).on('popstate', function(e) {
            if (e.originalEvent.state && e.originalEvent.state.tab) {
                self.switchTab(e.originalEvent.state.tab, false);
            }
        });
    };

    /**
     * Cargar tab inicial
     */
    YabiAdmin.loadInitialTab = function() {
        var urlParams = new URLSearchParams(window.location.search);
        var tab = urlParams.get('tab') || 'information';
        
        // Marcar el tab como activo visualmente
        this.setActiveTabUI(tab);
        
        // Cargar contenido del tab
        this.loadTabContent(tab, true);
    };

    /**
     * Cambiar de tab
     */
    YabiAdmin.switchTab = function(tab, updateHistory) {
        if (this.config.isLoading) return;
        
        updateHistory = updateHistory !== false;
        
        // Actualizar UI
        this.setActiveTabUI(tab);
        
        // Cargar contenido
        this.loadTabContent(tab);
        
        // Actualizar URL sin recargar página
        if (updateHistory) {
            var newUrl = this.updateQueryParam('tab', tab === 'information' ? null : tab);
            history.pushState({ tab: tab }, '', newUrl);
        }
        
        this.config.currentTab = tab;
    };

    /**
     * Establecer UI del tab activo
     */
    YabiAdmin.setActiveTabUI = function(tab) {
        $('.yabi-tab-link').removeClass('active');
        $('.yabi-tab-link[data-tab="' + tab + '"]').addClass('active');
    };

    /**
     * Cargar contenido del tab via AJAX
     */
    YabiAdmin.loadTabContent = function(tab, isInitial, page) {
        var self = this;
        var $content = $('#yabi-tab-content');
        
        // Si ya está cargado en cache y no es la carga inicial, mostrar desde cache
        if (this.config.loadedTabs[tab] && !isInitial && !page) {
            $content.html(this.config.loadedTabs[tab]);
            this.initTabScripts(tab);
            return;
        }
        
        this.config.isLoading = true;
        
        // Mostrar loader
        $content.html(this.getLoaderHTML());

        var requestData = {
            action: 'yabi_load_tab',
            tab: tab,
            nonce: this.config.nonce
        };
        if ('logs' === tab) {
            requestData.page = page || 1;
        }
        
        $.ajax({
            url: this.config.ajaxUrl,
            type: 'POST',
            data: requestData,
            success: function(response) {
                if (response.success && response.data) {
                    $content.html(response.data.content);
                    
                    // Guardar en cache (opcional, descomentar si se desea)
                    // self.config.loadedTabs[tab] = response.data.content;
                    
                    // Inicializar scripts específicos del tab
                    self.initTabScripts(tab);
                    
                    // Disparar evento personalizado
                    $(document).trigger('yabi:tabLoaded', [tab]);
                } else {
                    $content.html(self.getErrorHTML(response.data ? response.data.message : 'Error desconocido'));
                }
            },
            error: function(xhr, status, error) {
                $content.html(self.getErrorHTML('Error de conexión: ' + error));
            },
            complete: function() {
                self.config.isLoading = false;
            }
        });
    };

    /**
     * Inicializar scripts específicos de cada tab
     */
    YabiAdmin.initTabScripts = function(tab) {
        switch(tab) {
            case 'settings':
                this.initSettingsTab();
                break;
            case 'dian':
                this.initDianTab();
                break;
            case 'cancel_invoice':
                this.initCancelInvoiceTab();
                break;
            case 'logs':
                this.initLogsTab();
                break;
            case 'information':
            default:
                this.initInformationTab();
                break;
        }
    };

    /**
     * Inicializar navegación paginada de los registros.
     */
    YabiAdmin.initLogsTab = function() {
        var self = this;

        function toggleCustomRetention() {
            var custom = $('#yabi-log-retention').val() === 'custom';
            $('#yabi-log-retention-custom').prop('hidden', !custom).prop('required', custom);
        }

        $('#yabi-log-retention').off('change').on('change', toggleCustomRetention);
        toggleCustomRetention();

        $('#yabi-log-retention-form').off('submit').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            var retention = $('#yabi-log-retention').val();
            var customDays = $('#yabi-log-retention-custom').val();
            var customInput = document.getElementById('yabi-log-retention-custom');
            if (retention === 'custom' && !customInput.reportValidity()) {
                return;
            }

            $form.find(':submit').prop('disabled', true);
            $.post(self.config.ajaxUrl, {
                action: 'yabi_save_log_retention',
                nonce: self.config.nonce,
                retention: retention,
                custom_days: customDays
            }).done(function(response) {
                if (response.success && response.data) {
                    $(document).one('yabi:tabLoaded', function(event, tab) {
                        if (tab === 'logs') {
                            $('#yabi-log-retention-status').text(response.data.message);
                        }
                    });
                    self.loadTabContent('logs', false, 1);
                } else {
                    $('#yabi-log-retention-status').text(response.data && response.data.message ? response.data.message : yabiAdmin.i18n.unexpectedError);
                    $form.find(':submit').prop('disabled', false);
                }
            }).fail(function() {
                $('#yabi-log-retention-status').text(yabiAdmin.i18n.connectionError);
                $form.find(':submit').prop('disabled', false);
            });
        });

        $('.yabi-logs-page').off('click').on('click', function(e) {
            e.preventDefault();
            var page = parseInt($(this).attr('data-page'), 10);
            if (page > 0) {
                self.loadTabContent('logs', false, page);
            }
        });
    };

    /**
     * Inicializar tab de información
     */
    YabiAdmin.initInformationTab = function() {
        // Inicializar acordeones si existen
        $('.yabi-accordion-header').off('click').on('click', function() {
            var $item = $(this).closest('.yabi-accordion-item');
            var isActive = $item.hasClass('active');
            
            // Cerrar todos los demás
            $('.yabi-accordion-item').removeClass('active');
            
            // Toggle el actual
            if (!isActive) {
                $item.addClass('active');
            }
        });
    };

    /**
     * Inicializar tab de configuración
     */
    YabiAdmin.initSettingsTab = function() {
        var self = this;
        
        // Manejo del tipo de pago
        $('#payment_type').off('change').on('change', function() {
            if ($(this).val() === 'CREDIT') {
                $('#option_credit').slideDown(300);
            } else {
                $('#option_credit').slideUp(300);
            }
        });
        
        // Manejo del checkout modificado
        $('#modified_checkout').off('change').on('change', function() {
            self.settingAutomatic();
        });
        
        // Inicializar estado
        this.settingAutomatic();
        
        // Cargar prefijos activos
        this.loadActivePrefixes();
        
        // Botones de última factura/nota crédito
        $('#btn_last_invoice').off('click').on('click', function() {
            self.getLastInvoice();
        });
        
        $('#btn_last_credit').off('click').on('click', function() {
            self.getLastCredit();
        });
    };

    /**
     * Configuración automática
     */
    YabiAdmin.settingAutomatic = function() {
        if ($('#modified_checkout').val() === 'Yes') {
            $('#automatic_option').slideDown(300);
        } else {
            $('#automatic_option').slideUp(300);
            $('#invoice_type').val('Manual');
        }
    };

    /**
     * Cargar prefijos activos
     */
    YabiAdmin.loadActivePrefixes = function() {
        var self = this;
        
        // Cargar prefijos de facturas
        $.ajax({
            url: this.config.ajaxUrl,
            type: 'POST',
            data: {
                action: 'yabi_get_active_prefixes',
                type: 'invoice',
                nonce: this.config.nonce
            },
            beforeSend: function() {
                $('#invoice_name').html('<option value="">' + yabiAdmin.i18n.loading + '</option>');
            },
            success: function(response) {
                if (response.error === 0 && response.data) {
                    var currentValue = $('#invoice_name').data('current') || '';
                    var options = '<option value="">' + yabiAdmin.i18n.selectPrefix + '</option>';
                    
                    $.each(response.data, function(index, item) {
                        var selected = (item.prefix === currentValue) ? ' selected' : '';
                        options += '<option value="' + item.prefix + '"' + selected + '>' + 
                                   item.prefix + ' (' + item.startDate + ' - ' + item.endDate + ')</option>';
                    });
                    
                    $('#invoice_name').html(options);
                } else {
                    $('#invoice_name').html('<option value="">' + yabiAdmin.i18n.noActivePrefixes + '</option>');
                }
            },
            error: function() {
                $('#invoice_name').html('<option value="">' + yabiAdmin.i18n.errorLoadingPrefixes + '</option>');
            }
        });
        
        // Cargar prefijos de notas de crédito
        $.ajax({
            url: this.config.ajaxUrl,
            type: 'POST',
            data: {
                action: 'yabi_get_active_prefixes',
                type: 'credit',
                nonce: this.config.nonce
            },
            beforeSend: function() {
                $('#credit_prefix').html('<option value="">' + yabiAdmin.i18n.loading + '</option>');
            },
            success: function(response) {
                if (response.error === 0 && response.data) {
                    var currentValue = $('#credit_prefix').data('current') || '';
                    var options = '<option value="">' + yabiAdmin.i18n.selectPrefix + '</option>';
                    
                    $.each(response.data, function(index, item) {
                        var selected = (item.prefix === currentValue) ? ' selected' : '';
                        options += '<option value="' + item.prefix + '"' + selected + '>' + 
                                   item.prefix + ' (' + item.startDate + ' - ' + item.endDate + ')</option>';
                    });
                    
                    $('#credit_prefix').html(options);
                } else {
                    $('#credit_prefix').html('<option value="">' + yabiAdmin.i18n.noActivePrefixes + '</option>');
                }
            },
            error: function() {
                $('#credit_prefix').html('<option value="">' + yabiAdmin.i18n.errorLoadingPrefixes + '</option>');
            }
        });
    };

    /**
     * Obtener última factura
     */
    YabiAdmin.getLastInvoice = function() {
        $.ajax({
            url: this.config.ajaxUrl,
            type: 'POST',
            data: { action: 'yabi_get_last_invoice', nonce: this.config.nonce },
            beforeSend: function() {
                $('#last_invoice_result').html(yabiAdmin.i18n.loading).css('color', '#5c6bc0');
                $('#btn_last_invoice').prop('disabled', true);
            },
            success: function(response) {
                if (response.error === 0 && response.invoice_id) {
                    $('#last_invoice_result').html(response.invoice_id).css('color', '#4caf50');
                } else {
                    var message = response.message || yabiAdmin.i18n.noInvoiceFound;
                    $('#last_invoice_result').html(message).css('color', '#f44336');
                }
                $('#btn_last_invoice').prop('disabled', false);
            },
            error: function() {
                $('#last_invoice_result').html(yabiAdmin.i18n.errorLoadingInvoice).css('color', '#f44336');
                $('#btn_last_invoice').prop('disabled', false);
            }
        });
    };

    /**
     * Obtener última nota de crédito
     */
    YabiAdmin.getLastCredit = function() {
        $.ajax({
            url: this.config.ajaxUrl,
            type: 'POST',
            data: { action: 'yabi_get_last_credit', nonce: this.config.nonce },
            beforeSend: function() {
                $('#last_credit_result').html(yabiAdmin.i18n.loading).css('color', '#5c6bc0');
                $('#btn_last_credit').prop('disabled', true);
            },
            success: function(response) {
                if (response.error === 0 && response.credit_id) {
                    $('#last_credit_result').html(response.credit_id).css('color', '#4caf50');
                } else {
                    var message = response.message || yabiAdmin.i18n.noCreditFound;
                    $('#last_credit_result').html(message).css('color', '#f44336');
                }
                $('#btn_last_credit').prop('disabled', false);
            },
            error: function() {
                $('#last_credit_result').html(yabiAdmin.i18n.errorLoadingCredit).css('color', '#f44336');
                $('#btn_last_credit').prop('disabled', false);
            }
        });
    };

    /**
     * Inicializar tab DIAN
     */
    YabiAdmin.initDianTab = function() {
        var self = this;
        
        $('#show-dian').off('click').on('click', function(e) {
            e.preventDefault();
            self.showResolution();
        });
        
        $('#update-dian').off('click').on('click', function(e) {
            e.preventDefault();
            self.updateResolution();
        });
        
        $('#update-prefix').off('click').on('click', function(e) {
            e.preventDefault();
            self.savePrefix();
        });
    };

    /**
     * Mostrar resolución
     */
    YabiAdmin.showResolution = function() {
        var self = this;
        
        $('#thespiner2').addClass('is-active');
        $('#response1, #response2, #response3').empty();
        $('#show-dian').prop('disabled', true);
        $('#check-prefix').hide();
        
        $.post(this.config.ajaxUrl, { 
            action: 'yabi_show_resolution', 
            nonce: this.config.nonce
        }).done(function(data) {
            if (data === 'FAIL') {
                self.yabiMessage2('error', yabiAdmin.i18n.unexpectedError, true);
            } else {
                try {
                    var obj = JSON.parse(data);
                    
                    if (parseInt(obj.error) === 1) {
                        self.yabiMessage2('error', obj.message, true);
                    } else {
                        self.yabiMessage2('success', yabiAdmin.i18n.success, false);
                        self.populateResolutionTable(obj.message);
                    }
                } catch(e) {
                    self.yabiMessage2('error', yabiAdmin.i18n.unexpectedError, true);
                }
            }
        }).fail(function() {
            self.yabiMessage2('error', yabiAdmin.i18n.connectionError, true);
        });
    };

    /**
     * Actualizar resolución
     */
    YabiAdmin.updateResolution = function() {
        var self = this;
        
        $('#thespiner').addClass('is-active');
        $('#response1, #response2, #response3').empty();
        $('#update-dian').prop('disabled', true);
        
        $.post(this.config.ajaxUrl, { 
            action: 'yabi_update_resolution', 
            nonce: this.config.nonce
        }).done(function(data) {
            if (data === 'FAIL') {
                self.yabiMessage('error', yabiAdmin.i18n.unexpectedError, true);
            } else {
                try {
                    var obj = JSON.parse(data);
                    
                    if (parseInt(obj.error) === 1) {
                        self.yabiMessage('error', obj.message, true);
                    } else {
                        self.yabiMessage('success', obj.message, false);
                    }
                } catch(e) {
                    self.yabiMessage('error', yabiAdmin.i18n.unexpectedError, true);
                }
            }
        }).fail(function() {
            self.yabiMessage('error', yabiAdmin.i18n.connectionError, true);
        });
    };

    /**
     * Guardar prefijo
     */
    YabiAdmin.savePrefix = function() {
        var self = this;
        var prefix = $('#prefix-select').val();
        
        if (!prefix || prefix === '') {
            this.yabiMessage3('error', yabiAdmin.i18n.selectPrefixRequired, false);
            return;
        }
        
        $('#thespiner3').addClass('is-active');
        $('#response1, #response2, #response3').empty();
        $('#update-prefix').prop('disabled', true);
        
        $.post(this.config.ajaxUrl, { 
            action: 'yabi_save_prefix', 
            nonce: this.config.nonce,
            prefix: prefix 
        }).done(function(data) {
            if (data === 'FAIL') {
                self.yabiMessage3('error', yabiAdmin.i18n.unexpectedError, true);
            } else {
                try {
                    var obj = JSON.parse(data);
                    
                    if (parseInt(obj.error) === 1) {
                        self.yabiMessage3('error', obj.message, true);
                    } else {
                        self.yabiMessage3('success', yabiAdmin.i18n.success, false);
                        self.showResolution();
                    }
                } catch(e) {
                    self.yabiMessage3('error', yabiAdmin.i18n.unexpectedError, true);
                }
            }
        }).fail(function() {
            self.yabiMessage3('error', yabiAdmin.i18n.connectionError, true);
        });
    };

    /**
     * Poblar tabla de resolución
     */
    YabiAdmin.populateResolutionTable = function(nodes) {
        var $tableBody = $('#data-table tbody');
        var $prefixSelect = $('#prefix-select');
        
        $prefixSelect.html('<option value="">' + yabiAdmin.i18n.selectPrefix + '</option>');
        $tableBody.empty();
        
        $.each(nodes, function(index, item) {
            var node = item.node;
            var row = '<tr>' +
                '<td>' + (node.startDate || 'N/A') + '</td>' +
                '<td>' + (node.resolutionNumber || 'N/A') + '</td>' +
                '<td>' + (node.prefixId || 'N/A') + '</td>' +
                '<td>' + (node.prefix || 'N/A') + '</td>' +
                '<td>' + (node.environment || 'N/A') + '</td>' +
                '<td>' + (node.endDate || 'N/A') + '</td>' +
                '<td>' + (node.documentType || 'N/A') + '</td>' +
                '<td>' + (node.organizationalUnitId || 'N/A') + '</td>' +
            '</tr>';
            
            $tableBody.append(row);
            
            if (!node.organizationalUnitId || node.organizationalUnitId === null || node.organizationalUnitId === '') {
                $prefixSelect.append('<option value="' + node.prefixId + '">' + 
                    node.prefix + ' (' + node.resolutionNumber + ')</option>');
            }
        });
        
        $('#check-prefix').slideDown(300);
    };

    /**
     * Inicializar tab de cancelar factura
     */
    YabiAdmin.initCancelInvoiceTab = function() {
        var self = this;
        
        $('#show-dian').off('click').on('click', function(e) {
            e.preventDefault();
            self.showResolutionCancel();
        });
        
        $('#update-dian').off('click').on('click', function(e) {
            e.preventDefault();
            self.createPrefix();
        });
        
        $('#update-prefix').off('click').on('click', function(e) {
            e.preventDefault();
            self.savePrefix();
        });
    };

    /**
     * Mostrar resolución para cancelación
     */
    YabiAdmin.showResolutionCancel = function() {
        var self = this;
        
        $('#thespiner2').addClass('is-active');
        $('#response1, #response2, #response3').empty();
        $('#show-dian').prop('disabled', true);
        $('#check-prefix').hide();
        
        $.post(this.config.ajaxUrl, { 
            action: 'yabi_show_resolution', 
            nonce: this.config.nonce,
            cancel: 'true'
        }).done(function(data) {
            if (data === 'FAIL') {
                self.yabiMessage2('error', yabiAdmin.i18n.unexpectedError, true);
            } else {
                try {
                    var obj = JSON.parse(data);
                    
                    if (parseInt(obj.error) === 1) {
                        self.yabiMessage2('error', obj.message, true);
                    } else {
                        self.yabiMessage2('success', yabiAdmin.i18n.success, false);
                        self.populateResolutionTable(obj.message);
                    }
                } catch(e) {
                    self.yabiMessage2('error', yabiAdmin.i18n.unexpectedError, true);
                }
            }
        }).fail(function() {
            self.yabiMessage2('error', yabiAdmin.i18n.connectionError, true);
        });
    };

    /**
     * Crear prefijo
     */
    YabiAdmin.createPrefix = function() {
        var self = this;
        var prefix = $('#prefix').val();
        var from = $('#from').val();
        var to = $('#to').val();
        
        $('#thespiner').addClass('is-active');
        $('#response1, #response2, #response3').empty();
        $('#update-dian').prop('disabled', true);
        
        $.post(this.config.ajaxUrl, { 
            action: 'yabi_create_prefix', 
            nonce: this.config.nonce,
            prefix: prefix,
            from: from,
            to: to
        }).done(function(data) {
            if (data === 'FAIL') {
                self.yabiMessage('error', yabiAdmin.i18n.unexpectedError, true);
            } else {
                try {
                    var obj = JSON.parse(data);
                    
                    if (parseInt(obj.error) === 1) {
                        self.yabiMessage('error', obj.message, true);
                    } else {
                        self.yabiMessage('success', obj.message, false);
                        self.showResolutionCancel();
                    }
                } catch(e) {
                    self.yabiMessage('error', yabiAdmin.i18n.unexpectedError, true);
                }
            }
        }).fail(function() {
            self.yabiMessage('error', yabiAdmin.i18n.connectionError, true);
        });
    };

    /**
     * Funciones de mensaje
     */
    YabiAdmin.yabiMessage = function(type, message, show) {
        $('#thespiner').removeClass('is-active');
        $('#response1').html('<div class="yabi-notice yabi-notice-' + type + '"><span class="yabi-notice-content">' + message + '</span></div>');
        if (show) {
            $('#update-dian').prop('disabled', false);
        }
    };

    YabiAdmin.yabiMessage2 = function(type, message, show) {
        $('#thespiner2').removeClass('is-active');
        $('#response2').html('<div class="yabi-notice yabi-notice-' + type + '"><span class="yabi-notice-content">' + message + '</span></div>');
        if (show) {
            $('#show-dian').prop('disabled', false);
        }
    };

    YabiAdmin.yabiMessage3 = function(type, message, show) {
        $('#thespiner3').removeClass('is-active');
        $('#response3').html('<div class="yabi-notice yabi-notice-' + type + '"><span class="yabi-notice-content">' + message + '</span></div>');
        if (show) {
            $('#update-prefix').prop('disabled', false);
        }
    };

    /**
     * Manejar envío de formulario
     */
    YabiAdmin.handleFormSubmit = function($form) {
        var self = this;
        var formData = $form.serialize();
        var $submitBtn = $form.find('[type="submit"]');
        
        $submitBtn.prop('disabled', true).addClass('yabi-loading');
        
        $.ajax({
            url: this.config.ajaxUrl,
            type: 'POST',
            data: formData + '&action=yabi_save_settings&nonce=' + this.config.nonce,
            success: function(response) {
                if (response.success) {
                    self.showNotification('success', response.data.message || yabiAdmin.i18n.settingsSaved);
                } else {
                    self.showNotification('error', response.data.message || yabiAdmin.i18n.errorSaving);
                }
            },
            error: function() {
                self.showNotification('error', yabiAdmin.i18n.connectionError);
            },
            complete: function() {
                $submitBtn.prop('disabled', false).removeClass('yabi-loading');
            }
        });
    };

    /**
     * Mostrar notificación
     */
    YabiAdmin.showNotification = function(type, message) {
        var iconMap = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };
        
        var $notice = $('<div class="yabi-notice yabi-notice-' + type + '">' +
            '<span class="yabi-notice-icon">' + iconMap[type] + '</span>' +
            '<span class="yabi-notice-content">' + message + '</span>' +
            '<button type="button" class="yabi-notice-dismiss">×</button>' +
        '</div>');
        
        $('#yabi-notifications').prepend($notice);
        
        // Auto-remover después de 5 segundos
        setTimeout(function() {
            $notice.fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    };

    /**
     * Inicializar notificaciones
     */
    YabiAdmin.initNotifications = function() {
        // Auto-cerrar notificaciones existentes después de 5 segundos
        setTimeout(function() {
            $('.yabi-notice.auto-dismiss').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    };

    /**
     * Obtener HTML del loader
     */
    YabiAdmin.getLoaderHTML = function() {
        return '<div class="yabi-loader">' +
            '<div class="yabi-spinner"></div>' +
            '<span class="yabi-loader-text">' + yabiAdmin.i18n.loading + '</span>' +
        '</div>';
    };

    /**
     * Obtener HTML de error
     */
    YabiAdmin.getErrorHTML = function(message) {
        return '<div class="yabi-notice yabi-notice-error">' +
            '<span class="yabi-notice-icon">✕</span>' +
            '<span class="yabi-notice-content">' + message + '</span>' +
        '</div>';
    };

    /**
     * Actualizar parámetro de URL
     */
    YabiAdmin.updateQueryParam = function(key, value) {
        var url = new URL(window.location.href);
        
        if (value === null || value === '') {
            url.searchParams.delete(key);
        } else {
            url.searchParams.set(key, value);
        }
        
        return url.toString();
    };

    /**
     * Inicializar cuando el DOM esté listo
     */
    $(document).ready(function() {
        if ($('.yabi-admin-wrap').length) {
            YabiAdmin.init();
        }
    });

})(jQuery);
