(function($) {
    "use strict";

    const submenu_animation_speed = 200;
    const MOBILE_SIDEBAR_BREAKPOINT = 1350;

    const delay = (function() {
        var timer = 0;
        return function(callback, ms) {
            clearTimeout(timer);
            timer = setTimeout(callback, ms);
        };
    })();

    function isMobileSidebar() {
        return $(window).width() <= MOBILE_SIDEBAR_BREAKPOINT;
    }

    function closeMobileSidebar() {
        $('body').removeClass('sidebar-hidden');
    }

    function toggleSidebar(e) {
        if (e) {
            e.preventDefault();
        }

        $('body').toggleClass('sidebar-hidden');
    }

    function toggleCollapsedSidebar() {
        $('body').toggleClass('page-sidebar-collapsed');

        const container = document.querySelector('.page-sidebar .accordion-menu');
        if (!container) {
            return;
        }

        const ps = new PerfectScrollbar(container);

        if ($('body').hasClass('page-sidebar-collapsed')) {
            ps.destroy();
        }
    }

    function initSidebarToggleHandlers() {
        $(document).off('click.sidebarToggle', '#sidebar-toggle');
        $(document).on('click.sidebarToggle', '#sidebar-toggle', toggleSidebar);

        $(document).off('click.sidebarToggle', '#sidebar-collapsed-toggle');
        $(document).on('click.sidebarToggle', '#sidebar-collapsed-toggle', function(e) {
            e.preventDefault();
            toggleCollapsedSidebar();
        });

        $(document).off('click.sidebarToggle', '.page-sidebar-overlay');
        $(document).on('click.sidebarToggle', '.page-sidebar-overlay', function(e) {
            e.preventDefault();
            closeMobileSidebar();
        });

        $(document).off('click.sidebarToggle', '#activity-sidebar-toggle');
        $(document).on('click.sidebarToggle', '#activity-sidebar-toggle', function(e) {
            e.preventDefault();
            $('body').toggleClass('activity-sidebar-show');
        });

        $(document).off('click.sidebarToggle', '.activity-sidebar-overlay');
        $(document).on('click.sidebarToggle', '.activity-sidebar-overlay', function(e) {
            e.preventDefault();
            $('body').removeClass('activity-sidebar-show');
        });

        $(document).off('click.sidebarToggle', '#activity-sidebar-close');
        $(document).on('click.sidebarToggle', '#activity-sidebar-close', function(e) {
            e.preventDefault();
            $('body').removeClass('activity-sidebar-show');
        });
    }

    function initSidebarResizeHandler() {
        $(window).off('resize.sidebarToggle').on('resize.sidebarToggle', function() {
            if (!isMobileSidebar()) {
                closeMobileSidebar();
            }
        });
    }

    const searchResults = function() {
        $('.header-search input').on('input', function() {
            var value = $(this).val();
            if (value.length > 0) {
                $('body').addClass('search-results-show');
                $('span.search-input-value').html(value);
            } else {
                $('body').removeClass('search-results-show');
            }
            $('.search-results .search-result-list').fadeOut(1);
            delay(function() {
                if (!$.trim($('.header-search input').val()).length != 0) {
                    $('.search-results .search-result-list').fadeOut(1);
                } else {
                    $('.search-results .search-result-list').fadeIn();
                }
            }, 500);
        });

        $(document).keyup(function(e) {
            if ($('body').hasClass('search-results-show')) {
                if (e.keyCode === 27) {
                    $('body').removeClass('search-results-show');
                }
            }
        });

        $(document).mouseup(function(e) {
            var container = $('.search-results');
            var container2 = $('.header-search input');
            if (!container.is(e.target)
                && !container2.is(e.target)
                && container.has(e.target).length === 0
                && container2.has(e.target).length === 0) {
                $('body').removeClass('search-results-show');
            }
        });

        $('#closeSearch').on('click', function() {
            $('body').removeClass('search-results-show');
        });
    };

    const sidebar = function() {
        if (!$('.page-sidebar').length) {
            return;
        }

        var select_sub_menus = $('.accordion-menu li:not(.open) ul'),
            active_page_sub_menu_link = $('.accordion-menu li.active-page > a');

        select_sub_menus.hide();

        const container = document.querySelector('.page-sidebar .accordion-menu');
        if (!container) {
            return;
        }

        const ps = new PerfectScrollbar(container);

        if ($('body').hasClass('page-sidebar-collapsed') && $(window).width() > MOBILE_SIDEBAR_BREAKPOINT) {
            ps.destroy();
        }

        $(window).resize(function() {
            if ($(window).width() <= MOBILE_SIDEBAR_BREAKPOINT) {
                const sidebarContainer = document.querySelector('.page-sidebar');
                if (sidebarContainer) {
                    new PerfectScrollbar(sidebarContainer);
                }
            }
        });

        $('.accordion-menu li a').on('click', function(e) {
            var sub_menu = $(this).next('ul'),
                parent_list_el = $(this).parent('li'),
                active_list_element = $('.accordion-menu > li.open'),
                show_sub_menu = function() {
                    sub_menu.slideDown(submenu_animation_speed);
                    parent_list_el.addClass('open');
                    ps.update();
                },
                hide_sub_menu = function() {
                    sub_menu.slideUp(submenu_animation_speed);
                    parent_list_el.removeClass('open');
                    ps.update();
                },
                hide_active_menu = function() {
                    $('.accordion-menu > li.open > ul').slideUp(submenu_animation_speed);
                    active_list_element.removeClass('open');
                    ps.update();
                };

            if (sub_menu.length) {
                if ($('body').hasClass('page-sidebar-collapsed') && $(window).width() > MOBILE_SIDEBAR_BREAKPOINT) {
                    e.preventDefault();
                    return;
                }

                if (!parent_list_el.hasClass('open')) {
                    if (active_list_element.length) {
                        hide_active_menu();
                    }
                    show_sub_menu();
                } else {
                    hide_sub_menu();
                }

                return false;
            }

            if (isMobileSidebar()) {
                closeMobileSidebar();
            }
        });

        if ($('.active-page > ul').length) {
            active_page_sub_menu_link.click();
        }
    };

    function globalInit() {
        $('[data-bs-toggle="popover"]').popover();
        $('[data-bs-toggle="tooltip"]').tooltip();

        var forms = document.querySelectorAll('.needs-validation');

        Array.prototype.slice.call(forms)
            .forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }

                    form.classList.add('was-validated');
                }, false);
            });
    }

    function replaceFeatherIcons() {
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    $(document).ready(function() {
        initSidebarToggleHandlers();
        initSidebarResizeHandler();

        $('.close-search').on('click', function() {
            $('body').removeClass('search-show');
        });

        $('#toggle-search').on('click', function() {
            $('body').addClass('search-show');
        });

        replaceFeatherIcons();
        searchResults();
        sidebar();
        globalInit();
    });

    document.addEventListener('livewire:init', function() {
        Livewire.hook('morph.updated', function() {
            replaceFeatherIcons();
        });
    });

    $(window).on('load', function() {
        setTimeout(function() {
            $('body').addClass('no-loader');
        }, 1000);
    });
})(jQuery);
