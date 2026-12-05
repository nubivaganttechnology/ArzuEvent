import { useEffect } from 'react';

const SITE_URL = 'https://arzuevent.com';
const DEFAULT_IMAGE = `${SITE_URL}/assets/hero-pataka.jpg`;

function setMetaTag(attrName, attrValue, content) {
  if (!content) return;
  let el = document.head.querySelector(`meta[${attrName}="${attrValue}"]`);
  if (!el) {
    el = document.createElement('meta');
    el.setAttribute(attrName, attrValue);
    document.head.appendChild(el);
  }
  el.setAttribute('content', content);
}

function setCanonicalLink(href) {
  let link = document.head.querySelector('link[rel="canonical"]');
  if (!link) {
    link = document.createElement('link');
    link.setAttribute('rel', 'canonical');
    document.head.appendChild(link);
  }
  link.setAttribute('href', href);
}

/**
 * Updates document title, meta description, robots, canonical URL,
 * Open Graph / Twitter cards, and route-level JSON-LD structured data.
 */
export default function SEOHead({
  title,
  description,
  keywords,
  canonicalPath = '/',
  image = DEFAULT_IMAGE,
  type = 'website',
  noindex = false,
  structuredData = null,
}) {
  useEffect(() => {
    const fullTitle = title || 'ARZU EVENT | Luxury Event Management & Destination Weddings';
    const fullUrl = `${SITE_URL}${canonicalPath === '/' ? '/' : canonicalPath}`;
    const resolvedImage = image.startsWith('http') ? image : `${SITE_URL}${image}`;

    document.title = fullTitle;

    setMetaTag('name', 'description', description);
    if (keywords) {
      setMetaTag('name', 'keywords', keywords);
    }
    setMetaTag('name', 'robots', noindex ? 'noindex, nofollow' : 'index, follow');

    setCanonicalLink(fullUrl);

    // Open Graph
    setMetaTag('property', 'og:type', type);
    setMetaTag('property', 'og:title', fullTitle);
    setMetaTag('property', 'og:description', description);
    setMetaTag('property', 'og:url', fullUrl);
    setMetaTag('property', 'og:image', resolvedImage);

    // Twitter
    setMetaTag('name', 'twitter:title', fullTitle);
    setMetaTag('name', 'twitter:description', description);
    setMetaTag('name', 'twitter:image', resolvedImage);

    // Route-specific JSON-LD
    const existingScript = document.head.querySelector('script[data-seo-route="true"]');
    if (existingScript) {
      existingScript.remove();
    }

    if (structuredData) {
      const script = document.createElement('script');
      script.type = 'application/ld+json';
      script.setAttribute('data-seo-route', 'true');
      script.textContent = JSON.stringify(structuredData);
      document.head.appendChild(script);
    }

    return () => {
      const routeScript = document.head.querySelector('script[data-seo-route="true"]');
      if (routeScript) {
        routeScript.remove();
      }
    };
  }, [title, description, keywords, canonicalPath, image, type, noindex, structuredData]);

  return null;
}
