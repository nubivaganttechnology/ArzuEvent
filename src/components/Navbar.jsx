import React, { useState, useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { Menu, X, ChevronDown, Phone, ArrowUpRight } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';

export default function Navbar({ onOpenQuote }) {
  const { companyInfo, services } = useSiteData();
  const [isOpen, setIsOpen] = useState(false);
  const [isScrolled, setIsScrolled] = useState(false);
  const [servicesDropdown, setServicesDropdown] = useState(false);
  const [isWordmarkLogo, setIsWordmarkLogo] = useState(false);
  const location = useLocation();

  useEffect(() => {
    setIsWordmarkLogo(false);
  }, [companyInfo.logo]);

  useEffect(() => {
    const handleScroll = () => {
      setIsScrolled(window.scrollY > 20);
    };
    window.addEventListener('scroll', handleScroll);
    return () => window.removeEventListener('scroll', handleScroll);
  }, []);

  useEffect(() => {
    setIsOpen(false);
    setServicesDropdown(false);
  }, [location.pathname, location.hash]);

  const navLinks = [
    { name: 'Home', path: '/' },
    {
      name: 'Services',
      path: '/services',
      hasDropdown: true,
      subItems: [
        { name: 'All Services', path: '/services' },
        ...services.map((s) => ({
          name: s.title,
          path: `/services#${s.id}`
        }))
      ]
    },
    { name: 'Gallery', path: '/gallery' },
    { name: 'Process & FAQ', path: '/process-faq' },
    { name: 'About Us', path: '/about' },
    { name: 'Contact', path: '/contact' },
  ];

  const isActive = (path) => {
    if (path === '/') return location.pathname === '/';
    return location.pathname.startsWith(path);
  };

  return (
    <header
      className={`fixed top-0 left-0 right-0 z-50 transition-all duration-300 ${
        isScrolled
          ? 'bg-white/95 backdrop-blur-md border-b border-champagne-200 py-2.5 shadow-sm'
          : 'bg-white/92 backdrop-blur-sm border-b border-champagne-100 py-3'
      }`}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="flex items-center justify-between gap-4">
          
          {/* Official Brand Logo */}
          <Link to="/" className="flex items-center gap-2.5 sm:gap-3 group shrink-0">
            <img 
              src={companyInfo.logo} 
              alt={companyInfo.name || 'ARZU EVENT'} 
              onLoad={(e) => {
                const img = e.currentTarget;
                if (img.naturalWidth && img.naturalHeight) {
                  setIsWordmarkLogo(img.naturalWidth > img.naturalHeight * 1.35);
                }
              }}
              className={`${
                isWordmarkLogo
                  ? 'h-11 sm:h-12 w-auto max-w-[175px]'
                  : 'h-10 sm:h-11 w-auto max-w-[140px] rounded-lg'
              } object-contain group-hover:scale-105 transition-transform duration-300`} 
            />
            {!isWordmarkLogo ? (
              <div>
                <span className="font-serif text-sm sm:text-lg xl:text-xl font-extrabold tracking-wider text-charcoal-950 block leading-tight">
                  {companyInfo.name || 'ARZU EVENT'}
                </span>
                <span className="hidden sm:block text-[9px] uppercase tracking-[0.22em] text-gold-700 font-bold">
                  {companyInfo.tagline}
                </span>
              </div>
            ) : (
              companyInfo.tagline && (
                <div className="hidden xl:flex flex-col border-l border-champagne-300 pl-3">
                  <span className="text-[9px] uppercase tracking-[0.24em] text-gold-700 font-bold whitespace-nowrap">
                    {companyInfo.tagline}
                  </span>
                </div>
              )
            )}
          </Link>

          {/* Desktop Centered Navigation Pill Container (Event 4 U inspired structure + luxury palette) */}
          <nav className="hidden lg:flex items-center gap-1 bg-ivory-100/90 border border-champagne-200 px-2.5 py-1.5 rounded-full shadow-inner">
            {navLinks.map((link) => (
              <div 
                key={link.name} 
                className="relative"
                onMouseEnter={() => link.hasDropdown && setServicesDropdown(true)}
                onMouseLeave={() => link.hasDropdown && setServicesDropdown(false)}
              >
                <Link
                  to={link.path}
                  className={`px-3.5 py-1.5 rounded-full text-xs xl:text-[13px] font-semibold tracking-wide transition-all flex items-center gap-1 ${
                    isActive(link.path)
                      ? 'bg-blue-600 text-white shadow-sm'
                      : 'text-charcoal-800 hover:text-blue-700 hover:bg-white/80'
                  }`}
                >
                  {link.name}
                  {link.hasDropdown && <ChevronDown className="w-3.5 h-3.5 opacity-75" />}
                </Link>

                {/* Dropdown Menu */}
                {link.hasDropdown && servicesDropdown && (
                  <div className="absolute top-full left-0 pt-2 w-64 animate-fadeIn">
                    <div className="bg-white rounded-2xl shadow-xl p-2 border border-champagne-200">
                      {link.subItems.map((sub) => (
                        <Link
                          key={sub.name}
                          to={sub.path}
                          className="block px-3.5 py-2.5 text-xs font-semibold rounded-xl text-charcoal-800 hover:text-gold-800 hover:bg-ivory-100 transition-colors"
                        >
                          {sub.name}
                        </Link>
                      ))}
                    </div>
                  </div>
                )}
              </div>
            ))}
          </nav>

          {/* Right Action CTA (Craftworld "Let's Talk ↗" metallic champagne CTA) */}
          <div className="flex items-center gap-3 shrink-0">
            <a 
              href={`tel:${companyInfo.phone}`} 
              className="hidden xl:flex text-xs font-semibold text-charcoal-800 hover:text-gold-700 items-center gap-1.5 transition-colors"
            >
              <Phone className="w-3.5 h-3.5 text-gold-600" />
              <span>{companyInfo.phone}</span>
            </a>

            {onOpenQuote ? (
              <button
                onClick={() => onOpenQuote('')}
                className="px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-[11px] sm:text-xs tracking-wider uppercase transition-all shadow-md hover:shadow-lg flex items-center gap-1 border border-blue-400/30 whitespace-nowrap"
              >
                <span>Let’s Talk</span>
                <ArrowUpRight className="w-3.5 h-3.5" />
              </button>
            ) : (
              <Link
                to="/contact"
                className="px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-700 hover:to-sky-600 text-white font-bold text-[11px] sm:text-xs tracking-wider uppercase transition-all shadow-md flex items-center gap-1 whitespace-nowrap"
              >
                <span>Let’s Talk</span>
                <ArrowUpRight className="w-3.5 h-3.5" />
              </Link>
            )}

            {/* Mobile Menu Button */}
            <button
              onClick={() => setIsOpen(!isOpen)}
              className="lg:hidden p-2.5 rounded-xl text-charcoal-900 hover:bg-ivory-200 transition-colors"
              aria-label="Toggle Navigation Menu"
              aria-expanded={isOpen}
            >
              {isOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
          </div>

        </div>
      </div>

      {/* Mobile Drawer */}
      {isOpen && (
        <nav aria-label="Mobile Navigation" className="lg:hidden bg-gradient-to-b from-white via-sky-50/40 to-white backdrop-blur-md text-slate-900 border-b border-blue-200 px-4 sm:px-6 py-4 space-y-2.5 shadow-2xl animate-fadeIn max-h-[calc(100vh-4rem)] overflow-y-auto overscroll-contain">
          <div className="grid grid-cols-2 gap-2">
            {navLinks.map((link) => (
              <Link
                key={link.name}
                to={link.path}
                onClick={() => setIsOpen(false)}
                className={`flex items-center justify-between px-3.5 py-3 rounded-2xl text-xs font-bold uppercase tracking-wider border transition-all ${
                  isActive(link.path)
                    ? 'bg-blue-600 text-white border-blue-600 shadow-sm'
                    : 'bg-white text-slate-800 border-blue-100 hover:border-blue-300'
                }`}
              >
                <span>{link.name}</span>
                <ArrowUpRight className="w-3.5 h-3.5 opacity-75" />
              </Link>
            ))}
          </div>

          {/* Quick Service Links */}
          <div className="p-3 rounded-2xl bg-sky-50/80 border border-blue-100">
            <div className="text-[10px] uppercase tracking-[0.2em] font-bold text-blue-700 mb-2">
              Service Verticals
            </div>
            <div className="flex flex-wrap gap-1.5">
              {services.map((s) => (
                <Link
                  key={s.id}
                  to={`/services#${s.id}`}
                  onClick={() => setIsOpen(false)}
                  className="px-3 py-1.5 rounded-full bg-white border border-blue-200 text-[11px] font-semibold text-slate-700 hover:text-blue-700"
                >
                  {s.badge || s.title}
                </Link>
              ))}
            </div>
          </div>

          <div className="pt-1 grid grid-cols-2 gap-2.5">
            <a
              href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`}
              className="py-3 px-3 rounded-xl bg-white border border-blue-200 text-xs font-bold text-blue-800 flex items-center justify-center gap-1.5 shadow-xs"
            >
              <Phone className="w-3.5 h-3.5 text-blue-600" />
              <span>Call Direct</span>
            </a>
            {onOpenQuote && (
              <button
                onClick={() => {
                  setIsOpen(false);
                  onOpenQuote('');
                }}
                className="py-3 px-3 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 text-white text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-1 shadow-md"
              >
                <span>Get Quote</span>
                <ArrowUpRight className="w-3.5 h-3.5" />
              </button>
            )}
          </div>
        </nav>
      )}
    </header>
  );
}
