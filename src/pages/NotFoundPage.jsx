import React from 'react';
import { Link } from 'react-router-dom';
import { ArrowLeft, Compass, Sparkles } from 'lucide-react';
import SEOHead from '../components/common/SEOHead';

export default function NotFoundPage() {
  return (
    <div className="pt-28 pb-20 min-h-[75vh] bg-ivory-100 flex items-center justify-center px-4 sm:px-6">
      <SEOHead
        title="Page Not Found | ARZU EVENT"
        description="The requested page could not be found on ARZU EVENT. Explore our luxury event services, portfolio, and consultation desk."
        canonicalPath="/404"
        noindex={true}
      />
      <div className="max-w-xl w-full text-center luxury-card rounded-3xl p-8 sm:p-12 border border-champagne-300 bg-white">
        <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full border border-gold-400/50 bg-ivory-50 mb-4">
          <Sparkles className="w-3.5 h-3.5 text-gold-700" />
          <span className="text-[11px] uppercase tracking-[0.25em] text-gold-800 font-bold">404 • Route Missing</span>
        </div>
        <h1 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-3">
          Stage Not Found
        </h1>
        <p className="text-sm text-charcoal-700 leading-relaxed mb-8">
          The page you are looking for may have moved or no longer exists. Return to our main showcase or explore our event disciplines.
        </p>
        <div className="flex flex-col sm:flex-row items-center justify-center gap-3">
          <Link
            to="/"
            className="w-full sm:w-auto px-6 py-3 rounded-xl bg-charcoal-950 hover:bg-gold-700 text-gold-300 hover:text-white text-xs font-bold uppercase tracking-wider transition-all inline-flex items-center justify-center gap-2"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Back to Home</span>
          </Link>
          <Link
            to="/services"
            className="w-full sm:w-auto px-6 py-3 rounded-xl bg-ivory-100 hover:bg-champagne-100 border border-champagne-300 text-charcoal-900 text-xs font-bold uppercase tracking-wider transition-all inline-flex items-center justify-center gap-2"
          >
            <Compass className="w-4 h-4 text-gold-700" />
            <span>Explore Services</span>
          </Link>
        </div>
      </div>
    </div>
  );
}
