const SCHEMA_SCRIPT_ID = 'tx-jsonld-schema';

function upsertMeta(attrName, attrValue, content, key) {
    const selector = `meta[${attrName}="${attrValue}"]`;
    let el = document.head.querySelector(selector);

    if (!content) {
        if (el && el.hasAttribute('data-seo-managed')) {
            el.remove();
        }
        return;
    }

    if (!el) {
        el = document.createElement('meta');
        el.setAttribute(attrName, attrValue);
        document.head.appendChild(el);
    }

    el.setAttribute('content', String(content));
    el.setAttribute('data-seo-managed', key);
}

function upsertCanonical(href) {
    let el = document.head.querySelector('link[rel="canonical"]');

    if (!href) {
        if (el && el.hasAttribute('data-seo-managed')) {
            el.remove();
        }
        return;
    }

    if (!el) {
        el = document.createElement('link');
        el.setAttribute('rel', 'canonical');
        document.head.appendChild(el);
    }

    el.setAttribute('href', String(href));
    el.setAttribute('data-seo-managed', 'canonical');
}

function upsertJsonLd(schema) {
    let el = document.getElementById(SCHEMA_SCRIPT_ID);

    if (!schema) {
        if (el) {
            el.remove();
        }
        return;
    }

    if (!el) {
        el = document.createElement('script');
        el.type = 'application/ld+json';
        el.id = SCHEMA_SCRIPT_ID;
        document.head.appendChild(el);
    }

    el.textContent = JSON.stringify(schema);
}

export function syncSeoHead(seo) {
    if (typeof document === 'undefined') {
        return;
    }

    if (!seo || typeof seo !== 'object') {
        upsertMeta('name', 'description', null, 'description');
        upsertCanonical(null);
        upsertMeta('property', 'og:site_name', null, 'og:site_name');
        upsertMeta('property', 'og:type', null, 'og:type');
        upsertMeta('property', 'og:title', null, 'og:title');
        upsertMeta('property', 'og:description', null, 'og:description');
        upsertMeta('property', 'og:url', null, 'og:url');
        upsertMeta('property', 'og:image', null, 'og:image');
        upsertMeta('name', 'twitter:card', null, 'twitter:card');
        upsertMeta('name', 'twitter:title', null, 'twitter:title');
        upsertMeta('name', 'twitter:description', null, 'twitter:description');
        upsertMeta('name', 'twitter:image', null, 'twitter:image');
        upsertJsonLd(null);
        return;
    }

    if (seo.title) {
        document.title = String(seo.title);
    }

    upsertMeta('name', 'description', seo.description || null, 'description');
    upsertCanonical(seo.canonical || null);

    upsertMeta('property', 'og:site_name', 'TournaX', 'og:site_name');
    upsertMeta('property', 'og:type', seo.ogType || 'website', 'og:type');
    upsertMeta('property', 'og:title', seo.title || 'TournaX', 'og:title');
    upsertMeta('property', 'og:description', seo.description || null, 'og:description');
    upsertMeta('property', 'og:url', seo.canonical || null, 'og:url');
    upsertMeta('property', 'og:image', seo.image || null, 'og:image');

    upsertMeta('name', 'twitter:card', seo.image ? 'summary_large_image' : 'summary', 'twitter:card');
    upsertMeta('name', 'twitter:title', seo.title || 'TournaX', 'twitter:title');
    upsertMeta('name', 'twitter:description', seo.description || null, 'twitter:description');
    upsertMeta('name', 'twitter:image', seo.image || null, 'twitter:image');

    upsertJsonLd(seo.schema || null);
}

