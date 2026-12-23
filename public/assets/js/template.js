(function($) {
  'use strict';
  $(function() {
    var body = $('body');
    var contentWrapper = $('.content-wrapper');
    var scroller = $('.container-scroller');
    var footer = $('.footer');
    var sidebar = $('.sidebar');

    //Add active class to nav-link based on url dynamically
    //Active class can be hard coded directly in html file also as required

    function addActiveClass(element) {
      if (element.attr('data-no-auto-active') === 'true') {
        return;
      }

      var href = element.attr('href');
      if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) {
        return;
      }

      var link = document.createElement('a');
      link.href = href;
      if (link.protocol !== location.protocol || link.host !== location.host) {
        return;
      }

      var linkPath = link.pathname.replace(/\/+$/, '') || '/';
      var targetParams = new URLSearchParams(link.search);
      var currentParams = new URLSearchParams(window.location.search);
      var matchesCurrentQuery = true;

      targetParams.forEach(function(value, key) {
        if (currentParams.getAll(key).indexOf(value) === -1) {
          matchesCurrentQuery = false;
        }
      });

      var matchesCurrentPath = currentPath === linkPath ||
        (linkPath !== '/' && currentPath.indexOf(linkPath + '/') === 0);

      if (matchesCurrentPath && matchesCurrentQuery) {
        element.parents('.nav-item').last().addClass('active');
        if (element.parents('.sub-menu').length) {
          element.closest('.collapse').addClass('show');
          element.addClass('active');
        }
        if (element.parents('.submenu-item').length) {
          element.addClass('active');
        }
      }
    }

    var currentPath = location.pathname.replace(/\/+$/, '') || '/';
    $('.nav li a', sidebar).each(function() {
      var $this = $(this);
      addActiveClass($this);
    })

    $('.horizontal-menu .nav li a').each(function() {
      var $this = $(this);
      addActiveClass($this);
    })

    //Close other submenu in sidebar on opening any

    sidebar.on('show.bs.collapse', '.collapse', function() {
      sidebar.find('.collapse.show').collapse('hide');
    });


    //Change sidebar and content-wrapper height
    applyStyles();

    function applyStyles() {
      //Applying perfect scrollbar
      if (!body.hasClass("rtl")) {
        if ($('.settings-panel .tab-content .tab-pane.scroll-wrapper').length) {
          const settingsPanelScroll = new PerfectScrollbar('.settings-panel .tab-content .tab-pane.scroll-wrapper');
        }
        if ($('.chats').length) {
          const chatsScroll = new PerfectScrollbar('.chats');
        }
        if (body.hasClass("sidebar-fixed")) {
          if($('#sidebar').length) {
            var fixedSidebarScroll = new PerfectScrollbar('#sidebar .nav');
          }
        }
      }
    }

    $('[data-toggle="minimize"]').on("click", function() {
      if ((body.hasClass('sidebar-toggle-display')) || (body.hasClass('sidebar-absolute'))) {
        body.toggleClass('sidebar-hidden');
      } else {
        body.toggleClass('sidebar-icon-only');
      }
      if (body.hasClass('sidebar-icon-only')) {
        localStorage.setItem('sidebarMinimized', 'true');
      } else if (body.hasClass('sidebar-hidden')) {
          localStorage.setItem('sidebarMinimized', 'true');
      } else {
          localStorage.setItem('sidebarMinimized', 'false');
      }
    });
    if (localStorage.getItem('sidebarMinimized') === 'true') {

      if ((body.hasClass('sidebar-toggle-display')) || (body.hasClass('sidebar-absolute'))) {
          body.addClass('sidebar-hidden');
      } else {
          body.addClass('sidebar-icon-only');
      }

    }

    //checkbox and radios
    $(".form-check label,.form-radio label").append('<i class="input-helper"></i>');

    //Horizontal menu in mobile
    $('[data-toggle="horizontal-menu-toggle"]').on("click", function() {
      $(".horizontal-menu .bottom-navbar").toggleClass("header-toggled");
    });
    // Horizontal menu navigation in mobile menu on click
    var navItemClicked = $('.horizontal-menu .page-navigation >.nav-item');
    navItemClicked.on("click", function(event) {
      if(window.matchMedia('(max-width: 991px)').matches) {
        if(!($(this).hasClass('show-submenu'))) {
          navItemClicked.removeClass('show-submenu');
        }
        $(this).toggleClass('show-submenu');
      }        
    })

    $(window).scroll(function() {
      if(window.matchMedia('(min-width: 992px)').matches) {
        var header = $('.horizontal-menu');
        if ($(window).scrollTop() >= 70) {
          $(header).addClass('fixed-on-scroll');
        } else {
          $(header).removeClass('fixed-on-scroll');
        }
      }
    });
  });

  // focus input when clicking on search icon
  $('#navbar-search-icon').click(function() {
    $("#navbar-search-input").focus();
  });
  
})(jQuery);