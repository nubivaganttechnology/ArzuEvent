import React, { useState } from 'react';
import { Building2 } from 'lucide-react';

/**
 * Renders either an authentic uploaded brand logo image (local uploads / SVG / PNG wordmark)
 * or an editorial luxury typographic crest when only stock placeholder URLs exist.
 */
export function BrandSealCard({ brand, compact = false }) {
  const [imgError, setImgError] = useState(false);
  const name = brand.brand_name || brand.brandName || '';
  const logo = brand.logo_url || brand.logoUrl || '';

  // Unsplash stock photos are scenic/random emblems rather than crisp corporate logos
  const isRealLogoFile = Boolean(
    logo && !logo.includes('images.unsplash.com') && !imgError
  );

  const initials = name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0]?.toUpperCase() || '')
    .join('');

  if (compact) {
    return (
      <div
        title={name}
        className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-ivory-50 border border-champagne-200 hover:border-gold-400 transition-all"
      >
        {isRealLogoFile ? (
          <img
            src={logo}
            alt={name}
            onError={() => setImgError(true)}
            className="h-6 max-w-[110px] object-contain filter grayscale hover:grayscale-0 transition-all opacity-80 hover:opacity-100"
          />
        ) : (
          <>
            <span className="w-6 h-6 rounded-lg bg-charcoal-950 text-gold-300 font-serif text-[10px] font-bold flex items-center justify-center shrink-0">
              {initials || <Building2 className="w-3 h-3" />}
            </span>
            <span className="font-serif text-xs font-bold text-charcoal-900 whitespace-nowrap">
              {name}
            </span>
          </>
        )}
      </div>
    );
  }

  return (
    <div
      className="h-16 flex items-center justify-center p-2.5 rounded-2xl bg-ivory-50/90 border border-champagne-200/80 hover:border-gold-500/80 hover:bg-white transition-all shadow-sm group"
      title={`${name} (${brand.category || 'Partner'})`}
    >
      {isRealLogoFile ? (
        <img
          src={logo}
          alt={name}
          onError={() => setImgError(true)}
          className="max-h-9 max-w-[125px] object-contain filter grayscale group-hover:grayscale-0 transition-all opacity-85 group-hover:opacity-100"
        />
      ) : (
        <div className="flex items-center gap-2 min-w-0">
          <span className="w-7 h-7 rounded-lg bg-charcoal-950 text-gold-300 font-serif text-[10px] font-bold flex items-center justify-center shrink-0 group-hover:bg-gold-700 group-hover:text-white transition-colors">
            {initials || <Building2 className="w-3.5 h-3.5" />}
          </span>
          <div className="min-w-0 text-left">
            <span className="font-serif text-[11px] font-bold text-charcoal-950 leading-tight line-clamp-2 group-hover:text-gold-700 transition-colors block">
              {name}
            </span>
          </div>
        </div>
      )}
    </div>
  );
}
