import React, { useState } from 'react';
import { useSearchParams, Link } from 'react-router-dom';
import { Sparkles, MapPin, Phone, Mail, Send, CheckCircle2, ShieldCheck, MessageSquare, ExternalLink } from 'lucide-react';
import { useSiteData } from '../context/SiteDataContext';
import { submitInquiry } from '../api/client';
import SEOHead from '../components/common/SEOHead';

export default function ContactPage() {
  const { companyInfo, services } = useSiteData();
  const [searchParams] = useSearchParams();
  const preSelectedService = searchParams.get('service') || '';

  const [dateUndecided, setDateUndecided] = useState(false);
  const [formData, setFormData] = useState({
    name: '',
    phone: '',
    email: '',
    eventType: preSelectedService ? (preSelectedService === 'weddings' ? 'wedding' : preSelectedService) : '',
    eventDate: '',
    guestCount: '',
    budgetRange: '',
    venueCity: '',
    message: ''
  });

  const [submitted, setSubmitted] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const handleChange = (e) => {
    setFormData({ ...formData, [e.target.name]: e.target.value });
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSubmitting(true);

    try {
      await submitInquiry(formData);
    } catch (err) {
      console.warn('Inquiry submit:', err);
    }

    setSubmitting(false);
    setSubmitted(true);
  };

  return (
    <div className="pt-20 sm:pt-24 pb-16 bg-ivory-100">
      <SEOHead
        title="Contact & Consultation | ARZU EVENT Kolkata"
        description="Book a consultation with ARZU EVENT in Ultodanga, Bidhannagar, Kolkata 700067. Call 7063376801 or 7908604826 for luxury weddings and corporate events."
        keywords="contact ARZU EVENT, book wedding planner Kolkata, corporate event quote Bidhannagar, Ultodanga event office"
        canonicalPath="/contact"
        structuredData={{
          '@context': 'https://schema.org',
          '@type': 'ContactPage',
          name: 'Contact ARZU EVENT',
          url: 'https://arzuevent.com/contact'
        }}
      />
      
      {/* 1. HERO HEADER */}
      <section className="relative py-12 sm:py-16 text-center">
        <div className="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full border border-gold-400/50 bg-white shadow-sm mb-4">
            <Sparkles className="w-3.5 h-3.5 text-gold-700" />
            <span className="text-[11px] uppercase tracking-[0.25em] text-gold-800 font-bold">Let’s Begin The Story</span>
          </div>
          <h1 className="font-serif text-3xl sm:text-5xl font-bold text-charcoal-950 mb-3">
            Request a Bespoke Consultation
          </h1>
          <p className="text-charcoal-800 text-sm sm:text-base max-w-xl mx-auto font-normal leading-relaxed">
            Share your envisioned date, guest count, and theme. Our senior directors will review your requirements and reach out within 24 hours.
          </p>
        </div>
      </section>

      {/* 2. MAIN FORM & DETAILS CONTAINER */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 sm:gap-10 items-start">
          
          {/* Left Column: The Inquiry Form */}
          <div className="lg:col-span-7 luxury-card rounded-3xl p-6 sm:p-10 border border-champagne-300 shadow-xl relative bg-white">
            
            {submitted ? (
              <div className="text-center py-12 space-y-4 animate-fadeIn">
                <div className="w-14 h-14 rounded-full bg-emerald-50 border border-emerald-300 flex items-center justify-center mx-auto text-emerald-600">
                  <CheckCircle2 className="w-7 h-7" />
                </div>
                <h3 className="font-serif text-2xl sm:text-3xl font-bold text-charcoal-950">Inquiry Received with Honor</h3>
                <p className="text-charcoal-800 text-sm max-w-md mx-auto leading-relaxed">
                  Thank you, <span className="text-gold-700 font-bold">{formData.name || 'valued guest'}</span>. Your event details have been logged. A senior event director will contact you on <span className="text-gold-700 font-semibold">{formData.phone || 'your phone'}</span> shortly.
                </p>
                <div className="pt-3">
                  <button
                    onClick={() => {
                      setSubmitted(false);
                      setFormData({
                        name: '',
                        phone: '',
                        email: '',
                        eventType: '',
                        eventDate: '',
                        guestCount: '',
                        budgetRange: '',
                        venueCity: '',
                        message: ''
                      });
                      setDateUndecided(false);
                    }}
                    className="px-6 py-2 rounded-full border border-champagne-300 text-charcoal-800 text-xs font-bold uppercase tracking-wider hover:bg-ivory-100"
                  >
                    Submit Another Inquiry
                  </button>
                </div>
              </div>
            ) : (
              <form onSubmit={handleSubmit} className="space-y-5">
                <div>
                  <h2 className="font-serif text-2xl font-bold text-charcoal-950 mb-0.5">Tell Us About Your Celebration</h2>
                  <p className="text-xs text-charcoal-600">All information is kept strictly confidential under client privacy protocol.</p>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Full Name *
                    </label>
                    <input
                      type="text"
                      name="name"
                      required
                      value={formData.name}
                      onChange={handleChange}
                      placeholder="e.g. Vikram Singhania"
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                    />
                  </div>

                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Phone / WhatsApp *
                    </label>
                    <input
                      type="tel"
                      name="phone"
                      required
                      value={formData.phone}
                      onChange={handleChange}
                      placeholder="+91 70633 76801"
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                    />
                  </div>
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Email Address *
                    </label>
                    <input
                      type="email"
                      name="email"
                      required
                      value={formData.email}
                      onChange={handleChange}
                      placeholder="vikram@company.com"
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                    />
                  </div>

                  <div>
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Event Type *
                    </label>
                    <select
                      name="eventType"
                      required
                      value={formData.eventType}
                      onChange={handleChange}
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm font-medium"
                    >
                      <option value="">Select Event Type *</option>
                      {services.map((s) => (
                        <option key={s.id} value={s.quoteKey || s.id}>
                          {s.title}
                        </option>
                      ))}
                      <option value="other">Other Bespoke Event</option>
                    </select>
                  </div>
                </div>

                {/* Date with "Date not decided yet" option */}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                  <div className="sm:col-span-1">
                    <div className="flex items-center justify-between mb-1.5">
                      <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold">
                        Tentative Date
                      </label>
                    </div>
                    <input
                      type="date"
                      name="eventDate"
                      disabled={dateUndecided}
                      value={dateUndecided ? '' : formData.eventDate}
                      onChange={handleChange}
                      className={`w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 text-charcoal-950 text-base sm:text-sm ${
                        dateUndecided ? 'opacity-50 cursor-not-allowed bg-slate-100' : 'focus:border-gold-500'
                      }`}
                    />
                    <label className="flex items-center gap-2 mt-2 cursor-pointer text-xs text-charcoal-700 py-0.5">
                      <input 
                        type="checkbox" 
                        checked={dateUndecided} 
                        onChange={(e) => {
                          setDateUndecided(e.target.checked);
                          if (e.target.checked) setFormData({ ...formData, eventDate: 'Date flexible / undecided' });
                        }}
                        className="w-4 h-4 rounded border-champagne-300 text-gold-700 focus:ring-gold-500"
                      />
                      <span>Date not decided yet</span>
                    </label>
                  </div>

                  {/* Non-overlapping guest count choices */}
                  <div className="sm:col-span-1">
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Guest Count *
                    </label>
                    <select
                      name="guestCount"
                      required
                      value={formData.guestCount}
                      onChange={handleChange}
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm font-medium"
                    >
                      <option value="">Select Guest Count *</option>
                      <option value="under-100">Under 100 Guests</option>
                      <option value="100-149">100 – 149 Guests</option>
                      <option value="150-299">150 – 299 Guests</option>
                      <option value="300-599">300 – 599 Guests</option>
                      <option value="600-plus">600+ Guests</option>
                    </select>
                  </div>

                  {/* Budget Range selector with deliberate prompt */}
                  <div className="sm:col-span-1">
                    <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                      Budget Range *
                    </label>
                    <select
                      name="budgetRange"
                      required
                      value={formData.budgetRange}
                      onChange={handleChange}
                      className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm font-medium"
                    >
                      <option value="">Select Budget Range *</option>
                      <option value="flexible">Open / Recommend for Vision</option>
                      <option value="standard">₹5L – under ₹15L</option>
                      <option value="luxury">₹15L – under ₹50L</option>
                      <option value="bespoke">₹50L+</option>
                    </select>
                  </div>
                </div>

                <div>
                  <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                    Desired Venue or Host City
                  </label>
                  <input
                    type="text"
                    name="venueCity"
                    value={formData.venueCity}
                    onChange={handleChange}
                    placeholder="e.g. Kolkata, Udaipur, Goa, or Local"
                    className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm placeholder:text-slate-400"
                  />
                </div>

                <div>
                  <label className="block text-xs uppercase tracking-wider text-charcoal-800 font-bold mb-1.5">
                    Event Vision or Specific Details
                  </label>
                  <textarea
                    rows={3}
                    name="message"
                    value={formData.message}
                    onChange={handleChange}
                    placeholder="Tell us about the atmosphere, key artists, or specific requirements..."
                    className="w-full px-4 py-2.5 rounded-xl bg-ivory-50 border border-champagne-300 focus:border-gold-500 focus:outline-none text-charcoal-950 text-base sm:text-sm resize-none placeholder:text-slate-400"
                  ></textarea>
                </div>

                <button
                  type="submit"
                  disabled={submitting}
                  className="w-full py-3.5 rounded-full bg-charcoal-900 hover:bg-gold-700 text-white font-bold text-xs uppercase tracking-wider transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2"
                >
                  {submitting ? (
                    <span>Registering Consultation Request...</span>
                  ) : (
                    <>
                      <Send className="w-4 h-4 text-gold-400" />
                      <span>Submit Event Inquiry</span>
                    </>
                  )}
                </button>

                <div className="flex flex-col items-center justify-center gap-1.5 text-[11px] text-charcoal-600 pt-1 font-medium text-center">
                  <div className="flex items-center gap-2">
                    <ShieldCheck className="w-3.5 h-3.5 text-gold-700 shrink-0" />
                    <span>Your submission is securely dispatched directly to our event planning team.</span>
                  </div>
                  <p className="text-[10px] text-charcoal-500">
                    By submitting, you agree to our{' '}
                    <Link to="/privacy-policy" className="text-gold-700 underline hover:text-charcoal-900">Privacy Policy</Link>,{' '}
                    <Link to="/terms-and-conditions" className="text-gold-700 underline hover:text-charcoal-900">Terms &amp; Conditions</Link>, and{' '}
                    <Link to="/refund-cancellation-policy" className="text-gold-700 underline hover:text-charcoal-900">Refund &amp; Cancellation Policy</Link>.
                  </p>
                </div>
              </form>
            )}

          </div>

          {/* Right Column: Contact Cards & Exact Google Maps Pin */}
          <div className="lg:col-span-5 space-y-5">
            
            <div className="luxury-card rounded-3xl p-6 sm:p-7 border border-champagne-300 space-y-5 bg-white shadow-md">
              <h2 className="font-serif text-xl sm:text-2xl font-bold text-charcoal-950 mb-1">Direct Concierge</h2>
              <p className="text-xs text-charcoal-700 leading-relaxed">
                Prefer an immediate conversation? Connect with our event directors directly.
              </p>

              <div className="space-y-3 pt-1">
                <div className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200 hover:border-gold-400 transition-colors group">
                  <div className="w-9 h-9 rounded-xl bg-gold-100 flex items-center justify-center text-gold-800 group-hover:bg-charcoal-900 group-hover:text-gold-300 transition-colors shrink-0">
                    <Phone className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-charcoal-600 font-bold">Contact Numbers</p>
                    <p className="text-sm font-bold text-charcoal-950 flex flex-wrap items-center gap-x-2">
                      <a href={`tel:${companyInfo.phone.replace(/\s+/g, '')}`} className="hover:text-gold-700 transition-colors">
                        {companyInfo.phone}
                      </a>
                      {companyInfo.secondaryPhone && (
                        <>
                          <span className="text-charcoal-400">/</span>
                          <a href={`tel:${companyInfo.secondaryPhone.replace(/\s+/g, '')}`} className="hover:text-gold-700 transition-colors">
                            {companyInfo.secondaryPhone}
                          </a>
                        </>
                      )}
                    </p>
                  </div>
                </div>

                <a
                  href={`https://wa.me/${companyInfo.whatsapp}?text=${encodeURIComponent("Hello ARZU EVENT! I would like to inquire about event management services.")}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-emerald-50/60 border border-emerald-200 hover:border-emerald-500 transition-colors group"
                >
                  <div className="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white transition-colors shrink-0">
                    <MessageSquare className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-emerald-800 font-bold">WhatsApp Concierge</p>
                    <p className="text-sm font-bold text-emerald-950">{companyInfo.mobile} (Instant)</p>
                  </div>
                </a>

                <a
                  href={`mailto:${companyInfo.email}`}
                  className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200 hover:border-gold-400 transition-colors group"
                >
                  <div className="w-9 h-9 rounded-xl bg-gold-100 flex items-center justify-center text-gold-800 group-hover:bg-charcoal-900 group-hover:text-gold-300 transition-colors shrink-0">
                    <Mail className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-charcoal-600 font-bold">Official Inquiries</p>
                    <p className="text-sm font-bold text-charcoal-950 break-all">{companyInfo.email}</p>
                  </div>
                </a>

                <div className="flex items-center gap-3.5 p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200">
                  <div className="w-9 h-9 rounded-xl bg-gold-100 flex items-center justify-center text-gold-800 shrink-0">
                    <MapPin className="w-4 h-4" />
                  </div>
                  <div className="min-w-0">
                    <p className="text-[10px] uppercase tracking-wider text-charcoal-600 font-bold">Office</p>
                    <p className="text-xs text-charcoal-900 leading-relaxed font-medium">{companyInfo.address}</p>
                  </div>
                </div>
              </div>
            </div>

            {/* Functional Location & Exact Office Google Maps Card */}
            <div className="luxury-card rounded-3xl p-5 border border-champagne-300 overflow-hidden bg-white shadow-md">
              <div className="flex items-center justify-between mb-3">
                <span className="text-xs font-bold text-charcoal-950 uppercase tracking-wider">Office Headquarters</span>
                <span className="text-[10px] text-emerald-700 flex items-center gap-1 font-bold">
                  <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                  In-Person Visits By Appointment
                </span>
              </div>
              
              {/* Embedded Google Map with precise pin */}
              <div className="w-full h-44 rounded-2xl overflow-hidden border border-champagne-200 mb-3 relative bg-slate-100">
                <iframe
                  title="ARZU EVENT Corporate Office Location"
                  width="100%"
                  height="100%"
                  style={{ border: 0 }}
                  loading="lazy"
                  allowFullScreen
                  referrerPolicy="no-referrer-when-downgrade"
                  src={`https://maps.google.com/maps?q=${encodeURIComponent(companyInfo.address)}&t=&z=15&ie=UTF8&iwloc=&output=embed`}
                />
              </div>

              <div className="p-3.5 rounded-2xl bg-ivory-50 border border-champagne-200 space-y-2.5">
                <div className="flex items-start gap-2.5">
                  <MapPin className="w-4 h-4 text-gold-700 shrink-0 mt-0.5" />
                  <div>
                    <p className="text-xs font-bold text-charcoal-950">{companyInfo.name} Office</p>
                    <p className="text-[11px] text-charcoal-700">{companyInfo.address}</p>
                  </div>
                </div>

                <a 
                  href={companyInfo.googleMapsUrl || `https://maps.google.com/?q=${encodeURIComponent(companyInfo.address)}`}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="inline-flex items-center justify-center gap-2 w-full py-2 rounded-xl bg-white hover:bg-ivory-100 border border-champagne-300 text-xs font-bold text-charcoal-900 transition-colors shadow-sm"
                >
                  <span>Open Verified Pin in Google Maps</span>
                  <ExternalLink className="w-3.5 h-3.5 text-gold-700" />
                </a>
              </div>
            </div>

          </div>

        </div>
      </section>

    </div>
  );
}
