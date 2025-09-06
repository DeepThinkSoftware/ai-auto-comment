(function($) {
    'use strict';

    $(document).ready(function() {
        // Initialiser Select2 pour les sélecteurs d'articles et de catégories
        initializeSelect2();
        
        // Sélection du fournisseur d'API
        $('#api_provider').on('change', function() {
            var provider = $(this).val();
            $('.api-key-row').hide();
            $('.api-model-row').hide();
            $('.' + provider + '-row').show();
        });

        // Bouton de test d'API
        $('.test-api-btn').on('click', function() {
            var $button = $(this);
            var provider = $button.data('provider');
            var apiKey = $('#' + provider + '_api_key').val();
            var $result = $button.siblings('.api-test-result');

            $button.prop('disabled', true);
            $result.html('<span class="spinner is-active"></span>');

            $.ajax({
                url: AAC_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'AAC_test_api',
                    nonce: AAC_ajax.nonce,
                    provider: provider,
                    api_key: apiKey
                },
                timeout: 30000,
                success: function(response) {
                    if (response.success) {
                        $result.html('<span class="success">' + response.data.message + '</span>');
                    } else {
                        $result.html('<span class="error">' + AAC_ajax.api_error + (response.data.message || 'Unknown error') + '</span>');
                    }
                },
                error: function(xhr, status, error) {
                    if (status === 'timeout') {
                        $result.html('<span class="error">' + AAC_ajax.timeout_error + '</span>');
                    } else {
                        $result.html('<span class="error">' + AAC_ajax.api_error + (error || 'Unknown error') + '</span>');
                    }
                },
                complete: function() {
                    $button.prop('disabled', false);
                }
            });
        });

        // Méthode de sélection des articles
        $('#selection_method').on('change', function() {
            var method = $(this).val();
            $('.selection-row').hide();
            $('.' + method + '-row').show();
            
            // Réinitialiser les sélections quand on change de méthode
            if (method !== 'individual') {
                $('#post_ids').val(null).trigger('change');
            }
            if (method !== 'category') {
                $('#category_ids').val(null).trigger('change');
            }
            
            updateSelectionStats();
        });

        // Méthode de comptage des commentaires
        $('#comments_count_method').on('change', function() {
            var method = $(this).val();
            $('.comments-count-row').hide();
            $('.' + method + '-row').show();
        });

        // Méthode de date des commentaires
        $('#comment_date_method').on('change', function() {
            var method = $(this).val();
            $('.comment-date-row').hide();
            if (method !== 'current') {
                $('.' + method + '-row').show();
            }
            
            // Initialiser les champs de date si la méthode est custom_range
            if (method === 'custom_range') {
                // Si les champs sont vides, définir des valeurs par défaut
                if (!$('#comment_date_from').val()) {
                    // Date actuelle pour From
                    var today = new Date();
                    var fromDate = today.toISOString().split('T')[0];
                    $('#comment_date_from').val(fromDate);
                    
                    // Date + 30 jours pour To
                    var toDate = new Date();
                    toDate.setDate(toDate.getDate() + 30);
                    $('#comment_date_to').val(toDate.toISOString().split('T')[0]);
                }
            }
        });

        // Activer/désactiver les commentaires imbriqués
        $('#enable_nested').on('change', function() {
            if ($(this).is(':checked')) {
                $('.nested-settings').show();
            } else {
                $('.nested-settings').hide();
            }
        });

        // Réinitialiser le prompt par défaut
        $('#reset-prompt').on('click', function() {
            var defaultPrompt = $('#default_prompt').val();
            $('#custom_prompt').val(defaultPrompt);
        });

        // Soumission du formulaire de génération
$('#iac-generate-form').on('submit', function(e) {
    e.preventDefault();
    
    var $form = $(this);
    var $submitButton = $('#AAC_generate_comments');
    var $spinner = $submitButton.siblings('.spinner');
    var $results = $('#iac-results');
    var $resultsContent = $('#iac-results-content');
    
    $submitButton.prop('disabled', true);
    $spinner.addClass('is-active');
    $resultsContent.empty();
    $results.hide();
    
    $.ajax({
        url: AAC_ajax.ajax_url,
        type: 'POST',
        data: $form.serialize() + '&action=AAC_generate_comments&nonce=' + AAC_ajax.nonce,
        timeout: 60000, // Augmenté à 60 secondes
        success: function(response) {
            console.log('Réponse AJAX complète:', response); // DEBUG
            
            if (response.success) {
                $results.show();
                
                if (response.data.tasks && response.data.tasks.length > 0) {
                    var tasks = response.data.tasks;
                    
                    for (var i = 0; i < tasks.length; i++) {
                        var task = tasks[i];
                        
                        console.log('Tâche ' + i + ':', task); // DEBUG
                        
                        var taskHTML = '<div class="iac-task" data-task-id="' + task.task_id + '">';
                        taskHTML += '<h3>' + task.post_title + '</h3>';
                        taskHTML += '<div class="iac-task-status">';
                        taskHTML += '<span class="status ' + task.status + '">' + task.status + '</span>';
                        taskHTML += '</div>';
                        taskHTML += '<div class="iac-task-details">';
                        taskHTML += '<p><strong>Comments to generate:</strong> ' + task.comments_count + '</p>';
                        taskHTML += '<p><strong>Nesting depth:</strong> ' + task.nested_depth + '</p>';
                        taskHTML += '</div>';
                        
                        // Afficher les erreurs/debug
                        if (task.errors_display) {
                            console.log('Erreurs/Debug pour tâche ' + i + ':', task.errors_display); // DEBUG
                            taskHTML += '<div class="iac-task-debug">' + task.errors_display + '</div>';
                        }
                        
                        // Afficher les résultats
                        if (task.status === 'completed' && task.result) {
                            console.log('Résultat pour tâche ' + i + ':', task.result); // DEBUG
                            taskHTML += '<div class="iac-task-results">' + task.result + '</div>';
                        }
                        
                        // Afficher les erreurs
                        if (task.status === 'failed' && task.error) {
                            console.log('Erreur pour tâche ' + i + ':', task.error); // DEBUG
                            taskHTML += '<div class="iac-task-error">';
                            taskHTML += '<div class="notice notice-error"><p>' + task.error + '</p></div>';
                            taskHTML += '</div>';
                        }
                        
                        taskHTML += '</div>';
                        
                        $resultsContent.append(taskHTML);
                    }
                }
            } else {
                console.log('Erreur AJAX:', response); // DEBUG
                alert(response.data.message || 'An error occurred.');
            }
        },
        error: function(xhr, status, error) {
            console.log('Erreur AJAX complète:', {xhr: xhr, status: status, error: error}); // DEBUG
            if (status === 'timeout') {
                alert(AAC_ajax.timeout_error);
            } else {
                alert('Error: ' + (error || 'Unknown error'));
            }
        },
        complete: function() {
            $submitButton.prop('disabled', false);
            $spinner.removeClass('is-active');
        }
    });
});

// AJOUTER également ce CSS inline pour voir les debug
$(document).ready(function() {
    $('<style>')
        .prop('type', 'text/css')
        .html(`
            .iac-task-debug {
                margin: 10px 0;
                padding: 10px;
                background: #f0f0f0;
                border: 1px solid #ccc;
                border-radius: 4px;
            }
            .iac-task-debug h4 {
                margin: 0 0 10px 0;
                font-size: 14px;
                color: #333;
            }
            .iac-task-debug .aac-error-item {
                margin: 2px 0;
                padding: 4px;
                font-size: 12px;
                font-family: monospace;
            }
        `)
        .appendTo('head');
});
        // Gestion de la soumission du formulaire de licence
        $('#dts-licence-form-ai-auto-comment, #aac-licence-form').on('submit', function(e) {
            e.preventDefault();
            
            var form = $(this);
            var submitButton = form.find('button[type="submit"]:focus');
            var originalText = submitButton.text();
            var action = submitButton.val();
            var isMainForm = form.attr('id') === 'dts-licence-form-ai-auto-comment';
            
            // Désactiver le bouton et afficher un indicateur de chargement
            submitButton.prop('disabled', true).text('Traitement en cours...');
            
            // Récupérer les données du formulaire
            var formData = new FormData(form[0]);
            
            // Déterminer l'action AJAX basée sur le formulaire utilisé
            if (isMainForm) {
                formData.set('dts_licence_action', action);
                formData.append('action', 'dts_licence_update_ai-auto-comment');
            } else {
                formData.append('action', 'AAC_licence_action');
                formData.append('licence_action', action);
            }
            
            // Envoyer la requête AJAX
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        // Au lieu d'une alerte, afficher un message de succès sur la page
                        var notice = $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>');
                        $('.wrap h1').after(notice);
                        
                        // Si du HTML mis à jour est fourni, mettre à jour la section d'état de licence
                        if (response.data.licence_status_html) {
                            // IMPORTANT: Mettre à jour toutes les sections possibles où le statut est affiché
                            $('.dts-licence-status, .aac-licence-status').html(response.data.licence_status_html);
                            
                            // Mettre à jour les boutons du formulaire si nécessaire
                            if (response.data.is_premium === true) { // Vérification stricte avec ===
                                var actions = '<button type="submit" name="dts_licence_action" value="deactivate" class="button button-secondary">Désactiver la licence</button> ' +
                                              '<button type="submit" name="dts_licence_action" value="check" class="button button-primary">Vérifier la licence</button>';
                                $('.dts-form-actions, .aac-form-actions').html(actions);
                            } else {
                                var actions = '<button type="submit" name="dts_licence_action" value="activate" class="button button-primary">Activer la licence</button>';
                                $('.dts-form-actions, .aac-form-actions').html(actions);
                            }
                        } else {
                            // Si pas de HTML fourni, recharger la page (fallback)
                            setTimeout(function() {
                                location.reload();
                            }, 1500);
                        }
                    } else {
                        // Afficher un message d'erreur sur la page
                        var notice = $('<div class="notice notice-error is-dismissible"><p>' + (response.data.message || 'Erreur lors du traitement de la demande de licence.') + '</p></div>');
                        $('.wrap h1').after(notice);
                        
                        // Réactiver le bouton
                        submitButton.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    // Afficher un message d'erreur
                    var notice = $('<div class="notice notice-error is-dismissible"><p>Erreur de communication avec le serveur.</p></div>');
                    $('.wrap h1').after(notice);
                    
                    // Réactiver le bouton
                    submitButton.prop('disabled', false).text(originalText);
                }
            });
        });

        // Gestion des onglets de licence
        $('.aac-tab-button').on('click', function() {
            var tab = $(this).data('tab');
            
            // Activer l'onglet
            $('.aac-tab-button').removeClass('active');
            $(this).addClass('active');
            
            // Afficher le contenu
            $('.aac-tab-panel').removeClass('active');
            $('#tab-' + tab).addClass('active');
        });

        // Gestion de l'upload de fichier de licence avec progression
        $('#aac-licence-file-form').on('submit', function(e) {
            e.preventDefault();
            handleFileUpload($(this));
        });

        // Gestion de la suppression du fichier de licence
        $(document).on('click', '#remove-licence-file', function() {
            if (confirm('Êtes-vous sûr de vouloir supprimer le fichier de licence ?')) {
                removeLicenceFile();
            }
        });

        // Fonction de gestion de l'upload avec progression des étapes
        function handleFileUpload(form) {
            var submitButton = form.find('button[type="submit"]');
            var originalText = submitButton.text();
            var fileInput = form.find('#licence_file');
            var progressContainer = $('#aac-file-progress');
            var progressSteps = progressContainer.find('.aac-progress-steps');

            if (!fileInput.val()) {
                alert('Veuillez sélectionner un fichier de licence.');
                return;
            }

            // Afficher la zone de progression
            progressContainer.show();
            progressSteps.empty();

            // Désactiver le bouton
            submitButton.prop('disabled', true).text('Installation en cours...');

            var formData = new FormData(form[0]);
            formData.append('action', 'AAC_licence_file_action');
            formData.append('aac_licence_file_action', 'upload');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        // Afficher les étapes de progression
                        if (response.data.steps) {
                            displayProgressSteps(response.data.steps);
                        }

                        // Afficher le message de succès
                        var notice = $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>');
                        $('.wrap h1').after(notice);

                        // Recharger la page après un délai
                        setTimeout(function() {
                            location.reload();
                        }, 2000);
                    } else {
                        // Afficher les étapes d'erreur si disponibles
                        if (response.data && response.data.steps) {
                            displayProgressSteps(response.data.steps);
                        }

                        var notice = $('<div class="notice notice-error is-dismissible"><p>' + (response.data.message || 'Erreur lors de l\'upload du fichier de licence.') + '</p></div>');
                        $('.wrap h1').after(notice);
                    }

                    submitButton.prop('disabled', false).text(originalText);
                },
                error: function() {
                    var notice = $('<div class="notice notice-error is-dismissible"><p>Erreur de communication avec le serveur.</p></div>');
                    $('.wrap h1').after(notice);

                    submitButton.prop('disabled', false).text(originalText);
                }
            });
        }

        // Fonction pour afficher les étapes de progression
        function displayProgressSteps(steps) {
            var progressSteps = $('.aac-progress-steps');
            progressSteps.empty();

            var stepOrder = [
                'file_validation',
                'file_reading', 
                'json_validation',
                'fields_validation',
                'directory_creation',
                'file_saving',
                'licence_validation',
                'options_update'
            ];

            var stepLabels = {
                'file_validation': 'Validation du fichier',
                'file_reading': 'Lecture du contenu',
                'json_validation': 'Validation du format JSON',
                'fields_validation': 'Vérification des champs requis',
                'directory_creation': 'Création du répertoire',
                'file_saving': 'Sauvegarde du fichier',
                'licence_validation': 'Validation de la licence',
                'options_update': 'Mise à jour des options'
            };

            stepOrder.forEach(function(stepKey) {
                if (steps[stepKey]) {
                    var step = steps[stepKey];
                    var stepElement = $('<div class="aac-progress-step aac-step-' + step.status + '"></div>');
                    
                    var icon = '';
                    switch (step.status) {
                        case 'success':
                            icon = '<span class="dashicons dashicons-yes-alt" style="color: #46b450;"></span>';
                            break;
                        case 'error':
                            icon = '<span class="dashicons dashicons-dismiss" style="color: #dc3232;"></span>';
                            break;
                        case 'warning':
                            icon = '<span class="dashicons dashicons-warning" style="color: #ffb900;"></span>';
                            break;
                        case 'processing':
                            icon = '<span class="spinner is-active"></span>';
                            break;
                        default:
                            icon = '<span class="dashicons dashicons-minus"></span>';
                    }

                    var label = stepLabels[stepKey] || stepKey;
                    
                    stepElement.html(
                        '<div class="aac-step-icon">' + icon + '</div>' +
                        '<div class="aac-step-content">' +
                            '<div class="aac-step-label">' + label + '</div>' +
                            '<div class="aac-step-message">' + step.message + '</div>' +
                        '</div>'
                    );

                    progressSteps.append(stepElement);
                }
            });
        }

        // Fonction de suppression du fichier de licence
        function removeLicenceFile() {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'AAC_licence_file_action',
                    aac_licence_file_action: 'remove',
                    aac_licence_file_nonce: $('[name="aac_licence_file_nonce"]').val()
                },
                success: function(response) {
                    if (response.success) {
                        var notice = $('<div class="notice notice-success is-dismissible"><p>' + response.data.message + '</p></div>');
                        $('.wrap h1').after(notice);
                        
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        var notice = $('<div class="notice notice-error is-dismissible"><p>' + (response.data.message || 'Erreur lors de la suppression du fichier de licence.') + '</p></div>');
                        $('.wrap h1').after(notice);
                    }
                },
                error: function() {
                    var notice = $('<div class="notice notice-error is-dismissible"><p>Erreur de communication avec le serveur.</p></div>');
                    $('.wrap h1').after(notice);
                }
            });
        }

        // Initialiser Select2
        function initializeSelect2() {
            // Vérifier si Select2 est disponible
            if (typeof $.fn.select2 === 'undefined') {
                console.warn('Select2 is not loaded. Falling back to enhanced native select.');
                enhanceNativeSelects();
                return;
            }
            
            // Configuration Select2 pour les articles
            $('#post_ids').select2({
                placeholder: $('#post_ids').data('placeholder'),
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                closeOnSelect: false,
                templateResult: formatPostOption,
                templateSelection: formatPostSelection,
                matcher: customMatcher
            });
            
            // Configuration Select2 pour les catégories  
            $('#category_ids').select2({
                placeholder: $('#category_ids').data('placeholder'),
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                closeOnSelect: false
            });
            
            // Gérer les limitations de la version gratuite
            $('#post_ids').on('select2:select', function(e) {
                handleFreeVersionLimits();
                updateSelectionStats();
            });
            
            $('#post_ids').on('select2:unselect', function(e) {
                updateSelectionStats();
            });
            
            $('#category_ids').on('select2:select select2:unselect', function(e) {
                updateSelectionStats();
            });
        }
        
        // Fonction de fallback pour améliorer les sélecteurs natifs
        function enhanceNativeSelects() {
            // Ajouter des gestionnaires d'événements pour les sélecteurs natifs
            $('#post_ids, #category_ids').on('change', function() {
                if (this.id === 'post_ids') {
                    handleFreeVersionLimits();
                }
                updateSelectionStats();
            });
            
            // Améliorer l'apparence des sélecteurs natifs
            $('#post_ids, #category_ids').css({
                'min-height': '100px',
                'width': '100%'
            });
        }
        
        // Formater les options d'articles pour Select2
        function formatPostOption(option) {
            if (!option.id) return option.text;
            
            var $option = $(option.element);
            var date = $option.data('date');
            var status = $option.data('status');
            var comments = $option.data('comments');
            
            var $result = $('<div class="iac-post-option">')
                .append('<div class="post-title">' + option.text.split(' (')[0] + '</div>')
                .append('<div class="post-meta">Date: ' + date + ' | Comments: ' + comments + ' | Status: ' + status + '</div>');
            
            return $result;
        }
        
        // Formater les sélections d'articles pour Select2
        function formatPostSelection(option) {
            if (!option.id) return option.text;
            return option.text.split(' (')[0]; // Afficher seulement le titre dans la sélection
        }
        
        // Matcher personnalisé pour la recherche
        function customMatcher(params, data) {
            // Si pas de terme de recherche, retourner toutes les options
            if ($.trim(params.term) === '') {
                return data;
            }
            
            // Ne pas retourner d'option si pas de 'children'
            if (typeof data.text === 'undefined') {
                return null;
            }
            
            var term = params.term.toLowerCase();
            var text = data.text.toLowerCase();
            
            // Rechercher dans le titre, la date, le statut
            if (text.indexOf(term) > -1) {
                return data;
            }
            
            // Rechercher dans les attributs data
            var $element = $(data.element);
            if ($element.data('date') && $element.data('date').toString().toLowerCase().indexOf(term) > -1) {
                return data;
            }
            if ($element.data('status') && $element.data('status').toString().toLowerCase().indexOf(term) > -1) {
                return data;
            }
            
            return null;
        }
        
        // Gérer les limitations de la version gratuite
        function handleFreeVersionLimits() {
            // Récupérer le statut premium depuis les données PHP
            var isPremium = typeof window.AAC_is_premium !== 'undefined' ? window.AAC_is_premium : false;
            
            if (!isPremium) {
                var selectedValues = $('#post_ids').val();
                if (selectedValues && selectedValues.length > 1) {
                    // Garder seulement la première sélection
                    $('#post_ids').val([selectedValues[0]]).trigger('change');
                    
                    // Afficher un avertissement
                    showLimitWarning('Free version limited to 1 article selection.');
                }
            }
        }
        
        // Mettre à jour les statistiques de sélection
        function updateSelectionStats() {
            var method = $('#selection_method').val();
            var count = 0;
            
            switch (method) {
                case 'individual':
                    var selected = $('#post_ids').val();
                    count = selected ? selected.length : 0;
                    break;
                case 'category':
                    var selectedCats = $('#category_ids').val();
                    count = selectedCats ? selectedCats.length : 0;
                    break;
                case 'date_range':
                    // Pour les plages de dates, on ne peut pas compter à l'avance
                    $('.iac-selection-stats').hide();
                    return;
            }
            
            var $stats = $('.iac-selection-stats');
            var $count = $('.selected-count');
            var $warning = $('.free-limit-warning');
            
            $count.text(count);
            
            if (count > 0) {
                $stats.show();
                
                // Vérifier les limites de la version gratuite
                var isPremium = typeof window.AAC_is_premium !== 'undefined' ? window.AAC_is_premium : false;
                if (!isPremium && count > 1 && method === 'individual') {
                    $warning.show();
                } else {
                    $warning.hide();
                }
            } else {
                $stats.hide();
            }
        }
        
        // Afficher un avertissement de limite
        function showLimitWarning(message) {
            var $warning = $('<div class="notice notice-warning is-dismissible" style="margin: 10px 0;"><p>' + message + '</p></div>');
            $('.iac-post-select-container').after($warning);
            
            // Auto-supprimer après 5 secondes
            setTimeout(function() {
                $warning.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        }

        // Vérifier le statut d'une tâche
        function pollTaskStatus(taskId) {
            var $task = $('.iac-task[data-task-id="' + taskId + '"]');
            var $status = $task.find('.iac-task-status .status');
            var $spinner = $task.find('.iac-task-status .spinner');
            var $results = $task.find('.iac-task-results');
            var $error = $task.find('.iac-task-error');
            
            $spinner.addClass('is-active');
            
            $.ajax({
                url: AAC_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'AAC_check_task_status',
                    nonce: AAC_ajax.nonce,
                    task_id: taskId
                },
                success: function(response) {
                    if (response.success) {
                        var status = response.data.status;
                        
                        // Mettre à jour le statut
                        $status.removeClass('pending processing completed failed')
                            .addClass(status);
                        
                        switch (status) {
                            case 'pending':
                                $status.text('Pending');
                                setTimeout(function() {
                                    pollTaskStatus(taskId);
                                }, 3000);
                                break;
                                
                            case 'processing':
                                $status.text('Processing');
                                setTimeout(function() {
                                    pollTaskStatus(taskId);
                                }, 3000);
                                break;
                                
                            case 'completed':
                                $status.text('Completed');
                                $spinner.removeClass('is-active');
                                
                                if (response.data.result) {
                                    $results.html(response.data.result).show();
                                }
                                break;
                                
                            case 'failed':
                                $status.text('Failed');
                                $spinner.removeClass('is-active');
                                
                                if (response.data.error) {
                                    $error.html('<div class="notice notice-error"><p>' + response.data.error + '</p></div>').show();
                                }
                                break;
                        }
                    } else {
                        $status.removeClass('pending processing completed')
                            .addClass('failed')
                            .text('Failed');
                        $spinner.removeClass('is-active');
                        $error.html('<div class="notice notice-error"><p>' + (response.data.message || 'Unknown error') + '</p></div>').show();
                    }
                },
                error: function(xhr, status, error) {
                    // Erreur réseau, réessayer
                    setTimeout(function() {
                        pollTaskStatus(taskId);
                    }, 5000);
                }
            });
        }
        
        // Initialiser les champs de date au chargement de la page si nécessaire
        if ($('#comment_date_method').val() === 'custom_range') {
            if (!$('#comment_date_from').val()) {
                var today = new Date();
                var fromDate = today.toISOString().split('T')[0];
                $('#comment_date_from').val(fromDate);
                
                var toDate = new Date();
                toDate.setDate(toDate.getDate() + 30);
                $('#comment_date_to').val(toDate.toISOString().split('T')[0]);
            }
        }
        
        // Initialiser les statistiques de sélection
        updateSelectionStats();
    });
})(jQuery);