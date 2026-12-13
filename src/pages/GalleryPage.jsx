import React, { useState, useEffect } from 'react';
import { Sparkles, Play, Image as ImageIcon, Video, X, MapPin, CheckCircle2, ChevronLeft, ChevronRight, Building2, Star } from 'lucide-react';
import { fetchProjects, fetchBrands, fetchReviews } from '../api/client';
import VideoModal from '../components/common/VideoModal';
import ReadyCtaBanner from '../components/common/ReadyCtaBanner';
import { BrandSealCard } from '../components/common/BrandSealCard';
import CelebrationCanvas from '../components/common/CelebrationCanvas';
import JourneyBridge from '../components/common/JourneyBridge';
import SEOHead from '../components/common/SEOHead';

export default function GalleryPage({ onOpenQuote }) {
  const [activeCategory, setActiveCategory] = useState('all');
  const [activeType, setActiveType] = useState('all');
  const [projects, setProjects] = useState([]);
  const [brands, setBrands] = useState([]);
  const [reviews, setReviews] = useState([]);
  const [loading, setLoading] = useState(true);

  const [selectedProject, setSelectedProject] = useState(null);
  const [currentImageIndex, setCurrentImageIndex] = useState(0);
  const [selectedVideo, setSelectedVideo] = useState(null);

  useEffect(() => {
    async function loadData() {
      setLoading(true);
      const [projData, brandData, reviewData] = await Promise.all([
        fetchProjects('all', 'all'),
        fetchBrands(),
        fetchReviews()
      ]);
      setProjects(projData);
      setBrands(brandData);
      setReviews(reviewData);
      setLoading(false);
    }
    loadData();
  }, []);

  const categories = [
    { id: 'all', label: 'All Disciplines' },
    { id: 'wedding', label: 'Royal Weddings' },
    { id: 'corporate', label: 'Corporate Summits' },
    { id: 'social', label: 'Social Revelries' }
  ];

  const types = [
    { id: 'all', label: 'All Formats' },
    { id: 'image', label: 'Photo Stories' },
    { id: 'video', label: '4K Cinema Teasers' }
  ];

  const filteredProjects = projects.filter((item) => {
    // If explicitly marked as unpublished (0 or false), do not display on public website
    if (item.is_published === 0 || item.is_published === '0' || item.is_published === false) {
      return false;
    }
    const matchCat = activeCategory === 'all' || item.category === activeCategory;
    const matchType = activeType === 'all' || item.type === activeType;
    return matchCat && matchType;
  });

  const openProjectModal = (item) => {
    setSelectedProject(item);
    setCurrentImageIndex(0);
  };

  const projectImages = selectedProject?.gallery_images?.length 
    ? selectedProject.gallery_images 
    : (selectedProject?.images?.length ? selectedProject.images : [selectedProject?.cover_image || selectedProject?.url]);

  const handleNextImage = () => {
    setCurrentImageIndex((prev) => (prev + 1) % projectImages.length);
  };

  const handlePrevImage = () => {
    setCurrentImageIndex((prev) => (prev - 1 + projectImages.length) % projectImages.length);
  };

  return (
    <div className="pt-16 sm:pt-20 bg-ivory-100 overflow-x-hidden">
      <SEOHead
        title="Event Gallery | ARZU EVENT"
        description="Browse ARZU EVENT's curated gallery of royal destination weddings in Udaipur & Jaipur, global corporate summits, 4K film teasers, and client reviews."
        keywords="ARZU EVENT gallery, luxury wedding gallery India, corporate summit showcase, destination wedding photos Udaipur Goa"
        canonicalPath="/gallery"
        image="/assets/hero-baraat.jpg"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'CollectionPage',
          name: 'ARZU EVENT Signature Gallery',
          url: 'https://arzuevent.com/gallery'
        }}
      />
      
      {/* 1. HERO HEADER (Bright Celebration Hero with Pataka & Indian Band Vibes) */}
      <section className="relative bg-charcoal-950 text-white overflow-hidden rounded-b-[2.5rem] sm:rounded-b-[3.5rem] border-b border-gold-400/25 shadow-2xl mb-12">
        <picture className="absolute inset-0 block w-full h-full">
          <source srcSet="/assets/hero-baraat.webp" type="image/webp" />
          <img
            src="/assets/hero-baraat.jpg"
            alt="Royal Indian wedding baraat celebration produced by ARZU EVENT"
            fetchPriority="high"
            decoding="async"
            className="w-full h-full object-cover opacity-100 brightness-105 contrast-105 saturate-110 animate-ken-burns"
          />
        </picture>
        <CelebrationCanvas mode="petals" />
        <div className="absolute inset-0 bg-gradient-to-b from-black/40 via-transparent to-black/55 pointer-events-none z-[1]" />
        <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(14,13,12,0.72)_0%,rgba(14,13,12,0.45)_45%,rgba(14,13,12,0.12)_80%)] pointer-events-none z-[1]" />

        <div className="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16 sm:py-24 text-center animate-fadeUp">
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-gold-400/40 bg-black/50 backdrop-blur-md mb-4">
            <Sparkles className="w-3.5 h-3.5 text-gold-300" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-200 font-bold">Comprehensive Event Gallery</span>
          </div>
          <h1 className="font-serif text-3xl sm:text-5xl md:text-6xl font-bold text-white mb-3 leading-tight">
            Witness the Art of the <span className="text-transparent bg-clip-text bg-gradient-to-r from-sky-200 via-blue-300 to-cyan-200 italic font-semibold">Moment</span>
          </h1>
          <p className="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto font-light leading-relaxed">
            A verified chronicle of high-stakes corporate conventions, royal palace destination nuptials, and lavish celebrations executed across India and abroad.
          </p>

          {/* DUAL FILTERS: Category & Format */}
          <div className="mt-8 flex flex-col items-center gap-3">
            
            {/* Category Pills */}
            <div className="flex overflow-x-auto no-scrollbar sm:flex-wrap items-center sm:justify-center gap-2 w-full -mx-4 px-4 sm:mx-0 sm:px-0 pb-1 sm:pb-0">
              {categories.map((c) => (
                <button
                  key={c.id}
                  onClick={() => setActiveCategory(c.id)}
                  className={`shrink-0 px-4 sm:px-5 py-2 rounded-full text-xs font-bold tracking-wide transition-all whitespace-nowrap ${
                    activeCategory === c.id
                      ? 'bg-gradient-to-r from-blue-600 to-sky-500 text-white shadow-lg border border-sky-300/40'
                      : 'bg-white/15 text-slate-100 hover:text-white hover:border-sky-300/60 border border-white/25 backdrop-blur-md'
                  }`}
                >
                  {c.label}
                </button>
              ))}
            </div>

            {/* Media Format Switcher */}
            <div className="inline-flex flex-wrap items-center justify-center gap-1 p-1 rounded-2xl sm:rounded-full bg-black/50 border border-white/15 backdrop-blur-md max-w-full">
              {types.map((t) => (
                <button
                  key={t.id}
                  onClick={() => setActiveType(t.id)}
                  className={`px-3 sm:px-4 py-1.5 rounded-full text-[11px] font-bold uppercase tracking-wider transition-all ${
                    activeType === t.id
                      ? 'bg-blue-600 text-white shadow-sm'
                      : 'text-slate-200 hover:text-white'
                  }`}
                >
                  {t.label}
                </button>
              ))}
            </div>

          </div>
        </div>
      </section>

      {/* 2. CORPORATE & CLIENT LOGO STRIP ("With Whom They Have Worked") */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-12">
        <div className="p-6 sm:p-8 rounded-3xl bg-white border border-champagne-300 shadow-md">
          <div className="text-center mb-6">
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-700 font-bold block mb-1">
              Collaborations of Distinction
            </span>
            <h2 className="font-serif text-lg sm:text-xl font-bold text-charcoal-950">
              Our Satisfied Premium Clients
            </h2>
          </div>

          <div className="flex overflow-x-auto no-scrollbar snap-x gap-3 -mx-3 px-3 pb-1 md:mx-0 md:px-0 md:pb-0 md:grid md:grid-cols-5 md:gap-4 items-center">
            {brands.map((b) => (
              <div key={b.id || b.brand_name} className="w-[46%] min-w-[145px] shrink-0 snap-start md:w-auto md:min-w-0">
                <BrandSealCard brand={b} />
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* 3. SHOWCASES GRID */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex flex-wrap items-end justify-between gap-2 mb-6">
          <div>
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-700 font-bold block mb-1">
              Verified Case Studies
            </span>
            <h2 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950">
              Signature Event Showcases
            </h2>
          </div>
          {!loading && (
            <span className="text-xs font-semibold text-charcoal-600">
              Showing {filteredProjects.length} {filteredProjects.length === 1 ? 'project' : 'projects'}
            </span>
          )}
        </div>
        
        {loading ? (
          <div className="py-20 text-center text-charcoal-600 text-sm">Loading verified event records...</div>
        ) : filteredProjects.length === 0 ? (
          <div className="py-20 text-center text-charcoal-600 text-sm">No events found under this specific filter.</div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            {filteredProjects.map((item) => (
              <div 
                key={item.id} 
                className="group luxury-card luxury-card-hover rounded-3xl overflow-hidden flex flex-col justify-between bg-white border border-champagne-300"
              >
                <div>
                  {/* Photo Container */}
                  <div className="relative h-64 overflow-hidden bg-charcoal-950">
                    <img 
                      src={item.cover_image || item.url} 
                      alt={`${item.title} — ${item.venue}`}
                      loading="lazy"
                      decoding="async"
                      onError={(e) => {
                        e.target.src = "https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1200&q=80";
                      }}
                      className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" 
                    />
                    
                    <div className="absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent pointer-events-none" />

                    {/* Category Pill */}
                    <div className="absolute top-3 left-3 flex items-center gap-2">
                      <span className="px-3 py-1 rounded-full text-[10px] font-bold tracking-widest uppercase bg-white/95 text-charcoal-950 shadow-md">
                        {item.category}
                      </span>
                    </div>

                    {/* Media Type Icon */}
                    <div className="absolute top-3 right-3">
                      {item.type === 'video' ? (
                        <span className="w-8 h-8 rounded-full bg-red-600 text-white flex items-center justify-center shadow-lg">
                          <Play className="w-4 h-4 fill-current ml-0.5" />
                        </span>
                      ) : (
                        <span className="w-8 h-8 rounded-full bg-black/60 backdrop-blur-md text-white flex items-center justify-center border border-white/20">
                          <ImageIcon className="w-4 h-4" />
                        </span>
                      )}
                    </div>

                    {/* Client / Partner Tag Banner */}
                    <div className="absolute bottom-3 left-3 right-3">
                      <div className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-black/60 backdrop-blur-md border border-gold-400/40 text-gold-300 text-[11px] font-medium max-w-full truncate">
                        <Building2 className="w-3.5 h-3.5 shrink-0 text-gold-400" />
                        <span className="truncate">Client: <strong className="text-white font-semibold">{item.client_name || 'Bespoke Host'}</strong></span>
                      </div>
                    </div>
                  </div>

                  {/* Card Content */}
                  <div className="p-5 sm:p-6 space-y-2.5">
                    <h3 className="font-serif text-lg font-bold text-charcoal-950 group-hover:text-gold-700 transition-colors leading-snug">
                      {item.title}
                    </h3>
                    
                    <div className="flex items-center gap-2 text-xs text-charcoal-700">
                      <MapPin className="w-3.5 h-3.5 text-gold-700 shrink-0" />
                      <span className="font-medium truncate">{item.venue}</span>
                    </div>

                    <p className="text-xs text-charcoal-600 font-normal">{item.scope}</p>
                  </div>
                </div>

                {/* Card Action Button */}
                <div className="p-5 sm:p-6 pt-0 border-t border-champagne-200/60 mt-2">
                  <button
                    onClick={() => {
                      if (item.type === 'video') {
                        setSelectedVideo({ id: item.youtube_id || item.youtubeId, title: item.title });
                      } else {
                        openProjectModal(item);
                      }
                    }}
                    className="w-full py-2.5 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-800 hover:text-white font-bold text-xs uppercase tracking-wider transition-all duration-300 flex items-center justify-center gap-2 border border-blue-200 shadow-sm"
                  >
                    {item.type === 'video' ? (
                      <>
                        <Play className="w-3.5 h-3.5 fill-current text-gold-600" />
                        <span>Watch 4K Teaser</span>
                      </>
                    ) : (
                      <>
                        <ImageIcon className="w-3.5 h-3.5 text-gold-700" />
                        <span>View Photo Gallery</span>
                      </>
                    )}
                  </button>
                </div>

              </div>
            ))}
          </div>
        )}

      </section>

      {/* 4. VERIFIED CLIENT REVIEWS & STAR RATINGS SECTION */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-20">
        <div className="text-center max-w-2xl mx-auto mb-10">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full border border-gold-400/50 bg-white shadow-sm mb-2">
            <Star className="w-3.5 h-3.5 fill-current text-gold-600" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-800 font-bold">Unfiltered Acclaim</span>
          </div>
          <h2 className="font-serif text-2xl sm:text-4xl font-bold text-charcoal-950">
            Verified Client Testimonials
          </h2>
          <p className="text-xs sm:text-sm text-charcoal-700 mt-2">
            Direct appraisals from corporate enterprise leaders, royalty, and families we have celebrated with.
          </p>
        </div>

        <div className="flex items-center justify-between md:hidden text-[11px] font-bold text-blue-700 mb-2">
          <span>Client Testimonials</span>
          <span>Swipe →</span>
        </div>

        <div className={`flex overflow-x-auto snap-x snap-mandatory gap-4 pb-3 -mx-4 px-4 md:mx-0 md:px-0 md:pb-0 no-scrollbar md:grid md:gap-6 ${reviews.length === 4 ? 'md:grid-cols-2 lg:grid-cols-4' : reviews.length === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3'}`}>
          {reviews.map((rev) => (
            <div key={rev.id} className="w-[82%] max-w-[330px] shrink-0 snap-center md:w-auto md:max-w-none p-5 sm:p-7 rounded-3xl bg-white border border-champagne-300 shadow-lg flex flex-col justify-between space-y-4">
              <div>
                {/* 5-Star Rating */}
                <div className="flex items-center gap-1 text-gold-600 mb-3">
                  {[...Array(Number(rev.stars) || 5)].map((_, i) => (
                    <Star key={i} className="w-4 h-4 fill-current text-gold-600" />
                  ))}
                  <span className="text-xs font-bold text-charcoal-900 ml-1.5">{rev.stars}.0</span>
                </div>

                <p className="text-xs sm:text-sm text-charcoal-800 leading-relaxed italic">
                  “{rev.review_text}”
                </p>
              </div>

              <div className="pt-4 border-t border-champagne-200 flex items-center gap-3">
                <img 
                  src={rev.avatar_url || 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&q=80'} 
                  alt={rev.client_name} 
                  loading="lazy"
                  decoding="async"
                  width="40"
                  height="40"
                  className="w-10 h-10 rounded-full object-cover border border-gold-400/40"
                />
                <div>
                  <h3 className="font-bold text-xs sm:text-sm text-charcoal-950">{rev.client_name}</h3>
                  <p className="text-[11px] text-gold-800 font-medium">{rev.company_or_role}</p>
                </div>
              </div>
            </div>
          ))}
        </div>
      </section>

      {/* 5. MULTI-PHOTO PROJECT MODAL */}
      {selectedProject && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6 bg-charcoal-950/90 backdrop-blur-md animate-fadeIn">
          <div className="relative w-full max-w-5xl bg-white rounded-3xl overflow-y-auto shadow-2xl border border-champagne-300 flex flex-col max-h-[92vh]">
            
            {/* Modal Header */}
            <div className="p-4 sm:p-6 border-b border-champagne-200 flex items-center justify-between gap-3 bg-ivory-50">
              <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-widest uppercase bg-blue-600 text-white">
                    {selectedProject.category}
                  </span>
                  <span className="text-xs font-semibold text-charcoal-800 truncate">
                    Client: <strong className="text-gold-800">{selectedProject.client_name}</strong>
                  </span>
                </div>
                <h3 className="font-serif text-lg sm:text-2xl font-bold text-charcoal-950 mt-1 truncate">
                  {selectedProject.title}
                </h3>
              </div>

              <button
                onClick={() => setSelectedProject(null)}
                aria-label="Close project gallery modal"
                className="w-10 h-10 shrink-0 rounded-full bg-white hover:bg-charcoal-900 hover:text-white text-charcoal-800 flex items-center justify-center transition-colors border border-champagne-300 shadow-sm"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            {/* Modal Body: Active High-Res Photo with Prev/Next Controls */}
            <div className="relative flex-1 bg-charcoal-950 flex items-center justify-center min-h-[240px] sm:min-h-[420px] overflow-hidden">
              <img
                src={projectImages[currentImageIndex]}
                alt={selectedProject.title}
                className="max-h-[58vh] sm:max-h-[62vh] w-auto object-contain transition-all duration-300"
              />

              {projectImages.length > 1 && (
                <>
                  <button
                    onClick={handlePrevImage}
                    aria-label="Previous photo"
                    className="absolute left-2 sm:left-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center transition backdrop-blur-sm"
                  >
                    <ChevronLeft className="w-6 h-6" />
                  </button>
                  <button
                    onClick={handleNextImage}
                    aria-label="Next photo"
                    className="absolute right-2 sm:right-4 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 hover:bg-black/80 text-white flex items-center justify-center transition backdrop-blur-sm"
                  >
                    <ChevronRight className="w-6 h-6" />
                  </button>

                  <div className="absolute bottom-4 left-1/2 -translate-x-1/2 px-3 py-1 rounded-full bg-black/60 text-white text-xs font-medium backdrop-blur-sm">
                    {currentImageIndex + 1} / {projectImages.length}
                  </div>
                </>
              )}
            </div>

            {/* Modal Footer: Scope, Services Delivered & Thumbnails */}
            <div className="p-4 sm:p-6 bg-ivory-50 border-t border-champagne-200 space-y-3">
              <div className="flex flex-wrap items-center justify-between gap-3 text-xs">
                <div className="flex items-center gap-1.5 text-charcoal-800 font-medium">
                  <MapPin className="w-4 h-4 text-gold-700" />
                  <span>{selectedProject.venue}</span>
                  <span className="text-charcoal-400">•</span>
                  <span>{selectedProject.scope}</span>
                </div>

                {/* Thumbnails Row */}
                {projectImages.length > 1 && (
                  <div className="flex items-center gap-2 overflow-x-auto py-1">
                    {projectImages.map((img, idx) => (
                      <button
                        key={idx}
                        onClick={() => setCurrentImageIndex(idx)}
                        aria-label={`View image ${idx + 1} of ${selectedProject.title}`}
                        className={`w-12 h-10 rounded-lg overflow-hidden shrink-0 border-2 transition ${
                          currentImageIndex === idx ? 'border-gold-600 scale-105' : 'border-transparent opacity-60 hover:opacity-100'
                        }`}
                      >
                        <img src={img} alt={`${selectedProject.title} thumbnail ${idx + 1}`} className="w-full h-full object-cover" />
                      </button>
                    ))}
                  </div>
                )}
              </div>

              {/* Services Delivered Tags */}
              {selectedProject.services_delivered && Array.isArray(selectedProject.services_delivered) && selectedProject.services_delivered.length > 0 && (
                <div className="flex flex-wrap items-center gap-1.5 pt-1">
                  <span className="text-[11px] font-bold uppercase tracking-wider text-charcoal-600 mr-1">Deliverables:</span>
                  {selectedProject.services_delivered.map((s, idx) => (
                    <span key={idx} className="px-2.5 py-0.5 rounded-full bg-white border border-champagne-300 text-[11px] text-charcoal-800 font-medium">
                      ✓ {s}
                    </span>
                  ))}
                </div>
              )}
            </div>

          </div>
        </div>
      )}

      {/* 6. CINEMATIC VIDEO MODAL */}
      {selectedVideo && (
        <VideoModal
          videoId={selectedVideo.id}
          title={selectedVideo.title}
          onClose={() => setSelectedVideo(null)}
        />
      )}

      {/* 6.5 CONNECTED JOURNEY BRIDGE */}
      <div className="mt-16">
        <JourneyBridge current="gallery" />
      </div>

      {/* 7. READY TO WORK WITH US? CTA BANNER */}
      <ReadyCtaBanner onOpenQuote={onOpenQuote} />

    </div>
  );
}
