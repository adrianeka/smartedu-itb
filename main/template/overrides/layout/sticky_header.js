/**
 * Sticky Header JavaScript Enhancement
 * Adds smooth transitions and better mobile handling for the sticky header
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        var header = $('#cm-header');
        var mainContent = $('#cm-content');
        var stickyClass = 'sticky-active';
        var lastScrollTop = 0;
        var headerHeight = header.outerHeight();

        // Set initial padding for content
        if ($(window).width() <= 768) {
            mainContent.css('padding-top', headerHeight + 'px');
            header.css('top', '0');
        }

        // Function to handle sticky header behavior
        function handleStickyHeader() {
            var scrollTop = $(window).scrollTop();
            var isMobile = $(window).width() <= 768;

            if (scrollTop <= 0) {
                header.removeClass('sticky-hidden');
                if (isMobile) {
                    header.css('top', '0');
                }
            } else if (scrollTop > lastScrollTop) {
                // Scrolling down, hide header
                header.addClass('sticky-hidden');
                if (isMobile) {
                    header.css('top', -headerHeight + 'px');
                }
            } else {
                // Scrolling up, show header
                header.removeClass('sticky-hidden');
                if (isMobile) {
                    header.css('top', '0');
                }
            }

            lastScrollTop = scrollTop;
        }

        // Throttle scroll events for better performance
        var scrollTimeout;
        $(window).on('scroll', function() {
            if (!scrollTimeout) {
                scrollTimeout = setTimeout(function() {
                    handleStickyHeader();
                    scrollTimeout = null;
                }, 16); // ~60fps
            }
        });

        // Handle window resize for responsive adjustments
        $(window).on('resize', function() {
            headerHeight = header.outerHeight();
            if ($(window).width() <= 768) {
                mainContent.css('padding-top', headerHeight + 'px');
            } else {
                mainContent.css('padding-top', ''); // Reset for desktop
            }
            handleStickyHeader();
        });

        // Initial check
        handleStickyHeader();
    });

})(jQuery);