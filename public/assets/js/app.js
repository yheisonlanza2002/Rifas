$(function() {
	"use strict";

	// PerfectScrollbar lanza error si el selector no existe, lo que rompía
	// todos los handlers siguientes (submenu, cerrar sidebar, modo noche, etc.)
	function initScrollbar(selector) {
		try {
			var el = document.querySelector(selector);
			if (el && typeof PerfectScrollbar !== 'undefined') {
				new PerfectScrollbar(el);
			}
		} catch (e) {}
	}
	initScrollbar(".app-container");
	initScrollbar(".header-message-list");
	initScrollbar(".header-notifications-list");

	// ---- Tema persistente (modo noche no se pierde al recargar/cambiar de módulo) ----
	var THEME_CLASSES = ["light-theme", "dark-theme", "semi-dark", "minimal-theme"];
	var THEME_RADIOS = {
		"light-theme": "#lightmode",
		"dark-theme": "#darkmode",
		"semi-dark": "#semidark",
		"minimal-theme": "#minimaltheme"
	};

	function applyTheme(theme) {
		if (THEME_CLASSES.indexOf(theme) === -1) return;
		$("html").removeClass(THEME_CLASSES.join(" ")).addClass(theme);
		try { localStorage.setItem("app-theme", theme); } catch (e) {}
		$(".dark-mode-icon i").attr("class", theme === "dark-theme" ? "bx bx-sun" : "bx bx-moon");
		$(THEME_RADIOS[theme]).prop("checked", true);
	}

	// Sincronizar ícono del header y radio del switcher con el tema ya aplicado por head.php
	(function () {
		var theme = null;
		try { theme = localStorage.getItem("app-theme"); } catch (e) {}
		if (theme && THEME_CLASSES.indexOf(theme) !== -1) {
			$(".dark-mode-icon i").attr("class", theme === "dark-theme" ? "bx bx-sun" : "bx bx-moon");
			$(THEME_RADIOS[theme]).prop("checked", true);
		}
	})();


	    $(".mobile-search-icon").on("click", function() {
			$(".search-bar").addClass("full-search-bar")
		}),

		$(".search-close").on("click", function() {
			$(".search-bar").removeClass("full-search-bar")
		}),

		$(".mobile-toggle-menu").on("click", function() {
			$(".wrapper").addClass("toggled")
		}),
		



		$(".dark-mode").on("click", function() {
			var currentlyDark = $(".dark-mode-icon i").attr("class") == 'bx bx-sun';
			applyTheme(currentlyDark ? "light-theme" : "dark-theme");
		}), 

		
		$(".toggle-icon").click(function() {
			$(".wrapper").hasClass("toggled") ? ($(".wrapper").removeClass("toggled"), $(".sidebar-wrapper").unbind("hover")) : ($(".wrapper").addClass("toggled"), $(".sidebar-wrapper").hover(function() {
				$(".wrapper").addClass("sidebar-hovered")
			}, function() {
				$(".wrapper").removeClass("sidebar-hovered")
			}))
		}),
		$(document).ready(function() {
			$(window).on("scroll", function() {
				$(this).scrollTop() > 300 ? $(".back-to-top").fadeIn() : $(".back-to-top").fadeOut()
			}), $(".back-to-top").on("click", function() {
				return $("html, body").animate({
					scrollTop: 0
				}, 600), !1
			})
		}),
		
		$(function() {
			for (var e = window.location, o = $(".metismenu li a").filter(function() {
					return this.href == e
				}).addClass("").parent().addClass("mm-active"); o.is("li");) o = o.parent("").addClass("mm-show").parent("").addClass("mm-active")
		}),
		
		
		$(function() {
			$("#menu").metisMenu()
		}), 
		
		$(".chat-toggle-btn").on("click", function() {
			$(".chat-wrapper").toggleClass("chat-toggled")
		}), $(".chat-toggle-btn-mobile").on("click", function() {
			$(".chat-wrapper").removeClass("chat-toggled")
		}),


		$(".email-toggle-btn").on("click", function() {
			$(".email-wrapper").toggleClass("email-toggled")
		}), $(".email-toggle-btn-mobile").on("click", function() {
			$(".email-wrapper").removeClass("email-toggled")
		}), $(".compose-mail-btn").on("click", function() {
			$(".compose-mail-popup").show()
		}), $(".compose-mail-close").on("click", function() {
			$(".compose-mail-popup").hide()
		}), 
		
		
		$(".switcher-btn").on("click", function() {
			$(".switcher-wrapper").toggleClass("switcher-toggled")
		}), $(".close-switcher").on("click", function() {
			$(".switcher-wrapper").removeClass("switcher-toggled")
		}), $("#lightmode").on("click", function() {
			applyTheme("light-theme")
		}), $("#darkmode").on("click", function() {
			applyTheme("dark-theme")
		}), $("#semidark").on("click", function() {
			applyTheme("semi-dark")
		}), $("#minimaltheme").on("click", function() {
			applyTheme("minimal-theme")
		}), $("#headercolor1").on("click", function() {
			$("html").addClass("color-header headercolor1"), $("html").removeClass("headercolor2 headercolor3 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8")
		}), $("#headercolor2").on("click", function() {
			$("html").addClass("color-header headercolor2"), $("html").removeClass("headercolor1 headercolor3 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8")
		}), $("#headercolor3").on("click", function() {
			$("html").addClass("color-header headercolor3"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor7 headercolor8")
		}), $("#headercolor4").on("click", function() {
			$("html").addClass("color-header headercolor4"), $("html").removeClass("headercolor1 headercolor2 headercolor3 headercolor5 headercolor6 headercolor7 headercolor8")
		}), $("#headercolor5").on("click", function() {
			$("html").addClass("color-header headercolor5"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor3 headercolor6 headercolor7 headercolor8")
		}), $("#headercolor6").on("click", function() {
			$("html").addClass("color-header headercolor6"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor3 headercolor7 headercolor8")
		}), $("#headercolor7").on("click", function() {
			$("html").addClass("color-header headercolor7"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor3 headercolor8")
		}), $("#headercolor8").on("click", function() {
			$("html").addClass("color-header headercolor8"), $("html").removeClass("headercolor1 headercolor2 headercolor4 headercolor5 headercolor6 headercolor7 headercolor3")
		})
		
	// sidebar colors 
	$('#sidebarcolor1').click(theme1);
	$('#sidebarcolor2').click(theme2);
	$('#sidebarcolor3').click(theme3);
	$('#sidebarcolor4').click(theme4);
	$('#sidebarcolor5').click(theme5);
	$('#sidebarcolor6').click(theme6);
	$('#sidebarcolor7').click(theme7);
	$('#sidebarcolor8').click(theme8);

	function setSidebarColor(n) {
		var classes = [];
		for (var i = 1; i <= 8; i++) classes.push("sidebarcolor" + i);
		$("html").addClass("color-sidebar sidebarcolor" + n).removeClass(classes.join(" "));
	}

	function theme1() { setSidebarColor(1); }
	function theme2() { setSidebarColor(2); }
	function theme3() { setSidebarColor(3); }
	function theme4() { setSidebarColor(4); }
	function theme5() { setSidebarColor(5); }
	function theme6() { setSidebarColor(6); }
	function theme7() { setSidebarColor(7); }
	function theme8() { setSidebarColor(8); }
	
	
});