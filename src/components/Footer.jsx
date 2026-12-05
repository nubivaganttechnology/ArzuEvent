import React from 'react';
import { Link } from 'react-router-dom';
import { MapPin, Phone, Mail, Clock, ChevronRight, Instagram, Facebook, Youtube, Linkedin } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';

export default function Footer() {
  const { companyInfo, services, presenceCities } = useSiteData();

  return (
    <footer className="bg-charcoal-950 text-stone-200 border-t border-gold-400/25 pt-16 pb-10 relative overflow-hidden">
      
      {/* Subtle monochrome stage & crowd line-art horizon inspired by high-end production agencies */}
      <svg
        viewBox="0 0 1440 140"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        className="absolute bottom-0 inset-x-0 w-full h-32 opacity-[0.07] pointer-events-none"
        preserveAspectRatio="none"
      >
        <path
          d="M0 138 L0 105 L180 105 L240 65 L390 65 L420 95 L610 95 L645 45 L795 45 L830 95 L1020 95 L1050 65 L1200 65 L1260 105 L1440 105 L1440 138 Z"
          stroke="#DFC47D"
          strokeWidth="1.5"
        />
        <line x1="720" y1="45" x2="540" y2="140" stroke="#DFC47D" strokeWidth="0.9" />
        <line x1="720" y1="45" x2="900" y2="140" stroke="#DFC47D" strokeWidth="0.9" />
        <line x1="315" y1="65" x2="210" y2="140" stroke="#DFC47D" strokeWidth="0.8" />
        <line x1="1125" y1="65" x2="1230" y2="140" stroke="#DFC47D" strokeWidth="0.8" />
      </svg>

      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 mb-12">
          
          {/* Column 1: Brand & Bio */}
          <div className="space-y-4">
            <Link to="/" className="flex items-center gap-3">
              <div className="bg-white p-1.5 rounded-xl border border-champagne-300 shadow-md">
                <img 
                  src={companyInfo.logo} 
                  alt={companyInfo.name} 
                  width="40"
                  height="40"
                  loading="lazy"
                  decoding="async"
                  className="h-10 w-auto object-contain" 
                />
              </div>
              <div>
                <span className="font-serif text-xl font-bold tracking-wider text-white block leading-tight">
                  ARZU EVENT
                </span>
                <span className="text-[9px] uppercase tracking-[0.25em] text-gold-300 font-bold block">
                  {companyInfo.tagline}
                </span>
              </div>
            </Link>
            <p className="text-stone-300 text-xs sm:text-sm leading-relaxed">
              Full-service luxury event architecture — delivering high-impact corporate summits, product reveals, and royal destination weddings across India.
            </p>
            <div className="flex items-center gap-2.5 pt-1">
              <a 
                href={companyInfo.socials.instagram} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="Instagram Profile"
                className="w-9 h-9 rounded-full bg-charcoal-900 border border-stone-700 flex items-center justify-center text-stone-200 hover:text-gold-300 hover:border-gold-400 transition-colors"
              >
                <Instagram className="w-4 h-4" />
              </a>
              <a 
                href={companyInfo.socials.facebook} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="Facebook Page"
                className="w-9 h-9 rounded-full bg-charcoal-900 border border-stone-700 flex items-center justify-center text-stone-200 hover:text-gold-300 hover:border-gold-400 transition-colors"
              >
                <Facebook className="w-4 h-4" />
              </a>
              <a 
                href={companyInfo.socials.youtube} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="YouTube Channel"
                className="w-9 h-9 rounded-full bg-charcoal-900 border border-stone-700 flex items-center justify-center text-stone-200 hover:text-gold-300 hover:border-gold-400 transition-colors"
              >
                <Youtube className="w-4 h-4" />
              </a>
              <a 
                href={companyInfo.socials.linkedin} 
                target="_blank" 
                rel="noopener noreferrer" 
                aria-label="LinkedIn Profile"
                className="w-9 h-9 rounded-full bg-charcoal-900 border border-stone-700 flex items-center justify-center text-stone-200 hover:text-gold-300 hover:border-gold-400 transition-colors"
              >
                <Linkedin className="w-4 h-4" />
              </a>
            </div>
          </div>

          {/* Column 2: Event Disciplines (Craftworld ">" chevron lists) */}
          <div>
            <h2 className="font-serif text-base font-semibold text-white mb-4 flex items-center gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-gold-400"></span>
              Our Services
            </h2>
            <ul className="space-y-2.5 text-sm text-stone-300">
              {services.map((s) => (
                <li key={s.id}>
                  <Link to={`/services#${s.id}`} className="hover:text-gold-300 transition-colors flex items-center gap-1.5 group">
                    <ChevronRight className="w-3.5 h-3.5 text-gold-400 group-hover:translate-x-0.5 transition-transform" />
                    <span>{s.title}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Column 3: Quick Navigation */}
          <div>
            <h2 className="font-serif text-base font-semibold text-white mb-4 flex items-center gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-gold-400"></span>
              Quick Links
            </h2>
            <ul className="space-y-2.5 text-sm text-stone-300">
              <li>
                <Link to="/about" className="hover:text-gold-300 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-gold-400 group-hover:translate-x-0.5 transition-transform" />
                  <span>About Us</span>
                </Link>
              </li>
              <li>
                <Link to="/gallery" className="hover:text-gold-300 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-gold-400 group-hover:translate-x-0.5 transition-transform" />
                  <span>Signature Portfolio</span>
                </Link>
              </li>
              <li>
                <Link to="/process-faq" className="hover:text-gold-300 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-gold-400 group-hover:translate-x-0.5 transition-transform" />
                  <span>How We Plan Your Event</span>
                </Link>
              </li>
              <li>
                <Link to="/process-faq" className="hover:text-gold-300 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-gold-400 group-hover:translate-x-0.5 transition-transform" />
                  <span>Frequently Asked Questions</span>
                </Link>
              </li>
              <li>
                <Link to="/contact" className="hover:text-gold-300 transition-colors flex items-center gap-1.5 group">
                  <ChevronRight className="w-3.5 h-3.5 text-gold-400 group-hover:translate-x-0.5 transition-transform" />
                  <span>Request a Consultation</span>
                </Link>
              </li>
            </ul>
          </div>

          {/* Column 4: Contact & Office */}
          <div>
            <h2 className="font-serif text-base font-semibold text-white mb-4 flex items-center gap-2">
              <span className="w-1.5 h-1.5 rounded-full bg-gold-400"></span>
              Contact Information
            </h2>
            <div className="space-y-3 text-sm text-stone-300">
              <div className="flex items-start gap-2.5">
                <MapPin className="w-4 h-4 text-gold-400 shrink-0 mt-0.5" />
                <span>{companyInfo.address}</span>
              </div>
              <div className="flex items-start gap-2.5">
                <Phone className="w-4 h-4 text-gold-400 shrink-0 mt-0.5" />
                <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                  <a href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`} className="hover:text-gold-300 font-medium">{companyInfo.phone}</a>
                  {companyInfo.secondaryPhone && (
                    <>
                      <span className="text-stone-500">/</span>
                      <a href={`tel:${companyInfo.secondaryPhone.replace(/\s+/g, '')}`} className="hover:text-gold-300 font-medium">{companyInfo.secondaryPhone}</a>
                    </>
                  )}
                </div>
              </div>
              <div className="flex items-center gap-2.5">
                <Mail className="w-4 h-4 text-gold-400 shrink-0" />
                <a href={`mailto:${companyInfo.email}`} className="hover:text-gold-300 font-medium break-all">{companyInfo.email}</a>
              </div>
              <div className="flex items-center gap-2.5">
                <Clock className="w-4 h-4 text-gold-400 shrink-0" />
                <span>{companyInfo.hours}</span>
              </div>
            </div>
          </div>

        </div>

        {/* Regional Footprint Strip (Craftworld Events city presence aesthetic) */}
        <div className="py-5 border-t border-stone-800/90 flex flex-col md:flex-row md:items-center justify-between gap-4">
          <span className="text-[11px] uppercase tracking-[0.25em] text-gold-300 font-bold shrink-0">
            Execution Footprint
          </span>
          <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-stone-300">
            {presenceCities.map((city, idx) => (
              <span key={city} className="inline-flex items-center gap-1.5">
                <span className="w-1.5 h-1.5 rounded-full bg-gold-400/70" />
                <span className="hover:text-gold-300 transition-colors">{city}</span>
                {idx < presenceCities.length - 1 && <span className="hidden sm:inline text-stone-700 ml-3">|</span>}
              </span>
            ))}
          </div>
        </div>

        {/* Bottom Bar with active working legal popups & developer credit */}
        <div className="pt-6 border-t border-stone-800/90 flex flex-col lg:flex-row items-center justify-between gap-4 text-xs text-stone-400 text-center lg:text-left">
          <div className="space-y-1">
            <p className="text-stone-400">© {new Date().getFullYear()} {companyInfo.name}. {companyInfo.tagline}</p>
            <p className="text-[11px] text-stone-400">
              Design &amp; Developed by{' '}
              <a
                href="https://nubivagant.in/"
                target="_blank"
                rel="noopener noreferrer"
                className="text-gold-300 hover:text-gold-200 font-semibold transition-colors underline underline-offset-2"
              >
                Nubivagant Technology
              </a>
            </p>
          </div>
          <div className="flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
            <Link
              to="/privacy-policy"
              className="py-1 hover:text-gold-300 transition-colors"
            >
              Privacy Policy
            </Link>
            <Link
              to="/terms-and-conditions"
              className="py-1 hover:text-gold-300 transition-colors"
            >
              Terms &amp; Conditions
            </Link>
            <Link
              to="/refund-cancellation-policy"
              className="py-1 hover:text-gold-300 transition-colors"
            >
              Refund &amp; Cancellation Policy
            </Link>
          </div>
        </div>

      </div>
    </footer>
  );
}
