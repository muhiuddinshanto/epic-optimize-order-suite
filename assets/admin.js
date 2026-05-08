jQuery(document).ready(function($) {
    // Copy IP functionality
    window.copyToClipboard = function(text) {
        navigator.clipboard.writeText(text).then(function() {
            alert('IP copied to clipboard: ' + text);
        });
    };
});