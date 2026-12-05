import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowUpRight, Phone } from 'lucide-react';
import { useSiteData } from '../../context/SiteDataContext';

export default function ReadyCtaBanner({ onOpenQuote, eyebrow = 'Your Vision, Engineered', title = 'Ready To Work With Us?', subtitle = 'Connect with our senior event planners for a complimentary concept brief, 3D venue visualization, and transparent itemized proposal.' }) {
  const { companyInfo } = useSiteData();
  return (
    <section className="relative bg-charcoal-950 text-white py-16 sm:py-20 overflow-hidden border-t border-gold-400/20">
      {/* Subtle architectural grid & flowing copper-gold wave line art (Craftworld + Event 4 U combined vibe) */}
      <div className="absolute inset-0 bg-editorial-grid opacity-70 pointer-events-none" />
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(199,158,56,0.16),transparent_65%)] pointer-events-none" />

      <svg
        viewBox="0 0 1440 260"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        className="absolute inset-x-0 top-1/2 -translate-y-1/2 w-full h-56 opacity-25 pointer-events-none"
        preserveAspectRatio="none"
      >
        <path
          d="M-60 155 C 220 40, 480 250, 760 120 C 1020 5, 1240 210, 1500 85"
          stroke="url(#arzuWave1)"
          strokeWidth="1.4"
        />
        <path
          d="M-60 185 C 260 80, 520 265, 810 145 C 1070 40, 1280 230, 1500 125"
          stroke="url(#arzuWave2)"
          strokeWidth="1"
        />
        <defs>
          <linearGradient id="arzuWave1" x1="0" y1="0" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stopColor="#855D10" stopOpacity="0.1" />
            <stop offset="50%" stopColor="#DFC47D" stopOpacity="0.9" />
            <stop offset="100%" stopColor="#855D10" stopOpacity="0.1" />
          </linearGradient>
          <linearGradient id="arzuWave2" x1="0" y1="0" x2="1440" y2="0" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stopColor="#DFC47D" stopOpacity="0.05" />
            <stop offset="50%" stopColor="#C79E38" stopOpacity="0.6" />
            <stop offset="100%" stopColor="#DFC47D" stopOpacity="0.05" />
          </linearGradient>
        </defs>
      </svg>

      <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 text-center">
        <span className="text-[11px] uppercase tracking-[0.3em] text-gold-300 font-bold block mb-3">
          {eyebrow}
        </span>
        <h2 className="font-serif text-3xl sm:text-5xl font-bold text-white mb-4 tracking-tight">
          {title}
        </h2>
        <p className="text-stone-300 text-sm sm:text-base max-w-xl mx-auto mb-8 leading-relaxed font-light">
          {subtitle}
        </p>

        <div className="flex flex-col sm:flex-row items-center justify-center gap-4">
          {onOpenQuote ? (
            <button
              onClick={() => onOpenQuote('')}
              className="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-champagne-200 via-gold-300 to-gold-400 hover:brightness-105 text-charcoal-950 font-bold text-xs uppercase tracking-widest transition-all shadow-xl flex items-center justify-center gap-2"
            >
              <span>Let’s Talk</span>
              <ArrowUpRight className="w-4 h-4" />
            </button>
          ) : (
            <Link
              to="/contact"
              className="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-champagne-200 via-gold-300 to-gold-400 hover:brightness-105 text-charcoal-950 font-bold text-xs uppercase tracking-widest transition-all shadow-xl flex items-center justify-center gap-2"
            >
              <span>Let’s Talk</span>
              <ArrowUpRight className="w-4 h-4" />
            </Link>
          )}

          <a
            href={`tel:${companyInfo.phone}`}
            className="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-white/5 hover:bg-white/15 border border-white/20 text-white font-semibold text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-2 backdrop-blur-sm"
          >
            <Phone className="w-3.5 h-3.5 text-gold-300" />
            <span>{companyInfo.phone}</span>
          </a>
        </div>
      </div>
    </section>
  );
}
