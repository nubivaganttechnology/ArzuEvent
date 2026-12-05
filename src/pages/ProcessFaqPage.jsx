import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import { Sparkles, ChevronDown, ChevronUp, CheckCircle2, ArrowRight, HelpCircle, Clock, ShieldCheck, Compass, FileCheck, Info } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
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
    <div className="pt-20 sm:pt-24 pb-16 bg-ivory-100">
      <SEOHead
        title="Event Planning Process & FAQ | ARZU EVENT"
        description="Explore ARZU EVENT's 4-phase event planning process, 3D spatial design, booking timelines, destination logistics, transparent pricing, and Plan B safety."
        keywords="event planning process, wedding planner FAQ, 3D event stage design, destination wedding timeline India, ARZU EVENT FAQ"
        canonicalPath="/process-faq"
        structuredData={faqSchema}
      />
      
      {/* 1. HERO HEADER (Simplified heading as requested) */}
      <section className="relative py-12 sm:py-16 text-center">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full border border-gold-400/50 bg-white shadow-sm mb-4">
            <Sparkles className="w-3.5 h-3.5 text-gold-700" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-800 font-bold">Execution Methodology</span>
          </div>
          <h1 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-3">
            How We Plan Your Event
          </h1>
          <p className="text-charcoal-800 text-sm sm:text-base max-w-xl mx-auto font-normal leading-relaxed">
            A transparent four-phase architecture taking your celebration from a preliminary concept to stadium-grade, breathtaking reality.
          </p>

          {/* Illustrative Schedule Explanatory Notice */}
          <div className="mt-6 inline-flex items-start gap-2.5 p-3 rounded-2xl bg-white border border-champagne-300 text-left text-xs text-charcoal-700 max-w-xl mx-auto shadow-sm">
            <Info className="w-4 h-4 text-gold-700 shrink-0 mt-0.5" />
            <span>
              <strong>Planning Notice:</strong> The phases below illustrate our structured workflow. For destination weddings and large-scale summits, we recommend initial concept booking <strong>3 to 6 months in advance</strong> to guarantee top venues and artists.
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
                className="luxury-card rounded-2xl p-6 sm:p-8 border border-champagne-300 hover:border-gold-500 transition-colors shadow-sm hover:shadow-md"
              >
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">
                  
                  {/* Step number & Timeline tag */}
                  <div className="lg:col-span-3 flex lg:flex-col justify-between items-start">
                    <div>
                      <span className="font-serif text-4xl sm:text-5xl font-black text-gold-700/80 block leading-none">
                        {p.step}
                      </span>
                      <span className="inline-flex items-center gap-1.5 px-3 py-1 mt-2 rounded-full bg-ivory-100 border border-champagne-300 text-[11px] text-gold-800 font-bold uppercase tracking-wider">
                        <Clock className="w-3 h-3 text-gold-700" />
                        <span>{p.timeline}</span>
                      </span>
                    </div>
                  </div>

                  {/* Body description */}
                  <div className="lg:col-span-5 space-y-2">
                    <h2 className="font-serif text-xl font-bold text-charcoal-950 flex items-center gap-2">
                      <Icon className="w-5 h-5 text-gold-700" />
                      <span>{p.title}</span>
                    </h2>
                    <p className="text-charcoal-800 text-sm leading-relaxed">
                      {p.desc}
                    </p>
                  </div>

                  {/* Deliverables pill box */}
                  <div className="lg:col-span-4 bg-ivory-50 p-4 rounded-xl border border-champagne-200">
                    <p className="text-[11px] font-bold uppercase tracking-widest text-gold-800 mb-2">Key Deliverables:</p>
                    <div className="space-y-1.5">
                      {p.deliverables.map((d, dIdx) => (
                        <div key={dIdx} className="flex items-start gap-2 text-xs text-charcoal-800 font-medium">
                          <CheckCircle2 className="w-3.5 h-3.5 text-gold-700 shrink-0 mt-0.5" />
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
      <section className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div className="text-center mb-10">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-50 border border-gold-300 text-gold-800 text-xs uppercase font-bold mb-2">
            <HelpCircle className="w-3.5 h-3.5 text-gold-700" />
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
        <div className="mt-10 text-center bg-white p-7 rounded-2xl border border-champagne-300 shadow-sm">
          <p className="font-serif text-lg font-bold text-charcoal-950 mb-1">Have a unique requirement or venue in mind?</p>
          <p className="text-xs text-charcoal-600 mb-4">Our planners are available for a direct 15-minute introductory video or telephone briefing.</p>
          <Link
            to="/contact"
            className="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-charcoal-900 hover:bg-gold-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md"
          >
            <span>Ask Us Anything</span>
            <ArrowRight className="w-3.5 h-3.5 text-gold-400" />
          </Link>
        </div>

      </section>

      {/* 4. READY TO WORK WITH US? CTA BANNER */}
      <div className="mt-16">
        <ReadyCtaBanner onOpenQuote={onOpenQuote} />
      </div>

    </div>
  );
}
