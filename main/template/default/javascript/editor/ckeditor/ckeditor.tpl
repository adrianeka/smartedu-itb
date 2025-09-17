// Detect mobile devices
function isMobileDevice() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) ||
           (navigator.maxTouchPoints && navigator.maxTouchPoints > 2);
}

console.log('User Agent:', navigator.userAgent);
console.log('Is Mobile Device:', isMobileDevice());

// Initialize CKEditor when it's ready
function initCKEditor() {
    if (isMobileDevice()) {
        // Use simple textarea for mobile devices
        var textarea = document.getElementById('{{ textarea_id }}');
        if (textarea) {
            textarea.style.display = 'block';
            textarea.style.visibility = 'visible';
            textarea.className += ' mobile-fallback';
            textarea.setAttribute('rows', '8');
            textarea.setAttribute('cols', '80');
            console.log('Textarea fallback activated for mobile device');
        }
    } else {
        // For desktop devices, use CKEditor if available
        if (typeof CKEDITOR !== 'undefined') {
            try {
                CKEDITOR.replace('{{ textarea_id }}', {
                    {{ config }}
                });
                console.log('CKEditor initialized for desktop device');
            } catch (error) {
                console.error('Error initializing CKEditor:', error);
                // Fallback to textarea if CKEditor fails
                var textarea = document.getElementById('{{ textarea_id }}');
                if (textarea) {
                    textarea.style.display = 'block';
                    textarea.style.visibility = 'visible';
                    console.log('Fallback to textarea due to CKEditor error');
                }
            }
        } else {
            console.warn('CKEditor not loaded, using textarea fallback');
            var textarea = document.getElementById('{{ textarea_id }}');
            if (textarea) {
                textarea.style.display = 'block';
                textarea.style.visibility = 'visible';
            }
        }
    }
}

// Start initialization when document is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCKEditor);
} else {
    initCKEditor();
}