import React from 'react';
import { Sparkles, ShieldCheck, HeartHandshake } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
import SEOHead from '../components/common/SEOHead';

export default function AboutPage({ onOpenQuote }) {
  const { aboutContent } = useSiteData();
  const valueIcons = [Sparkles, ShieldCheck, HeartHandshake];

  return (
    <div className="pt-20 sm:pt-24 bg-ivory-100">
      <SEOHead
        title="About ARZU EVENT | Luxury Event Production House"
        description="Discover ARZU EVENT: 12+ years and 650+ signature weddings and corporate celebrations across India."
        keywords="about ARZU EVENT, event management Kolkata, luxury wedding planner India, corporate event planners"
        canonicalPath="/about"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'AboutPage',
          name: 'About ARZU EVENT',
          url: 'https://arzuevent.com/about'
        }}
      />

      {/* 1. HERO HEADER */}
      <section className="relative py-14 sm:py-16 overflow-hidden text-center">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full border border-gold-400/50 bg-white shadow-sm mb-4">
            <Sparkles className="w-3.5 h-3.5 text-gold-700" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-800 font-bold">
              {aboutContent.heroEyebrow}
            </span>
          </div>
          <h1 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-4">
            {aboutContent.heroTitle}
          </h1>
          <p className="text-charcoal-800 text-sm sm:text-base max-w-xl mx-auto font-normal leading-relaxed">
            {aboutContent.heroSubtitle}
          </p>
        </div>
      </section>

      {/* 2. STORY & GENESIS */}
      <section className="py-14 sm:py-16 bg-white border-y border-champagne-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">

            <div className="space-y-5">
              <span className="text-xs uppercase tracking-[0.25em] text-gold-700 font-bold block">
                {aboutContent.storyEyebrow}
              </span>
              <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950">
                {aboutContent.storyTitle}
              </h2>
              <p className="text-charcoal-800 text-sm leading-relaxed">
                {aboutContent.storyParagraph1}
              </p>
              <p className="text-charcoal-800 text-sm leading-relaxed">
                {aboutContent.storyParagraph2}
              </p>

              <div className="pt-4 grid grid-cols-2 gap-6 border-t border-champagne-200">
                <div>
                  <p className="font-serif text-3xl font-bold text-gold-700">{aboutContent.storyStat1Value}</p>
                  <p className="text-xs text-charcoal-800 font-semibold mt-1">{aboutContent.storyStat1Label}</p>
                </div>
                <div>
                  <p className="font-serif text-3xl font-bold text-gold-700">{aboutContent.storyStat2Value}</p>
                  <p className="text-xs text-charcoal-800 font-semibold mt-1">{aboutContent.storyStat2Label}</p>
                </div>
              </div>
            </div>

            <div className="relative">
              <div className="aspect-[4/3] rounded-2xl overflow-hidden shadow-lg border border-champagne-300 bg-charcoal-900">
                <img
                  src={aboutContent.storyImage}
                  alt="ARZU Technical Event Staging & Production"
                  loading="lazy"
                  decoding="async"
                  className="w-full h-full object-cover"
                />
              </div>
              <div className="sm:absolute sm:-bottom-5 sm:right-4 lg:-right-5 mt-4 sm:mt-0 bg-white p-5 rounded-2xl border border-gold-300 sm:max-w-xs shadow-xl">
                <p className="font-serif text-lg font-bold text-charcoal-950 mb-0.5">{aboutContent.guaranteeTitle}</p>
                <p className="text-xs text-charcoal-800 font-medium">{aboutContent.guaranteeDesc}</p>
              </div>
            </div>

          </div>
        </div>
      </section>

      {/* 3. CORE VALUES */}
      <section className="py-14 sm:py-16 bg-ivory-100">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

          <div className="text-center max-w-2xl mx-auto mb-10">
            <span className="text-xs uppercase tracking-[0.25em] text-gold-700 font-bold block mb-2">
              {aboutContent.valuesEyebrow}
            </span>
            <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950 mb-3">
              {aboutContent.valuesTitle}
            </h2>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {(aboutContent.coreValues || []).map((val, idx) => {
              const Icon = valueIcons[idx % valueIcons.length];
              return (
                <div key={idx} className="luxury-card p-6 sm:p-7 rounded-2xl border border-champagne-300 shadow-sm">
                  <div className="w-11 h-11 rounded-xl bg-gold-50 border border-gold-300 flex items-center justify-center mb-5">
                    <Icon className="w-5 h-5 text-gold-700" />
                  </div>
                  <h3 className="font-serif text-xl font-bold text-charcoal-950 mb-2">{val.title}</h3>
                  <p className="text-charcoal-800 text-xs sm:text-sm leading-relaxed font-normal">
                    {val.desc}
                  </p>
                </div>
              );
            })}
          </div>

        </div>
      </section>

      {/* 4. READY TO WORK WITH US? CTA BANNER */}
      <ReadyCtaBanner
        onOpenQuote={onOpenQuote}
        eyebrow={aboutContent.ctaEyebrow}
        title={aboutContent.ctaTitle}
        subtitle={aboutContent.ctaSubtitle}
      />

    </div>
  );
}
