/**
 * Custom JavaScript for Twenty Twenty-Four Child Theme.
 * Logs a message in the browser console as per Task 1 instruction.
 */
document.addEventListener('DOMContentLoaded', function() {
    console.log('Twenty Twenty-Four Child Theme: Custom JS successfully loaded and working!');
});

/**
 * Twenty Twenty-Four Child: Accessibility Enhancements for Navigation (Task 2).
 * Ensures keyboard (Tab, Enter) functionality for multi-level dropdowns.
 */
document.addEventListener('DOMContentLoaded', function() {
    console.log('Twenty Twenty-Four Child Theme: Custom JS successfully loaded and working!');

    const navItemsWithSubmenu = document.querySelectorAll('.wp-block-navigation-item.has-child');

    navItemsWithSubmenu.forEach(item => {
        const toggle = item.querySelector('.wp-block-navigation__submenu-container > a');
        const submenu = item.querySelector('.wp-block-navigation__submenu');

        if (toggle && submenu) {
            // 1. Set initial ARIA state for screen readers
            toggle.setAttribute('aria-haspopup', 'true');
            toggle.setAttribute('aria-expanded', 'false');

            // 2. Keyboard accessibility: Open/close dropdown on Enter/Space
            toggle.addEventListener('keydown', function(event) {
                // Check for Enter (13) or Space (32) key
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault(); 
                    
                    const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
                    
                    // Toggle the visual display (which our CSS targets)
                    submenu.style.display = isExpanded ? 'none' : 'block';
                    
                    // Toggle the ARIA state
                    toggle.setAttribute('aria-expanded', !isExpanded);
                }
            });

            // 3. Accessibility when moving focus (Tab) - close when focus moves out
            item.addEventListener('focusout', function(event) {
                // Check if the new focused element is outside the main nav item
                if (!item.contains(event.relatedTarget)) {
                    submenu.style.display = 'none';
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });
});
/**
 * Task 3: AJAX Filtering for Projects CPT.
 */
jQuery(document).ready(function($) {
    // Check if our required AJAX object exists (added via wp_localize_script)
    if (typeof projectAjax === 'undefined' || projectAjax === null) {
        return; 
    }

    const $filterSelect = $('#project-type-filter');
    const $projectsContainer = $('#projects-container');
    
    $filterSelect.on('change', function() {
        const selectedTerm = $(this).val();

        // Show a loading state (Optional)
        $projectsContainer.html('<p class="loading-state">Loading projects...</p>');
        
        $.ajax({
            url: projectAjax.ajaxurl, // PHP mein define kiya gaya AJAX URL
            type: 'POST',
            data: {
                action: 'filter_projects', // PHP hook name
                project_type: selectedTerm,
                security: projectAjax.nonce  // Security Nonce
            },
            success: function(response) {
                if (response.success) {
                    // Replace the content of the projects container with the AJAX result
                    $projectsContainer.html(response.data);
                } else {
                    $projectsContainer.html('<p class="error-state">Error fetching projects.</p>');
                }
            },
            error: function() {
                $projectsContainer.html('<p class="error-state">An error occurred during the request.</p>');
            }
        });
    });

    // NOTE for Submission: Agar aap template override nahi kar rahe hain,
    // toh aapko page load hone par ek initial filter call karna hoga
    // ya phir yeh ensure karna hoga ki #projects-container mein initial posts hain.

});