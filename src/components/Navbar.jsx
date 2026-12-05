import React, { useState, useEffect } from 'react';
import { Link, useLocation } from 'react-router-dom';
import { Menu, X, ChevronDown, Phone, ArrowUpRight } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';

export default function Navbar({ onOpenQuote }) {
  const { companyInfo, services } = useSiteData();
  const [isOpen, setIsOpen] = useState(false);
  const [isScrolled, setIsScrolled] = useState(false);
  const [servicesDropdown, setServicesDropdown] = useState(false);
  const location = useLocation();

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
    { name: 'Portfolio', path: '/gallery' },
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
              alt={companyInfo.name} 
              width="44"
              height="44"
              className="h-10 sm:h-11 w-auto object-contain mix-blend-multiply group-hover:scale-105 transition-transform duration-300" 
            />
            <div className="hidden min-[380px]:block">
              <span className="font-serif text-sm sm:text-lg xl:text-xl font-extrabold tracking-wider text-charcoal-950 block leading-tight">
                ARZU EVENT
              </span>
              <span className="text-[8px] sm:text-[9px] uppercase tracking-[0.2em] sm:tracking-[0.25em] text-gold-700 font-bold block">
                {companyInfo.tagline}
              </span>
            </div>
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
                      ? 'bg-charcoal-950 text-gold-300 shadow-sm'
                      : 'text-charcoal-800 hover:text-gold-700 hover:bg-white/80'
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
                className="px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-gradient-to-r from-charcoal-950 to-charcoal-800 hover:from-gold-600 hover:to-gold-700 text-gold-200 hover:text-white font-bold text-xs tracking-wider uppercase transition-all shadow-md hover:shadow-lg flex items-center gap-1.5 border border-gold-400/30"
              >
                <span>Let’s Talk</span>
                <ArrowUpRight className="w-3.5 h-3.5" />
              </button>
            ) : (
              <Link
                to="/contact"
                className="px-4 sm:px-5 py-2 sm:py-2.5 rounded-xl bg-charcoal-950 hover:bg-gold-700 text-gold-200 hover:text-white font-bold text-xs tracking-wider uppercase transition-all shadow-md flex items-center gap-1.5"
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
        <nav aria-label="Mobile Navigation" className="lg:hidden bg-charcoal-950 text-white border-b border-gold-400/20 px-5 sm:px-6 py-5 space-y-2 shadow-2xl animate-fadeIn max-h-[calc(100vh-4.25rem)] overflow-y-auto overscroll-contain">
          {navLinks.map((link) => (
            <div key={link.name} className="border-b border-white/10 pb-2 last:border-none">
              <Link
                to={link.path}
                onClick={() => setIsOpen(false)}
                className={`block py-2.5 text-sm uppercase tracking-widest font-semibold ${
                  isActive(link.path) ? 'text-gold-300' : 'text-stone-200 hover:text-gold-300'
                }`}
              >
                {link.name}
              </Link>
              {link.hasDropdown && (
                <div className="pl-4 mt-1 space-y-1 border-l border-gold-400/30">
                  {link.subItems.map((sub) => (
                    <Link
                      key={sub.name}
                      to={sub.path}
                      onClick={() => setIsOpen(false)}
                      className="block py-2 text-xs text-stone-300 hover:text-gold-300"
                    >
                      {sub.name}
                    </Link>
                  ))}
                </div>
              )}
            </div>
          ))}
          <div className="pt-3 flex flex-wrap items-center justify-between gap-3">
            <a href={`tel:${companyInfo.phone}`} className="py-2 text-xs font-semibold text-gold-300 flex items-center gap-1.5">
              <Phone className="w-3.5 h-3.5" />
              <span>{companyInfo.phone}</span>
            </a>
            {onOpenQuote && (
              <button
                onClick={() => {
                  setIsOpen(false);
                  onOpenQuote('');
                }}
                className="px-4 py-2.5 rounded-xl bg-gradient-to-r from-champagne-200 to-gold-400 text-charcoal-950 text-xs font-bold uppercase tracking-wider flex items-center gap-1"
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
