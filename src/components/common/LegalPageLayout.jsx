import React from 'react';
import { Link, useLocation } from 'react-router-dom';
import { ShieldCheck, FileText, RotateCcw, Mail, Phone, MapPin } from 'lucide-react';
import { useSiteData } from '../../context/SiteDataContext';
import SEOHead from './SEOHead';

export default function LegalPageLayout({
  title,
  description,
  keywords,
  canonicalPath,
  badge = 'Legal & Compliance',
  effectiveDate = 'December 2026',
  children
}) {
  const { companyInfo } = useSiteData();
  const { pathname } = useLocation();

  const legalNav = [
    { label: 'Privacy Policy', path: '/privacy-policy', icon: ShieldCheck },
    { label: 'Terms & Conditions', path: '/terms-and-conditions', icon: FileText },
    { label: 'Refund & Cancellation Policy', path: '/refund-cancellation-policy', icon: RotateCcw }
  ];

  return (
    <div className="pt-20 sm:pt-24 pb-16 bg-ivory-100">
      <SEOHead
        title={`${title} | ${companyInfo.name}`}
        description={description}
        keywords={keywords}
        canonicalPath={canonicalPath}
      />

      {/* Hero Header */}
      <section className="py-10 sm:py-14 text-center border-b border-champagne-200 bg-white">
        <div className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full border border-gold-400/50 bg-ivory-50 shadow-sm mb-4">
            <ShieldCheck className="w-3.5 h-3.5 text-gold-700" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-800 font-bold">{badge}</span>
          </div>

          <h1 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-3">
            {title}
          </h1>
          <p className="text-xs sm:text-sm text-charcoal-600 max-w-2xl mx-auto leading-relaxed">
            {description}
          </p>
          <p className="text-[11px] text-gold-800 font-bold uppercase tracking-wider mt-4">
            Last Updated: {effectiveDate} • Governing Jurisdiction: Kolkata, West Bengal, India
          </p>

          {/* Quick Legal Page Switcher */}
          <div className="mt-7 flex flex-wrap items-center justify-center gap-2.5">
            {legalNav.map((item) => {
              const Icon = item.icon;
              const active = pathname === item.path;
              return (
                <Link
                  key={item.path}
                  to={item.path}
                  className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold transition-all ${
                    active
                      ? 'bg-blue-600 text-white shadow-md'
                      : 'bg-ivory-50 hover:bg-champagne-100 text-charcoal-800 border border-champagne-300'
                  }`}
                >
                  <Icon className="w-3.5 h-3.5" />
                  <span>{item.label}</span>
                </Link>
              );
            })}
          </div>
        </div>
      </section>

      {/* Policy Content */}
      <section className="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 sm:pt-12 space-y-6">
        {children}

        {/* Grievance Officer & Entity Verification Box (Required for Indian IT Rules, Play Store, Windows Store & Paytm) */}
        <div className="rounded-3xl bg-gradient-to-br from-blue-50 to-sky-100/80 text-slate-900 p-6 sm:p-8 border border-blue-200 shadow-md space-y-4">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-blue-200 pb-4">
            <div>
              <span className="text-[10px] uppercase tracking-[0.25em] text-blue-700 font-bold block">
                Grievance Redressal &amp; Legal Entity
              </span>
              <h2 className="font-serif text-xl sm:text-2xl font-bold text-slate-900 mt-0.5">
                {companyInfo.name}
              </h2>
            </div>
            <span className="inline-block px-3 py-1 rounded-full bg-white border border-blue-200 text-blue-800 text-[11px] font-bold">
              GSTIN: CYQPS7858J3Z2
            </span>
          </div>

          <p className="text-xs sm:text-sm text-slate-700 leading-relaxed">
            In compliance with the Information Technology Act, 2000, the Consumer Protection (E-Commerce) Rules, 2020, and the Digital Personal Data Protection Act, 2023 (India), you may contact our Grievance Officer for any privacy, billing, payment, or cancellation queries:
          </p>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1 text-xs">
            <div className="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-blue-200/80">
              <Mail className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
              <div>
                <p className="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Official Email</p>
                <a href={`mailto:${companyInfo.email}`} className="text-slate-900 font-semibold hover:text-blue-700 break-all">
                  {companyInfo.email}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-blue-200/80">
              <Phone className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
              <div>
                <p className="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Helpline</p>
                <a href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`} className="text-slate-900 font-semibold hover:text-blue-700 block">
                  {companyInfo.phone}
                </a>
              </div>
            </div>

            <div className="flex items-start gap-2.5 p-3 rounded-xl bg-white border border-blue-200/80">
              <MapPin className="w-4 h-4 text-blue-600 shrink-0 mt-0.5" />
              <div>
                <p className="text-[10px] uppercase tracking-wider text-slate-500 font-bold">Registered Office</p>
                <p className="text-slate-800 font-medium">{companyInfo.address}</p>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
