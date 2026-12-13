import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import {
  Sparkles,
  ArrowRight,
  ArrowUpRight,
  ShieldCheck,
  HeartHandshake,
  Play,
  Star,
  CheckCircle2,
  Building2,
  Heart,
  Cpu,
  Image as ImageIcon
} from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import { fetchBrands, fetchProjects, fetchReviews } from '../api/client';
import VideoModal from '../components/common/VideoModal';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
import { BrandSealCard } from '../components/common/BrandSealCard';
import CelebrationCanvas from '../components/common/CelebrationCanvas';
import JourneyBridge from '../components/common/JourneyBridge';
import SEOHead from '../components/common/SEOHead';

export default function HomePage({ onOpenQuote }) {
  const { companyInfo, homeContent, services, workProcess, serviceMatrix, aboutContent } = useSiteData();
  const leaderNames =
    Array.isArray(aboutContent?.leaders) && aboutContent.leaders.length > 0
      ? aboutContent.leaders.map((l) => l.name).join(' & ')
      : 'Alauddin Sk & Sabana Azmi';
  const HERO_SCENES = Array.isArray(homeContent.heroScenes) && homeContent.heroScenes.length > 0
    ? homeContent.heroScenes
    : [];
  const [selectedVideo, setSelectedVideo] = useState(null);
  const [brands, setBrands] = useState([]);
  const [featuredMedia, setFeaturedMedia] = useState([]);
  const [reviews, setReviews] = useState([]);
  const [activeScene, setActiveScene] = useState(0);
  const safeActiveScene = HERO_SCENES.length > 0 ? activeScene % HERO_SCENES.length : 0;

  useEffect(() => {
    if (HERO_SCENES.length <= 1) return;
    const interval = setInterval(() => {
      setActiveScene((prev) => (prev + 1) % HERO_SCENES.length);
    }, 5500);
    return () => clearInterval(interval);
  }, [HERO_SCENES.length]);

  useEffect(() => {
    Promise.all([fetchBrands(), fetchProjects('all', 'all'), fetchReviews()]).then(
      ([brandData, projectData, reviewData]) => {
        setBrands(brandData);
        const featured = projectData.filter((p) => Number(p.featured) === 1 || p.featured === true);
        setFeaturedMedia((featured.length > 0 ? featured : projectData).slice(0, 4));
        setReviews(reviewData.slice(0, 3));
      }
    );
  }, []);

  const matrixIcons = {
    corporate: Building2,
    weddings: Heart,
    production: Cpu
  };

  return (
    <div className="pt-16 sm:pt-20 bg-ivory-100 overflow-x-hidden">
      <SEOHead
        title="ARZU EVENT | Luxury Weddings & Corporate Events"
        description="Premier event management company in Kolkata & across India crafting luxury destination weddings, corporate summits, product launches, and private galas."
        keywords="ARZU EVENT, luxury event management India, wedding planner Kolkata, destination wedding Udaipur Goa, corporate events MICE, turnkey event production"
        canonicalPath="/"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'WebSite',
          name: 'ARZU EVENT',
          url: 'https://arzuevent.com/'
        }}
      />
      
      {/* 1. HERO SECTION: Bright, Vibrant Live Celebration Motion (Pataka Pyro, Indian Band Party & Gala Stage + Live Spark/Confetti Canvas) */}
      <section className="relative min-h-[76vh] sm:min-h-[90vh] flex items-center justify-center overflow-hidden bg-charcoal-950 pt-10 pb-24 sm:py-20 text-center">
        {HERO_SCENES.map((scene, idx) => {
          const hasWebpTwin =
            typeof scene.webp === 'string' &&
            scene.webp.toLowerCase().endsWith('.webp') &&
            typeof scene.src === 'string' &&
            scene.webp === scene.src.replace(/\.(jpg|jpeg|png)$/i, '.webp');
          return (
          <div
            key={`${scene.src}-${idx}`}
            aria-hidden={safeActiveScene !== idx}
            className={`absolute inset-0 transition-opacity duration-1000 ease-in-out ${
              safeActiveScene === idx ? 'opacity-100 z-0' : 'opacity-0 z-0 pointer-events-none'
            }`}
          >
            <picture className="block w-full h-full">
              {hasWebpTwin && <source srcSet={scene.webp} type="image/webp" />}
              <img
                src={scene.src}
                alt={scene.alt || scene.label || 'ARZU EVENT showcase'}
                fetchPriority={idx === 0 ? 'high' : 'low'}
                loading="eager"
                decoding="async"
                className="w-full h-full object-cover animate-ken-burns brightness-105 contrast-105 saturate-110"
              />
            </picture>
          </div>
          );
        })}

        {/* Scene-aware 60fps overlay: Pyro only on Pataka scene, Petals on Baraat, Confetti on Concert, None on Corporate */}
        <CelebrationCanvas mode={HERO_SCENES[safeActiveScene]?.effect || 'none'} />

        {/* Subtle warm framing vignette ONLY at edges & behind center typography so celebrations shine brightly */}
        <div className="absolute inset-0 bg-gradient-to-b from-black/35 via-transparent to-black/55 pointer-events-none z-[1]" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(14,13,12,0.72)_0%,rgba(14,13,12,0.45)_42%,rgba(14,13,12,0.08)_78%)] pointer-events-none z-[1]" />

        <div className="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center animate-fadeUp">
          
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-gold-400/40 bg-black/50 backdrop-blur-md mb-4 sm:mb-6 shadow-xl">
            <Sparkles className="w-3.5 h-3.5 text-gold-300" />
            <span className="text-[11px] uppercase tracking-[0.3em] text-gold-200 font-bold">
              {companyInfo.tagline}
            </span>
          </div>

          <h1 className="font-serif text-3xl sm:text-6xl md:text-7xl font-bold tracking-tight text-white mb-4 sm:mb-6 leading-[1.12] drop-shadow-2xl">
            {homeContent.heroTitlePrefix}{' '}
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-sky-200 via-blue-300 to-cyan-200 italic font-semibold">
              {homeContent.heroTitleHighlight}
            </span>
          </h1>

          <p className="text-sm sm:text-lg text-slate-200 max-w-2xl mx-auto mb-7 sm:mb-10 leading-relaxed font-light drop-shadow-md">
            {homeContent.heroSubtitle}
          </p>

          <div className="flex flex-col sm:flex-row items-center justify-center gap-4">
            {onOpenQuote ? (
              <button
                onClick={() => onOpenQuote('')}
                className="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-widest transition-all duration-300 shadow-xl shadow-blue-900/30 hover:scale-[1.02] flex items-center justify-center gap-2 border border-sky-300/40"
              >
                <span>Let’s Talk</span>
                <ArrowUpRight className="w-4 h-4 text-white" />
              </button>
            ) : (
              <Link
                to="/contact"
                className="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 text-white font-bold text-xs uppercase tracking-widest flex items-center justify-center gap-2 border border-sky-300/40 shadow-xl"
              >
                <span>Let’s Talk</span>
                <ArrowUpRight className="w-4 h-4" />
              </Link>
            )}

            <Link
              to="/gallery"
              className="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-white/15 hover:bg-white/25 text-white font-bold text-xs tracking-wider uppercase transition-all duration-300 flex items-center justify-center gap-2 backdrop-blur-md border border-sky-200/40 hover:border-sky-200 shadow-lg"
            >
              <span>Explore Gallery</span>
              <ArrowRight className="w-4 h-4 text-sky-200" />
            </Link>
          </div>

        </div>

        {/* Live Scene Reel Indicator */}
        {HERO_SCENES.length > 0 && (
        <div className="absolute bottom-4 sm:bottom-5 left-1/2 -translate-x-1/2 z-10 flex items-center gap-0.5 px-3 py-0.5 sm:py-1 rounded-full bg-black/60 backdrop-blur-md border border-white/15 max-w-[calc(100%-2rem)]">
          {HERO_SCENES.map((scene, idx) => (
            <button
              key={`${scene.label}-${idx}`}
              onClick={() => setActiveScene(idx)}
              aria-label={scene.label || `Slide ${idx + 1}`}
              className="px-1.5 py-2.5 flex items-center justify-center"
            >
              <span
                className={`h-1.5 rounded-full transition-all duration-300 block ${
                  safeActiveScene === idx ? 'w-7 bg-gold-300' : 'w-2 bg-white/35 hover:bg-white/60'
                }`}
              />
            </button>
          ))}
          <span className="hidden sm:inline text-[10px] uppercase tracking-widest text-gold-200 font-semibold ml-1.5 truncate">
            {HERO_SCENES[safeActiveScene]?.label}
          </span>
        </div>
        )}
      </section>

      {/* 2. THE ONE STRONG STATS SECTION */}
      <section className="bg-gradient-to-r from-white via-blue-50/80 to-sky-50 border-y border-blue-200 py-5 sm:py-8 relative shadow-xs">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-6 text-center">
            <div className="bg-white/85 rounded-2xl p-3 border border-blue-100 sm:bg-transparent sm:border-0 sm:p-0">
              <p className="font-serif text-2xl sm:text-4xl font-bold gold-gradient-text">
                {companyInfo.experienceYears}
              </p>
              <p className="text-[10px] sm:text-[11px] uppercase tracking-widest text-slate-600 font-bold mt-1">
                Years of Excellence
              </p>
            </div>
            <div className="bg-white/85 rounded-2xl p-3 border border-blue-100 sm:bg-transparent sm:border-0 sm:p-0">
              <p className="font-serif text-2xl sm:text-4xl font-bold gold-gradient-text">
                {companyInfo.eventsOrganized}
              </p>
              <p className="text-[10px] sm:text-[11px] uppercase tracking-widest text-slate-600 font-bold mt-1">
                Celebrations Executed
              </p>
            </div>
            <div className="bg-white/85 rounded-2xl p-3 border border-blue-100 sm:bg-transparent sm:border-0 sm:p-0">
              <p className="font-serif text-2xl sm:text-4xl font-bold gold-gradient-text">
                {companyInfo.partnerVenues}
              </p>
              <p className="text-[10px] sm:text-[11px] uppercase tracking-widest text-slate-600 font-bold mt-1">
                Partner 5-Star Venues
              </p>
            </div>
            <div className="bg-white/85 rounded-2xl p-3 border border-blue-100 sm:bg-transparent sm:border-0 sm:p-0">
              <p className="font-serif text-2xl sm:text-4xl font-bold gold-gradient-text">
                {companyInfo.clientSatisfaction}
              </p>
              <p className="text-[10px] sm:text-[11px] uppercase tracking-widest text-slate-600 font-bold mt-1">
                Client Delight Rate
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* 2.15 QUICK-JUMP NAV FOR BUSY VISITORS */}
      <section className="bg-sky-50/75 border-b border-blue-200/70 py-3">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <span className="text-[10px] sm:text-[11px] uppercase tracking-[0.22em] text-blue-700 font-bold text-center sm:text-left">
            Quick Guide • Short on Time?
          </span>
          <div className="flex overflow-x-auto no-scrollbar sm:flex-wrap sm:justify-end gap-2 -mx-4 px-4 sm:mx-0 sm:px-0 pb-0.5 sm:pb-0">
            {[
              { label: 'Services & Packages', to: '/services' },
              { label: 'Photo & Video Gallery', to: '/gallery' },
              { label: 'Process & FAQs', to: '/process-faq' },
              { label: 'Founders & Story (Est. 2016)', to: '/about' },
              { label: 'Get Quote & Map', to: '/contact' }
            ].map((q) => (
              <Link
                key={q.to}
                to={q.to}
                className="shrink-0 inline-flex items-center gap-1 px-3.5 py-1.5 rounded-full bg-white hover:bg-blue-600 text-slate-800 hover:text-white border border-blue-200 text-xs font-semibold shadow-xs transition-all whitespace-nowrap"
              >
                <span>{q.label}</span>
                <ArrowUpRight className="w-3 h-3 opacity-75" />
              </Link>
            ))}
          </div>
        </div>
      </section>

      {/* 2.5 CORPORATE & CLIENT LOGOS STRIP ("With Whom We Have Worked") */}
      {brands.length > 0 && (
        <section className="bg-white border-b border-champagne-200 py-5 sm:py-7">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div className="flex flex-col md:flex-row md:items-center justify-between gap-3.5 sm:gap-5">
              <div className="flex items-center justify-between md:block shrink-0">
                <div>
                  <span className="text-[10px] uppercase tracking-[0.25em] text-gold-700 font-bold block">Trusted Heritage</span>
                  <p className="font-serif text-sm font-bold text-charcoal-950">With Whom We Have Collaborated</p>
                </div>
                <span className="md:hidden text-[10px] font-bold text-blue-600">Swipe →</span>
              </div>
              <div className="flex overflow-x-auto no-scrollbar sm:flex-wrap sm:justify-center gap-2.5 sm:gap-4 -mx-4 px-4 sm:mx-0 sm:px-0 pb-0.5 sm:pb-0">
                {brands.map((b) => (
                  <div key={b.id} className="shrink-0">
                    <BrandSealCard brand={b} compact />
                  </div>
                ))}
              </div>
            </div>
          </div>
        </section>
      )}

      {/* 3. CORE SERVICES ("Events We Create") */}
      <section className="py-16 sm:py-20 relative overflow-hidden bg-ivory-100">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          
          <div className="text-center max-w-2xl mx-auto mb-12">
            <span className="text-xs uppercase tracking-[0.28em] text-gold-700 font-bold block mb-2">
              What We Curate
            </span>
            <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950 mb-3">
              Events We Create
            </h2>
            <p className="text-charcoal-800 text-sm leading-relaxed">
              Tailored event disciplines engineered with production mastery, real-venue precision, and personal warmth.
            </p>
          </div>

          <div className="flex items-center justify-between lg:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Swipe Disciplines</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-4 px-4 lg:mx-0 lg:px-0 lg:pb-0 lg:grid lg:grid-cols-3 lg:gap-6 no-scrollbar">
            {services.map((service) => (
              <div 
                key={service.id} 
                className="w-[84%] max-w-[340px] shrink-0 snap-center lg:w-auto lg:max-w-none group luxury-card luxury-card-hover rounded-3xl overflow-hidden flex flex-col justify-between"
              >
                <div>
                  <div className="relative h-60 overflow-hidden bg-charcoal-950">
                    <img 
                      src={service.heroImage} 
                      alt={service.title} 
                      loading="lazy"
                      decoding="async"
                      onError={(e) => {
                        e.target.src = "https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80";
                      }}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" 
                    />
                    <div className="absolute inset-0 bg-gradient-to-t from-charcoal-950/75 via-transparent to-transparent" />
                    <span className="absolute bottom-3.5 left-4 text-[10px] font-bold uppercase tracking-widest px-3 py-1 bg-white/95 text-blue-700 border border-blue-200 rounded-full shadow-sm backdrop-blur-md">
                      {service.badge}
                    </span>
                  </div>

                  <div className="p-6">
                    <h3 className="font-serif text-xl font-bold text-charcoal-950 group-hover:text-gold-700 transition-colors mb-2">
                      {service.title}
                    </h3>
                    <p className="text-charcoal-800 text-xs sm:text-sm leading-relaxed mb-5 font-normal">
                      {service.shortDesc}
                    </p>

                    <div className="space-y-2 mb-4 pt-3 border-t border-champagne-200/80">
                      {service.features.slice(0, 3).map((f, idx) => (
                        <div key={idx} className="flex items-center gap-2 text-xs text-charcoal-800 font-medium">
                          <CheckCircle2 className="w-3.5 h-3.5 text-gold-700 shrink-0" />
                          <span>{f}</span>
                        </div>
                      ))}
                    </div>
                  </div>
                </div>

                <div className="p-6 pt-0 flex items-center justify-between">
                  <Link 
                    to={`/services#${service.id}`}
                    className="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-gold-700 hover:text-charcoal-950 transition-colors"
                  >
                    <span>Explore Scope</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </Link>
                  {onOpenQuote && (
                    <button
                      onClick={() => onOpenQuote(service.quoteKey || service.id)}
                      className="inline-flex items-center gap-1 text-[11px] font-bold uppercase tracking-wider px-3.5 py-1.5 rounded-xl bg-sky-50 hover:bg-blue-600 text-blue-800 hover:text-white border border-blue-200 transition-all"
                    >
                      <span>Get Quote</span>
                      <ArrowUpRight className="w-3 h-3" />
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>

          <div className="text-center mt-10">
            <Link
              to="/services"
              className="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-white border border-champagne-300 hover:border-gold-500 text-charcoal-950 text-xs font-bold uppercase tracking-wider shadow-sm transition-all"
            >
              <span>Explore All Disciplines &amp; Deliverables</span>
              <ArrowUpRight className="w-4 h-4 text-gold-700" />
            </Link>
          </div>

        </div>
      </section>

      {/* 4. SIGNATURE WORK / FEATURED PORTFOLIO (Live from PHP DB) */}
      <section className="py-16 sm:py-20 bg-white border-t border-champagne-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          
          <div className="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
            <div>
              <span className="text-xs uppercase tracking-[0.28em] text-gold-700 font-bold block mb-1.5">
                Gallery Highlights
              </span>
              <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950">
                Recent Masterpieces &amp; Clients
              </h2>
            </div>
            <Link
              to="/gallery"
              className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-sm"
            >
              <span>Open Full Gallery (Photos &amp; Videos)</span>
              <ArrowUpRight className="w-4 h-4" />
            </Link>
          </div>

          <div className="flex items-center justify-between md:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Recent Productions</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-3.5 pb-3 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-2 lg:grid-cols-4 md:gap-5 no-scrollbar">
            {featuredMedia.map((item) => {
              const coverImg = item.cover_image || item.thumbnail || item.url;
              const ytId = item.youtube_id || item.youtubeId;
              return (
                <div 
                  key={item.id} 
                  className="w-[74%] max-w-[285px] shrink-0 snap-center md:w-auto md:max-w-none group relative rounded-3xl overflow-hidden luxury-card border border-champagne-200 hover:border-gold-500 transition-all duration-300"
                >
                  <div className="aspect-[4/5] overflow-hidden relative bg-charcoal-950">
                    <img 
                      src={coverImg} 
                      alt={`${item.title} at ${item.venue}`}
                      loading="lazy"
                      decoding="async"
                      onError={(e) => {
                        e.target.src = "https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1000&q=80";
                      }}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" 
                    />
                    <div className="absolute inset-0 bg-gradient-to-t from-charcoal-950/90 via-charcoal-950/25 to-transparent" />

                    {item.type === 'video' ? (
                      <button 
                        onClick={() => setSelectedVideo({ id: ytId, title: item.title })}
                        className="absolute inset-0 m-auto w-12 h-12 rounded-full bg-gold-300 text-charcoal-950 flex items-center justify-center shadow-xl hover:scale-110 transition-transform"
                        aria-label={`Play Video: ${item.title}`}
                      >
                        <Play className="w-5 h-5 fill-charcoal-950 ml-0.5" />
                      </button>
                    ) : (
                      <Link
                        to="/gallery"
                        aria-label={`View ${item.title} in Gallery`}
                        className="absolute top-3 right-3 w-9 h-9 rounded-full bg-black/60 backdrop-blur-md text-white border border-white/20 flex items-center justify-center opacity-90 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity"
                      >
                        <ImageIcon className="w-3.5 h-3.5" />
                      </Link>
                    )}

                    <div className="absolute top-3 left-3">
                      <span className="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 bg-white/95 text-charcoal-950 rounded-full shadow-sm">
                        {item.category}
                      </span>
                    </div>

                    <div className="absolute bottom-3.5 left-3.5 right-3.5 space-y-1">
                      {item.client_name && (
                        <span className="inline-flex items-center gap-1 text-[10px] font-bold text-gold-300 bg-black/60 backdrop-blur-md px-2 py-0.5 rounded border border-gold-400/30 max-w-full truncate">
                          <Building2 className="w-3 h-3 shrink-0" />
                          <span className="truncate">{item.client_name}</span>
                        </span>
                      )}
                      <h3 className="font-serif text-base font-bold text-white leading-snug">
                        {item.title}
                      </h3>
                      <p className="text-[11px] text-slate-300 truncate">
                        {item.venue}
                      </p>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>

        </div>
      </section>

      {/* 5. WHAT WE OFFER: 3-COLUMN COMPREHENSIVE MATRIX */}
      <section className="relative bg-gradient-to-b from-sky-50 via-blue-50/90 to-indigo-50/60 text-slate-900 py-16 sm:py-20 overflow-hidden border-y border-blue-200">
        <div className="absolute inset-0 bg-editorial-grid opacity-80 pointer-events-none" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top,rgba(59,130,246,0.12),transparent_65%)] pointer-events-none" />

        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
          <div className="text-center max-w-2xl mx-auto mb-12">
            <span className="text-xs uppercase tracking-[0.28em] text-blue-700 font-bold block mb-2">
              Complete Capabilities
            </span>
            <h2 className="font-serif text-3xl sm:text-4xl font-bold text-slate-900 mb-3">
              Turnkey Event Management Matrix
            </h2>
            <p className="text-slate-600 text-sm leading-relaxed">
              Specialized teams across corporate MICE events, luxury weddings, social celebrations, and on-site execution.
            </p>
          </div>

          <div className="flex items-center justify-between lg:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Capability Matrix</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-4 px-4 lg:mx-0 lg:px-0 lg:pb-0 lg:grid lg:grid-cols-3 lg:gap-6 no-scrollbar">
            {serviceMatrix.map((col) => {
              const Icon = matrixIcons[col.id] || Sparkles;
              return (
                <div
                  key={col.id}
                  className={`w-[85%] max-w-[350px] shrink-0 snap-center lg:w-auto lg:max-w-none dark-stage-card rounded-3xl p-5 sm:p-8 flex flex-col justify-between ${
                    col.featured ? 'ring-2 ring-blue-500/45' : ''
                  }`}
                >
                  <div>
                    <div className="flex items-center justify-between gap-3 pb-4 mb-4 border-b border-blue-100">
                      <div>
                        <span className="text-[10px] uppercase tracking-[0.2em] text-blue-700 font-bold block mb-1">
                          {col.subtitle}
                        </span>
                        <h3 className="font-serif text-2xl font-bold text-slate-900">
                          {col.title}
                        </h3>
                      </div>
                      <div className="w-10 h-10 rounded-xl bg-blue-50 border border-blue-200 flex items-center justify-center shrink-0">
                        <Icon className="w-5 h-5 text-blue-600" />
                      </div>
                    </div>

                    <ul className="divide-y divide-blue-100 mb-6">
                      {col.items.slice(0, 5).map((line, lIdx) => (
                        <li key={lIdx} className="py-2.5 flex items-start gap-2.5 text-xs sm:text-sm text-slate-700">
                          <CheckCircle2 className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                          <span>{line}</span>
                        </li>
                      ))}
                    </ul>
                  </div>

                  <div className="pt-2">
                    {onOpenQuote ? (
                      <button
                        onClick={() => onOpenQuote(col.id === 'weddings' ? 'wedding' : col.id)}
                        className="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-widest transition-all shadow-md flex items-center justify-center gap-2"
                      >
                        <span>{col.ctaLabel}</span>
                        <ArrowUpRight className="w-4 h-4" />
                      </button>
                    ) : (
                      <Link
                        to={`/contact?service=${col.id}`}
                        className="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-xs uppercase tracking-widest flex items-center justify-center gap-2 shadow-md"
                      >
                        <span>{col.ctaLabel}</span>
                        <ArrowUpRight className="w-4 h-4" />
                      </Link>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* 6. HOW WE WORK (4-STEP PROCESS) */}
      <section className="py-16 sm:py-20 relative bg-ivory-100">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          
          <div className="text-center max-w-2xl mx-auto mb-12">
            <span className="text-xs uppercase tracking-[0.25em] text-gold-700 font-bold block mb-2">
              The Architecture of Perfection
            </span>
            <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950 mb-3">
              How We Bring Your Vision to Life
            </h2>
            <p className="text-charcoal-800 text-sm">
              A structured 4-step execution framework ensuring zero chaos and total peace of mind.
            </p>
          </div>

          <div className="flex items-center justify-between md:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>4-Step Execution</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-3.5 pb-3 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-2 lg:grid-cols-4 md:gap-5 no-scrollbar">
            {workProcess.map((step, idx) => (
              <div key={idx} className="w-[78%] max-w-[290px] shrink-0 snap-start md:w-auto md:max-w-none group relative luxury-card luxury-card-hover rounded-2xl p-5 sm:p-6 border border-blue-200/80">
                <span className="font-serif text-3xl sm:text-4xl font-extrabold gold-gradient-text block mb-3">
                  {step.step}
                </span>
                <h3 className="font-serif text-lg font-bold text-charcoal-950 mb-2">
                  {step.title}
                </h3>
                <p className="text-charcoal-800 text-xs sm:text-sm leading-relaxed">
                  {step.desc}
                </p>
              </div>
            ))}
          </div>

          <div className="text-center mt-9">
            <Link
              to="/process-faq"
              className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-white hover:bg-sky-50 border border-blue-200 text-blue-800 text-xs font-bold uppercase tracking-wider shadow-sm transition-all"
            >
              <span>View Full Planning Timeline &amp; FAQs</span>
              <ArrowUpRight className="w-4 h-4 text-blue-600" />
            </Link>
          </div>

        </div>
      </section>

      {/* 7. WHY CHOOSE US (PILLARS OF TRUST) */}
      <section className="py-16 sm:py-20 bg-white border-y border-champagne-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            
            <div>
              <span className="text-xs uppercase tracking-[0.25em] text-gold-700 font-bold block mb-2">
                {homeContent.trustEyebrow}
              </span>
              <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950 mb-5 leading-tight">
                {homeContent.trustTitle}
              </h2>
              <p className="text-charcoal-800 text-sm leading-relaxed mb-6">
                {homeContent.trustSubtitle}
              </p>

              <div className="space-y-4">
                {(homeContent.trustPillars || []).map((pillar, idx) => {
                  const PillarIcon = idx === 0 ? ShieldCheck : idx === 1 ? HeartHandshake : CheckCircle2;
                  return (
                    <div key={idx} className="flex items-start gap-3.5">
                      <div className="w-10 h-10 rounded-xl bg-sky-50 border border-blue-200 flex items-center justify-center shrink-0">
                        <PillarIcon className="w-5 h-5 text-blue-600" />
                      </div>
                      <div>
                        <h3 className="font-serif text-base font-bold text-charcoal-950 mb-0.5">{pillar.title}</h3>
                        <p className="text-charcoal-800 text-xs sm:text-sm leading-relaxed">{pillar.desc}</p>
                      </div>
                    </div>
                  );
                })}
              </div>

              {/* Compact Leadership & Heritage Bridge to About Page */}
              <div className="mt-7 p-4 sm:p-5 rounded-2xl bg-sky-50/80 border border-blue-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div className="min-w-0">
                  <span className="text-[10px] uppercase tracking-[0.2em] font-bold text-blue-700 block">
                    {aboutContent?.heroEyebrow || 'Established in 2016 • Kolkata HQ'}
                  </span>
                  <p className="font-serif text-base font-bold text-charcoal-950 mt-0.5">
                    Led by {leaderNames}
                  </p>
                  <p className="text-xs text-charcoal-700">
                    {aboutContent?.guaranteeDesc || 'Hospitality-trained directors delivering celebrations across India.'}
                  </p>
                </div>
                <Link
                  to="/about"
                  className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm shrink-0 self-start sm:self-center transition-colors"
                >
                  <span>About Us</span>
                  <ArrowUpRight className="w-3.5 h-3.5" />
                </Link>
              </div>
            </div>

            <div className="relative">
              <div className="aspect-[4/3] rounded-3xl overflow-hidden shadow-xl border border-blue-200 bg-sky-100">
                <img 
                  src={homeContent.trustImage} 
                  alt="Luxury Event Setup" 
                  loading="lazy"
                  decoding="async"
                  className="w-full h-full object-cover" 
                />
              </div>
              <div className="sm:absolute sm:-bottom-5 sm:left-4 lg:-left-5 mt-4 sm:mt-0 bg-white/95 backdrop-blur-md text-slate-900 p-5 rounded-2xl border border-blue-200 shadow-2xl sm:max-w-xs">
                <p className="font-serif text-2xl font-bold gold-gradient-text">{homeContent.trustStatNumber}</p>
                <p className="text-xs text-slate-700 font-medium mt-0.5">{homeContent.trustStatText}</p>
              </div>
            </div>

          </div>
        </div>
      </section>

      {/* 8. CLIENT TESTIMONIALS (Live from PHP Reviews DB with Star Marks) */}
      <section className="py-16 sm:py-20 bg-ivory-100">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          
          <div className="text-center max-w-2xl mx-auto mb-10">
            <span className="text-xs uppercase tracking-[0.25em] text-gold-700 font-bold block mb-2">
              Words of Appreciation
            </span>
            <h2 className="font-serif text-3xl sm:text-4xl font-bold text-charcoal-950 mb-3">
              Verified Client Appraisals
            </h2>
          </div>

          <div className="flex items-center justify-between md:hidden text-[11px] font-bold text-blue-700 mb-2">
            <span>Client Reviews</span>
            <span>Swipe →</span>
          </div>

          <div className="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-3 md:gap-6 no-scrollbar">
            {reviews.map((t, idx) => {
              const starCount = Number(t.stars) || 5;
              return (
                <div key={t.id || idx} className="w-[82%] max-w-[330px] shrink-0 snap-center md:w-auto md:max-w-none luxury-card p-5 sm:p-7 rounded-3xl flex flex-col justify-between border border-champagne-200">
                  <div>
                    <div className="flex items-center gap-1 text-gold-600 mb-4">
                      {[...Array(starCount)].map((_, i) => (
                        <Star key={i} className="w-4 h-4 fill-gold-600 text-gold-600" />
                      ))}
                      <span className="text-xs font-bold text-charcoal-900 ml-1.5">{starCount}.0</span>
                    </div>
                    <p className="text-charcoal-800 text-xs sm:text-sm leading-relaxed italic mb-6">
                      “{t.review_text || t.quote}”
                    </p>
                  </div>

                  <div className="flex items-center gap-3.5 pt-4 border-t border-champagne-200">
                    <img
                      src={t.avatar_url || t.avatar || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80'}
                      alt={t.client_name || t.author}
                      loading="lazy"
                      decoding="async"
                      width="40"
                      height="40"
                      className="w-10 h-10 rounded-full object-cover border border-gold-300"
                    />
                    <div>
                      <h3 className="font-serif text-sm font-bold text-charcoal-950">{t.client_name || t.author}</h3>
                      <p className="text-[11px] text-gold-700 font-semibold">{t.company_or_role || t.event}</p>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>

        </div>
      </section>

      {/* 8.5 CONNECTED JOURNEY BRIDGE */}
      <JourneyBridge current="home" />

      {/* 9. READY TO WORK WITH US? ATMOSPHERIC WAVE BANNER */}
      <ReadyCtaBanner onOpenQuote={onOpenQuote} />

      {/* Video Modal */}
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
