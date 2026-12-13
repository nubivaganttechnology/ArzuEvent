import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { Sparkles, ChevronDown, ChevronUp, CheckCircle2, ArrowRight, HelpCircle, Clock, ShieldCheck, Compass, FileCheck, Info } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
import JourneyBridge from '../components/common/JourneyBridge';
import SEOHead from '../components/common/SEOHead';

export default function ProcessFaqPage({ onOpenQuote }) {
  const { detailedProcess, faqs } = useSiteData();
  const [openFaq, setOpenFaq] = useState(0);
  const stepIcons = [Compass, Sparkles, FileCheck, ShieldCheck];

  const faqSchema = {
    '@context': 'https://schema.org',
    '@type': 'FAQPage',
    mainEntity: faqs.map((item) => ({
      '@type': 'Question',
      name: item.q,
      acceptedAnswer: {
        '@type': 'Answer',
        text: item.a
      }
    }))
  };

  return (
    <div className="pt-20 sm:pt-24 bg-ivory-100 overflow-x-hidden">
      <SEOHead
        title="Event Planning Process & FAQ | ARZU EVENT"
        description="Explore ARZU EVENT's 4-phase event planning process, 3D spatial design, booking timelines, destination logistics, transparent pricing, and Plan B safety."
        keywords="event planning process, wedding planner FAQ, 3D event stage design, destination wedding timeline India, ARZU EVENT FAQ"
        canonicalPath="/process-faq"
        structuredData={faqSchema}
      />
      
      {/* 1. LUXURY EDITORIAL HERO */}
      <section className="relative py-14 sm:py-20 overflow-hidden bg-gradient-to-b from-sky-100/75 via-ivory-100 to-white border-b border-blue-200/70 mb-14 text-center">
        <div className="absolute inset-0 bg-editorial-grid opacity-65 pointer-events-none" />
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-blue-200 bg-white shadow-sm mb-5">
            <Sparkles className="w-3.5 h-3.5 text-blue-600" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-blue-700 font-bold">Execution Methodology</span>
          </div>
          <h1 className="font-serif text-3xl sm:text-5xl lg:text-6xl font-bold text-charcoal-950 mb-4">
            How We Plan <span className="gold-gradient-text italic">Your Event</span>
          </h1>
          <p className="text-charcoal-800 text-sm sm:text-base max-w-2xl mx-auto font-normal leading-relaxed mb-7">
            A transparent four-phase architecture taking your celebration from a preliminary concept to breathtaking reality — built for busy hosts who want clarity at a glance.
          </p>

          {/* Fast-Scan Phase & FAQ Jump Pills */}
          <div className="flex overflow-x-auto no-scrollbar sm:flex-wrap items-center sm:justify-center gap-2 -mx-4 px-4 sm:mx-0 sm:px-0 pb-1 sm:pb-0 mb-6">
            {detailedProcess.map((p, idx) => (
              <a
                key={idx}
                href={`#phase-${idx + 1}`}
                className="shrink-0 px-3.5 py-2 rounded-full bg-white hover:bg-blue-600 text-charcoal-900 hover:text-white border border-blue-200 text-xs font-bold shadow-xs transition-all whitespace-nowrap"
              >
                {p.step} • {p.title.split(' ').slice(0, 2).join(' ')}
              </a>
            ))}
            <a
              href="#faq-section"
              className="shrink-0 px-4 py-2 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-all whitespace-nowrap"
            >
              Jump to FAQs ↓
            </a>
          </div>

          {/* Illustrative Schedule Explanatory Notice */}
          <div className="inline-flex items-start gap-2.5 p-3.5 rounded-2xl bg-white/95 border border-blue-200 text-left text-xs text-charcoal-700 max-w-2xl mx-auto shadow-sm">
            <Info className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
            <span>
              <strong>Planning Notice:</strong> For destination weddings and large-scale summits, we recommend initial concept booking <strong>3 to 6 months in advance</strong> to guarantee top venues and artists.
            </span>
          </div>
        </div>
      </section>

      {/* 2. DETAILED 4-PHASE TIMELINE */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-20">
        <div className="space-y-6">
          {detailedProcess.map((p, idx) => {
            const Icon = stepIcons[idx % stepIcons.length];
            return (
              <div 
                key={idx}
                id={`phase-${idx + 1}`}
                className="scroll-mt-24 group luxury-card luxury-card-hover rounded-3xl p-6 sm:p-8"
              >
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
                  
                  {/* Step number & Timeline tag */}
                  <div className="lg:col-span-3 flex lg:flex-col justify-between items-start">
                    <div>
                      <span className="font-serif text-4xl sm:text-5xl font-black gold-gradient-text block leading-none">
                        {p.step}
                      </span>
                      <span className="inline-flex items-center gap-1.5 px-3 py-1 mt-2.5 rounded-full bg-sky-50 border border-blue-200 text-[11px] text-blue-700 font-bold uppercase tracking-wider">
                        <Clock className="w-3 h-3 text-blue-600" />
                        <span>{p.timeline}</span>
                      </span>
                    </div>
                  </div>

                  {/* Body description */}
                  <div className="lg:col-span-5 space-y-2.5">
                    <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950 flex items-center gap-2.5">
                      <span className="w-9 h-9 rounded-xl bg-sky-50 border border-blue-200 flex items-center justify-center shrink-0">
                        <Icon className="w-4 h-4 text-blue-600" />
                      </span>
                      <span>{p.title}</span>
                    </h2>
                    <p className="text-charcoal-800 text-sm leading-relaxed">
                      {p.desc}
                    </p>
                  </div>

                  {/* Deliverables pill box */}
                  <div className="lg:col-span-4 bg-sky-50/75 p-5 rounded-2xl border border-blue-200/75">
                    <p className="text-[11px] font-bold uppercase tracking-widest text-blue-700 mb-2.5">Key Deliverables:</p>
                    <div className="space-y-2">
                      {p.deliverables.map((d, dIdx) => (
                        <div key={dIdx} className="flex items-start gap-2 text-xs text-charcoal-800 font-medium">
                          <CheckCircle2 className="w-3.5 h-3.5 text-blue-600 shrink-0 mt-0.5" />
                          <span>{d}</span>
                        </div>
                      ))}
                    </div>
                  </div>

                </div>
              </div>
            );
          })}
        </div>
      </section>

      {/* 3. FREQUENTLY ASKED QUESTIONS */}
      <section id="faq-section" className="scroll-mt-24 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div className="text-center mb-10">
          <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-sky-50 border border-blue-200 text-blue-700 text-xs uppercase font-bold mb-2">
            <HelpCircle className="w-3.5 h-3.5 text-blue-600" />
            <span>Answers to Crucial Inquiries</span>
          </div>
          <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-2">
            Frequently Asked Questions
          </h2>
          <p className="text-charcoal-700 text-xs sm:text-sm">
            Everything you need to know about fee structures, destination logistics, and booking timelines.
          </p>
        </div>

        <div className="space-y-3.5">
          {faqs.map((faq, index) => {
            const isOpen = openFaq === index;
            return (
              <div
                key={index}
                className="luxury-card rounded-2xl border border-champagne-200 overflow-hidden transition-all duration-300 shadow-sm"
              >
                <button
                  onClick={() => setOpenFaq(isOpen ? null : index)}
                  aria-expanded={isOpen}
                  className="w-full text-left p-5 sm:p-6 flex items-center justify-between gap-4 hover:text-gold-700 transition-colors"
                >
                  <span className="font-serif text-sm sm:text-base font-bold text-charcoal-950">
                    {faq.q}
                  </span>
                  <div className="w-7 h-7 rounded-full bg-ivory-100 flex items-center justify-center shrink-0 border border-champagne-300 text-charcoal-800">
                    {isOpen ? <ChevronUp className="w-4 h-4 text-gold-700" /> : <ChevronDown className="w-4 h-4" />}
                  </div>
                </button>

                {isOpen && (
                  <div className="px-5 pb-5 sm:px-6 sm:pb-6 text-xs sm:text-sm text-charcoal-800 leading-relaxed border-t border-champagne-200 pt-3 animate-fadeIn">
                    {faq.a}
                  </div>
                )}
              </div>
            );
          })}
        </div>

        {/* Still Have Questions CTA */}
        <div className="mt-10 text-center bg-gradient-to-br from-sky-50 to-white p-7 sm:p-8 rounded-3xl border border-blue-200 shadow-sm">
          <p className="font-serif text-xl font-bold text-charcoal-950 mb-1">Have a unique requirement or venue in mind?</p>
          <p className="text-xs sm:text-sm text-charcoal-600 mb-5">Our planners are available for a direct 15-minute introductory video or telephone briefing.</p>
          <Link
            to="/contact"
            className="inline-flex items-center gap-2 px-7 py-3 rounded-full bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md"
          >
            <span>Ask Us Anything</span>
            <ArrowRight className="w-3.5 h-3.5" />
          </Link>
        </div>

      </section>

      {/* 3.5 CONNECTED JOURNEY BRIDGE */}
      <div className="mt-16">
        <JourneyBridge current="process" />
      </div>

      {/* 4. READY TO WORK WITH US? CTA BANNER */}
      <ReadyCtaBanner onOpenQuote={onOpenQuote} />

    </div>
  );
}
