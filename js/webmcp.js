/**
 * UP6 — WebMCP tool registration
 *
 * Registers read-only tools on document.modelContext so an in-browser
 * AI agent can read UP6 content as structured data instead of scraping.
 *
 *   get-article      single posts only — headline, subtitle, summary, body,
 *                    author, dates, category, tags, URL
 *   list-latest      recent posts via REST, optional category filter
 *   list-categories  category names / slugs / URLs (no network)
 *
 * The header search <form> is annotated declaratively in header.php and
 * needs no JS here.
 *
 * Progressive enhancement: bails silently when document.modelContext is
 * absent. Vanilla JS, no dependencies. Localised via `up6WebMCP`.
 *
 * Security posture:
 *   - Every tool sets readOnlyHint: true, and every tool IS read-only.
 *   - Tools that return article text set untrustedContentHint: true —
 *     the body quotes third parties and must not be read as instructions.
 *   - No exposedTo option → same-origin only (spec default).
 *   - No mutating tools. Agents inherit the reader's session and must not
 *     act on their behalf.
 *
 * @package UP6
 * @since   2.8.16
 * @see     https://webmachinelearning.github.io/webmcp/
 */
( function () {
    'use strict';

    if ( ! window.isSecureContext ) return;
    if ( ! document.modelContext || typeof document.modelContext.registerTool !== 'function' ) return;
    if ( typeof up6WebMCP !== 'object' ) return;

    var cfg = up6WebMCP;
    var mc  = document.modelContext;

    /* ── helpers ──────────────────────────────────────────────── */

    function text( sel, root ) {
        var el = ( root || document ).querySelector( sel );
        return el ? el.textContent.replace( /\s+/g, ' ' ).trim() : '';
    }

    function readJsonLd( type ) {
        var scripts = document.querySelectorAll( 'script[type="application/ld+json"]' );
        for ( var i = 0; i < scripts.length; i++ ) {
            try {
                var data = JSON.parse( scripts[ i ].textContent );
                var list = Array.isArray( data ) ? data : ( data[ '@graph' ] || [ data ] );
                for ( var j = 0; j < list.length; j++ ) {
                    if ( list[ j ] && list[ j ][ '@type' ] === type ) return list[ j ];
                }
            } catch ( e ) { /* skip malformed block */ }
        }
        return null;
    }

    function catById( id ) {
        for ( var i = 0; i < cfg.categories.length; i++ ) {
            if ( cfg.categories[ i ].id === id ) return cfg.categories[ i ];
        }
        return null;
    }

    function catBySlug( slug ) {
        slug = String( slug || '' ).toLowerCase().trim();
        for ( var i = 0; i < cfg.categories.length; i++ ) {
            if ( cfg.categories[ i ].slug === slug || cfg.categories[ i ].name.toLowerCase() === slug ) {
                return cfg.categories[ i ];
            }
        }
        return null;
    }

    function stripHtml( html ) {
        var d = document.createElement( 'div' );
        d.innerHTML = html || '';
        return d.textContent.replace( /\s+/g, ' ' ).trim();
    }

    function rest( path, signal ) {
        return fetch( cfg.restRoot + path, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            signal: signal
        } ).then( function ( r ) {
            if ( ! r.ok ) throw new Error( 'REST ' + r.status );
            return r.json();
        } );
    }

    /* ── tool: get-article (single posts only) ────────────────── */

    if ( cfg.isSingle ) {
        mc.registerTool( {
            name: 'get-article',
            title: 'Get this article',
            description: 'Return the article on the current page as structured data: headline, subtitle, editorial summary (Ringkasan), full body text, author, publish and modified dates, category, tags and canonical URL. Use this instead of reading the page DOM.',
            inputSchema: { type: 'object', properties: {}, additionalProperties: false },
            execute: function () {
                var ld = readJsonLd( 'NewsArticle' ) || {};
                var author = ld.author && ( ld.author.name || ld.author ) || text( '.entry-author-name' );
                var cats = [];
                document.querySelectorAll( '.entry-category-badge:not(.is-breaking)' ).forEach( function ( a ) {
                    cats.push( a.textContent.trim() );
                } );
                var tags = [];
                document.querySelectorAll( '.entry-tags a' ).forEach( function ( a ) {
                    tags.push( a.textContent.trim() );
                } );
                return {
                    site:          cfg.siteName,
                    url:           ld.url || document.querySelector( 'link[rel="canonical"]' )?.href || location.href,
                    headline:      ld.headline || text( '.entry-title' ),
                    subtitle:      text( '.entry-subtitle' ),
                    summary:       text( '.up6-ringkasan' ) || ld.description || '',
                    body:          text( '.entry-content' ),
                    author:        typeof author === 'string' ? author : '',
                    datePublished: ld.datePublished || '',
                    dateModified:  ld.dateModified || '',
                    hijriDate:     text( '.meta-item--hijri span' ),
                    categories:    cats,
                    tags:          tags,
                    language:      cfg.lang,
                    wordCount:     ld.wordCount || 0
                };
            },
            annotations: { readOnlyHint: true, untrustedContentHint: true }
        } ).catch( function () {} );
    }

    /* ── tool: list-latest ─────────────────────────────────────── */

    mc.registerTool( {
        name: 'list-latest',
        title: 'List latest articles',
        description: 'List the most recent UP6 Suara Semasa articles, newest first. Optionally filter by category slug or name (call list-categories to see valid values). Returns headline, excerpt, author, date, category and URL for each.',
        inputSchema: {
            type: 'object',
            properties: {
                count: {
                    type: 'integer',
                    description: 'How many articles to return (1–' + cfg.maxPerPage + '). Default 5.',
                    minimum: 1,
                    maximum: cfg.maxPerPage
                },
                category: {
                    type: 'string',
                    description: 'Category slug or name to filter by, e.g. "ekonomi" or "Politik". Omit for all categories.'
                }
            },
            additionalProperties: false
        },
        execute: function ( input, ctx ) {
            input = input || {};
            var n = Math.min( Math.max( parseInt( input.count, 10 ) || 5, 1 ), cfg.maxPerPage );
            var q = 'posts?per_page=' + n + '&orderby=date&order=desc&_embed=author'
                  + '&_fields=id,link,title,excerpt,date,modified,categories,_embedded';
            if ( input.category ) {
                var c = catBySlug( input.category );
                if ( ! c ) {
                    return { error: 'Unknown category "' + input.category + '". Call list-categories for valid values.' };
                }
                q += '&categories=' + c.id;
            }
            return rest( q, ctx && ctx.signal ).then( function ( posts ) {
                return {
                    site:  cfg.siteName,
                    count: posts.length,
                    articles: posts.map( function ( p ) {
                        var cat = p.categories && p.categories.length ? catById( p.categories[ 0 ] ) : null;
                        var au  = p._embedded && p._embedded.author && p._embedded.author[ 0 ];
                        return {
                            headline:      stripHtml( p.title && p.title.rendered ),
                            excerpt:       stripHtml( p.excerpt && p.excerpt.rendered ),
                            author:        au ? au.name : '',
                            datePublished: p.date,
                            dateModified:  p.modified,
                            category:      cat ? cat.name : '',
                            url:           p.link
                        };
                    } )
                };
            } );
        },
        annotations: { readOnlyHint: true, untrustedContentHint: true }
    } ).catch( function () {} );

    /* ── tool: list-categories ─────────────────────────────────── */

    mc.registerTool( {
        name: 'list-categories',
        title: 'List categories',
        description: 'List the news categories on UP6 Suara Semasa with their slugs and archive URLs. Use a returned slug as the "category" argument for list-latest.',
        inputSchema: { type: 'object', properties: {}, additionalProperties: false },
        execute: function () {
            return {
                site: cfg.siteName,
                categories: cfg.categories.map( function ( c ) {
                    return { name: c.name, slug: c.slug, url: c.url };
                } )
            };
        },
        annotations: { readOnlyHint: true, untrustedContentHint: false }
    } ).catch( function () {} );

} )();
