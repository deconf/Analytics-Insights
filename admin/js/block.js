/*-
 * Author: Alin Marcu
 * Author URI: https://deconf.com
 * Copyright 2013 Alin Marcu
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

"use strict";

( function ( wp ) {
	if ( ! wp || ! wp.blocks || ! wp.element || ! wp.components ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = ( wp.blockEditor && wp.blockEditor.InspectorControls ) ? wp.blockEditor.InspectorControls : ( wp.editor ? wp.editor.InspectorControls : null );
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;

	var cfg = ( typeof aiwpBlockEditorData !== "undefined" ) ? aiwpBlockEditorData : {};
	var i18n = cfg.i18n || {};
	var themeColor = cfg.themeColor || "#1d7cf7";

	var blockIcon = el(
		"svg",
		{ viewBox: "0 0 256 256", width: 24, height: 24 },
		el( "path", {
			fill: "currentColor",
			fillRule: "evenodd",
			clipRule: "evenodd",
			d: "M12,231.12L50.25,162.87A25.51,25.51 0 1,1 86.91,150.05L114.87,170.43A25.51,25.51 0 0,1 153.55,159L207.34,73.33A25.51,25.51 0 1,1 231.08,72.57L231.08,231.12ZM50.35,140.84a12.77,12.77 0 1,0 25.55,0a12.77,12.77 0 1,0 -25.55,0ZM125.86,179.7a12.77,12.77 0 1,0 25.55,0a12.77,12.77 0 1,0 -25.55,0ZM205.72,50.39a12.77,12.77 0 1,0 25.55,0a12.77,12.77 0 1,0 -25.55,0Z"
		} )
	);

	function getPeriodLabel( period ) {
		if ( period === "14daysAgo" ) {
			return i18n.last14 || "Last 14 Days";
		}
		if ( period === "30daysAgo" ) {
			return i18n.last30 || "Last 30 Days";
		}
		return i18n.last7 || "Last 7 Days";
	}

	registerBlockType( "analytics-insights/stats", {
		title: i18n.blockTitle || "Analytics Insights Stats",
		description: i18n.blockDesc || "Display Google Analytics 4 traffic chart and session totals.",
		icon: blockIcon,
		category: "widgets",
		keywords: [ "analytics", "ga4", "stats", "google" ],
		supports: {
			html: false
		},
		attributes: {
			title: {
				type: "string",
				default: i18n.defaultTitle || "Google Analytics Stats"
			},
			display: {
				type: "number",
				default: 1
			},
			period: {
				type: "string",
				default: "7daysAgo"
			},
			anonim: {
				type: "boolean",
				default: false
			},
			give_credits: {
				type: "boolean",
				default: true
			}
		},
		edit: function ( props ) {
			var attrs = props.attributes;
			var disp = parseInt( attrs.display, 10 ) || 1;
			var showChart = ( disp === 1 || disp === 2 );
			var showTotals = ( disp === 1 || disp === 3 );
			var gradId = "aiwp-blk-grad-" + ( props.clientId || "1" );

			var previewChildren = [];

			if ( attrs.title ) {
				previewChildren.push(
					el( "h3", { key: "title", className: "aiwp-block-title" }, attrs.title )
				);
			}

			var cardInner = [];

			if ( showChart ) {
				cardInner.push(
					el(
						"div",
						{ key: "chart", className: "aiwp-front-widgetchart", style: { height: "180px", overflow: "hidden", borderRadius: "8px", border: "1px solid #f1f5f9" } },
						el(
							"svg",
							{ viewBox: "0 0 400 180", preserveAspectRatio: "none", style: { width: "100%", height: "100%", display: "block" } },
							el(
								"defs",
								null,
								el(
									"linearGradient",
									{ id: gradId, x1: "0%", y1: "0%", x2: "0%", y2: "100%" },
									el( "stop", { offset: "0%", stopColor: themeColor, stopOpacity: "0.45" } ),
									el( "stop", { offset: "100%", stopColor: themeColor, stopOpacity: "0.04" } )
								)
							),
							el( "line", { x1: "0", y1: "36", x2: "400", y2: "36", stroke: "#f1f5f9", strokeWidth: "1" } ),
							el( "line", { x1: "0", y1: "84", x2: "400", y2: "84", stroke: "#f1f5f9", strokeWidth: "1" } ),
							el( "line", { x1: "0", y1: "132", x2: "400", y2: "132", stroke: "#f1f5f9", strokeWidth: "1" } ),
							el( "path", {
								d: "M0,138 C48,102 82,126 132,114 C178,103 206,46 248,48 C290,50 322,106 362,88 C380,80 392,66 400,58 L400,180 L0,180 Z",
								fill: "url(#" + gradId + ")"
							} ),
							el( "path", {
								d: "M0,138 C48,102 82,126 132,114 C178,103 206,46 248,48 C290,50 322,106 362,88 C380,80 392,66 400,58",
								fill: "none",
								stroke: themeColor,
								strokeWidth: "2.5",
								strokeLinecap: "round"
							} )
						)
					)
				);
			}

			if ( showTotals ) {
				var totalCards = [
					el(
						"div",
						{ key: "pcard", className: "aiwp-card" },
						el( "span", { className: "aiwp-card-label" }, i18n.periodCard || "Period" ),
						el( "span", { className: "aiwp-card-value" }, getPeriodLabel( attrs.period ) )
					)
				];
				if ( ! attrs.anonim ) {
					totalCards.push(
						el(
							"div",
							{ key: "scard", className: "aiwp-card" },
							el( "span", { className: "aiwp-card-label" }, i18n.sessionsCard || "Sessions" ),
							el( "span", { className: "aiwp-card-value" }, "1,450" )
						)
					);
				}
				cardInner.push(
					el( "div", { key: "totals", className: "aiwp-front-widgettotals" }, totalCards )
				);
			}

			previewChildren.push(
				el( "div", { key: "widget", className: "aiwp-front-widget" }, cardInner )
			);

			if ( attrs.give_credits ) {
				previewChildren.push(
					el(
						"div",
						{ key: "credits", className: "aiwp-widget-credits" },
						( i18n.generatedBy || "generated by" ) + " ",
						el( "span", { style: { color: "#1d7cf7", fontWeight: 500 } }, "Analytics Insights" )
					)
				);
			}

			previewChildren.push(
				el(
					"div",
					{ key: "note", style: { fontSize: "11px", color: "#64748b", marginTop: "6px" } },
					i18n.previewNote || "Live GA4 statistics load automatically on the frontend."
				)
			);

			var inspectorNode = InspectorControls ? el(
				InspectorControls,
				{ key: "inspector" },
				el(
					PanelBody,
					{ title: i18n.panelTitle || "Widget Settings", initialOpen: true },
					el( TextControl, {
						label: i18n.titleLabel || "Title:",
						value: attrs.title || "",
						onChange: function ( val ) {
							props.setAttributes( { title: val } );
						}
					} ),
					el( SelectControl, {
						label: i18n.displayLbl || "Display:",
						value: String( disp ),
						options: [
							{ label: i18n.disp1 || "Chart & Totals", value: "1" },
							{ label: i18n.disp2 || "Chart", value: "2" },
							{ label: i18n.disp3 || "Totals", value: "3" }
						],
						onChange: function ( val ) {
							props.setAttributes( { display: parseInt( val, 10 ) || 1 } );
						}
					} ),
					el( SelectControl, {
						label: i18n.periodLbl || "Stats for:",
						value: attrs.period || "7daysAgo",
						options: [
							{ label: i18n.last7 || "Last 7 Days", value: "7daysAgo" },
							{ label: i18n.last14 || "Last 14 Days", value: "14daysAgo" },
							{ label: i18n.last30 || "Last 30 Days", value: "30daysAgo" }
						],
						onChange: function ( val ) {
							props.setAttributes( { period: val } );
						}
					} ),
					el( ToggleControl, {
						label: i18n.anonimLbl || "Anonymize stats",
						checked: Boolean( attrs.anonim ),
						onChange: function ( val ) {
							props.setAttributes( { anonim: Boolean( val ) } );
						}
					} ),
					el( ToggleControl, {
						label: i18n.creditsLbl || "Give credits",
						checked: Boolean( attrs.give_credits ),
						onChange: function ( val ) {
							props.setAttributes( { give_credits: Boolean( val ) } );
						}
					} )
				)
			) : null;

			return el(
				Fragment,
				null,
				inspectorNode,
				el( "div", { key: "preview", className: "aiwp-block-wrap" }, previewChildren )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
