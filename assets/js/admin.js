/*
 * admin.js - Custom Functions Manager
 *
 * Copyright (C) 2025 Your Name (https://github.com/your-username)
 *
 * This file is part of Custom Functions Manager.
 *
 * Custom Functions Manager is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

jQuery(document).ready(function($) {
    // Initialize Ace Editor
    var editor = ace.edit("editor");
    editor.setTheme("ace/theme/monokai");
    editor.session.setMode("ace/mode/php");
    editor.setOptions({
        fontSize: "14px",
        showPrintMargin: false,
        showGutter: true,
        highlightActiveLine: true
    });
    
    // Set editor height
    editor.container.style.height = "400px";
    editor.resize();
    
    // Set initial content: blank for new users, or load saved code
    if (typeof cfm_saved_functions !== 'undefined' && cfm_saved_functions) {
        editor.setValue(cfm_saved_functions);
        editor.clearSelection();
    } else {
        editor.setValue('');
        editor.clearSelection();
    }
    
    // Save functions
    $('#save-functions').on('click', function() {
        var button = $(this);
        var originalText = button.text();
        var functions = editor.getValue();
        
        // Basic validation
        if (!functions || functions.trim() === '<?php' || functions.trim() === '<?php\n\n') {
            $('#status').html('<div class="notice notice-error"><p>Please add some functions before saving.</p></div>');
            return;
        }
        
        // Show loading state
        button.prop('disabled', true).text('Saving...');
        $('#status').html('<div class="notice notice-info"><p>Saving...</p></div>');
        
        // Send AJAX request
        $.ajax({
            url: cfm_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'cfm_save_functions',
                nonce: cfm_ajax.nonce,
                functions: functions
            },
            success: function(response) {
                if (response.success) {
                    $('#status').html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                } else {
                    $('#status').html('<div class="notice notice-error"><p>' + response.data + '</p></div>');
                }
            },
            error: function() {
                $('#status').html('<div class="notice notice-error"><p>Error saving functions!</p></div>');
            },
            complete: function() {
                button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Keyboard shortcuts
    editor.commands.addCommand({
        name: 'save',
        bindKey: {win: 'Ctrl-S', mac: 'Command-S'},
        exec: function(editor) {
            $('#save-functions').click();
        }
    });
}); 