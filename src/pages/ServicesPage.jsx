import React, { useEffect, useState } from 'react';
import { useLocation, useParams, Link } from 'react-router-dom';
import {
  Sparkles,
  CheckCircle2,
  ArrowUpRight,
  ShieldCheck,
  Layers,
  Clock,
  MessageCircle,
  Play,
  HelpCircle,
  ChevronDown,
  ChevronUp
} from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import { fetchBrands, fetchProjects } from '../api/client';
import { BrandSealCard } from '../components/common/BrandSealCard';
import VideoModal from '../components/common/VideoModal';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
import CelebrationCanvas from '../components/common/CelebrationCanvas';
import JourneyBridge from '../components/common/JourneyBridge';
import SEOHead from '../components/common/SEOHead';

export default function ServicesPage({ onOpenQuote }) {
  const { companyInfo, services, packages, faqs } = useSiteData();
  const { hash } = useLocation();
  const { serviceSlug } = useParams();

  const [activeService, setActiveService] = useState('all');
  const [brands, setBrands] = useState([]);
  const [projects, setProjects] = useState([]);
  const [selectedVideo, setSelectedVideo] = useState(null);
  const [openFaq, setOpenFaq] = useState(0);

  useEffect(() => {
    Promise.all([fetchBrands(), fetchProjects('all', 'all')]).then(([bData, pData]) => {
      setBrands(bData);
      setProjects(pData);
    });
  }, []);

  useEffect(() => {
    const slugMap = {
      corporate: 'corporate',
      wedding: 'weddings',
      weddings: 'weddings',
      social: 'social'
    };

    if (serviceSlug && slugMap[serviceSlug.toLowerCase()]) {
      setActiveService(slugMap[serviceSlug.toLowerCase()]);
      const timer = setTimeout(() => {
        document.getElementById('core-services')?.scrollIntoView({ behavior: 'smooth' });
      }, 60);
      return () => clearTimeout(timer);
    }

    if (hash) {
      const targetId = hash.replace('#', '');
      if (slugMap[targetId.toLowerCase()]) {
        setActiveService(slugMap[targetId.toLowerCase()]);
      }
      const timer = setTimeout(() => {
        const element = document.getElementById(targetId) || document.getElementById('core-services');
        if (element) {
          element.scrollIntoView({ behavior: 'smooth' });
        }
      }, 60);
      return () => clearTimeout(timer);
    } else {
      window.scrollTo(0, 0);
    }
  }, [hash, serviceSlug]);

  const visibleServices =
    activeService === 'all'
      ? services
      : services.filter((s) => s.id === activeService || s.quoteKey === activeService);

  const projectCategoryFilter =
    activeService === 'weddings' ? 'wedding' : activeService === 'all' ? 'all' : activeService;

  const matchingProjects = projects
    .filter((p) => {
      if (p.is_published === 0 || p.is_published === '0' || p.is_published === false) return false;
      return projectCategoryFilter === 'all' || p.category === projectCategoryFilter;
    })
    .slice(0, 3);

  const activeServiceObj =
    activeService !== 'all'
      ? services.find((s) => s.id === activeService || s.quoteKey === activeService)
      : null;

  const whatsappBaseUrl = `https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent(
    activeServiceObj
      ? `Hello ARZU EVENT! I would like to check availability & pricing for ${activeServiceObj.title}.`
      : 'Hello ARZU EVENT! I would like to check availability & pricing for an upcoming event.'
  )}`;

  return (
    <div className="pt-16 sm:pt-20 bg-ivory-100 overflow-x-hidden">
      <SEOHead
        title={activeServiceObj ? `${activeServiceObj.title} | ARZU EVENT` : 'Event Services | ARZU EVENT'}
        description="Explore ARZU EVENT's three focused event services: Corporate Events & MICE, Luxury & Destination Weddings, and Private & Social Celebrations across Kolkata and India."
        keywords="corporate events MICE, luxury wedding planner Kolkata, destination wedding Udaipur Goa, social celebrations party planner"
        canonicalPath="/services"
        image="/assets/hero-party.jpg"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'Service',
          serviceType: 'Corporate, Wedding & Social Event Management',
          provider: {
            '@type': 'EventPlanner',
            name: companyInfo.name,
            url: 'https://arzuevent.com'
          },
          areaServed: 'India'
        }}
      />

      {/* 1. FOCUSED HERO HEADER WITH DUAL HIGH-INTENT CTAs */}
      <section className="relative bg-charcoal-950 text-white overflow-hidden rounded-b-[2.5rem] sm:rounded-b-[3.5rem] border-b border-gold-400/25 shadow-2xl">
        <picture className="absolute inset-0 block w-full h-full">
          <source srcSet="/assets/hero-party.webp" type="image/webp" />
          <img
            src="/assets/hero-party.jpg"
            alt="ARZU EVENT corporate, wedding, and social event planning"
            fetchPriority="high"
            decoding="async"
            className="w-full h-full object-cover opacity-100 brightness-105 contrast-105 saturate-110 animate-ken-burns"
          />
        </picture>
        <CelebrationCanvas mode="confetti" />
        <div className="absolute inset-0 bg-gradient-to-b from-black/40 via-transparent to-black/65 pointer-events-none z-[1]" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(14,13,12,0.75)_0%,rgba(14,13,12,0.48)_48%,rgba(14,13,12,0.12)_82%)] pointer-events-none z-[1]" />

        <div className="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 text-center animate-fadeUp">
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-gold-400/40 bg-black/55 backdrop-blur-md mb-5">
            <Sparkles className="w-3.5 h-3.5 text-gold-300" />
            <span className="text-[11px] uppercase tracking-[0.28em] text-gold-200 font-bold">
              {activeServiceObj ? activeServiceObj.badge : 'Our 3 Core Services'}
            </span>
          </div>

          <h1 className="font-serif text-3xl sm:text-5xl md:text-6xl font-bold text-white leading-[1.14] mb-4">
            {activeServiceObj ? (
              <>
                {activeServiceObj.title}
              </>
            ) : (
              <>
                Focused on{' '}
                <span className="text-transparent bg-clip-text bg-gradient-to-r from-sky-200 via-blue-300 to-cyan-200 italic font-semibold">Corporate, Wedding &amp; Social</span>
              </>
            )}
          </h1>

          <p className="text-slate-200 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed font-light mb-8">
            {activeServiceObj
              ? activeServiceObj.shortDesc
              : 'Three dedicated event verticals delivered with complete end-to-end planning, transparent budgeting, and seamless on-site execution.'}
          </p>

          {/* Dual High-Intent CTAs: Check Availability & Pricing + WhatsApp Us */}
          <div className="flex flex-col sm:flex-row items-center justify-center gap-3.5 mb-8">
            {onOpenQuote ? (
              <button
                onClick={() => onOpenQuote(activeServiceObj ? activeServiceObj.quoteKey : '')}
                className="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-widest transition-all shadow-xl border border-sky-300/40 flex items-center justify-center gap-2"
              >
                <span>Check Availability &amp; Pricing</span>
                <ArrowUpRight className="w-4 h-4" />
              </button>
            ) : (
              <Link
                to="/contact"
                className="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 text-white font-bold text-xs uppercase tracking-widest flex items-center justify-center gap-2 border border-sky-300/40 shadow-xl"
              >
                <span>Check Availability &amp; Pricing</span>
                <ArrowUpRight className="w-4 h-4" />
              </Link>
            )}

            <a
              href={whatsappBaseUrl}
              target="_blank"
              rel="noopener noreferrer"
              className="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs uppercase tracking-widest border border-emerald-400/40 shadow-xl transition-all flex items-center justify-center gap-2"
            >
              <MessageCircle className="w-4 h-4" />
              <span>WhatsApp Us</span>
            </a>
          </div>

          {/* Clarity Strip */}
          <div className="inline-flex flex-wrap items-center justify-center gap-x-6 gap-y-2 px-5 py-2.5 rounded-2xl bg-black/45 border border-white/15 backdrop-blur-md text-[11px] font-medium text-slate-200">
            <span className="flex items-center gap-1.5">
              <Layers className="w-3.5 h-3.5 text-gold-300" />
              <span>End-to-End Execution</span>
            </span>
            <span className="flex items-center gap-1.5">
              <ShieldCheck className="w-3.5 h-3.5 text-gold-300" />
              <span>Itemized Transparent Pricing</span>
            </span>
            <span className="flex items-center gap-1.5">
              <Clock className="w-3.5 h-3.5 text-gold-300" />
              <span>Dedicated Show Calling</span>
            </span>
          </div>
        </div>
      </section>

      {/* 2. CORE SERVICES WITH FOCUSED SERVICE SWITCHER */}
      <section id="core-services" className="py-16 sm:py-20 bg-ivory-100">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

          <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-6 pb-8 mb-10 border-b border-champagne-300">
            <div className="max-w-2xl">
              <span className="text-xs uppercase tracking-[0.28em] text-gold-700 font-bold block mb-2">
                What We Deliver
              </span>
              <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950 leading-tight">
                {activeServiceObj ? activeServiceObj.title : 'Three Dedicated Event Verticals'}
              </h2>
              <p className="text-charcoal-700 text-sm mt-2 leading-relaxed">
                Select a service below to inspect deliverables, real event proof, and direct pricing availability.
              </p>
            </div>

            {/* Interactive Focused Switcher */}
            <div className="flex overflow-x-auto no-scrollbar sm:flex-wrap items-center gap-2 -mx-4 px-4 sm:mx-0 sm:px-0 pb-1 sm:pb-0 shrink-0">
              <button
                onClick={() => setActiveService('all')}
                className={`shrink-0 px-4 py-2 rounded-full text-xs font-bold tracking-wide whitespace-nowrap transition-all ${
                  activeService === 'all'
                    ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20'
                    : 'bg-white text-charcoal-800 hover:text-blue-700 border border-blue-200'
                }`}
              >
                All Services ({services.length})
              </button>
              {services.map((s) => (
                <button
                  key={s.id}
                  onClick={() => setActiveService(s.id)}
                  className={`shrink-0 px-4 py-2 rounded-full text-xs font-bold tracking-wide whitespace-nowrap transition-all ${
                    activeService === s.id
                      ? 'bg-blue-600 text-white shadow-md shadow-blue-600/20'
                      : 'bg-white text-charcoal-800 hover:text-blue-700 border border-blue-200'
                  }`}
                >
                  {s.badge || s.title}
                </button>
              ))}
            </div>
          </div>

          <div className={visibleServices.length === 1 ? 'max-w-3xl mx-auto' : 'grid grid-cols-1 lg:grid-cols-3 gap-7'}>
            {visibleServices.map((service) => {
              const serviceNum = String(services.findIndex((s) => s.id === service.id) + 1).padStart(2, '0');
              const svcWhatsApp = `https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent(
                `Hello ARZU EVENT! I would like to check availability & pricing for ${service.title}.`
              )}`;
              return (
                <article
                  key={service.id}
                  id={service.id}
                  className="scroll-mt-28 group bg-white rounded-3xl overflow-hidden border border-champagne-300/90 shadow-sm hover:shadow-xl hover:border-gold-400 transition-all duration-300 flex flex-col justify-between"
                >
                  <div>
                    <div className="relative aspect-[16/10] overflow-hidden bg-charcoal-950">
                      <img
                        src={service.heroImage}
                        alt={service.title}
                        loading="lazy"
                        decoding="async"
                        onError={(e) => {
                          e.target.src = 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1400&q=80';
                        }}
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                      />
                      <div className="absolute inset-0 bg-gradient-to-t from-charcoal-950/80 via-charcoal-950/20 to-transparent" />
                      <div className="absolute top-4 left-4 right-4 flex items-center justify-between gap-2">
                        <span className="px-3.5 py-1 rounded-full bg-white/95 backdrop-blur-md border border-blue-200 text-blue-700 text-[10px] font-bold uppercase tracking-widest shadow-sm">
                          {service.badge}
                        </span>
                        <span className="w-8 h-8 rounded-full bg-blue-600 text-white text-xs font-extrabold flex items-center justify-center shadow-sm">
                          {serviceNum}
                        </span>
                      </div>
                      <p className="absolute bottom-3.5 left-5 right-5 text-xs font-semibold text-gold-200 tracking-wide">
                        {service.subtitle}
                      </p>
                    </div>

                    <div className="p-6 sm:p-7">
                      <h3 className="font-serif text-2xl font-bold text-charcoal-950 group-hover:text-gold-700 transition-colors mb-2.5">
                        {service.title}
                      </h3>
                      <p className="text-charcoal-700 text-sm leading-relaxed mb-5">
                        {service.shortDesc}
                      </p>

                      <ul className="space-y-2.5 pt-4 border-t border-champagne-200">
                        {(service.points || []).map((pt, pIdx) => (
                          <li key={pIdx} className="flex items-start gap-2.5 text-sm leading-relaxed text-charcoal-700">
                            <CheckCircle2 className="w-4 h-4 text-gold-700 shrink-0 mt-1" />
                            <span>
                              <strong className="text-charcoal-950 font-bold">{pt.lead}:</strong> {pt.detail}
                            </span>
                          </li>
                        ))}
                      </ul>
                    </div>
                  </div>

                  {/* Direct Action Row: Check Availability & Pricing + WhatsApp */}
                  <div className="px-6 sm:px-7 pb-6 pt-2 flex items-center gap-2.5">
                    {onOpenQuote ? (
                      <button
                        onClick={() => onOpenQuote(service.quoteKey || service.id)}
                        className="flex-1 py-3.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md flex items-center justify-center gap-1.5"
                      >
                        <span>Check Availability</span>
                        <ArrowUpRight className="w-4 h-4" />
                      </button>
                    ) : (
                      <Link
                        to={`/contact?service=${service.quoteKey || service.id}`}
                        className="flex-1 py-3.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md flex items-center justify-center gap-1.5"
                      >
                        <span>Check Availability</span>
                        <ArrowUpRight className="w-4 h-4" />
                      </Link>
                    )}

                    <a
                      href={svcWhatsApp}
                      target="_blank"
                      rel="noopener noreferrer"
                      aria-label={`WhatsApp about ${service.title}`}
                      className="px-3.5 py-3.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-300 transition-all flex items-center justify-center gap-1.5 text-xs font-bold"
                    >
                      <MessageCircle className="w-4 h-4" />
                      <span className="hidden sm:inline">WhatsApp</span>
                    </a>
                  </div>
                </article>
              );
            })}
          </div>
        </div>
      </section>

      {/* 2.25 REAL EXECUTION PROOF (Matched Photos & 4K Films from Portfolio DB) */}
      {matchingProjects.length > 0 && (
        <section className="py-14 sm:py-16 bg-white border-t border-champagne-200">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
              <div>
                <span className="text-[11px] uppercase tracking-[0.25em] text-gold-700 font-bold block mb-1">
                  Real Work &amp; Video Proof
                </span>
                <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950">
                  {activeServiceObj ? `Recent ${activeServiceObj.badge} Productions` : 'Featured Event Productions'}
                </h2>
              </div>
              <Link
                to="/gallery"
                className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-gold-700 hover:text-charcoal-950 transition-colors"
              >
                <span>View Full Gallery</span>
                <ArrowUpRight className="w-4 h-4" />
              </Link>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              {matchingProjects.map((item) => {
                const coverImg = item.cover_image || item.thumbnail || item.url;
                const ytId = item.youtube_id || item.youtubeId;
                return (
                  <div
                    key={item.id}
                    className="group rounded-3xl overflow-hidden border border-champagne-300 bg-ivory-50 hover:border-gold-500 transition-all shadow-sm"
                  >
                    <div className="relative aspect-[16/10] bg-charcoal-950 overflow-hidden">
                      <img
                        src={coverImg}
                        alt={item.title}
                        loading="lazy"
                        decoding="async"
                        onError={(e) => {
                          e.target.src = 'https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1000&q=80';
                        }}
                        className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
                      />
                      <div className="absolute inset-0 bg-gradient-to-t from-charcoal-950/85 via-charcoal-950/20 to-transparent" />
                      {item.type === 'video' && ytId && (
                        <button
                          onClick={() => setSelectedVideo({ id: ytId, title: item.title })}
                          aria-label={`Play Video: ${item.title}`}
                          className="absolute inset-0 m-auto w-12 h-12 rounded-full bg-gold-300 text-charcoal-950 flex items-center justify-center shadow-xl hover:scale-110 transition-transform"
                        >
                          <Play className="w-5 h-5 fill-charcoal-950 ml-0.5" />
                        </button>
                      )}
                      <span className="absolute top-3 left-3 text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 bg-white/95 text-charcoal-950 rounded-full">
                        {item.category}
                      </span>
                      <div className="absolute bottom-3 left-4 right-4">
                        <h3 className="font-serif text-base font-bold text-white leading-snug">{item.title}</h3>
                        <p className="text-[11px] text-slate-300 truncate">{item.venue}</p>
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </section>
      )}

      {/* 2.5 CORPORATE & CLIENT LOGOS */}
      {brands.length > 0 && (
        <section className="py-12 sm:py-14 bg-ivory-50 border-t border-champagne-200">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div className="text-center max-w-2xl mx-auto mb-8">
              <span className="text-[11px] uppercase tracking-[0.25em] text-gold-700 font-bold block mb-1.5">
                Proven Enterprise Trust
              </span>
              <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-2">
                Our Satisfied Premium Clients
              </h2>
              <p className="text-xs sm:text-sm text-charcoal-700">
                Trusted by leading cement, steel, technology, and corporate brands across India for high-impact events.
              </p>
            </div>

            <div className="flex overflow-x-auto no-scrollbar snap-x gap-3 -mx-4 px-4 pb-2 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-5 md:gap-4">
              {brands.map((b) => (
                <div key={b.id || b.brand_name} className="w-[46%] min-w-[148px] shrink-0 snap-start md:w-auto md:min-w-0">
                  <BrandSealCard brand={b} />
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* 3. HOW YOU CAN BOOK US (3 Simple, Clear Engagement Models) */}
      <section id="planning-models" className="relative bg-gradient-to-b from-sky-50 via-blue-50/90 to-indigo-50/60 text-slate-900 py-16 sm:py-20 overflow-hidden border-y border-blue-200">
        <div className="absolute inset-0 bg-editorial-grid opacity-80 pointer-events-none" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(59,130,246,0.12),transparent_65%)] pointer-events-none" />

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="text-center max-w-2xl mx-auto mb-12">
            <span className="text-xs uppercase tracking-[0.28em] text-blue-700 font-bold block mb-2">
              How We Work With You
            </span>
            <h2 className="font-serif text-3xl sm:text-4xl font-bold text-slate-900 mb-3">
              3 Simple Ways to Book ARZU EVENT
            </h2>
            <p className="text-slate-600 text-sm leading-relaxed">
              Hire us for complete A-to-Z planning, custom styling &amp; design, or smooth day-of coordination.
            </p>
          </div>

          <div className="flex items-center justify-between lg:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Engagement Models</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 pt-4 -mx-4 px-4 lg:mx-0 lg:px-0 lg:pb-0 lg:pt-0 lg:grid lg:grid-cols-3 lg:gap-6 no-scrollbar">
            {packages.map((pkg, idx) => (
              <div
                key={idx}
                className={`w-[85%] max-w-[350px] shrink-0 snap-center lg:w-auto lg:max-w-none dark-stage-card rounded-3xl p-5 sm:p-8 flex flex-col justify-between relative ${
                  pkg.popular ? 'ring-2 ring-blue-500/60' : ''
                }`}
              >
                {pkg.popular && (
                  <span className="absolute -top-3 left-1/2 -translate-x-1/2 px-4 py-0.5 bg-blue-600 text-white text-[10px] font-extrabold uppercase tracking-widest rounded-full shadow-md">
                    Most Popular
                  </span>
                )}

                <div>
                  <span className="text-[10px] uppercase tracking-[0.22em] text-blue-700 font-bold block mb-1">
                    0{idx + 1} • {pkg.subtitle}
                  </span>
                  <h3 className="font-serif text-2xl font-bold text-slate-900 mb-2">{pkg.title}</h3>
                  <p className="text-slate-600 text-xs sm:text-sm leading-relaxed mb-5">{pkg.desc}</p>

                  <ul className="divide-y divide-blue-100 mb-6">
                    {pkg.highlights.slice(0, 4).map((h, hIdx) => (
                      <li key={hIdx} className="py-2.5 flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                        <CheckCircle2 className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                        <span>{h}</span>
                      </li>
                    ))}
                  </ul>
                </div>

                <div className="pt-4 border-t border-blue-100">
                  <p className="text-[11px] text-slate-600 mb-4">
                    <span className="text-blue-700 font-bold">Ideal for:</span> {pkg.recommendedFor}
                  </p>
                  {onOpenQuote ? (
                    <button
                      onClick={() => onOpenQuote(activeServiceObj ? activeServiceObj.quoteKey : '')}
                      className={`w-full py-3 rounded-xl text-xs font-bold uppercase tracking-widest transition-all flex items-center justify-center gap-2 ${
                        pkg.popular
                          ? 'bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white shadow-lg'
                          : 'bg-blue-50 hover:bg-blue-600 text-blue-800 hover:text-white border border-blue-200'
                      }`}
                    >
                      <span>Check Availability &amp; Prices</span>
                      <ArrowUpRight className="w-4 h-4" />
                    </button>
                  ) : (
                    <Link
                      to="/contact"
                      className={`w-full py-3 rounded-xl text-xs font-bold uppercase tracking-widest transition-all flex items-center justify-center gap-2 ${
                        pkg.popular
                          ? 'bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white shadow-lg'
                          : 'bg-blue-50 hover:bg-blue-600 text-blue-800 hover:text-white border border-blue-200'
                      }`}
                    >
                      <span>Check Availability &amp; Prices</span>
                      <ArrowUpRight className="w-4 h-4" />
                    </Link>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* 3.5 SERVICE FAQs ACCORDION RIGHT ON THE SERVICES PAGE */}
      {faqs.length > 0 && (
        <section className="py-16 sm:py-20 bg-ivory-100">
          <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div className="text-center mb-10">
              <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-50 border border-gold-300 text-gold-800 text-xs uppercase font-bold mb-2">
                <HelpCircle className="w-3.5 h-3.5 text-gold-700" />
                <span>Common Questions</span>
              </div>
              <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950 mb-2">
                Before You Book — Quick Answers
              </h2>
              <p className="text-charcoal-700 text-xs sm:text-sm">
                Everything clients ask about timelines, destination travel, transparent budgets, and Plan B safety.
              </p>
            </div>

            <div className="space-y-3">
              {faqs.map((faq, index) => {
                const isOpen = openFaq === index;
                return (
                  <div
                    key={index}
                    className="luxury-card rounded-2xl border border-champagne-200 overflow-hidden transition-all duration-300 shadow-sm bg-white"
                  >
                    <button
                      onClick={() => setOpenFaq(isOpen ? null : index)}
                      aria-expanded={isOpen}
                      className="w-full text-left p-5 flex items-center justify-between gap-4 hover:text-gold-700 transition-colors"
                    >
                      <span className="font-serif text-sm sm:text-base font-bold text-charcoal-950">
                        {faq.q}
                      </span>
                      <div className="w-7 h-7 rounded-full bg-ivory-100 flex items-center justify-center shrink-0 border border-champagne-300 text-charcoal-800">
                        {isOpen ? <ChevronUp className="w-4 h-4 text-gold-700" /> : <ChevronDown className="w-4 h-4" />}
                      </div>
                    </button>

                    {isOpen && (
                      <div className="px-5 pb-5 text-xs sm:text-sm text-charcoal-800 leading-relaxed border-t border-champagne-200 pt-3 animate-fadeIn">
                        {faq.a}
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          </div>
        </section>
      )}

      {/* 3.75 CONNECTED JOURNEY BRIDGE */}
      <JourneyBridge current="services" />

      {/* 4. READY TO WORK WITH US? BANNER */}
      <ReadyCtaBanner onOpenQuote={onOpenQuote} />

      {selectedVideo && (
        <VideoModal
          videoId={selectedVideo.id}
          title={selectedVideo.title}
          onClose={() => setSelectedVideo(null)}
        />
      )}
    </div>
  );
}
