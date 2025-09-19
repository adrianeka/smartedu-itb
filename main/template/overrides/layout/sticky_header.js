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

        // Function to handle sticky header behavior
        function handleStickyHeader() {
            var scrollTop = $(window).scrollTop();

            if (scrollTop > 0) {
                header.addClass(stickyClass);
            } else {
                header.removeClass(stickyClass);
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
            handleStickyHeader();
        });

        // Initial check
        handleStickyHeader();

        // Mobile menu toggle enhancement
        $('.navbar-toggle').on('click', function() {
            var navbarCollapse = $('.navbar-collapse');
            if (navbarCollapse.hasClass('in')) {
                navbarCollapse.removeClass('in');
            } else {
                navbarCollapse.addClass('in');
            }
        });

        // Close mobile menu when clicking outside
        $(document).on('click', function(event) {
            var navbarCollapse = $('.navbar-collapse');
            var navbarToggle = $('.navbar-toggle');

            if (!$(event.target).closest('.navbar').length && navbarCollapse.hasClass('in')) {
                navbarCollapse.removeClass('in');
            }
        });
    });

})(jQuery);