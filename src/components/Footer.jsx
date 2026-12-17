import React, { useState, useEffect } from 'react';
import { Link } from 'react-router-dom';
import { MapPin, Phone, Mail, Clock, ChevronRight, Instagram, Facebook, Youtube, Linkedin } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';

export default function Footer() {
  const { companyInfo, services, presenceCities } = useSiteData();
  const [isWordmarkLogo, setIsWordmarkLogo] = useState(false);

  useEffect(() => {
    setIsWordmarkLogo(false);
  }, [companyInfo.logo]);

  return (
    <footer className="bg-gradient-to-b from-blue-50 via-sky-50 to-blue-100/80 text-slate-700 border-t border-blue-200 pt-16 pb-10 relative overflow-hidden">
      
      {/* Subtle light-blue stage & crowd line-art horizon */}
      <svg
        viewBox="0 0 1440 140"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        className="absolute bottom-0 inset-x-0 w-full h-32 opacity-[0.12] pointer-events-none"
        preserveAspectRatio="none"
      >
        <path
          d="M0 138 L0 105 L180 105 L240 65 L390 65 L420 95 L610 95 L645 45 L795 45 L830 95 L1020 95 L1050 65 L1200 65 L1260 105 L1440 105 L1440 138 Z"
          stroke="#2563EB"
          strokeWidth="1.5"
        />
        <line x1="720" y1="45" x2="540" y2="140" stroke="#2563EB" strokeWidth="0.9" />
        <line x1="720" y1="45" x2="900" y2="140" stroke="#2563EB" strokeWidth="0.9" />
        <line x1="315" y1="65" x2="210" y2="140" stroke="#2563EB" strokeWidth="0.8" />
        <line x1="1125" y1="65" x2="1230" y2="140" stroke="#2563EB" strokeWidth="0.8" />
      </svg>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 mb-12">
          
          {/* Column 1: Brand & Bio */}
          <div className="space-y-4">
            <Link to="/" className="flex items-center gap-3">
              {isWordmarkLogo ? (
                <div className="space-y-1">
                  <img 
                    src={companyInfo.logo} 
                    alt={companyInfo.name || 'ARZU EVENT'} 
                    loading="lazy"
                    decoding="async"
                    onLoad={(e) => {
                      const img = e.currentTarget;
                      if (img.naturalWidth && img.naturalHeight) {
                        setIsWordmarkLogo(img.naturalWidth > img.naturalHeight * 1.35);
                      }
                    }}
                    className="h-14 w-auto max-w-[190px] object-contain" 
                  />
                  {companyInfo.tagline && (
                    <span className="text-[9px] uppercase tracking-[0.25em] text-blue-700 font-bold block whitespace-nowrap">
                      {companyInfo.tagline}
                    </span>
                  )}
                </div>
              ) : (
                <>
                  <div className="bg-white p-1 rounded-xl border border-blue-200 shadow-sm shrink-0">
                    <img 
                      src={companyInfo.logo} 
                      alt={companyInfo.name || 'ARZU EVENT'} 
                      loading="lazy"
                      decoding="async"
                      onLoad={(e) => {
                        const img = e.currentTarget;
                        if (img.naturalWidth && img.naturalHeight) {
                          setIsWordmarkLogo(img.naturalWidth > img.naturalHeight * 1.35);
                        }
                      }}
                      className="h-11 w-auto max-w-[160px] object-contain rounded-lg" 
                    />
                  </div>
                  <div>
                    <span className="font-serif text-xl font-bold tracking-wider text-slate-900 block leading-tight">
                      {companyInfo.name || 'ARZU EVENT'}
                    </span>
                    <span className="text-[9px] uppercase tracking-[0.25em] text-blue-700 font-bold block whitespace-nowrap">
                      {companyInfo.tagline}
                    </span>
                  </div>
                </>
              )}
            </Link>
            <p className="text-slate-600 text-xs sm:text-sm leading-relaxed">
              {companyInfo.footerBio || 'Full-service luxury event architecture — delivering high-impact corporate summits, product reveals, and royal destination weddings across India.'}
            </p>
            <div className="flex items-center gap-2.5 pt-1">
              <a 
                href={companyInfo.socials.instagram} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="Instagram Profile"
                className="w-9 h-9 rounded-full bg-white border border-blue-200 flex items-center justify-center text-slate-700 hover:text-blue-600 hover:border-blue-400 shadow-xs transition-colors"
              >
                <Instagram className="w-4 h-4" />
              </a>
              <a 
                href={companyInfo.socials.facebook} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="Facebook Page"
                className="w-9 h-9 rounded-full bg-white border border-blue-200 flex items-center justify-center text-slate-700 hover:text-blue-600 hover:border-blue-400 shadow-xs transition-colors"
              >
                <Facebook className="w-4 h-4" />
              </a>
              <a 
                href={companyInfo.socials.youtube} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="YouTube Channel"
                className="w-9 h-9 rounded-full bg-white border border-blue-200 flex items-center justify-center text-slate-700 hover:text-blue-600 hover:border-blue-400 shadow-xs transition-colors"
              >
                <Youtube className="w-4 h-4" />
              </a>
              <a 
                href={companyInfo.socials.linkedin} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="LinkedIn Profile"
                className="w-9 h-9 rounded-full bg-white border border-blue-200 flex items-center justify-center text-slate-700 hover:text-blue-600 hover:border-blue-400 shadow-xs transition-colors"
              >
                <Linkedin className="w-4 h-4" />
              </a>
            </div>
          </div>

          {/* Column 2: Event Disciplines */}
          <div>
            <h2 className="font-serif text-base font-semibold text-slate-900 mb-4 flex items-center gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
              Our Services
            </h2>
            <ul className="space-y-2.5 text-sm text-slate-600">
              {services.map((s) => (
                <li key={s.id}>
                  <Link to={`/services#${s.id}`} className="hover:text-blue-700 transition-colors flex items-center gap-1.5 group">
                    <ChevronRight className="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" />
                    <span>{s.title}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 3: Quick Navigation */}
          <div>
            <h2 className="font-serif text-base font-semibold text-slate-900 mb-4 flex items-center gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
              Quick Links
            </h2>
            <ul className="space-y-2.5 text-sm text-slate-600">
              <li>
                <Link to="/about" className="hover:text-blue-700 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" />
                  <span>About Us</span>
                </Link>
              </li>
              <li>
                <Link to="/gallery" className="hover:text-blue-700 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" />
                  <span>Signature Gallery</span>
                </Link>
              </li>
              <li>
                <Link to="/process-faq" className="hover:text-blue-700 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" />
                  <span>How We Plan Your Event</span>
                </Link>
              </li>
              <li>
                <Link to="/process-faq" className="hover:text-blue-700 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" />
                  <span>Frequently Asked Questions</span>
                </Link>
              </li>
              <li>
                <Link to="/contact" className="hover:text-blue-700 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-blue-600 group-hover:translate-x-0.5 transition-transform" />
                  <span>Request a Consultation</span>
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 4: Contact & Office */}
          <div>
            <h2 className="font-serif text-base font-semibold text-slate-900 mb-4 flex items-center gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
              Contact Information
            </h2>
            <div className="space-y-3 text-sm text-slate-600">
              <div className="flex items-start gap-2.5">
                <MapPin className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                <span>{companyInfo.address}</span>
              </div>
              <div className="flex items-start gap-2.5">
                <Phone className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                  <a href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`} className="hover:text-blue-700 font-medium">{companyInfo.phone}</a>
                  {companyInfo.secondaryPhone && (
                    <>
                      <span className="text-slate-400">/</span>
                      <a href={`tel:${companyInfo.secondaryPhone.replace(/\s+/g, '')}`} className="hover:text-blue-700 font-medium">{companyInfo.secondaryPhone}</a>
                    </>
                  )}
                </div>
              </div>
              <div className="flex items-center gap-2.5">
                <Mail className="w-4 h-4 text-blue-600 shrink-0" />
                <a href={`mailto:${companyInfo.email}`} className="hover:text-blue-700 font-medium break-all">{companyInfo.email}</a>
              </div>
              <div className="flex items-center gap-2.5">
                <Clock className="w-4 h-4 text-blue-600 shrink-0" />
                <span>{companyInfo.hours}</span>
              </div>
            </div>
          </div>

        </div>

        {/* Regional Footprint Strip */}
        <div className="py-5 border-t border-blue-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
          <span className="text-[11px] uppercase tracking-[0.25em] text-blue-700 font-bold shrink-0">
            Execution Footprint
          </span>
          <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-700">
            {presenceCities.map((city, idx) => (
              <span key={city} className="inline-flex items-center gap-1.5">
                <span className="w-1.5 h-1.5 rounded-full bg-blue-500/80" />
                <span className="hover:text-blue-700 transition-colors">{city}</span>
                {idx < presenceCities.length - 1 && <span className="hidden sm:inline text-blue-300 ml-3">|</span>}
              </span>
            ))}
          </div>
        </div>

        {/* Bottom Bar */}
        <div className="pt-6 border-t border-blue-200/80 flex flex-col lg:flex-row items-center justify-between gap-4 text-xs text-slate-600 text-center lg:text-left">
          <div className="space-y-1">
            <p className="text-slate-600">© {new Date().getFullYear()} {companyInfo.name}. {companyInfo.tagline}</p>
            <p className="text-[11px] text-slate-500">
              Design &amp; Developed by{' '}
              <a
                href="https://nubivagant.in/"
                target="_blank"
                rel="noopener noreferrer"
                className="text-blue-700 hover:text-blue-900 font-semibold transition-colors underline underline-offset-2"
              >
                Nubivagant Technology
              </a>
            </p>
          </div>
          <div className="flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
            <Link
              to="/privacy-policy"
              className="py-1 hover:text-blue-700 transition-colors font-medium"
            >
              Privacy Policy
            </Link>
            <Link
              to="/terms-and-conditions"
              className="py-1 hover:text-blue-700 transition-colors font-medium"
            >
              Terms &amp; Conditions
            </Link>
            <Link
              to="/refund-cancellation-policy"
              className="py-1 hover:text-blue-700 transition-colors font-medium"
            >
              Refund &amp; Cancellation Policy
            </Link>
          </div>
        </div>

      </div>
    </footer>
  );
}
